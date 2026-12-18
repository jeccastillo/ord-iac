<?php
namespace App\Http\Controllers;
use App\Enums\ManuscriptStatus;
use App\Http\Requests\{ReviseManuscriptRequest,StoreManuscriptRequest};
use App\Models\{ExpertiseTag,Manuscript};
use App\Services\{FileStore,StatusTransition};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Gate,Storage};
use Inertia\Inertia;
class AuthorController extends Controller {
    public function dashboard(Request $request) {
        Gate::authorize('create',Manuscript::class);
        $items=$request->user()->manuscripts()->latest('updated_at')->get();
        return Inertia::render('Author/Dashboard',['manuscripts'=>$items->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'status'=>$m->status->value,'updated_at'=>$m->updated_at->toISOString(),'submitted_at'=>$m->submitted_at?->toISOString(),'reference'=>sprintf('ORD-ART-%s-%03d',($m->submitted_at ?? $m->created_at)->format('Y'),$m->id),'stage'=>$m->status->value,'resume_url'=>$m->status === ManuscriptStatus::Draft ? route('author.manuscripts.create',['draft'=>$m->id],false) : null]),'stats'=>['active'=>$items->filter(fn ($m)=>!in_array($m->status,[ManuscriptStatus::Draft,ManuscriptStatus::Published,ManuscriptStatus::Withdrawn,ManuscriptStatus::Rejected,ManuscriptStatus::DeskRejected],true))->count(),'in_review'=>$items->where('status',ManuscriptStatus::UnderReview)->count(),'published'=>$items->where('status',ManuscriptStatus::Published)->count(),'drafts'=>$items->where('status',ManuscriptStatus::Draft)->count()]]);
    }
    public function create(Request $request) {
        Gate::authorize('create',Manuscript::class); $draft=null;
        if ($request->filled('draft')) { $paper=Manuscript::findOrFail($request->query('draft')); Gate::authorize('updateDraft',$paper); $draft=$paper->only('id','title','abstract','keywords','subject_area'); $draft['article_type']=$paper->article_type?->value; $draft['coauthors']=$paper->authors()->where('position','>',0)->get(['name','affiliation','email']); $draft['files']=$paper->files()->whereIn('kind',['identified','anonymized'])->get()->map(fn ($f)=>['kind'=>$f->kind,'name'=>$f->original_name]); }
        return Inertia::render('Author/Submit',['subjectAreas'=>ExpertiseTag::orderBy('name')->pluck('name'),'articleTypes'=>array_map(fn ($type)=>['value'=>$type->value,'label'=>$type->label()],\App\Enums\ArticleType::cases()),'draft'=>$draft]);
    }
    public function saveDraft(\App\Http\Requests\SaveDraftRequest $request, FileStore $files, ?Manuscript $manuscript = null) {
        $stored=[];
        try { $paper=DB::transaction(function () use ($request,$files,$manuscript,&$stored) {
            if ($manuscript) { $paper=Manuscript::whereKey($manuscript->id)->lockForUpdate()->firstOrFail(); Gate::authorize('updateDraft',$paper); }
            else $paper=$request->user()->manuscripts()->create(['status'=>ManuscriptStatus::Draft]);
            $data=$request->validated(); $paper->fill(collect($data)->only(['title','abstract','keywords','subject_area','article_type'])->all()); $paper->save();
            if (array_key_exists('coauthors',$data)) { $paper->authors()->where('position','>',0)->delete(); foreach ($data['coauthors'] ?? [] as $i=>$author) $paper->authors()->create($author+['position'=>$i+1]); }
            foreach (['identified','anonymized'] as $kind) if ($request->hasFile('file_'.$kind)) $stored[]=$files->store($paper,$request->file('file_'.$kind),$kind,$request->user())->path;
            \App\Models\ActivityLog::create(['user_id'=>$request->user()->id,'submission_type'=>'manuscript','submission_id'=>$paper->id,'action'=>'draft_saved']); return $paper;
        }); } catch (\Throwable $e) { Storage::disk('local')->delete($stored); throw $e; }
        return redirect()->route('author.manuscripts.create',['draft'=>$paper->id])->with('success','Draft saved.');
    }
    public function store(StoreManuscriptRequest $request, FileStore $files, StatusTransition $transitions) {
        $stored=[];
        try {
            $paper=DB::transaction(function () use ($request,$files,$transitions,&$stored) {
                $data=$request->validated();
                if (!empty($data['draft_id'])) { $paper=Manuscript::whereKey($data['draft_id'])->lockForUpdate()->firstOrFail(); Gate::authorize('updateDraft',$paper); $paper->fill(collect($data)->only(['title','abstract','keywords','subject_area','article_type'])->all()); $paper->save(); } else { $paper=$request->user()->manuscripts()->create(collect($data)->only(['title','abstract','keywords','subject_area','article_type'])->all()+['status'=>ManuscriptStatus::Draft]); }
                \App\Models\ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$paper->id,'user_id'=>$request->user()->id,'action'=>'manuscript_created']);
                $paper->authors()->updateOrCreate(['position'=>0],['name'=>$request->user()->name,'email'=>$request->user()->email]);
                if (array_key_exists('coauthors',$data)) { $paper->authors()->where('position','>',0)->delete(); foreach ($data['coauthors'] ?? [] as $i=>$author) $paper->authors()->create($author+['position'=>$i+1]); }
                foreach (['identified','anonymized'] as $kind) if ($request->hasFile('file_'.$kind)) $stored[]=$files->store($paper,$request->file('file_'.$kind),$kind,$request->user())->path;
                $paper->submitted_at=now(); $paper->save();
                $transitions->transition($paper,ManuscriptStatus::Submitted,$request->user());
                return $paper;
            });
        } catch (\Throwable $e) { Storage::disk('local')->delete($stored); throw $e; }
        return redirect()->route('author.manuscripts.show',$paper);
    }
    public function show(Manuscript $manuscript) {
        Gate::authorize('view',$manuscript);
        abort_unless(session('active_role') === 'author',403);
        $data=$manuscript->only('id','title','abstract','keywords','subject_area');
        $data['status']=$manuscript->status->value;
        $data['statusHistory']=$manuscript->statusHistory()->orderBy('created_at')->get(['from_status','to_status','created_at']);
        $decision=$manuscript->decisions()->latest()->first();
        $data['decision']=$decision ? ['decision'=>$decision->decision,'notes'=>$decision->notes,'created_at'=>$decision->created_at?->toISOString(),'revision_due_at'=>$decision->revision_due_at?->toDateString()] : null;
        $data['comments']=$manuscript->comments()->visibleTo(request()->user(),session('active_role'))->with('user:id,name')->get(['id','user_id','body','visibility','created_at']);
        $hasDecision=$manuscript->decisions()->whereIn('decision',['accept','accepted','minor_revisions','major_revisions','reject','rejected'])->exists();
        $data['reviewComments']=$hasDecision ? \App\Models\Review::query()->whereHas('assignment',fn ($query)=>$query->where('submission_type','manuscript')->where('submission_id',$manuscript->id)->whereNotNull('completed_at'))->with('assignment:id,completed_at')->orderBy('id')->get(['id','review_assignment_id','comments_to_authors'])->values()->map(fn ($review,$index)=>['id'=>$review->id,'reviewer_label'=>'Reviewer '.($index+1),'comments_to_authors'=>$review->comments_to_authors,'submitted_at'=>$review->assignment->completed_at?->toISOString()]) : [];
        return Inertia::render('Author/Manuscript',['manuscript'=>$data,'canRevise'=>request()->user()->can('revise',$manuscript)]);
    }
    public function revise(ReviseManuscriptRequest $request, Manuscript $manuscript, FileStore $files, StatusTransition $transitions) {
        $stored=[];
        try { DB::transaction(function () use ($request,$manuscript,$files,$transitions,&$stored) {
            Gate::authorize('revise',$manuscript->lockForUpdate()->findOrFail($manuscript->id));
            foreach (['revision','response_matrix'] as $kind) $stored[]=$files->store($manuscript,$request->file($kind),$kind,$request->user())->path;
            $transitions->transition($manuscript,ManuscriptStatus::RevisionSubmitted,$request->user());
        }); } catch (\Throwable $e) { Storage::disk('local')->delete($stored); throw $e; }
        return redirect()->route('author.manuscripts.show',$manuscript);
    }
}







