<?php
namespace Tests\Feature;
use App\Models\{File,Issue,Manuscript,Role,User,Volume,ReviewAssignment};
use App\Notifications\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Storage};
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class CopyeditingFlowTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['inertia.testing.ensure_pages_exist'=>false]); } // pages land in plan 03-04
    private const DOCX='application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    private function makeUser(string $slug): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $u; }
    private function as(User $u,string $role): static { $this->actingAs($u)->withSession(['active_role'=>$role]); return $this; }
    public function test_only_eic_assigns_language_editor_on_accepted_manuscript(): void {
        $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $author=$this->makeUser('author'); $reviewer=$this->makeUser('reviewer');
        $m=Manuscript::factory()->create(['status'=>'accepted']);
        $this->as($author,'author')->post("/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$le->id])->assertForbidden();
        $this->as($eic,'eic')->post("/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$reviewer->id])->assertSessionHasErrors('language_editor_id');
        $this->post("/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$le->id])->assertRedirect();
        $m->refresh(); $this->assertSame('copyediting',$m->status->value); $this->assertSame($le->id,$m->language_editor_id);
        $this->assertDatabaseHas('status_history',['submission_id'=>$m->id,'to_status'=>'copyediting']); $this->assertDatabaseHas('activity_logs',['submission_id'=>$m->id,'action'=>'copyeditor_assigned']);
        $other=Manuscript::factory()->create(['status'=>'under_review']);
        $this->post("/eic/copyediting/{$other->id}/assign",['language_editor_id'=>$le->id])->assertSessionHasErrors('language_editor_id');
    }
    public function test_language_editor_only_reaches_assigned_manuscripts(): void {
        $le=$this->makeUser('language_editor'); $other=$this->makeUser('language_editor');
        $mine=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]); $theirs=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$other->id]);
        $this->as($le,'language_editor')->get('/copyeditor')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Copyeditor/Queue')->has('items',1)->where('items.0.id',$mine->id)->has('metrics'));
        $this->get("/copyeditor/manuscripts/{$mine->id}")->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Copyeditor/Manuscript')->has('files')->has('checklist',3));
        $this->get("/copyeditor/manuscripts/{$theirs->id}")->assertForbidden();
        $this->post("/copyeditor/manuscripts/{$theirs->id}/language-done")->assertForbidden();
        $this->post("/copyeditor/manuscripts/{$theirs->id}/upload",['file'=>UploadedFile::fake()->create('a.pdf',10,'application/pdf')])->assertForbidden();
        $f=File::factory()->create(['submission_id'=>$theirs->id,'kind'=>'identified']); $this->get("/files/{$f->id}")->assertForbidden();
    }
    public function test_copyedited_upload_is_versioned_and_validated(): void {
        Storage::fake('local'); $le=$this->makeUser('language_editor');
        $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]);
        $this->as($le,'language_editor');
        $this->post("/copyeditor/manuscripts/{$m->id}/upload",['file'=>UploadedFile::fake()->create('v1.docx',10,self::DOCX)])->assertRedirect();
        $this->post("/copyeditor/manuscripts/{$m->id}/upload",['file'=>UploadedFile::fake()->create('v2.pdf',10,'application/pdf')])->assertRedirect();
        $this->assertSame([1,2],$m->files()->where('kind','copyedited')->orderBy('version')->pluck('version')->all());
        $this->post("/copyeditor/manuscripts/{$m->id}/upload",['file'=>UploadedFile::fake()->create('x.pdf',10,'text/plain')])->assertSessionHasErrors('file');
        $this->post("/copyeditor/manuscripts/{$m->id}/upload",['file'=>UploadedFile::fake()->create('big.pdf',20000,'application/pdf')])->assertSessionHasErrors('file');
        $this->assertSame(2,$m->files()->where('kind','copyedited')->count());
    }
    public function test_checklist_ownership_and_automatic_ready_for_publication(): void {
        $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $other=$this->makeUser('language_editor');
        $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]);
        $this->as($eic,'eic')->post("/eic/copyediting/{$m->id}/checklist",['item'=>'language_editing','done'=>true])->assertSessionHasErrors('item');
        $this->post("/eic/copyediting/{$m->id}/checklist",['item'=>'technical_formatting','done'=>true])->assertRedirect();
        $this->post("/eic/copyediting/{$m->id}/checklist",['item'=>'layout_compliance','done'=>true])->assertRedirect();
        $this->assertSame('copyediting',$m->fresh()->status->value);
        $this->as($other,'language_editor')->post("/copyeditor/manuscripts/{$m->id}/language-done")->assertForbidden();
        $this->as($le,'language_editor')->post("/copyeditor/manuscripts/{$m->id}/language-done")->assertRedirect();
        $m->refresh(); $this->assertSame('ready_for_publication',$m->status->value);
        $this->assertSame($le->id,$m->publication_checklist['language_editing']['done_by']); $this->assertNotEmpty($m->publication_checklist['technical_formatting']['done_at']);
        $this->as($eic,'eic')->get("/eic/copyediting/{$m->id}")->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Eic/Publish')->where('manuscript.checklist.0.done',true)->has('issues')->where('canPublish',true));
    }
    private function ready(): array {
        $eic=$this->makeUser('eic'); $issue=Issue::factory()->create();
        $m=Manuscript::factory()->create(['status'=>'ready_for_publication']); return [$eic,$m,$issue];
    }
    public function test_publish_preconditions_irreversibility_and_neutral_notices(): void {
        Storage::fake('local'); Notification::fake(); [$eic,$m,$issue]=$this->ready();
        $reviewer=$this->makeUser('reviewer'); ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$reviewer->id,'completed_at'=>now()]);
        $pdf=fn ()=>UploadedFile::fake()->create('final.pdf',10,'application/pdf'); $base=['issue_id'=>$issue->id,'pages'=>'1-9','published_at'=>now()->subDay()->format('Y-m-d'),'final_pdf'=>$pdf()];
        $url="/eic/copyediting/{$m->id}/publish"; $this->as($eic,'eic');
        foreach (['issue_id','pages','published_at','final_pdf'] as $k) { $p=$base; unset($p[$k]); $this->post($url,$p)->assertSessionHasErrors($k); }
        $this->post($url,['final_pdf'=>UploadedFile::fake()->create('f.pdf',10,'text/plain')]+$base)->assertSessionHasErrors('final_pdf');
        $this->post($url,['issue_id'=>9999]+$base)->assertSessionHasErrors('issue_id');
        $this->assertSame('ready_for_publication',$m->fresh()->status->value);
        $notReady=Manuscript::factory()->create(['status'=>'copyediting']); $this->post("/eic/copyediting/{$notReady->id}/publish",$base)->assertStatus(422);
        $this->post($url,$base)->assertRedirect();
        $m->refresh(); $this->assertSame('published',$m->status->value); $this->assertSame($issue->id,$m->issue_id); $this->assertSame('1-9',$m->pages); $this->assertNotNull($m->published_at);
        $this->assertTrue($m->files()->where('kind','published_pdf')->where('mime_type','application/pdf')->exists());
        Notification::assertSentTo($reviewer,Published::class); Notification::assertSentTo($m->user,Published::class);
        Notification::assertNotSentTo($m->user,\App\Notifications\StatusChanged::class); // no duplicate notice on publish
        $this->post($url,$base)->assertStatus(422); $this->post("/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$this->makeUser('language_editor')->id])->assertSessionHasErrors('language_editor_id');
        $this->assertSame('published',$m->fresh()->status->value);
    }
    public function test_future_publish_date_stays_hidden_and_non_eic_cannot_publish(): void {
        Storage::fake('local'); Notification::fake(); [$eic,$m,$issue]=$this->ready();
        $body=['issue_id'=>$issue->id,'pages'=>'3-4','published_at'=>now()->addDays(5)->format('Y-m-d'),'final_pdf'=>UploadedFile::fake()->create('final.pdf',10,'application/pdf')];
        $this->as($this->makeUser('author'),'author')->post("/eic/copyediting/{$m->id}/publish",$body)->assertForbidden();
        $this->as($eic,'eic')->post("/eic/copyediting/{$m->id}/publish",$body)->assertRedirect();
        $this->get('/logout'); $this->app['auth']->forgetGuards(); $this->flushSession();
        $this->get("/articles/{$m->id}")->assertNotFound();
    }
    public function test_eic_creates_volume_and_issue_with_unique_numbers(): void {
        $eic=$this->makeUser('eic'); $this->as($eic,'eic');
        $this->post('/eic/volumes',['number'=>7,'year'=>2027])->assertRedirect(); $this->post('/eic/volumes',['number'=>7,'year'=>2027])->assertSessionHasErrors('number');
        $v=Volume::where('number',7)->firstOrFail();
        $this->post('/eic/issues',['volume_id'=>$v->id,'number'=>1,'year'=>2027])->assertRedirect(); $this->post('/eic/issues',['volume_id'=>$v->id,'number'=>1,'year'=>2027])->assertSessionHasErrors('number');
        $this->as($this->makeUser('author'),'author')->post('/eic/volumes',['number'=>8,'year'=>2028])->assertForbidden();
    }
    public function test_eic_queue_lists_accepted_and_copyediting(): void {
        $eic=$this->makeUser('eic'); $this->makeUser('language_editor'); Manuscript::factory()->create(['status'=>'accepted']); Manuscript::factory()->create(['status'=>'submitted']);
        $this->as($eic,'eic')->get('/eic/copyediting')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Eic/CopyeditingQueue')->has('items',1)->has('editors',1));
    }
}
