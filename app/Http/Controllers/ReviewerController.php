<?php
namespace App\Http\Controllers;
use App\Http\Requests\SubmitReviewRequest;
use App\Models\ReviewAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
class ReviewerController extends Controller {
    public function dashboard(Request $request) {
        Gate::authorize('viewAny', ReviewAssignment::class);
        $assignments=ReviewAssignment::query()->where('reviewer_id',$request->user()->id)->where('submission_type','manuscript')->with('submission')->get();
        return Inertia::render('Reviewer/Dashboard',['assignments'=>$assignments->map(fn ($a)=>['id'=>$a->id,'title'=>$a->submission?->title,'due_at'=>$a->due_at?->toISOString(),'status'=>$a->completed_at ? 'completed' : 'assigned']),'metrics'=>['assigned'=>$assignments->count(),'completed'=>$assignments->whereNotNull('completed_at')->count(),'average_turnaround_days'=>app(\App\Services\ReviewerMetrics::class)->averageTurnaroundDays($request->user()->reviewAssignments()->whereNotNull('completed_at')->get())]]);
    }
    public function show(ReviewAssignment $assignment) {
        Gate::authorize('view',$assignment);
        $manuscript=$assignment->submission;
        abort_unless($manuscript,404);
        $file=$manuscript->files()->where('kind','anonymized')->latest('version')->first();
        $comments=$manuscript->comments()->visibleTo(request()->user(),session('active_role'))->orderBy('id')->get(['id','body','visibility','created_at'])->map(fn ($c)=>['id'=>$c->id,'body'=>$c->body,'visibility'=>$c->visibility->value,'created_at'=>$c->created_at,'user'=>['name'=>'Editorial team']]);
        return Inertia::render('Reviewer/Review',['comments'=>$comments,'assignment'=>['id'=>$assignment->id,'due_at'=>$assignment->due_at?->toISOString(),'status'=>$assignment->completed_at ? 'completed' : 'assigned','review'=>$assignment->review?->only('scores','comments_to_authors','comments_confidential','recommendation')], 'manuscript'=>['title'=>$manuscript->title,'abstract'=>$manuscript->abstract,'anonymized_file_url'=>$file ? route('files.show',$file) : null]]);
    }
    public function submit(SubmitReviewRequest $request, ReviewAssignment $assignment) {
        DB::transaction(function () use ($request,$assignment) {
            $locked=ReviewAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('submit',$locked);
            $locked->review()->updateOrCreate([], $request->validated());
            $locked->update(['completed_at'=>now()]);
            \App\Models\ActivityLog::create(['submission_type'=>$locked->submission_type,'submission_id'=>$locked->submission_id,'user_id'=>$request->user()->id,'action'=>'review_submitted']);
        });
        return redirect()->route('reviewer.review.show',$assignment);
    }
}



