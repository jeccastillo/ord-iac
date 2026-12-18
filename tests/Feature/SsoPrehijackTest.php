<?php
namespace Tests\Feature;
use App\Models\{SocialIdentity,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash};
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;
class SsoPrehijackTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['services.iacademy_domain'=>'iacademy.edu.ph','services.google.client_id'=>'client','services.google.client_secret'=>'secret','services.google.redirect'=>'https://example.test/callback']); }
    private function identity(string $id,string $email): void {
        $identity=(new SocialUser)->setRaw(['email_verified'=>true])->map(['id'=>$id,'name'=>'Victim','email'=>$email]);
        $driver=Mockery::mock(); $driver->shouldReceive('user')->once()->andReturn($identity); Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
    }
    public function test_institutional_registration_is_rejected_case_insensitively(): void {
        $this->post('/register',['name'=>'Test','email'=>'victim@IACADEMY.EDU.PH','password'=>'password123','password_confirmation'=>'password123'])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users',['email'=>'victim@IACADEMY.EDU.PH']);
    }
    public function test_sso_recovers_unverified_account_and_revokes_old_credentials_and_sessions(): void {
        config(['session.driver'=>'database']);
        $user=User::factory()->unverified()->create(['email'=>'victim@iacademy.edu.ph','password'=>'attacker-password','remember_token'=>'old-remember-token']);
        \Illuminate\Support\Facades\Password::createToken($user);
        DB::table('sessions')->insert(['id'=>'old-session','user_id'=>$user->id,'payload'=>'','last_activity'=>time()]);
        $this->identity('google-subject','victim@iacademy.edu.ph');
        $this->get('/auth/google/callback')->assertRedirect('/dashboard');
        $user->refresh(); $this->assertNotNull($user->email_verified_at); $this->assertFalse(Hash::check('attacker-password',$user->password));
        $this->assertNotSame('old-remember-token',$user->remember_token); $this->assertSame(1,$user->auth_session_version);
        $this->assertDatabaseMissing('sessions',['id'=>'old-session']); $this->assertDatabaseMissing('password_reset_tokens',['email'=>$user->email]);
        $this->assertDatabaseHas('social_identities',['user_id'=>$user->id,'provider'=>'google','provider_id'=>'google-subject']);
    }
    public function test_other_provider_subject_cannot_claim_an_existing_identity_by_email(): void {
        $user=User::factory()->create(['email'=>'victim@iacademy.edu.ph']);
        SocialIdentity::create(['user_id'=>$user->id,'provider'=>'google','provider_id'=>'real-subject']);
        $this->identity('different-subject','victim@iacademy.edu.ph');
        $this->get('/auth/google/callback')->assertForbidden(); $this->assertGuest();
    }
    public function test_old_session_version_is_rejected(): void {
        $user=User::factory()->create(['auth_session_version'=>1]);
        $this->actingAs($user)->withSession(['auth_session_version'=>0])->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}

