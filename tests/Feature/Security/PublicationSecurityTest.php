<?php
namespace Tests\Feature\Security;
use App\Models\{ActivityLog,Comment,File,Issue,Manuscript,ManuscriptAuthor,ReviewAssignment,Role,User};
use App\Notifications\Published;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Route,Storage};
use Tests\TestCase;

// Adversarial tests for copyediting and publication (plan 03-03), through real HTTP routes.
class PublicationSecurityTest extends TestCase {
    use RefreshDatabase;
    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    protected function setUp(): void { parent::setUp(); config(['inertia.testing.ensure_pages_exist'=>false]); } // React pages land in 03-04
    private function makeUser(string $slug, array $attrs = []): User { $u=User::factory()->create($attrs); $u->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $u; }
    private function act(User $u, string $role): static { $this->actingAs($u)->withSession(['active_role'=>$role]); return $this; }
    private function file(string $name, string $content, string $mime = 'application/pdf'): UploadedFile { $p=tempnam(sys_get_temp_dir(),'pub'); file_put_contents($p,$content); return new UploadedFile($p,$name,$mime,null,true); }
    private function body(Issue $issue, array $over = []): array { return $over+['issue_id'=>$issue->id,'pages'=>'1-9','published_at'=>now()->subDay()->format('Y-m-d'),'final_pdf'=>$this->file('final.pdf',self::PDF)]; }
    private function ready(?User $le = null): Manuscript { return Manuscript::factory()->create(['status'=>'ready_for_publication','language_editor_id'=>$le?->id]); }
    private function history(Manuscript $m): int { return DB::table('status_history')->where('submission_id',$m->id)->count(); }
    private function logs(): int { return DB::table('activity_logs')->count(); }
    private function lessThan500($response): void { $this->assertLessThan(500,$response->getStatusCode(),'server error: '.substr((string) $response->getContent(),0,300)); }

    // (1) assignment
    public function test_only_eic_assigns_and_only_accepted_manuscripts_to_language_editors(): void {
        $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $le2=$this->makeUser('language_editor');
        $m=Manuscript::factory()->create(['status'=>'accepted']); $url="/eic/copyediting/{$m->id}/assign";
        foreach (['author','reviewer','pi','evaluator','research_admin','language_editor'] as $role) {
            $this->act($this->makeUser($role),$role)->post($url,['language_editor_id'=>$le->id])->assertForbidden();
        }
        $this->act($eic,'eic');
        foreach ([$eic->id,$this->makeUser('reviewer')->id,$this->makeUser('author')->id,999999,'abc','1 OR 1=1',[$le->id],null] as $bad) {
            $r=$this->post($url,['language_editor_id'=>$bad]); $this->lessThan500($r); $r->assertSessionHasErrors('language_editor_id');
        }
        $this->assertSame('accepted',$m->fresh()->status->value); $this->assertNull($m->fresh()->language_editor_id);
        foreach (['draft','submitted','under_review','minor_revisions','revision_submitted','rejected','copyediting','ready_for_publication','published','withdrawn'] as $status) {
            $x=Manuscript::factory()->create(['status'=>$status]); $h=$this->history($x);
            $r=$this->post("/eic/copyediting/{$x->id}/assign",['language_editor_id'=>$le->id]); $this->lessThan500($r); $r->assertSessionHasErrors('language_editor_id');
            $this->assertSame($status,$x->fresh()->status->value); $this->assertNull($x->fresh()->language_editor_id); $this->assertSame($h,$this->history($x));
        }
        $this->post($url,['language_editor_id'=>$le->id])->assertRedirect();
        $this->assertSame(1,DB::table('status_history')->where('submission_id',$m->id)->where('to_status','copyediting')->count());
        $this->assertSame(1,ActivityLog::where('submission_id',$m->id)->where('action','copyeditor_assigned')->count());
        $h=$this->history($m); $logs=$this->logs();
        $r=$this->post($url,['language_editor_id'=>$le->id]); $this->lessThan500($r); $r->assertSessionHasErrors('language_editor_id');
        $r=$this->post($url,['language_editor_id'=>$le2->id]); $this->lessThan500($r); $r->assertSessionHasErrors('language_editor_id'); // replay with another editor must not reassign
        $this->assertSame($h,$this->history($m)); $this->assertSame($logs,$this->logs()); $this->assertSame($le->id,$m->fresh()->language_editor_id);
    }

