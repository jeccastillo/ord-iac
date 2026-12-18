<?php
namespace Tests\Feature;
use App\Models\{ActivityLog,Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
class ActivityAuditTest extends TestCase {
    use RefreshDatabase;
    private function userWithRole(string $slug): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $user; }
    public function test_eic_comment_assignment_decision_and_review_log_actor_and_submission_without_confidential_text(): void {
        Notification::fake(); $eic=$this->userWithRole('eic'); $reviewer=$this->userWithRole('reviewer'); $paper=Manuscript::factory()->create(['status'=>'awaiting_reviewers']);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/comments',['body'=>'SECRET TEXT','visibility'=>'confidential'])->assertRedirect();
        $this->post('/eic/manuscripts/'.$paper->id.'/assign-reviewer',['reviewer_id'=>$reviewer->id])->assertRedirect();
        $assignment=ReviewAssignment::where('reviewer_id',$reviewer->id)->firstOrFail();
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->post('/reviewer/assignments/'.$assignment->id,['scores'=>['originality'=>4,'methodology'=>4,'clarity'=>4,'literature'=>4],'comments_to_authors'=>'ok','comments_confidential'=>'SECRET REVIEW','recommendation'=>'accept'])->assertRedirect();
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'accept','comments'=>'SECRET DECISION'])->assertRedirect();
        foreach ([['comment_created',$eic],['reviewer_assigned',$eic],['review_submitted',$reviewer],['decision_recorded',$eic]] as [$action,$actor]) $this->assertDatabaseHas('activity_logs',['action'=>$action,'user_id'=>$actor->id,'submission_type'=>'manuscript','submission_id'=>$paper->id]);
        $this->assertStringNotContainsString('SECRET',ActivityLog::all()->toJson());
    }
}
