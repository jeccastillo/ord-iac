<?php
namespace Tests\Feature;
use App\Models\{ActivityLog,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Notification,Password};
use Tests\TestCase;
class AuthenticationAuditTest extends TestCase {
    use RefreshDatabase;
    public function test_authentication_audit_never_stores_credentials_or_tokens(): void {
        Notification::fake(); $user=User::factory()->create();
        $this->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect();
        $this->post('/logout')->assertRedirect();
        $this->post('/forgot-password',['email'=>$user->email])->assertRedirect();
        $token=Password::createToken($user);
        $this->post('/reset-password',['email'=>$user->email,'token'=>$token,'password'=>'uniquePassword123','password_confirmation'=>'uniquePassword123'])->assertRedirect();
        foreach (['login','logout','password_reset_requested','password_reset'] as $action) $this->assertDatabaseHas('activity_logs',['user_id'=>$user->id,'action'=>$action]);
        $logs=ActivityLog::all()->toJson(); $this->assertStringNotContainsString($token,$logs); $this->assertStringNotContainsString('uniquePassword123',$logs); $this->assertStringNotContainsString($user->email,$logs);
    }
}