    // (2) IDOR between language editors
    public function test_language_editor_cannot_reach_other_editors_or_unassigned_manuscripts(): void {
        Storage::fake('local'); $a=$this->makeUser('language_editor'); $b=$this->makeUser('language_editor');
        $mine=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$a->id]);
        $theirs=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$b->id]);
        $free=Manuscript::factory()->create(['status'=>'copyediting']); $acceptedFree=Manuscript::factory()->create(['status'=>'accepted']);
        $this->act($a,'language_editor');
        $queue=$this->get('/copyeditor')->assertOk()->viewData('page')['props'];
        $this->assertSame([$mine->id],collect($queue['items'])->pluck('id')->all());
        foreach ([$theirs,$free,$acceptedFree] as $m) {
            $this->get("/copyeditor/manuscripts/{$m->id}")->assertForbidden();
            $this->post("/copyeditor/manuscripts/{$m->id}/language-done")->assertForbidden();
            $this->post("/copyeditor/manuscripts/{$m->id}/upload",['file'=>$this->file('x.pdf',self::PDF)])->assertForbidden();
            $this->assertSame(0,$m->files()->count()); $this->assertNull($m->fresh()->publication_checklist);
            foreach (['identified','response_matrix','revision','copyedited','anonymized','published_pdf'] as $kind) {
                $f=File::factory()->create(['submission_id'=>$m->id,'kind'=>$kind]); $this->get("/files/{$f->id}")->assertForbidden();
            }
        }
        foreach (['anonymized','published_pdf'] as $kind) { $f=File::factory()->create(['submission_id'=>$mine->id,'kind'=>$kind]); $this->get("/files/{$f->id}")->assertForbidden(); } // editor sees only editor kinds
        foreach ([0,-1,999999] as $id) { $this->get("/copyeditor/manuscripts/{$id}")->assertNotFound(); $this->get("/files/{$id}")->assertNotFound(); }
        // the assigned editor cannot upload after the copyediting window closed
        $closed=Manuscript::factory()->create(['status'=>'ready_for_publication','language_editor_id'=>$a->id]);
        $this->post("/copyeditor/manuscripts/{$closed->id}/upload",['file'=>$this->file('x.pdf',self::PDF)])->assertStatus(422); $this->assertSame(0,$closed->files()->count());
    }

    // (3) role matrix and forged active_role on every new route
    public function test_every_new_route_is_denied_to_other_roles_and_forged_sessions(): void {
        Storage::fake('local'); $le=$this->makeUser('language_editor'); $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]); $issue=Issue::factory()->create();
        $eicRoutes=fn ()=>[['get',"/eic/copyediting"],['get',"/eic/copyediting/{$m->id}"],['post',"/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$le->id]],['post',"/eic/copyediting/{$m->id}/checklist",['item'=>'layout_compliance','done'=>true]],['post',"/eic/copyediting/{$m->id}/publish",$this->body($issue)],['post','/eic/volumes',['number'=>77,'year'=>2030]],['post','/eic/issues',['volume_id'=>$issue->volume_id,'number'=>9,'year'=>2030]]];
        $leRoutes=fn ()=>[['get','/copyeditor'],['get',"/copyeditor/manuscripts/{$m->id}"],['post',"/copyeditor/manuscripts/{$m->id}/upload",['file'=>$this->file('x.pdf',self::PDF)]],['post',"/copyeditor/manuscripts/{$m->id}/language-done"]];
        $cases=[];
        foreach (['author','reviewer','pi','evaluator','research_admin','language_editor'] as $role) $cases[]=[$eicRoutes,$this->makeUser($role),$role];
        foreach (['author','reviewer','pi','evaluator','research_admin','eic'] as $role) $cases[]=[$leRoutes,$this->makeUser($role),$role];
        // forged: the user holds none of the roles they claim
        foreach (['eic','language_editor','research_admin'] as $claim) { $cases[]=[$eicRoutes,$this->makeUser('author'),$claim]; $cases[]=[$leRoutes,$this->makeUser('author'),$claim]; }
        // holds the role but active role is something else
        $cases[]=[$eicRoutes,$this->makeUser('eic'),'author']; $cases[]=[$leRoutes,$this->makeUser('language_editor'),'author'];
        foreach ($cases as [$routes,$user,$role]) foreach ($routes() as $route) {
            $r=$this->act($user,$role)->{$route[0]}($route[1],$route[2] ?? []); $this->assertSame(403,$r->getStatusCode(),"{$route[0]} {$route[1]} as {$role}");
        }
        $this->assertNull($m->fresh()->publication_checklist); $this->assertSame('copyediting',$m->fresh()->status->value); $this->assertSame(0,$m->files()->count()); $this->assertSame(0,DB::table('volumes')->where('number',77)->count()); $this->assertSame(0,DB::table('issues')->where('number',9)->count());
        // unauthenticated
        auth()->logout(); $this->flushSession();
        foreach ([$eicRoutes(),$leRoutes()] as $routes) foreach ($routes as $route) $this->{$route[0]}($route[1],$route[2] ?? [])->assertRedirect('/login');
    }

    // (4) checklist ownership and state machine
    public function test_checklist_ownership_cannot_skip_states_and_ready_needs_all_three(): void {
        $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $other=$this->makeUser('language_editor');
        $m=Manuscript::factory()->create(['status'=>'copyediting','language_editor_id'=>$le->id]); $url="/eic/copyediting/{$m->id}/checklist";
        $this->act($eic,'eic');
        foreach (['language_editing','status','',null,['x'],'published'] as $item) { $r=$this->post($url,['item'=>$item,'done'=>true]); $this->lessThan500($r); $r->assertSessionHasErrors('item'); }
        $this->post($url,['item'=>'technical_formatting','done'=>'maybe'])->assertSessionHasErrors('done');
        $this->post($url,['item'=>'technical_formatting','done'=>true,'status'=>'published','published_at'=>'2020-01-01','language_editor_id'=>$other->id,'publication_checklist'=>['language_editing'=>['done_by'=>$eic->id,'done_at'=>'x']]])->assertRedirect();
        $m->refresh(); $this->assertSame('copyediting',$m->status->value); $this->assertSame($le->id,$m->language_editor_id); $this->assertNull($m->published_at);
        $this->assertSame(['technical_formatting'],array_keys($m->publication_checklist));
        $this->post($url,['item'=>'layout_compliance','done'=>true])->assertRedirect(); $this->assertSame('copyediting',$m->fresh()->status->value);
        // EIC cannot tick the language item, nor another editor, nor the EIC through the editor route
        $this->post("/copyeditor/manuscripts/{$m->id}/language-done")->assertForbidden();
        $this->act($other,'language_editor')->post("/copyeditor/manuscripts/{$m->id}/language-done")->assertForbidden();
        $this->act($le,'language_editor')->post($url,['item'=>'technical_formatting','done'=>false])->assertForbidden();
        $this->assertSame('copyediting',$m->fresh()->status->value);
        $this->post("/copyeditor/manuscripts/{$m->id}/language-done",['status'=>'published','done_by'=>999])->assertRedirect();
        $m->refresh(); $this->assertSame('ready_for_publication',$m->status->value); $this->assertSame($le->id,$m->publication_checklist['language_editing']['done_by']);
        // once ready/published the checklist is frozen and replays are 4xx
        $h=$this->history($m); $this->act($eic,'eic');
        $r=$this->post($url,['item'=>'layout_compliance','done'=>false]); $this->assertSame(422,$r->getStatusCode());
        $this->act($le,'language_editor'); $r=$this->post("/copyeditor/manuscripts/{$m->id}/language-done"); $this->assertSame(422,$r->getStatusCode());
        $this->assertSame($h,$this->history($m)); $this->assertSame('ready_for_publication',$m->fresh()->status->value); $this->assertCount(3,$m->fresh()->publication_checklist);
        foreach (['accepted','submitted','under_review','rejected','published'] as $status) {
            $x=Manuscript::factory()->create(['status'=>$status,'language_editor_id'=>$le->id]);
            $this->act($eic,'eic'); $r=$this->post("/eic/copyediting/{$x->id}/checklist",['item'=>'layout_compliance','done'=>true]); $this->assertSame(422,$r->getStatusCode());
            $this->act($le,'language_editor'); $r=$this->post("/copyeditor/manuscripts/{$x->id}/language-done"); $this->assertSame(422,$r->getStatusCode());
            $this->assertSame($status,$x->fresh()->status->value); $this->assertNull($x->fresh()->publication_checklist);
        }
    }

    // (5) publish preconditions, content check, irreversibility, embargo
    public function test_publish_rejects_bad_input_and_stores_nothing(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $issue=Issue::factory()->create(); $m=$this->ready(); $url="/eic/copyediting/{$m->id}/publish"; $this->act($eic,'eic');
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $bad=[
            'png renamed pdf'=>['final_pdf'=>$this->file('final.pdf',$png)],
            'html renamed pdf'=>['final_pdf'=>$this->file('final.pdf','<html><script>alert(1)</script></html>')],
            'php renamed pdf'=>['final_pdf'=>$this->file('final.pdf','<?php system($_GET["c"]);')],
            'pdf.php double extension'=>['final_pdf'=>$this->file('final.pdf.php',self::PDF)],
            'php extension with pdf bytes'=>['final_pdf'=>$this->file('final.php',self::PDF)],
            'docx'=>['final_pdf'=>$this->file('final.docx',self::PDF,'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
            'empty file'=>['final_pdf'=>$this->file('final.pdf','')],
            'oversized'=>['final_pdf'=>UploadedFile::fake()->create('big.pdf',30000,'application/pdf')],
            'pdf as string'=>['final_pdf'=>'final.pdf'],
            'pdf as array'=>['final_pdf'=>[$this->file('final.pdf',self::PDF)]],
            'no issue'=>['issue_id'=>null],'nonexistent issue'=>['issue_id'=>999999],'zero issue'=>['issue_id'=>0],'negative issue'=>['issue_id'=>-1],'string issue'=>['issue_id'=>"{$issue->id} OR 1=1"],'array issue'=>['issue_id'=>[$issue->id]],
            'no pages'=>['pages'=>''],'long pages'=>['pages'=>str_repeat('9',51)],'array pages'=>['pages'=>['1']],
            'no date'=>['published_at'=>''],'bad date'=>['published_at'=>'2026-13-45'],'relative date'=>['published_at'=>'tomorrow'],'datetime'=>['published_at'=>'2026-01-01 10:00:00'],'array date'=>['published_at'=>['2026-01-01']],
        ];
        foreach ($bad as $label=>$over) {
            $r=$this->post($url,$this->body($issue,$over)); $this->lessThan500($r); $this->assertTrue($r->isRedirection() && session()->has('errors') || $r->getStatusCode()===422,"accepted: {$label}");
            $this->assertSame('ready_for_publication',$m->fresh()->status->value,$label); $this->assertNull($m->fresh()->published_at,$label);
        }
        $this->assertSame(0,$m->files()->count()); $this->assertSame([],Storage::disk('local')->allFiles());
        $this->assertSame(0,ActivityLog::where('action','published')->count());
    }
    public function test_publish_only_when_ready_and_filename_cannot_escape_storage(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $issue=Issue::factory()->create(); $this->act($eic,'eic');
        foreach (['draft','submitted','under_review','accepted','copyediting','rejected','withdrawn','published'] as $status) {
            $x=Manuscript::factory()->create(['status'=>$status]); $h=$this->history($x);
            $r=$this->post("/eic/copyediting/{$x->id}/publish",$this->body($issue)); $this->assertSame(422,$r->getStatusCode(),$status);
            $this->assertSame($status,$x->fresh()->status->value); $this->assertSame($h,$this->history($x)); $this->assertSame(0,$x->files()->count());
        }
        $this->assertSame([],Storage::disk('local')->allFiles());
        $m=$this->ready();
        $this->post("/eic/copyediting/{$m->id}/publish",$this->body($issue,['final_pdf'=>$this->file('../../../../public/index.php.pdf',self::PDF)]))->assertRedirect();
        $f=$m->files()->where('kind','published_pdf')->firstOrFail();
        $this->assertStringStartsWith("submissions/manuscript/{$m->id}/",$f->path); $this->assertStringNotContainsString('..',$f->path); $this->assertSame('application/pdf',$f->mime_type);
        $this->assertSame([$f->path],Storage::disk('local')->allFiles()); $this->assertStringEndsWith('.pdf',$f->path);
    }
    public function test_mass_assignment_in_publish_payload_is_ignored(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $intruder=$this->makeUser('language_editor'); $issue=Issue::factory()->create(); $other=Issue::factory()->create();
        $m=$this->ready($le); $m->update(['publication_checklist'=>['language_editing'=>['done_by'=>$le->id,'done_at'=>'t']]]);
        $this->act($eic,'eic')->post("/eic/copyediting/{$m->id}/publish",$this->body($issue,['status'=>'rejected','language_editor_id'=>$intruder->id,'publication_checklist'=>[],'user_id'=>$intruder->id,'doi'=>'10.1/evil','title'=>'pwned','id'=>9999]))->assertRedirect();
        $m->refresh(); $this->assertSame('published',$m->status->value); $this->assertSame($le->id,$m->language_editor_id); $this->assertSame($issue->id,$m->issue_id); $this->assertSame($le->id,$m->publication_checklist['language_editing']['done_by']);
        $this->assertNotSame('pwned',$m->title); $this->assertNotSame($intruder->id,$m->user_id); $this->assertNull($m->doi);
        // draft routes of the author never accept the new columns
        $author=$this->makeUser('author');
        $this->act($author,'author')->post('/author/manuscripts/drafts',['title'=>'Mine','status'=>'published','published_at'=>'2020-01-01','issue_id'=>$issue->id,'language_editor_id'=>$intruder->id,'publication_checklist'=>['language_editing'=>1],'pages'=>'1-2'])->assertRedirect();
        $d=Manuscript::where('title','Mine')->firstOrFail(); $this->assertSame('draft',$d->status->value);
        foreach (['published_at','issue_id','language_editor_id','publication_checklist','pages'] as $col) $this->assertNull($d->$col,$col);
        $this->post("/author/manuscripts/{$d->id}/draft",['title'=>'Mine 2','status'=>'published','published_at'=>'2020-01-01','issue_id'=>$other->id,'language_editor_id'=>$intruder->id])->assertRedirect();
        $d->refresh(); $this->assertSame('draft',$d->status->value); $this->assertNull($d->issue_id); $this->assertNull($d->language_editor_id); $this->assertNull($d->published_at);
        // assign/upload payloads
        $acc=Manuscript::factory()->create(['status'=>'accepted']); $this->act($eic,'eic')->post("/eic/copyediting/{$acc->id}/assign",['language_editor_id'=>$le->id,'status'=>'published','published_at'=>'2020-01-01','issue_id'=>$issue->id,'publication_checklist'=>['language_editing'=>1,'technical_formatting'=>1,'layout_compliance'=>1]])->assertRedirect();
        $acc->refresh(); $this->assertSame('copyediting',$acc->status->value); $this->assertNull($acc->published_at); $this->assertNull($acc->issue_id); $this->assertNull($acc->publication_checklist);
    }
    public function test_published_manuscript_is_final_through_every_route(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $author=$this->makeUser('author'); $reviewer=$this->makeUser('reviewer'); $issue=Issue::factory()->create();
        $m=$this->ready($le); $m->update(['user_id'=>$author->id,'publication_checklist'=>['language_editing'=>['done_by'=>$le->id,'done_at'=>'t']]]);
        $this->act($eic,'eic')->post("/eic/copyediting/{$m->id}/publish",$this->body($issue))->assertRedirect(); $this->assertSame('published',$m->fresh()->status->value);
        $h=$this->history($m); $files=$m->files()->count(); $stored=Storage::disk('local')->allFiles();
        $tries=[['eic',"/eic/copyediting/{$m->id}/publish",$this->body($issue)],['eic',"/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$le->id]],['eic',"/eic/copyediting/{$m->id}/checklist",['item'=>'layout_compliance','done'=>false]],
            ['language_editor',"/copyeditor/manuscripts/{$m->id}/language-done",[]],['language_editor',"/copyeditor/manuscripts/{$m->id}/upload",['file'=>$this->file('x.pdf',self::PDF)]],
            ['author',"/author/manuscripts/{$m->id}/revise",['comment'=>'x']],['author',"/author/manuscripts/{$m->id}/draft",['title'=>'changed']],['author','/author/manuscripts',['manuscript_id'=>$m->id]]];
        foreach (['accept','minor_revisions','major_revisions','reject'] as $d) $tries[]=['eic',"/eic/manuscripts/{$m->id}/decide",['decision'=>$d,'comments'=>'x','revision_deadline'=>now()->addDays(9)->format('Y-m-d')]];
        foreach (['send_to_review','return_for_formatting','desk_reject'] as $d) $tries[]=['eic',"/eic/manuscripts/{$m->id}/desk-decision",['decision'=>$d]];
        $tries[]=['eic',"/eic/manuscripts/{$m->id}/assign-reviewer",['reviewer_id'=>$reviewer->id]];
        $users=['eic'=>$eic,'language_editor'=>$le,'author'=>$author];
        foreach ($tries as [$role,$url,$data]) { $r=$this->act($users[$role],$role)->post($url,$data); $this->lessThan500($r);
            $this->assertSame('published',$m->fresh()->status->value,$url); }
        $this->assertSame($h,$this->history($m)); $this->assertSame($files,$m->files()->count()); $this->assertSame($stored,Storage::disk('local')->allFiles()); $this->assertSame(0,$m->assignments()->count());
        $this->assertSame(1,DB::table('status_history')->where('submission_id',$m->id)->where('to_status','published')->count());
    }
    public function test_future_publication_date_keeps_article_off_every_public_surface(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $issue=Issue::factory()->create(); $this->act($eic,'eic');
        $past=$this->ready(); $future=$this->ready(); $future->update(['title'=>'FUTURE-EMBARGOED-TITLE']);
        $this->post("/eic/copyediting/{$past->id}/publish",$this->body($issue))->assertRedirect();
        $this->post("/eic/copyediting/{$future->id}/publish",$this->body($issue,['published_at'=>now()->addDays(3)->format('Y-m-d'),'final_pdf'=>$this->file('f.pdf',self::PDF)]))->assertRedirect();
        $this->assertSame('published',$future->fresh()->status->value);
        auth()->logout(); $this->flushSession(); // public visitor
        $this->get("/articles/{$future->id}")->assertNotFound(); $this->get("/articles/{$future->id}/pdf")->assertNotFound();
        foreach (['/','/archive','/book-of-abstracts',"/articles/{$past->id}"] as $page) { $r=$this->get($page)->assertOk(); $this->assertStringNotContainsString('FUTURE-EMBARGOED-TITLE',json_encode($r->viewData('page')['props']),$page); }
        $related=$this->get("/articles/{$past->id}")->viewData('page')['props']['related']; $this->assertCount(0,$related);
        $this->assertSame([$past->id],collect($this->get('/book-of-abstracts')->viewData('page')['props']['issues'][0]['articles'])->pluck('id')->all());
        $this->get("/articles/{$past->id}/pdf")->assertOk(); // control: the past one is public
    }

    // (6) notifications
    public function test_published_notices_are_neutral_single_and_do_not_unmask_reviewers(): void {
        Storage::fake('local'); $eic=$this->makeUser('eic'); $issue=Issue::factory()->create();
        $author=$this->makeUser('author',['name'=>'Alberta Authorson','email'=>'alberta@example.test']); $co=$this->makeUser('author',['name'=>'Corin Coauthor','email'=>'corin@example.test']);
        $m=$this->ready(); $m->update(['user_id'=>$author->id,'title'=>'A distinctive manuscript title']);
        ManuscriptAuthor::factory()->create(['manuscript_id'=>$m->id,'name'=>'Alberta Authorson','email'=>'alberta@example.test']); ManuscriptAuthor::factory()->create(['manuscript_id'=>$m->id,'name'=>'Corin Coauthor','email'=>'corin@example.test']);
        $r1=$this->makeUser('reviewer',['name'=>'Rhea Reviewerson','email'=>'rhea@example.test']); $r2=$this->makeUser('reviewer',['name'=>'Rolf Pending','email'=>'rolf@example.test']);
        ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$r1->id,'completed_at'=>now()]); ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$r2->id]);
        Comment::factory()->create(['submission_id'=>$m->id,'user_id'=>$r1->id,'body'=>'SECRET-REVIEW-COMMENT-TEXT']);
        $this->act($eic,'eic')->post("/eic/copyediting/{$m->id}/publish",$this->body($issue))->assertRedirect();
        $notices=fn (User $u)=>$u->notifications()->where('type',Published::class)->get();
        foreach ([$author,$co,$r1] as $u) $this->assertCount(1,$notices($u),$u->name);
        $this->assertCount(0,$notices($r2)); $this->assertCount(0,$notices($eic));
        $private=['Alberta','Corin','Rhea','Rolf','Reviewerson','SECRET-REVIEW','example.test','distinctive','@'];
        foreach ([$author,$co,$r1] as $u) foreach ($notices($u) as $n) {
            $json=json_encode($n->data); $this->assertSame(route('article.show',$m->id),$n->data['url']);
            foreach ($private as $needle) $this->assertStringNotContainsString($needle,$json,"{$u->name} notice leaks {$needle}");
            $mail=(new Published($m->id))->toMail($u); $text=$mail->subject.' '.implode(' ',$mail->introLines).' '.$mail->actionUrl.' '.implode(' ',$mail->outroLines);
            foreach ($private as $needle) $this->assertStringNotContainsString($needle,$text,"{$u->name} mail leaks {$needle}");
        }
        // nothing in anything the author is notified about names a reviewer or quotes a comment
        $all=json_encode($author->notifications()->pluck('data')->all()); foreach (['Rhea','Rolf','SECRET-REVIEW','rhea@','rolf@'] as $needle) $this->assertStringNotContainsString($needle,$all);
        $this->assertSame(1,$author->notifications()->where('type',Published::class)->count()); // no duplicate even though owner and listed author coincide
    }

    // (7) every new state-changing route writes an activity row
    public function test_every_new_mutating_route_is_exercised_and_logs_activity(): void {
        Storage::fake('local'); $names=collect(Route::getRoutes()->getRoutes())->filter(fn ($r)=>array_intersect($r->methods(),['POST','PUT','PATCH','DELETE']) && preg_match('/^(eic\.copyediting|copyeditor|eic\.volumes|eic\.issues)\./',(string) $r->getName()))->map->getName()->sort()->values()->all();
        $this->assertSame(['copyeditor.languageDone','copyeditor.upload','eic.copyediting.assign','eic.copyediting.checklist','eic.copyediting.publish','eic.issues.store','eic.volumes.store'],$names,'new mutating route not covered by this test: extend it');
        $eic=$this->makeUser('eic'); $le=$this->makeUser('language_editor'); $m=Manuscript::factory()->create(['status'=>'accepted']); $issue=Issue::factory()->create();
        $steps=[
            ['eic',"/eic/volumes",['number'=>42,'year'=>2031]],['eic','/eic/issues',['volume_id'=>$issue->volume_id,'number'=>5,'year'=>2031]],
            ['eic',"/eic/copyediting/{$m->id}/assign",['language_editor_id'=>$le->id]],
            ['language_editor',"/copyeditor/manuscripts/{$m->id}/upload",['file'=>$this->file('x.pdf',self::PDF)]],
            ['eic',"/eic/copyediting/{$m->id}/checklist",['item'=>'technical_formatting','done'=>true]],
            ['eic',"/eic/copyediting/{$m->id}/checklist",['item'=>'layout_compliance','done'=>true]],
            ['language_editor',"/copyeditor/manuscripts/{$m->id}/language-done",[]],
            ['eic',"/eic/copyediting/{$m->id}/publish",$this->body($issue)],
        ];
        $users=['eic'=>$eic,'language_editor'=>$le];
        foreach ($steps as [$role,$url,$data]) { $before=$this->logs(); $this->act($users[$role],$role)->post($url,$data)->assertRedirect(); $this->assertGreaterThan($before,$this->logs(),"no activity log for POST {$url}"); }
        $this->assertSame('published',$m->fresh()->status->value);
        // none of the rows carries a file path, a body or an email in its payload
        $props=json_encode(ActivityLog::query()->pluck('properties')->all()); $this->assertStringNotContainsString('submissions/',$props); $this->assertStringNotContainsString('@',$props);
    }
}
