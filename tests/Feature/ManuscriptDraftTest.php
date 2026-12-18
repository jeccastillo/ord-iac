<?php
namespace Tests\Feature;
use App\Models\{Manuscript,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Storage};
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class ManuscriptDraftTest extends TestCase {
    use RefreshDatabase;
    private function userRole(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
    private function pdf(): UploadedFile { return UploadedFile::fake()->createWithContent('paper.pdf',"%PDF-1.4\n%%EOF"); }
    public function test_save_validate_and_update_draft_with_private_files(): void {
        Storage::fake('local'); $author=$this->userRole('author'); $other=$this->userRole('author');
        $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts/drafts',['title'=>'First'])->assertRedirect()->assertSessionHas('success','Draft saved.');
        $this->get('/author/manuscripts/create')->assertInertia(fn (Assert $p)=>$p->where('flash.success','Draft saved.'));
        $draft=Manuscript::firstOrFail(); $this->assertSame('draft',$draft->status->value); $this->assertSame($author->id,$draft->user_id);
        $this->post('/author/manuscripts/drafts',['article_type'=>'poetry'])->assertSessionHasErrors('article_type');
        $this->post('/author/manuscripts/'.$draft->id.'/draft',['article_type'=>'original_research','file_identified'=>$this->pdf(),'file_anonymized'=>$this->pdf()])->assertRedirect('/author/manuscripts/create?draft='.$draft->id);
        $this->assertSame('original_research',$draft->fresh()->article_type->value);
        foreach (['identified','anonymized'] as $kind) { $file=$draft->files()->where('kind',$kind)->firstOrFail(); Storage::disk('local')->assertExists($file->path); }
        $this->actingAs($other)->withSession(['active_role'=>'author'])->post('/author/manuscripts/'.$draft->id.'/draft',['title'=>'stolen'])->assertForbidden();
        $this->get('/author/manuscripts/create?draft='.$draft->id)->assertForbidden();
        $draft->update(['status'=>'submitted']); $this->actingAs($author)->withSession(['active_role'=>'author'])->post('/author/manuscripts/'.$draft->id.'/draft',['title'=>'changed'])->assertForbidden();
    }
    public function test_create_props_resume_and_submit_same_draft(): void {
        Storage::fake('local'); Notification::fake(); $author=$this->userRole('author');
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/create')->assertInertia(fn (Assert $p)=>$p->component('Author/Submit')->has('articleTypes',4)->where('draft',null));
        $this->post('/author/manuscripts/drafts',['title'=>'Draft','article_type'=>'original_research','file_identified'=>$this->pdf(),'file_anonymized'=>$this->pdf()])->assertRedirect();
        $draft=Manuscript::firstOrFail();
        $this->get('/author/manuscripts/create?draft='.$draft->id)->assertInertia(fn (Assert $p)=>$p->where('draft.id',$draft->id)->has('draft.files',2)->has('draft.coauthors')->has('articleTypes',4));
        $this->get('/author')->assertInertia(fn (Assert $p)=>$p->where('manuscripts.0.resume_url','/author/manuscripts/create?draft='.$draft->id));
        $payload=['draft_id'=>$draft->id,'title'=>'Final','abstract'=>'Abstract','keywords'=>['research'],'subject_area'=>'Research'];
        $this->post('/author/manuscripts',$payload)->assertSessionHasErrors('article_type');
        $this->post('/author/manuscripts',$payload+['article_type'=>'original_research'])->assertRedirect();
        $this->assertSame(1,Manuscript::count()); $this->assertSame('submitted',$draft->fresh()->status->value);
        $this->get('/author')->assertInertia(fn (Assert $p)=>$p->where('manuscripts.0.resume_url',null));
    }
    public function test_draft_id_is_authorized_and_eic_queue_hides_drafts(): void {
        $owner=$this->userRole('author'); $other=$this->userRole('author'); $eic=$this->userRole('eic'); $draft=Manuscript::factory()->create(['user_id'=>$owner->id,'status'=>'draft']);
        $this->actingAs($other)->withSession(['active_role'=>'author'])->post('/author/manuscripts',['draft_id'=>$draft->id,'title'=>'Final','abstract'=>'Abstract','keywords'=>['test'],'subject_area'=>'Research','article_type'=>'original_research','file_identified'=>$this->pdf(),'file_anonymized'=>$this->pdf()])->assertForbidden();
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/eic')->assertInertia(fn (Assert $p)=>$p->has('items',0));
    }
}

