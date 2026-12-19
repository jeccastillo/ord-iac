<?php
namespace App\Http\Controllers;
use App\Enums\ManuscriptStatus as Status;
use App\Http\Requests\{CopyeditEicRequest,CopyeditUploadRequest,PublishManuscriptRequest};
use App\Models\{ActivityLog,Issue,Manuscript,User,Volume};
use App\Services\{FileStore,Notifier,StatusTransition};
use Illuminate\Support\Facades\{DB,Gate,Storage};
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class CopyeditingController extends Controller {
    private const EDITOR_KINDS = ['identified','response_matrix','revision','copyedited'];
    private function log(Manuscript $m, User $u, string $action, array $props = []): void { ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$m->id,'user_id'=>$u->id,'action'=>$action,'properties'=>$props?:null]); }
    private function ref(Manuscript $m): string { return 'MS-'.str_pad((string) $m->id, 5, '0', STR_PAD_LEFT); }
    private function acceptedAt(Manuscript $m): ?string { return $m->statusHistory()->where('to_status','accepted')->latest('id')->value('created_at'); }
    private function checklist(Manuscript $m): array {
        $c = $m->publication_checklist ?? []; $names = User::whereIn('id', collect($c)->pluck('done_by')->filter())->pluck('name','id');
        return collect(Manuscript::CHECKLIST)->map(fn ($label,$key)=>['key'=>$key,'label'=>$label,'done'=>isset($c[$key]),'done_by'=>isset($c[$key]) ? ($names[$c[$key]['done_by']] ?? null) : null,'done_at'=>$c[$key]['done_at'] ?? null])->values()->all();
    }
    private function files(Manuscript $m, ?array $kinds = null) {
        return $m->files()->with('uploader:id,name')->when($kinds,fn ($q)=>$q->whereIn('kind',$kinds))->orderBy('id')->get()->map(fn ($f)=>['id'=>$f->id,'kind'=>$f->kind,'name'=>$f->original_name,'version'=>$f->version,'uploader'=>$f->uploader?->name,'created_at'=>$f->created_at?->toISOString(),'url'=>route('files.show',$f)])->values();
    }
    // Item toggle under a row lock; completing the last item moves the manuscript to ready_for_publication.
    private function mark(Manuscript $manuscript, string $item, bool $done, User $user, StatusTransition $transition): void {
        DB::transaction(function () use ($manuscript,$item,$done,$user,$transition) {
            $locked = Manuscript::query()->lockForUpdate()->findOrFail($manuscript->id);
            if ($locked->status !== Status::Copyediting) abort(422, 'Manuscript is not in copyediting.');
            $c = $locked->publication_checklist ?? [];
            if ($done) $c[$item] = ['done_by'=>$user->id,'done_at'=>now()->toISOString()]; else unset($c[$item]);
            $locked->publication_checklist = $c; $locked->save(); $this->log($locked,$user,'checklist_updated',['item'=>$item,'done'=>$done]);
            if (count(array_intersect_key($c, Manuscript::CHECKLIST)) === count(Manuscript::CHECKLIST)) $transition->transition($locked,Status::ReadyForPublication,$user);
        });
    }
    public function queue() {
        Gate::authorize('manage', Manuscript::class);
        $items = Manuscript::with('languageEditor:id,name')->whereIn('status',['accepted','copyediting','ready_for_publication'])->orderBy('id')->get();
        return Inertia::render('Eic/CopyeditingQueue', ['items'=>$items->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'status'=>$m->status->value,'reference'=>$this->ref($m),'accepted_at'=>$this->acceptedAt($m),'language_editor_name'=>$m->languageEditor?->name])->values(),
            'editors'=>User::whereHas('roles',fn ($q)=>$q->where('slug','language_editor'))->orderBy('name')->get(['id','name'])]);
    }
    public function show(Manuscript $manuscript) {
        Gate::authorize('validate', $manuscript);
        abort_unless(in_array($manuscript->status->value,['accepted','copyediting','ready_for_publication','published'],true), 404);
        $manuscript->load(['authors','languageEditor:id,name']); $checklist = $this->checklist($manuscript);
        $issues = Issue::with('volume')->orderByDesc('year')->orderByDesc('number')->get()->map(fn ($i)=>['id'=>$i->id,'label'=>'Vol. '.$i->volume->number.' No. '.$i->number.' ('.$i->year.')']);
        $ready = $manuscript->status === Status::ReadyForPublication;
        return Inertia::render('Eic/Publish', ['manuscript'=>['id'=>$manuscript->id,'title'=>$manuscript->title,'status'=>$manuscript->status->value,'reference'=>$this->ref($manuscript),'stage'=>$manuscript->status->value,'files'=>$this->files($manuscript),'checklist'=>$checklist,
            'language_editor'=>$manuscript->languageEditor?->only(['id','name']),'pages'=>$manuscript->pages,'authors'=>$manuscript->authors->pluck('name')->values(),'reviewers_count'=>$manuscript->assignments()->whereNotNull('completed_at')->count()],
            'issues'=>$issues,'volumes'=>\App\Models\Volume::orderByDesc('number')->get(['id','number','year']),'canPublish'=>$ready && collect($checklist)->every('done'),'notice'=>$ready ? null : ($manuscript->status === Status::Published ? 'This article is published.' : 'Publishing opens once all validation items are done.')]);
    }
    public function assign(CopyeditEicRequest $request, Manuscript $manuscript, StatusTransition $transition) {
        $editor = User::findOrFail($request->validated('language_editor_id'));
        if (!$editor->roles()->where('slug','language_editor')->exists()) throw ValidationException::withMessages(['language_editor_id'=>'The selected user is not a language editor.']);
        if ($manuscript->status !== Status::Accepted) throw ValidationException::withMessages(['language_editor_id'=>'Only an accepted manuscript can be assigned for copyediting.']);
        try { DB::transaction(function () use ($manuscript,$editor,$transition,$request) { $transition->transition($manuscript,Status::Copyediting,$request->user()); $manuscript->forceFill(['language_editor_id'=>$editor->id])->save(); $this->log($manuscript,$request->user(),'copyeditor_assigned',['language_editor_id'=>$editor->id]); }); }
        catch (\DomainException $e) { abort(422, $e->getMessage()); }
        return back();
    }
    public function checklistUpdate(CopyeditEicRequest $request, Manuscript $manuscript, StatusTransition $transition) {
        Gate::authorize('validate', $manuscript);
        $this->mark($manuscript, $request->validated('item'), $request->boolean('done'), $request->user(), $transition);
        return back();
    }
    public function storeVolume(CopyeditEicRequest $request) { $v = Volume::create($request->validated()); ActivityLog::create(['user_id'=>$request->user()->id,'action'=>'volume_created','properties'=>['volume_id'=>$v->id]]); return back(); }
    public function storeIssue(CopyeditEicRequest $request) { $i = Issue::create($request->validated()); ActivityLog::create(['user_id'=>$request->user()->id,'action'=>'issue_created','properties'=>['issue_id'=>$i->id]]); return back(); }
    public function publish(PublishManuscriptRequest $request, Manuscript $manuscript, StatusTransition $transition, FileStore $files, Notifier $notifier) {
        if ($manuscript->status !== Status::ReadyForPublication) abort(422, 'Manuscript is not ready for publication.');
        $stored = null;
        try {
            DB::transaction(function () use ($request,$manuscript,$transition,$files,&$stored) {
                $stored = $files->store($manuscript, $request->file('final_pdf'), 'published_pdf', $request->user());
                $manuscript->forceFill(['issue_id'=>$request->validated('issue_id'),'pages'=>$request->validated('pages'),'published_at'=>$request->validated('published_at')])->save();
                $transition->transition($manuscript, Status::Published, $request->user());
                $this->log($manuscript, $request->user(), 'published', ['issue_id'=>(int) $request->validated('issue_id')]);
            });
        } catch (\Throwable $e) { if ($stored) Storage::disk('local')->delete($stored->path); if ($e instanceof \DomainException) abort(422, $e->getMessage()); throw $e; }
        try { $notifier->published($manuscript); } catch (\Throwable $e) { report($e); }
        return back();
    }
    private function authorizeEditor(): void { abort_unless(session('active_role') === 'language_editor' && request()->user()->roles()->where('slug','language_editor')->exists(), 403); }
    public function editorQueue() {
        $this->authorizeEditor(); $items = Manuscript::where('language_editor_id',request()->user()->id)->whereIn('status',['copyediting','ready_for_publication'])->orderBy('id')->get();
        return Inertia::render('Copyeditor/Queue', ['items'=>$items->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'status'=>$m->status->value,'reference'=>$this->ref($m),'accepted_at'=>$this->acceptedAt($m)])->values(), 'metrics'=>['assigned'=>$items->count(),'in_copyediting'=>$items->where('status',Status::Copyediting)->count(),'ready'=>$items->where('status',Status::ReadyForPublication)->count()]]);
    }
    public function editorShow(Manuscript $manuscript) {
        Gate::authorize('copyedit', $manuscript);
        return Inertia::render('Copyeditor/Manuscript', ['manuscript'=>['id'=>$manuscript->id,'title'=>$manuscript->title,'status'=>$manuscript->status->value,'reference'=>$this->ref($manuscript)], 'files'=>$this->files($manuscript, self::EDITOR_KINDS), 'checklist'=>$this->checklist($manuscript)]);
    }
    public function upload(CopyeditUploadRequest $request, Manuscript $manuscript, FileStore $files) {
        if ($manuscript->status !== Status::Copyediting) abort(422, 'Manuscript is not in copyediting.');
        $files->store($manuscript, $request->file('file'), 'copyedited', $request->user()); return back();
    }
    public function languageDone(CopyeditUploadRequest $request, Manuscript $manuscript, StatusTransition $transition) { $this->mark($manuscript,'language_editing',true,$request->user(),$transition); return back(); }
}
