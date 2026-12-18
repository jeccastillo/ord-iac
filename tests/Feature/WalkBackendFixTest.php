<?php
namespace Tests\Feature;
use App\Models\{Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
class WalkBackendFixTest extends TestCase {
    use RefreshDatabase;
    public function test_f01_only_failed_login_attempts_are_throttled_with_inline_message(): void {
        $user=User::factory()->create();
        for ($i=0;$i<5;$i++) $this->post('/login',['email'=>$user->email,'password'=>'bad'])->assertRedirect();
        $this->post('/login',['email'=>$user->email,'password'=>'bad'])->assertRedirect()->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many',session('errors')->first('email'));
        RateLimiter::clear(mb_strtolower($user->email).'|127.0.0.1');
        for ($i=0;$i<6;$i++) { $this->post('/login',['email'=>$user->email,'password'=>'password'])->assertRedirect(); $this->post('/logout'); }
    }
    public function test_f06_seeded_subject_areas_are_available_to_submit(): void {
        $this->seed(); $author=User::where('email','author@example.test')->firstOrFail();
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/create')->assertInertia(fn ($page)=>$page->where('subjectAreas',fn ($areas)=>count($areas)>0));
    }
}

