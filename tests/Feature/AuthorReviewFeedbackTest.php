<?php
namespace Tests\Feature;
use App\Models\{Manuscript,Review,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class AuthorReviewFeedbackTest extends TestCase {
    use RefreshDatabase;
    private function author(): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>'author'],['name'=>'Author'])); return $user; }
    public function test_completed_reviews_are_anonymous_and_only_shown_after_decision(): void {
        $author=$this->author(); $other=$this->author(); $reviewer=User::factory()->create(['name'=>'SECRET REVIEWER','email'=>'secret-reviewer@example.test']);
        $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'under_review']);
        $first=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id,'completed_at'=>now()->subDay()]);
        $review=Review::factory()->create(['review_assignment_id'=>$first->id,'comments_to_authors'=>'Helpful feedback','comments_confidential'=>'SECRET CONFIDENTIAL','recommendation'=>'major_revisions','scores'=>['secret_score'=>5]]);
        $second=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'completed_at'=>now()]);
        Review::factory()->create(['review_assignment_id'=>$second->id,'comments_to_authors'=>'Second feedback']);
        $unfinished=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'completed_at'=>null]);
        Review::factory()->create(['review_assignment_id'=>$unfinished->id,'comments_to_authors'=>'UNFINISHED FEEDBACK']);
        $paper->comments()->create(['user_id'=>$author->id,'visibility'=>'everyone','body'=>'Editorial note']);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id)->assertOk()->assertDontSee('Helpful feedback')->assertInertia(fn (Assert $p)=>$p->has('manuscript.reviewComments',0)->where('manuscript.comments.0.body','Editorial note'));
        $paper->decisions()->create(['user_id'=>$author->id,'decision'=>'major_revisions']);
        $this->get('/author/manuscripts/'.$paper->id)->assertOk()->assertDontSee('SECRET REVIEWER')->assertDontSee('secret-reviewer@example.test')->assertDontSee('SECRET CONFIDENTIAL')->assertDontSee('secret_score')->assertDontSee('UNFINISHED FEEDBACK')->assertInertia(fn (Assert $p)=>$p->has('manuscript.reviewComments',2)->where('manuscript.reviewComments.0.id',$review->id)->where('manuscript.reviewComments.0.reviewer_label','Reviewer 1')->where('manuscript.reviewComments.0.comments_to_authors','Helpful feedback')->where('manuscript.reviewComments.0.submitted_at',$first->completed_at->toISOString())->missing('manuscript.reviewComments.0.recommendation')->missing('manuscript.reviewComments.0.scores')->missing('manuscript.reviewComments.0.reviewer_id')->where('manuscript.reviewComments.1.reviewer_label','Reviewer 2')->where('manuscript.reviewComments.1.comments_to_authors','Second feedback'));
        $this->actingAs($other)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id)->assertForbidden();
    }
}
