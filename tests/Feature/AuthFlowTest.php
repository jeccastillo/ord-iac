<?php
namespace Tests\Feature;
use App\Models\{Role,User};
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
class AuthFlowTest extends TestCase {
    use RefreshDatabase;
    public function test_registration_sends_verification_and_assigns_author_role(): void {
        Notification::fake();
        $response=$this->post('/register',['name'=>'Test Author','email'=>'author@example.test','backup_email'=>'backup@example.test','password'=>'password123','password_confirmation'=>'password123']);
        $response->assertRedirect(route('verification.notice'));
        $user=User::where('email','author@example.test')->firstOrFail();
        $this->assertSame('backup@example.test',$user->backup_email);
        $this->assertTrue($user->roles()->where('slug','author')->exists());
        Notification::assertSentTo($user,VerifyEmail::class);
    }
    public function test_switching_to_unassigned_role_is_denied(): void {
        $user=User::factory()->create(); $user->roles()->attach(Role::factory()->create(['slug'=>'author']));
        $this->actingAs($user)->post('/role/switch',['role'=>'eic'])->assertForbidden();
    }
}
