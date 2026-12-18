<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class IntendedRedirectTest extends TestCase {
    use RefreshDatabase;
    public function test_local_path_is_allowed_and_host_bypasses_are_rejected(): void {
        $user=User::factory()->create();
        foreach (['//attacker.example/path','/\\attacker.example/path','/%2fattacker.example','https://attacker.example/'] as $url) {
            $this->withSession(['url.intended'=>$url])->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect('/dashboard');
            $this->post('/logout');
        }
        $this->withSession(['url.intended'=>'/author?tab=recent'])->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect('/author?tab=recent');
    }
}
