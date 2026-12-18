<?php
namespace Tests\Feature\Security;

use App\Models\{ActivityLog,Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Password,Route,Storage};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouteAuditTest extends TestCase
{
    use RefreshDatabase;
    private ?string $diskRoot=null;
    protected function tearDown(): void { if ($this->diskRoot) (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->diskRoot); parent::tearDown(); }
    private function user(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
    private function pdf(): UploadedFile { return UploadedFile::fake()->createWithContent('paper.pdf', "%PDF-1.4\n%%EOF"); }
    public static function routes(): array { return array_combine($x=['login','register','logout','email/verification-notification','role/switch','reviewer/assignments/{assignment}','author/manuscripts','author/manuscripts/drafts','author/manuscripts/{manuscript}/draft','author/manuscripts/{manuscript}/revise','eic/manuscripts/{manuscript}/desk-decision','eic/manuscripts/{manuscript}/assign-reviewer','eic/manuscripts/{manuscript}/decide','eic/manuscripts/{manuscript}/comments','eic/copyediting/{manuscript}/assign','eic/copyediting/{manuscript}/checklist','eic/copyediting/{manuscript}/publish','eic/volumes','eic/issues','copyeditor/manuscripts/{manuscript}/upload','copyeditor/manuscripts/{manuscript}/language-done','forgot-password','reset-password'], array_map(fn ($v)=>[$v],$x)); }
    public function test_mutating_route_inventory_is_complete(): void {
        $actual=collect(Route::getRoutes())->filter(fn ($r)=>count(array_intersect($r->methods(),['POST','PUT','PATCH','DELETE'])) && in_array('web',$r->gatherMiddleware(),true) && !str_starts_with($r->uri(),'storage/'))->map(fn ($r)=>$r->uri())->unique()->sort()->values()->all();
        $expected=array_unique(array_merge(array_keys(self::routes()),['admin/pages','admin/pages/{page}','admin/news','admin/news/{news}','admin/activities','admin/activities/{page}','admin/volumes','admin/issues','admin/issues/{issue}'])); sort($expected); $expected=array_values($expected); /* CMS routes (POST/PUT/DELETE) are audited in CmsAdminTest */ $this->assertSame($expected,$actual);
    }
    #[DataProvider('routes')]
    public function test_each_successful_state_change_writes_an_activity_log(string $route): void {
        Notification::fake();
        $this->diskRoot=sys_get_temp_dir().DIRECTORY_SEPARATOR.'ord-audit-'.bin2hex(random_bytes(8)); Storage::set('local', Storage::build(['driver'=>'local','root'=>$this->diskRoot,'throw'=>true]));
        $author=$this->user('author'); $eic=$this->user('eic'); $reviewer=$this->user('reviewer'); $le=$this->user('language_editor');
        $paper=Manuscript::factory()->create(['user_id'=>$author->id,'language_editor_id'=>$le->id,'status'=>match($route) {'author/manuscripts/{manuscript}/draft'=>'draft','author/manuscripts/{manuscript}/revise'=>'minor_revisions','eic/manuscripts/{manuscript}/desk-decision'=>'submitted','eic/manuscripts/{manuscript}/assign-reviewer'=>'awaiting_reviewers','eic/copyediting/{manuscript}/assign'=>'accepted','eic/copyediting/{manuscript}/checklist','copyeditor/manuscripts/{manuscript}/upload','copyeditor/manuscripts/{manuscript}/language-done'=>'copyediting','eic/copyediting/{manuscript}/publish'=>'ready_for_publication',default=>'under_review'}]);
        $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        $payload=[]; $actor=null; $role=null;
        switch ($route) {
            case 'login': $payload=['email'=>$author->email,'password'=>'password']; break;
            case 'register': $payload=['name'=>'New user','email'=>'new@example.test','password'=>'password123','password_confirmation'=>'password123']; break;
            case 'logout': case 'email/verification-notification': case 'role/switch': $actor=$author; $role='author'; $payload=['role'=>'author']; break;
            case 'reviewer/assignments/{assignment}': $actor=$reviewer; $role='reviewer'; $payload=['scores'=>['originality'=>4,'methodology'=>4,'clarity'=>4,'literature'=>4],'comments_to_authors'=>'Feedback','recommendation'=>'accept']; break;
            case 'author/manuscripts': $actor=$author; $role='author'; $payload=['title'=>'Title','abstract'=>'Abstract','keywords'=>['test'],'subject_area'=>'Science','article_type'=>'original_research','file_identified'=>$this->pdf(),'file_anonymized'=>$this->pdf()]; break;
            case 'author/manuscripts/drafts': case 'author/manuscripts/{manuscript}/draft': $actor=$author; $role='author'; $payload=['title'=>'Saved draft']; break;
            case 'author/manuscripts/{manuscript}/revise': $actor=$author; $role='author'; $payload=['revision'=>$this->pdf(),'response_matrix'=>$this->pdf()]; break;
            case 'eic/manuscripts/{manuscript}/desk-decision': $actor=$eic; $role='eic'; $payload=['decision'=>'send_to_review']; break;
            case 'eic/manuscripts/{manuscript}/assign-reviewer': $actor=$eic; $role='eic'; $new=$this->user('reviewer'); $payload=['reviewer_id'=>$new->id]; break;
            case 'eic/manuscripts/{manuscript}/decide': $actor=$eic; $role='eic'; $payload=['decision'=>'accept']; break;
            case 'eic/manuscripts/{manuscript}/comments': $actor=$eic; $role='eic'; $payload=['body'=>'Note','visibility'=>'everyone']; break;
            case 'eic/copyediting/{manuscript}/assign': $actor=$eic; $role='eic'; $payload=['language_editor_id'=>$le->id]; break;
            case 'eic/copyediting/{manuscript}/checklist': $actor=$eic; $role='eic'; $payload=['item'=>'technical_formatting','done'=>true]; break;
            case 'eic/copyediting/{manuscript}/publish': $actor=$eic; $role='eic'; $payload=['issue_id'=>\App\Models\Issue::factory()->create()->id,'pages'=>'1-2','published_at'=>'2020-01-01','final_pdf'=>$this->pdf()]; break;
            case 'eic/volumes': $actor=$eic; $role='eic'; $payload=['number'=>5,'year'=>2025]; break;
            case 'eic/issues': $actor=$eic; $role='eic'; $payload=['volume_id'=>\App\Models\Volume::factory()->create()->id,'number'=>3,'year'=>2025]; break;
            case 'copyeditor/manuscripts/{manuscript}/upload': $actor=$le; $role='language_editor'; $payload=['file'=>$this->pdf()]; break;
            case 'copyeditor/manuscripts/{manuscript}/language-done': $actor=$le; $role='language_editor'; break;
            case 'forgot-password': $payload=['email'=>$author->email]; break;
            case 'reset-password': $payload=['email'=>$author->email,'token'=>Password::createToken($author),'password'=>'newpassword123','password_confirmation'=>'newpassword123']; break;
        }
        if ($actor) $this->actingAs($actor)->withSession(['active_role'=>$role]);
        $uri=str_replace(['{manuscript}','{assignment}'],[$paper->id,$assignment->id],$route);
        $before=ActivityLog::count(); $response=$this->post('/'.$uri,$payload); $response->assertRedirect(); $response->assertSessionHasNoErrors();
        $this->assertGreaterThan($before,ActivityLog::count(),"No activity log for POST $route");
        if (in_array($route,['author/manuscripts/drafts','author/manuscripts/{manuscript}/draft'],true)) $this->assertDatabaseHas('activity_logs',['user_id'=>$author->id,'action'=>'draft_saved','submission_type'=>'manuscript','submission_id'=>$route === 'author/manuscripts/{manuscript}/draft' ? $paper->id : Manuscript::where('user_id',$author->id)->where('title','Saved draft')->firstOrFail()->id]);
    }
    public function test_another_author_cannot_update_a_draft(): void {
        $owner=$this->user('author'); $other=$this->user('author'); $paper=Manuscript::factory()->create(['user_id'=>$owner->id,'status'=>'draft','title'=>'Original']);
        $this->actingAs($other)->withSession(['active_role'=>'author'])->post('/author/manuscripts/'.$paper->id.'/draft',['title'=>'Tampered'])->assertForbidden();
        $this->assertSame('Original',$paper->fresh()->title);
    }
    public function test_submitted_manuscript_cannot_be_updated_via_draft_route(): void {
        $owner=$this->user('author'); $paper=Manuscript::factory()->create(['user_id'=>$owner->id,'status'=>'submitted','title'=>'Original']);
        $this->actingAs($owner)->withSession(['active_role'=>'author'])->post('/author/manuscripts/'.$paper->id.'/draft',['title'=>'Tampered'])->assertForbidden();
        $this->assertSame('Original',$paper->fresh()->title); $this->assertSame('submitted',$paper->fresh()->status->value);
    }
    public function test_csrf_rejects_missing_and_invalid_token_and_accepts_valid_token(): void {
        $this->app['env']='production';
        try {
            $this->withSession(['_token'=>'known-token'])->post('/login',['email'=>'a@example.test','password'=>'wrong'])->assertStatus(419);
            $this->withSession(['_token'=>'known-token'])->post('/login',['email'=>'a@example.test','password'=>'wrong','_token'=>'wrong'])->assertStatus(419);
            $this->withSession(['_token'=>'known-token'])->post('/login',['email'=>'a@example.test','password'=>'wrong','_token'=>'known-token'])->assertRedirect();
        } finally { $this->app['env']='testing'; }
    }
}
