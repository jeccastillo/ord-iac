<?php
namespace Tests\Feature\Security;
use App\Models\{Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
class CommentResponseMatrixTest extends TestCase {
 use RefreshDatabase;
 private function user(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
 public static function matrix(): array { return [ ['author','author',[true,false,false,false]], ['eic','eic',[true,true,true,true]], ['reviewer','reviewer',[true,true,false,false]] ]; }
 #[DataProvider('matrix')]
 public function test_comment_visibility_for_every_value_in_each_role_endpoint(string $role,string $endpoint,array $visible): void {
  $author=$this->user('author'); $author->update(['name'=>'SecretAuthorName','email'=>'secret-author@example.test']); $eic=$this->user('eic'); $reviewer=$this->user('reviewer');
  $paper=Manuscript::factory()->create(['user_id'=>$author->id]); $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
  foreach (['everyone','reviewers','confidential','staff'] as $v) $paper->comments()->create(['user_id'=>$v === 'everyone' ? $author->id : $eic->id,'visibility'=>$v,'body'=>'visibilitymarker_'.$v]);
  $actor=match($role) {'author'=>$author,'eic'=>$eic,'reviewer'=>$reviewer};
  $paths=match($endpoint) {'author'=>['/author/manuscripts/'.$paper->id], 'eic'=>['/eic/manuscripts/'.$paper->id], 'reviewer'=>['/reviewer/assignments/'.$assignment->id]};
  foreach ($paths as $path) { $response=$this->actingAs($actor)->withSession(['active_role'=>$role])->get($path); $response->assertOk(); foreach (['everyone','reviewers','confidential','staff'] as $i=>$v) { if ($visible[$i]) $response->assertSee('visibilitymarker_'.$v); else $response->assertDontSee('visibilitymarker_'.$v); } }
  if ($role === 'reviewer') {
   $response->assertDontSee('SecretAuthorName')->assertDontSee('secret-author@example.test');
   $props=$response->viewData('page')['props'];
   $this->assertSame(['visibilitymarker_everyone','visibilitymarker_reviewers'],array_column($props['comments'],'body'));
   foreach ($props['comments'] as $comment) { $this->assertSame(['name'=>'Editorial team'],$comment['user']); $this->assertArrayNotHasKey('user_id',$comment); }
   $this->assertArrayNotHasKey('authors',$props['manuscript']); $this->assertArrayNotHasKey('user_id',$props['manuscript']);
  }
 }
 public function test_other_reviewers_cannot_view_assignment_or_its_comment_markers(): void {
  $reviewer=$this->user('reviewer'); $other=$this->user('reviewer'); $paper=Manuscript::factory()->create(); $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
  foreach (['everyone','reviewers','confidential','staff'] as $v) $paper->comments()->create(['user_id'=>$reviewer->id,'visibility'=>$v,'body'=>'visibilitymarker_'.$v]);
  $this->actingAs($other)->withSession(['active_role'=>'reviewer'])->get('/reviewer/assignments/'.$assignment->id)->assertForbidden()->assertDontSee('visibilitymarker_');
 }
}
