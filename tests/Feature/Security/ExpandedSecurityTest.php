<?php
namespace Tests\Feature\Security;

use App\Models\{Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Storage};
use Tests\TestCase;

class ExpandedSecurityTest extends TestCase
{
    use RefreshDatabase;
    private ?string $diskRoot = null;
    private function privateDisk(): void { $this->diskRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ord-security-'.bin2hex(random_bytes(8)); Storage::set('local', Storage::build(['driver'=>'local','root'=>$this->diskRoot,'throw'=>true])); }
    protected function tearDown(): void { if ($this->diskRoot) (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->diskRoot); parent::tearDown(); }
    private function user(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
    private function pdf(string $name='paper.pdf'): UploadedFile { return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF"); }
    private function payload(): array { return ['title'=>'Title','abstract'=>'Abstract','keywords'=>['test'],'subject_area'=>'Science','article_type'=>'original_research','file_identified'=>$this->pdf(),'file_anonymized'=>$this->pdf()]; }

    public function test_reviewer_inertia_props_never_expose_author_data(): void {
        $author=$this->user('author'); $author->update(['name'=>'UniqueAuthorSecret','email'=>'unique-secret@example.test']);
        $reviewer=$this->user('reviewer'); $paper=Manuscript::factory()->create(['user_id'=>$author->id]);
        $paper->authors()->create(['name'=>'UniqueAuthorSecret','email'=>'unique-secret@example.test']);
        $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        $paper->files()->create(['uploaded_by'=>$author->id,'kind'=>'identified','version'=>1,'path'=>'secret/identified.pdf','original_name'=>'identified-secret.pdf','mime_type'=>'application/pdf']);
        foreach (['/reviewer','/reviewer/assignments/'.$assignment->id] as $url) {
            $response=$this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get($url);
            $response->assertOk()->assertDontSee('UniqueAuthorSecret')->assertDontSee('unique-secret@example.test')->assertDontSee('identified-secret.pdf')->assertDontSee('secret/identified.pdf');
            $props=$response->viewData('page')['props']; $this->assertIsArray($props);
            $serialized=json_encode($props); $this->assertStringNotContainsString('authors', $serialized); $this->assertStringNotContainsString('user_id', $serialized);
        }
    }
    public function test_private_files_are_not_available_under_public_storage_url(): void {
        $this->privateDisk(); Storage::disk('local')->put('submissions/manuscript/123/private.pdf','private-content');
        $this->assertContains($this->get('/storage/submissions/manuscript/123/private.pdf')->status(), [403,404]);
    }
    public function test_comment_visibility_on_author_and_eic_endpoints(): void {
        $author=$this->user('author'); $eic=$this->user('eic'); $paper=Manuscript::factory()->create(['user_id'=>$author->id]);
        foreach (['everyone','reviewers','confidential','staff'] as $v) $paper->comments()->create(['user_id'=>$eic->id,'visibility'=>$v,'body'=>'marker-'.$v]);
        $response=$this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id); $response->assertOk()->assertSee('marker-everyone');
        foreach (['reviewers','confidential','staff'] as $v) $response->assertDontSee('marker-'.$v);
        $response=$this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/eic/manuscripts/'.$paper->id); $response->assertOk();
        foreach (['everyone','reviewers','confidential','staff'] as $v) $response->assertSee('marker-'.$v);
    }
    public function test_oversized_submission_and_revision_uploads_are_rejected(): void {
        $author=$this->user('author'); $payload=$this->payload(); $payload['file_identified']=UploadedFile::fake()->create('big.pdf',10241,'application/pdf');
        $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts',$payload)->assertSessionHasErrors('file_identified');
        $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'minor_revisions']);
        $this->post('/author/manuscripts/'.$paper->id.'/revise',['revision'=>UploadedFile::fake()->create('big.pdf',10241,'application/pdf'),'response_matrix'=>$this->pdf()])->assertSessionHasErrors('revision');
    }
    public function test_traversal_filename_does_not_escape_private_storage(): void {
        $this->privateDisk(); Notification::fake(); $author=$this->user('author'); $payload=$this->payload(); $payload['file_identified']=$this->pdf('../../escape.pdf');
        $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts',$payload)->assertRedirect();
        $paper=Manuscript::firstOrFail(); $file=$paper->files()->where('kind','identified')->firstOrFail();
        $this->assertStringStartsWith('submissions/manuscript/'.$paper->id.'/', $file->path); $this->assertStringNotContainsString('..', $file->path); Storage::disk('local')->assertExists($file->path);
    }
    public function test_external_intended_login_redirect_is_rejected(): void {
        $user=$this->user('author');
        $response=$this->withSession(['url.intended'=>'https://attacker.example/phish'])->post('/login',['email'=>$user->email,'password'=>'password']);
        $this->assertStringNotContainsString('attacker.example', $response->headers->get('Location',''));
    }
    public function test_decision_replay_does_not_create_another_decision(): void {
        Notification::fake(); $eic=$this->user('eic'); $paper=Manuscript::factory()->create(['status'=>'under_review']);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'accept'])->assertRedirect();
        $response=$this->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'accept']);
        $this->assertContains($response->status(), [403,409,422]); $this->assertSame(1,$paper->decisions()->count());
    }
    public function test_illegal_desk_decision_returns_a_client_error(): void {
        $eic=$this->user('eic'); $paper=Manuscript::factory()->create(['status'=>'accepted']);
        $response=$this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/desk-decision',['decision'=>'send_to_review']);
        $this->assertContains($response->status(), [403,409,422]); $this->assertSame('accepted',$paper->fresh()->status->value);
    }
}



