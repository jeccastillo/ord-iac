<?php
namespace Tests\Feature;
use App\Models\{Manuscript,ReviewAssignment,Role,User};
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class EicWorkflowTest extends TestCase {
    use RefreshDatabase;
    private function makeUser(string $slug): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $user; }
    public function test_eic_flow_and_restricted_comments(): void {
        Notification::fake(); $eic=$this->makeUser('eic'); $author=$this->makeUser('author'); $reviewer=$this->makeUser('reviewer');
        $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'submitted']);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/eic')->assertOk();
        $this->get('/eic/manuscripts/'.$paper->id)->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Eic/Desk')->has('reviewerSuggestions'));
        $this->post('/eic/manuscripts/'.$paper->id.'/desk-decision',['decision'=>'send_to_review'])->assertRedirect();
        $this->post('/eic/manuscripts/'.$paper->id.'/assign-reviewer',['reviewer_id'=>$reviewer->id])->assertRedirect();
        $this->assertSame('under_review',$paper->fresh()->status->value);
        $this->post('/eic/manuscripts/'.$paper->id.'/comments',['body'=>'SECRET INTERNAL','visibility'=>'confidential'])->assertRedirect();
        $this->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'minor_revisions','comments'=>'Please revise'])->assertRedirect();
        $this->assertSame('minor_revisions',$paper->fresh()->status->value); Notification::assertSentTo($author,StatusChanged::class);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id)->assertOk()->assertDontSee('SECRET INTERNAL');
        $assignment=ReviewAssignment::where('reviewer_id',$reviewer->id)->firstOrFail();
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer/assignments/'.$assignment->id)->assertOk()->assertDontSee('SECRET INTERNAL');
        $this->get('/eic')->assertForbidden(); $this->post('/eic/manuscripts/'.$paper->id.'/comments',['body'=>'bad','visibility'=>'everyone'])->assertForbidden();
    }
    public function test_reviewer_suggestions_average_completed_turnaround(): void {
        $eic=$this->makeUser('eic'); $reviewer=$this->makeUser('reviewer'); $paper=Manuscript::factory()->create();
        ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'accepted_at'=>now()->subDays(4),'completed_at'=>now()->subDays(2)]);
        ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'accepted_at'=>now()->subDays(2),'completed_at'=>now()]);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/eic/manuscripts/'.$paper->id)->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Eic/Desk')->where('reviewerSuggestions.0.avg_turnaround',2));
    }
    public function test_coi_and_admin_access_are_enforced(): void {
        $eic=$this->makeUser('eic'); $reviewer=$this->makeUser('reviewer'); $admin=$this->makeUser('research_admin');
        $reviewer->conflictsOfInterest()->create(['declaration'=>'Conflict']);
        $paper=Manuscript::factory()->create(['status'=>'awaiting_reviewers']);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/assign-reviewer',['reviewer_id'=>$reviewer->id])->assertSessionHasErrors('reviewer_id');
        $this->assertDatabaseCount('review_assignments',0); $this->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->withSession(['active_role'=>'research_admin'])->get('/admin/users')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Admin/Users')->has('users.data'));
        $this->get('/admin/activity')->assertOk();
    }
}

