<?php
namespace Tests\Feature;
use App\Models\{File,Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Storage};
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class ArticleEndpointsTest extends TestCase {
    use RefreshDatabase;
    private function userWithRole(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
    private function pdf(string $name): UploadedFile { return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF"); }
    private function payload(): array { return ['title'=>'Test title','abstract'=>'Abstract','keywords'=>['test'],'subject_area'=>'Science','article_type'=>'original_research','coauthors'=>[['name'=>'Coauthor','affiliation'=>'University','email'=>'coauthor@example.test']], 'file_identified'=>$this->pdf('identified.pdf'),'file_anonymized'=>$this->pdf('anonymous.pdf')]; }
    public function test_author_submission_show_revision_and_access(): void {
        Storage::fake('local'); Notification::fake();
        $author=$this->userWithRole('author'); $other=$this->userWithRole('author'); $reviewer=$this->userWithRole('reviewer');
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Author/Dashboard'));
        $this->get('/author/manuscripts/create')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Author/Submit'));
        $this->post('/author/manuscripts',$this->payload())->assertRedirect();
        $paper=Manuscript::firstOrFail(); $this->assertSame('submitted',$paper->status->value); $this->assertSame(2,$paper->files()->count());
        $this->get('/author/manuscripts/'.$paper->id)->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Author/Manuscript')->where('manuscript.id',$paper->id));
        $this->actingAs($other)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id)->assertForbidden();
        $this->post('/author/manuscripts/'.$paper->id.'/revise',[])->assertForbidden();
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/author')->assertForbidden();
        $this->get('/author/manuscripts/create')->assertForbidden(); $this->post('/author/manuscripts',$this->payload())->assertForbidden();
        $paper->update(['status'=>'minor_revisions']);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts/'.$paper->id.'/revise',['revision'=>$this->pdf('revision.pdf'),'response_matrix'=>$this->pdf('response.pdf')])->assertRedirect();
        $this->assertSame('revision_submitted',$paper->fresh()->status->value);
    }
    public function test_reviewer_endpoints_hide_authors_and_reject_idor(): void {
        Notification::fake(); $reviewer=$this->userWithRole('reviewer'); $other=$this->userWithRole('reviewer'); $author=$this->userWithRole('author');
        $paper=Manuscript::factory()->create(['user_id'=>$author->id,'title'=>'Blind title']); $paper->authors()->create(['name'=>'SECRET AUTHOR','email'=>'secret@example.test']);
        $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        $anonymous=File::factory()->create(['submission_id'=>$paper->id,'kind'=>'anonymized']); File::factory()->create(['submission_id'=>$paper->id,'kind'=>'identified']);
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Reviewer/Dashboard'));
        $this->get('/reviewer/assignments/'.$assignment->id)->assertOk()->assertDontSee('SECRET AUTHOR')->assertDontSee('secret@example.test')->assertInertia(fn (Assert $p)=>$p->component('Reviewer/Review')->where('manuscript.anonymized_file_url',route('files.show',$anonymous))->missing('manuscript.authors')->missing('manuscript.files'));
        $payload=['scores'=>['originality'=>4,'methodology'=>4,'clarity'=>4,'literature'=>4],'comments_to_authors'=>'Useful','comments_confidential'=>'Private','recommendation'=>'accept'];
        $this->actingAs($other)->withSession(['active_role'=>'reviewer'])->get('/reviewer/assignments/'.$assignment->id)->assertForbidden();
        $this->post('/reviewer/assignments/'.$assignment->id,$payload)->assertForbidden();
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/reviewer')->assertForbidden();
        $this->get('/reviewer/assignments/'.$assignment->id)->assertForbidden(); $this->post('/reviewer/assignments/'.$assignment->id,$payload)->assertForbidden();
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->post('/reviewer/assignments/'.$assignment->id,$payload)->assertRedirect();
        $this->assertNotNull($assignment->fresh()->completed_at); $this->assertSame('accept',$assignment->review->recommendation);
        $this->post('/reviewer/assignments/'.$assignment->id,$payload)->assertForbidden();
    }
    public function test_uploads_reject_mime_and_extension_mismatch(): void {
        $author=$this->userWithRole('author'); $payload=$this->payload(); $path=tempnam(sys_get_temp_dir(), 'ord'); file_put_contents($path,'not a PDF'); $payload['file_identified']=new UploadedFile($path,'fake.pdf','application/pdf',null,true);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts',$payload)->assertSessionHasErrors('file_identified');
        $this->assertDatabaseCount('manuscripts',0);
    }
}


