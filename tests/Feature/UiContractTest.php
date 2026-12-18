<?php
namespace Tests\Feature;
use App\Models\{Manuscript,Role,User,Volume,Issue};
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class UiContractTest extends TestCase {
    use RefreshDatabase;
    private function role(string $role): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $user; }
    public function test_public_pdf_only_serves_published_pdf_for_published_articles(): void {
        Storage::fake('local'); $volume=Volume::factory()->create(); $issue=Issue::factory()->create(['volume_id'=>$volume->id]);
        $paper=Manuscript::factory()->create(['status'=>'published','published_at'=>now()->subDay(),'issue_id'=>$issue->id,'pages'=>'1-5']);
        $paper->authors()->create(['name'=>'Published Author']); Storage::disk('local')->put('published.pdf','published content'); Storage::disk('local')->put('identified.pdf','private content');
        $paper->files()->create(['kind'=>'published_pdf','version'=>1,'path'=>'published.pdf','original_name'=>'published.pdf','mime_type'=>'application/pdf','uploaded_by'=>$paper->user_id]);
        $paper->files()->create(['kind'=>'identified','version'=>1,'path'=>'identified.pdf','original_name'=>'identified.pdf','mime_type'=>'application/pdf','uploaded_by'=>$paper->user_id]);
        $this->get('/articles/'.$paper->id)->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Public/Article')->where('article.pages','1-5')->where('article.issue.number',$issue->number)->where('article.pdf_url',route('article.pdf',$paper->id)));
        $this->get('/articles/'.$paper->id.'/pdf')->assertOk()->assertDownload();
        $paper->update(['status'=>'draft']); $this->get('/articles/'.$paper->id.'/pdf')->assertNotFound();
    }
    public function test_admin_role_filter_and_author_comments_and_stats(): void {
        $admin=$this->role('research_admin'); $author=$this->role('author'); $paper=Manuscript::factory()->create(['user_id'=>$author->id]);
        $paper->comments()->create(['user_id'=>$author->id,'visibility'=>'everyone','body'=>'Visible']);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author')->assertInertia(fn (Assert $p)=>$p->has('stats.active')->has('stats.in_review')->has('stats.published')->has('stats.drafts'));
        $this->get('/author/manuscripts/'.$paper->id)->assertInertia(fn (Assert $p)=>$p->where('manuscript.comments.0.visibility','everyone')->where('manuscript.comments.0.user.name',$author->name));
        $this->actingAs($admin)->withSession(['active_role'=>'research_admin'])->get('/admin/users?role=author')->assertInertia(fn (Assert $p)=>$p->has('users.data',1)->where('users.data.0.id',$author->id)->has('users.data.0.affiliation')->has('users.data.0.login')->where('users.data.0.status','active'));
    }
    public function test_eic_assignment_deadline_and_summary(): void {
        config(['portal.review_due_days'=>10]); $eic=$this->role('eic'); $reviewer=$this->role('reviewer'); $paper=Manuscript::factory()->create(['status'=>'awaiting_reviewers']);
        \Illuminate\Support\Facades\Notification::fake();
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/assign-reviewer',['reviewer_id'=>$reviewer->id])->assertRedirect();
        $this->assertSame(now()->addDays(10)->toDateString(),$paper->assignments()->firstOrFail()->due_at->toDateString());
        $this->get('/eic/manuscripts/'.$paper->id)->assertInertia(fn (Assert $p)=>$p->where('assignments.0.reviewer_id',$reviewer->id)->where('reviewSummary.assigned',1)->where('reviewSummary.pending',1));
    }
    public function test_notifications_include_authorized_destination(): void {
        $user=$this->role('author'); $paper=Manuscript::factory()->create(['user_id'=>$user->id]); $user->notify(new StatusChanged('Paper','under_review',$paper->id));
        $this->actingAs($user)->withSession(['active_role'=>'author'])->get('/notifications')->assertInertia(fn (Assert $p)=>$p->where('notifications.data.0.url',route('author.manuscripts.show',$paper,false))->where('notifications.data.0.body','Status changed to under review.'));
    }
}

