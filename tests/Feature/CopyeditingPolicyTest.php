<?php
namespace Tests\Feature;
use App\Models\{File,Manuscript,ReviewAssignment,Role,User};
use App\Notifications\Published;
use App\Services\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Gate,Notification};
use Tests\TestCase;
class CopyeditingPolicyTest extends TestCase {
    use RefreshDatabase;
    private function makeUser(string $slug): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $u; }
    public function test_copyedit_ability_is_limited_to_assigned_language_editor(): void {
        $le=$this->makeUser('language_editor'); $other=$this->makeUser('language_editor'); $eic=$this->makeUser('eic');
        $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]);
        $this->actingAs($le)->withSession(['active_role'=>'language_editor']);
        $this->assertTrue(Gate::forUser($le)->allows('copyedit',$m)); $this->assertTrue(Gate::forUser($le)->allows('view',$m));
        $this->assertFalse(Gate::forUser($other)->allows('copyedit',$m)); $this->assertFalse(Gate::forUser($other)->allows('view',$m));
        $this->assertFalse(Gate::forUser($eic)->allows('copyedit',$m));
        $this->withSession(['active_role'=>'eic']);
        $this->assertTrue(Gate::forUser($eic)->allows('assignCopyeditor',$m)); $this->assertTrue(Gate::forUser($eic)->allows('validate',$m)); $this->assertTrue(Gate::forUser($eic)->allows('publish',$m));
        $this->assertFalse(Gate::forUser($le)->allows('publish',$m));
    }
    public function test_language_editor_file_rules(): void {
        $le=$this->makeUser('language_editor'); $other=$this->makeUser('language_editor'); $reviewer=$this->makeUser('reviewer');
        $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]);
        ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$reviewer->id]);
        $v=0; $f=function ($k) use ($m,&$v) { return File::factory()->create(['submission_id'=>$m->id,'kind'=>$k,'version'=>++$v]); };
        $this->withSession(['active_role'=>'language_editor']);
        foreach (['identified','response_matrix','revision','copyedited'] as $k) { $file=$f($k); $this->assertTrue(Gate::forUser($le)->allows('view',$file),$k); $this->assertFalse(Gate::forUser($other)->allows('view',$file),$k); }
        $this->assertFalse(Gate::forUser($le)->allows('view',$f('published_pdf')));
        $this->withSession(['active_role'=>'reviewer']);
        $this->assertFalse(Gate::forUser($reviewer)->allows('view',$f('identified'))); $this->assertFalse(Gate::forUser($reviewer)->allows('view',$f('copyedited')));
    }
    public function test_published_notice_is_neutral_and_reaches_authors_and_completed_reviewers_once(): void {
        Notification::fake();
        $author=$this->makeUser('author'); $done=$this->makeUser('reviewer'); $pending=$this->makeUser('reviewer');
        $m=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'published','title'=>'Secret Title']);
        ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$done->id,'completed_at'=>now()]);
        ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$pending->id,'completed_at'=>null]);
        app(Notifier::class)->published($m);
        Notification::assertSentToTimes($author,Published::class,1); Notification::assertSentToTimes($done,Published::class,1); Notification::assertNotSentTo($pending,Published::class);
        $n=new Published($m->id); $blob=json_encode($n->toArray($author)).$n->toMail($author)->render();
        foreach ([$author->name,$done->name,$pending->name,'Secret Title'] as $leak) $this->assertStringNotContainsString((string) $leak,(string) $blob);
    }
}
