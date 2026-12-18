<?php
namespace Tests\Feature;
use App\Models\{Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Notification,Storage};
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class WalkGapClosureTest extends TestCase {
    use RefreshDatabase;
    public function test_seeded_users_and_eic_notifications_support_filtered_pagination_idempotently(): void {
        Storage::fake('local'); $this->seed(); $this->seed();
        $eic=User::where('email','eic@example.test')->firstOrFail(); $admin=User::where('email','research_admin@example.test')->firstOrFail();
        $this->assertSame(31,$eic->notifications()->count()); $this->assertSame(31,$eic->unreadNotifications()->count());
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/notifications')->assertOk()->assertInertia(fn (Assert $p)=>$p->where('notifications.total',31)->where('notifications.last_page',2));
        $this->get('/notifications?page=2')->assertOk()->assertInertia(fn (Assert $p)=>$p->where('notifications.current_page',2)->has('notifications.data',11));
        $this->actingAs($admin)->withSession(['active_role'=>'research_admin'])->get('/admin/users?q=author&role=author')->assertOk()->assertInertia(fn (Assert $p)=>$p->where('users.last_page',2)->where('filters.q','author')->where('filters.role','author'));
    }
    public function test_demo_pagination_data_is_not_seeded_in_production(): void {
        $previous=$this->app['env']; $this->app['env']='production';
        try { (new \Database\Seeders\DatabaseSeeder())->run(); $this->assertDatabaseMissing('users',['email'=>'sample-author-01@example.test']); $this->assertDatabaseCount('notifications',0); }
        finally { $this->app['env']=$previous; }
    }
    public function test_reviewer_comments_contract_is_documented_and_remains_neutral_after_submit(): void {
        $contract=file_get_contents(base_path('docs/ARCHITECTURE.md')); $this->assertStringContainsString('Reviewer/Review additionally receives `comments[{id,body,visibility,created_at,user{name}}]`',$contract);
        Notification::fake(); $author=User::factory()->create(['name'=>'Secret Author']); $reviewer=User::factory()->create(); $reviewer->roles()->attach(Role::firstOrCreate(['slug'=>'reviewer'],['name'=>'Reviewer']));
        $paper=Manuscript::factory()->create(['user_id'=>$author->id]); $paper->comments()->create(['user_id'=>$author->id,'visibility'=>'everyone','body'=>'Visible']); $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer')->assertOk()->assertDontSee('Secret Author');
        $this->post('/reviewer/assignments/'.$assignment->id,['scores'=>['originality'=>4,'methodology'=>4,'clarity'=>4,'literature'=>4],'comments_to_authors'=>'Feedback','recommendation'=>'accept'])->assertRedirect();
        $this->get('/reviewer/assignments/'.$assignment->id)->assertOk()->assertDontSee('Secret Author')->assertInertia(fn (Assert $p)=>$p->where('comments.0.user.name','Editorial team')->where('comments.0.body','Visible'));
    }
}



