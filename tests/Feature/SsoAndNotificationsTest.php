<?php
namespace Tests\Feature;
use App\Models\{User,Role};
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;
class SsoAndNotificationsTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['services.iacademy_domain'=>'iacademy.edu.ph','services.google.client_id'=>'client','services.google.client_secret'=>'secret','services.google.redirect'=>'https://example.test/callback','services.microsoft.client_id'=>'client','services.microsoft.client_secret'=>'secret','services.microsoft.redirect'=>'https://example.test/callback','services.microsoft.tenant'=>'12345678-1234-1234-1234-123456789012']); }
    public function test_sso_rejects_other_domains_for_both_providers(): void {
        foreach (['google','microsoft'] as $provider) {
            $identity=(new SocialUser)->setRaw(['email_verified'=>true])->map(['id'=>'1','name'=>'Test','email'=>'attacker@other.test']);
            $driver=Mockery::mock(); $driver->shouldReceive('user')->once()->andReturn($identity); Socialite::shouldReceive('driver')->with($provider)->once()->andReturn($driver);
            $this->get('/auth/'.$provider.'/callback')->assertForbidden(); $this->assertGuest();
        }
    }
    public function test_google_sso_requires_verified_email_and_signs_in_valid_identity(): void {
        $identity=(new SocialUser)->setRaw(['email_verified'=>true])->map(['id'=>'1','name'=>'Test','email'=>'person@iacademy.edu.ph']);
        $driver=Mockery::mock(); $driver->shouldReceive('user')->once()->andReturn($identity); Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
        $this->get('/auth/google/callback')->assertRedirect('/dashboard'); $this->assertAuthenticated();
        $this->assertNotNull(User::where('email','person@iacademy.edu.ph')->firstOrFail()->email_verified_at);
    }
    public function test_notifications_are_scoped_to_user_and_marked_read(): void {
        $a=User::factory()->create(); $b=User::factory()->create();
        $a->notify(new StatusChanged('Visible notice','submitted')); $b->notify(new StatusChanged('Other secret','submitted'));
        $this->actingAs($a)->get('/notifications')->assertOk()->assertInertia(fn (Assert $page)=>$page->component('Portal/Notifications')->has('notifications.data',1)->where('notifications.data.0.title','Visible notice'));
        $this->assertSame(0,$a->unreadNotifications()->count()); $this->assertSame(1,$b->unreadNotifications()->count());
    }
}
