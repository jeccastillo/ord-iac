<?php
namespace App\Http\Controllers;
use App\Enums\ManuscriptStatus as Status;
use App\Http\Requests\EicActionRequest;
use App\Models\{Manuscript,User};
use App\Services\StatusTransition;
use Illuminate\Support\Facades\{DB,Gate,Storage};
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
class EicController extends Controller {
    public function queue() {
        Gate::authorize('manage',Manuscript::class);
        $items=Manuscript::whereNotIn('status',['draft','published','withdrawn'])->latest('submitted_at')->get();
        return Inertia::render('Eic/Queue',['items'=>$items->map(fn ($m)=>['id'=>$m->id,'title'=>$m->title,'status'=>$m->status->value,'submitted_at'=>$m->submitted_at?->toISOString()]), 'metrics'=>['total'=>$items->count(),'under_review'=>$items->where('status',Status::UnderReview)->count()]]);
    }
    public function show(Manuscript $manuscript) {
        Gate::authorize('manage',Manuscript::class);
        $manuscript->load(['authors','files','assignments.reviewer','assignments.review']);
        $data=$manuscript->only('id','title','abstract','keywords','subject_area','submitted_at'); $data['article_type']=$manuscript->article_type?->value; $data['status']=$manuscript->status->value; $data['stage']=$data['status']; $data['authors']=$manuscript->authors->map->only(['name','email','affiliation']);
        $data['files']=$manuscript->files->map(fn ($f)=>['id'=>$f->id,'kind'=>$f->kind,'name'=>$f->original_name,'size'=>Storage::disk('local')->exists($f->path) ? Storage::disk('local')->size($f->path) : null,'url'=>route('files.show',$f)]);
        $reviewers=User::whereHas('roles',fn ($q)=>$q->where('slug','reviewer'))->with(['expertiseTags','conflictsOfInterest','reviewAssignments'])->get()->map(fn ($u)=>['id'=>$u->id,'name'=>$u->name,'expertise'=>$u->expertiseTags->pluck('name')->join(', '),'active'=>$u->id !== $manuscript->user_id && $u->conflictsOfInterest->isEmpty(),'avg_turnaround'=>app(\App\Services\ReviewerMetrics::class)->averageTurnaroundDays($u->reviewAssignments)]);
        $reviews=$manuscript->assignments->filter(fn ($a)=>$a->review)->map(fn ($a)=>['id'=>$a->review->id,'reviewer_name'=>$a->reviewer->name,'recommendation'=>$a->review->recommendation,'scores'=>$a->review->scores,'comments_to_authors'=>$a->review->comments_to_authors,'comments_confidential'=>$a->review->comments_confidential])->values();
        $comments=$manuscript->comments()->visibleTo(request()->user(),session('active_role'))->with('user:id,name')->get();
        return Inertia::render('Eic/Desk',['manuscript'=>$data,'reviewerSuggestions'=>$reviewers,'reviews'=>$reviews,'comments'=>$comments,'assignments'=>$manuscript->assignments->map(fn ($a)=>['id'=>$a->id,'reviewer_id'=>$a->reviewer_id,'reviewer_name'=>$a->reviewer->name,'status'=>$a->completed_at ? 'completed' : ($a->accepted_at ? 'accepted' : 'assigned'),'due_at'=>$a->due_at?->toISOString()]),'reviewSummary'=>['assigned'=>$manuscript->assignments->count(),'completed'=>$manuscript->assignments->whereNotNull('completed_at')->count(),'pending'=>$manuscript->assignments->whereNull('completed_at')->count()]]);
    }
    public function deskDecision(EicActionRequest $request, Manuscript $manuscript, StatusTransition $transition) {
        $target=match ($request->validated('decision')) { 'send_to_review'=>Status::AwaitingReviewers, 'return_for_formatting'=>Status::ReturnedForFormatting, 'desk_reject'=>Status::DeskRejected };
        try { DB::transaction(function () use ($request,$manuscript,$transition,$target) { if ($manuscript->status === Status::Submitted) $transition->transition($manuscript,Status::UnderDeskReview,$request->user()); $transition->transition($manuscript,$target,$request->user()); }); } catch (\DomainException $e) { abort(422, $e->getMessage()); }
        return back();
    }
    public function assignReviewer(EicActionRequest $request, Manuscript $manuscript, StatusTransition $transition) {
        $reviewer=User::findOrFail($request->validated('reviewer_id'));
        if (!$reviewer->roles()->where('slug','reviewer')->exists() || $reviewer->id === $manuscript->user_id || $reviewer->conflictsOfInterest()->exists() || $manuscript->authors()->where('email',$reviewer->email)->exists()) throw ValidationException::withMessages(['reviewer_id'=>'This reviewer is unavailable or has a declared conflict of interest.']);
        if ($manuscript->status !== Status::AwaitingReviewers && $manuscript->status !== Status::UnderReview) throw ValidationException::withMessages(['reviewer_id'=>'Manuscript is not awaiting review.']);
        DB::transaction(function () use ($manuscript,$reviewer,$transition,$request) { $assignment=$manuscript->assignments()->firstOrCreate(['reviewer_id'=>$reviewer->id], ['due_at'=>now()->addDays(max(1,(int) config('portal.review_due_days',21)))]); if ($assignment->wasRecentlyCreated) \App\Models\ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$manuscript->id,'user_id'=>$request->user()->id,'action'=>'reviewer_assigned','properties'=>['reviewer_id'=>$reviewer->id]]); if ($manuscript->status === Status::AwaitingReviewers) $transition->transition($manuscript,Status::UnderReview,$request->user()); });
        return back();
    }
    public function decide(EicActionRequest $request, Manuscript $manuscript, StatusTransition $transition) {
        $target=match ($request->validated('decision')) { 'accept'=>Status::Accepted, 'minor_revisions'=>Status::MinorRevisions, 'major_revisions'=>Status::MajorRevisions, 'reject'=>Status::Rejected };
        try { DB::transaction(function () use ($request,$manuscript,$transition,$target) { $transition->transition($manuscript,$target,$request->user()); $manuscript->decisions()->create(['user_id'=>$request->user()->id,'decision'=>$request->validated('decision'),'notes'=>$request->validated('comments'),'revision_due_at'=>$request->validated('revision_deadline')]); \App\Models\ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$manuscript->id,'user_id'=>$request->user()->id,'action'=>'decision_recorded','properties'=>['decision'=>$request->validated('decision')]]); }); } catch (\DomainException $e) { abort(422, $e->getMessage()); }
        return back();
    }
    public function comments(EicActionRequest $request, Manuscript $manuscript) { DB::transaction(function () use ($request, $manuscript) { $manuscript->comments()->create($request->validated()+['user_id'=>$request->user()->id]); \App\Models\ActivityLog::create(['submission_type'=>'manuscript','submission_id'=>$manuscript->id,'user_id'=>$request->user()->id,'action'=>'comment_created']); }); return back(); }
}







