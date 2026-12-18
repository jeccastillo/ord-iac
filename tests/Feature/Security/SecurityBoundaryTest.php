<?php
namespace Tests\Feature\Security;

use App\Models\{Manuscript, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_ignores_injected_roles(): void
    {
        Notification::fake();
        $this->post('/register', ['name'=>'Example','email'=>'person@example.test','password'=>'password123','password_confirmation'=>'password123','roles'=>['eic'],'active_role'=>'eic']);
        $user = User::where('email','person@example.test')->firstOrFail();
        $this->assertSame(['author'], $user->roles()->pluck('slug')->all());
    }

    public function test_forged_active_role_cannot_access_eic_queue(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['slug'=>'author'], ['name'=>'Author']));
        $this->actingAs($user)->withSession(['active_role'=>'eic'])->get('/eic')->assertForbidden();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user=User::factory()->create(); $other=User::factory()->create();
        for ($i=0; $i<5; $i++) {
            $this->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect();
            $this->assertAuthenticatedAs($user); \Illuminate\Support\Facades\Auth::logout();
        }
        for ($i=0; $i<5; $i++) $this->post('/login',['email'=>$user->email,'password'=>'wrong'])->assertSessionHasErrors('email');
        $response=$this->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect()->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', $response->getSession()->get('errors')->first('email'));
        $this->assertGuest();
        $this->post('/login',['email'=>$other->email,'password'=>'password'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($other); \Illuminate\Support\Facades\Auth::logout();
        $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.7'])->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_creating_an_eic_comment_records_an_activity_log(): void
    {
        $user=User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['slug'=>'eic'], ['name'=>'EIC']));
        $paper=Manuscript::factory()->create();
        $before=\App\Models\ActivityLog::count();
        $this->actingAs($user)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/comments', ['body'=>'Audit this note','visibility'=>'confidential'])->assertRedirect();
        $this->assertGreaterThan($before, \App\Models\ActivityLog::count(), 'Creating a comment must write an activity log.');
    }
}
