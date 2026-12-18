<?php
namespace Tests\Feature\Security;
use App\Models\{ActivityLog,CmsPage,Issue,Manuscript,ManuscriptAuthor,News,ReviewAssignment,Role,User,Volume,File};
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Route};
use Tests\TestCase;

// Adversarial tests for the staff CMS and the Book of Abstracts (plan 03-03), through real HTTP routes.
class CmsSecurityTest extends TestCase {
    use RefreshDatabase;
    private const MARK = 'BODY-MARKER-4f9c';
    protected function setUp(): void { parent::setUp(); config(['inertia.testing.ensure_pages_exist'=>false]); }
    private function makeUser(string $slug, array $attrs = []): User { $u=User::factory()->create($attrs); $u->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $u; }
    private function act(User $u, string $role): static { $this->actingAs($u)->withSession(['active_role'=>$role]); return $this; }
    private function admin(): static { return $this->act($this->makeUser('research_admin'),'research_admin'); }
    private function payloads(): array { return [
        'script'=>'<script>alert(1)</script>', 'img onerror'=>'<img src=x onerror=alert(1)>', 'js link'=>'<a href="javascript:alert(1)">x</a>', 'mixed case js'=>'<a href="  jAvAsCrIpT:alert(1)">x</a>',
        'tab js'=>"<a href=\"java\tscript:alert(1)\">x</a>", 'entity js'=>'<a href="&#106;avascript:alert(1)">x</a>', 'entity colon'=>'<a href="javascript&colon;alert(1)">x</a>',
        'data link'=>'<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>', 'vbscript'=>'<a href="vbscript:msgbox(1)">x</a>', 'protocol relative'=>'<a href="//evil.test/x">x</a>',
        'svg'=>'<svg onload=alert(1)><circle/></svg>', 'math'=>'<math><mi xlink:href="javascript:alert(1)">x</mi></math>', 'iframe'=>'<iframe src="//evil.test"></iframe>', 'object'=>'<object data="//evil.test"></object>', 'embed'=>'<embed src="//evil.test">',
        'style'=>'<style>*{background:url(javascript:alert(1))}</style><p style="background:url(javascript:alert(1))">x</p>', 'event on p'=>'<p onclick="alert(1)" onmouseover="alert(2)">x</p>', 'event on a'=>'<a href="https://ok.test" target="_blank" onclick="alert(1)">x</a>',
        'form'=>'<form action="//evil.test"><input name=a><button formaction=//evil.test>go</button></form>', 'meta/base/link'=>'<base href="//evil.test"><meta http-equiv="refresh" content="0;url=//evil.test"><link rel=stylesheet href="//evil.test">',
        'split tag'=>'<scr<script>ipt>alert(1)</scr</script>ipt>', 'comment'=>'<!--><script>alert(1)</script>-->', 'cdata'=>'<![CDATA[<script>alert(1)</script>]]>', 'noscript mxss'=>'<noscript><p title="</noscript><img src=x onerror=alert(1)>">',
        'nested wrapper'=>'<div><span><b onmouseover=alert(1)>x</b></span></div>', 'uppercase'=>'<SCRIPT SRC=//evil.test></SCRIPT><IMG SRC=x ONERROR=alert(1)>', 'null byte'=>"<scr\0ipt>alert(1)</scr\0ipt>", 'srcdoc'=>'<iframe srcdoc="<script>alert(1)</script>"></iframe>',
    ]; }
    // Structural check: after sanitizing, only allowed tags remain, only a[href] has an attribute, and every href is http(s) or mailto.
    private function assertSafeHtml(string $html, string $label): void {
        $this->assertStringNotContainsString('<!--',$html,$label); $this->assertStringNotContainsString('<![',$html,$label);
        $prev=libxml_use_internal_errors(true); $dom=new DOMDocument(); $dom->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>',LIBXML_NONET); libxml_clear_errors(); libxml_use_internal_errors($prev);
        foreach ($dom->getElementsByTagName('*') as $el) {
            if (in_array($el->tagName,['html','body'],true)) continue;
            $this->assertContains($el->tagName,['p','br','strong','em','ul','ol','li','a','h2','h3','blockquote'],"{$label}: tag {$el->tagName} in ".$html);
            foreach ($el->attributes as $attr) {
                $this->assertTrue($el->tagName==='a' && $attr->name==='href' && preg_match('~^(https?://|mailto:)[^\x00-\x20\x7f]*$~iD',$attr->value),"{$label}: attribute {$attr->name} on {$el->tagName} in ".$html);
            }
        }
        $this->assertDoesNotMatchRegularExpression('/<\s*(script|iframe|svg|img|style|object|embed|form|input|meta|link|base|math)/i',$html,$label);
    }
    private function assertSafeTitle(string $title, string $label): void { $this->assertSame(strip_tags($title),$title,"{$label}: markup stored in title: {$title}"); }
    private function logs(): int { return DB::table('activity_logs')->count(); }

    // role matrix over every enumerated content route
    public function test_only_research_admin_passes_on_every_admin_content_route(): void {
        $names=collect(Route::getRoutes()->getRoutes())->filter(fn ($r)=>preg_match('/^admin\.(content|pages|news|activities|volumes|issues)/',(string) $r->getName()))->map->getName()->sort()->values()->all();
        $this->assertSame(['admin.activities.destroy','admin.activities.edit','admin.activities.store','admin.activities.update','admin.content','admin.issues.store','admin.issues.update','admin.news.destroy','admin.news.edit','admin.news.store','admin.news.update','admin.pages.destroy','admin.pages.edit','admin.pages.store','admin.pages.update','admin.volumes.store'],$names,'new CMS route not covered: extend this test');
        $page=CmsPage::factory()->create(['slug'=>'p-one']); $act=CmsPage::factory()->create(['slug'=>'activity-one-abc123']); $news=News::factory()->create(); $issue=Issue::factory()->create();
        $routes=[['get','/admin/content'],['get','/admin/pages'],['get',"/admin/pages/{$page->id}"],['post','/admin/pages',['title'=>'t','slug'=>'t-new','body'=>'<p>b</p>']],['put',"/admin/pages/{$page->id}",['title'=>'HACK','slug'=>'p-one','body'=>'<p>b</p>']],['delete',"/admin/pages/{$page->id}"],
            ['get','/admin/news'],['get',"/admin/news/{$news->id}"],['post','/admin/news',['title'=>'t','excerpt'=>'e','body'=>'<p>b</p>']],['put',"/admin/news/{$news->id}",['title'=>'HACK','excerpt'=>'e','body'=>'<p>b</p>']],['delete',"/admin/news/{$news->id}"],
            ['get','/admin/activities'],['get',"/admin/activities/{$act->id}"],['post','/admin/activities',['title'=>'t','body'=>'<p>b</p>']],['put',"/admin/activities/{$act->id}",['title'=>'HACK','body'=>'<p>b</p>']],['delete',"/admin/activities/{$act->id}"],
            ['post','/admin/volumes',['number'=>88,'year'=>2030]],['post','/admin/issues',['volume_id'=>$issue->volume_id,'number'=>8,'year'=>2030]],['put',"/admin/issues/{$issue->id}",['number'=>9,'year'=>2031]]];
        $cases=[]; foreach (['author','reviewer','eic','language_editor','pi','evaluator','director'] as $role) $cases[]=[$this->makeUser($role),$role];
        foreach (['research_admin','eic','language_editor'] as $claim) $cases[]=[$this->makeUser('author'),$claim]; // forged active role
        $both=$this->makeUser('research_admin'); $both->roles()->attach(Role::firstOrCreate(['slug'=>'author'],['name'=>'author'])); $cases[]=[$both,'author']; // holds admin but acts as author
        $logs=$this->logs();
        foreach ($cases as [$user,$role]) foreach ($routes as $route) { $r=$this->act($user,$role)->{$route[0]}($route[1],$route[2] ?? []); $this->assertSame(403,$r->getStatusCode(),"{$route[0]} {$route[1]} as {$role}"); }
        $this->assertSame($logs,$this->logs()); $this->assertSame(1,CmsPage::where('slug','p-one')->where('title','!=','HACK')->count()); $this->assertSame(1,News::count()); $this->assertSame(1,Volume::count()); $this->assertSame(1,CmsPage::where('slug','activity-one-abc123')->count());
        auth()->logout(); $this->flushSession(); foreach ($routes as $route) $this->{$route[0]}($route[1],$route[2] ?? [])->assertRedirect('/login');
        $admin=$this->admin(); foreach (array_slice($routes,0,3) as $route) $admin->get($route[1])->assertOk(); // control: admin gets in
    }

    // stored XSS through create and update, stored value and public rendering
    public function test_hostile_html_is_sanitized_on_create_and_update_for_pages_news_and_activities(): void {
        $admin=$this->admin(); $i=0; $page=CmsPage::factory()->create(['slug'=>'target-page','title'=>'T','body'=>'<p>ok</p>']); $act=CmsPage::factory()->create(['slug'=>'activity-target-aaaaaa','title'=>'A','body'=>'<p>ok</p>']); $news=News::factory()->create();
        foreach ($this->payloads() as $label=>$p) {
            $i++; $body='<p>Keep <strong>this</strong> '.self::MARK.'</p>'.$p;
            $admin->post('/admin/pages',['title'=>'Title','slug'=>"made-{$i}",'body'=>$body])->assertRedirect(); $admin->put("/admin/pages/{$page->id}",['title'=>'T','slug'=>'target-page','body'=>$body])->assertRedirect();
            $admin->post('/admin/news',['title'=>'N','excerpt'=>'E','body'=>$body])->assertRedirect(); $admin->put("/admin/news/{$news->id}",['title'=>'N','excerpt'=>'E','body'=>$body])->assertRedirect();
            $admin->post('/admin/activities',['title'=>'Act','body'=>$body])->assertRedirect(); $admin->put("/admin/activities/{$act->id}",['title'=>'A','body'=>$body])->assertRedirect();
            foreach ([CmsPage::where('slug',"made-{$i}")->firstOrFail()->body,$page->fresh()->body,$act->fresh()->body,News::latest('id')->first()->body,$news->fresh()->body,CmsPage::where('slug','like','activity-%')->latest('id')->first()->body] as $stored) { $this->assertSafeHtml($stored,$label); $this->assertStringContainsString(self::MARK,$stored); $this->assertStringContainsString('<strong>this</strong>',$stored); }
            $public=$this->get("/pages/made-{$i}")->assertOk()->viewData('page')['props']['page']['body']; $this->assertSafeHtml($public,"public {$label}");
        }
        $this->assertSame(0,News::where('body','like','%<script%')->count()); // sanity on the whole table
    }
    public function test_legitimate_markup_survives_and_poisoned_legacy_rows_are_cleaned_on_output(): void {
        $admin=$this->admin(); $ok='<h2>H</h2><p>A <em>b</em> <strong>c</strong> <a href="https://ok.test/a?b=1&amp;c=2">l</a> <a href="mailto:a@ok.test">m</a></p><ul><li>x</li></ul><blockquote>q</blockquote>';
        $admin->post('/admin/pages',['title'=>'Ok','slug'=>'ok-page','body'=>$ok])->assertRedirect(); $body=CmsPage::where('slug','ok-page')->value('body');
        foreach (['<h2>H</h2>','<em>b</em>','<strong>c</strong>','href="https://ok.test/a?b=1&amp;c=2"','href="mailto:a@ok.test"','<li>x</li>','<blockquote>q</blockquote>'] as $keep) $this->assertStringContainsString($keep,$body);
        CmsPage::factory()->create(['slug'=>'legacy','title'=>'L','body'=>'<p>x</p><script>alert(1)</script><a href="javascript:alert(1)" onclick="x">y</a>']); // written around the controller
        $this->assertSafeHtml($this->get('/pages/legacy')->assertOk()->viewData('page')['props']['page']['body'],'legacy');
    }
    public function test_titles_excerpts_and_slugs_cannot_carry_markup(): void {
        $admin=$this->admin(); $i=0;
        foreach (['<script>alert(1)</script>','<img src=x onerror=alert(1)>','"><svg onload=alert(1)>','<a href="javascript:alert(1)">t</a>'] as $p) {
            $i++; $admin->post('/admin/pages',['title'=>$p,'slug'=>"t-{$i}",'body'=>'<p>b</p>']); $admin->post('/admin/news',['title'=>$p,'excerpt'=>$p,'body'=>'<p>b</p>','published_at'=>now()->subDay()->toDateString()]); $admin->post('/admin/activities',['title'=>$p,'body'=>'<p>b</p>']);
            foreach (CmsPage::pluck('title') as $t) $this->assertSafeTitle($t,'page/activity title'); foreach (News::get(['title','excerpt']) as $n) { $this->assertSafeTitle($n->title,'news title'); $this->assertSafeTitle($n->excerpt,'news excerpt'); }
        }
        $home=json_encode($this->get('/')->assertOk()->viewData('page')['props']); $this->assertStringNotContainsString('<script',$home); $this->assertStringNotContainsString('onerror',$home); $this->assertStringNotContainsString('javascript:',$home);
    }

    // validation: size, slugs, links
    public function test_oversized_and_malformed_input_is_rejected_without_server_errors(): void {
        $admin=$this->admin(); $before=[CmsPage::count(),News::count()];
        $big=str_repeat('a',200001); $max=str_repeat('a',256);
        $bad=[['/admin/pages',['title'=>'t','slug'=>'big','body'=>$big],'body'],['/admin/pages',['title'=>$max,'slug'=>'big','body'=>'x'],'title'],['/admin/pages',['title'=>'t','slug'=>str_repeat('a',121),'body'=>'x'],'slug'],['/admin/pages',['title'=>['t'],'slug'=>'arr','body'=>'x'],'title'],['/admin/pages',['title'=>'t','slug'=>'arr','body'=>['x']],'body'],['/admin/pages',['title'=>'t','slug'=>['x'],'body'=>'x'],'slug'],['/admin/pages',['title'=>'t','slug'=>'nobody','body'=>''],'body'],
            ['/admin/news',['title'=>'t','excerpt'=>'e','body'=>$big],'body'],['/admin/news',['title'=>'t','excerpt'=>str_repeat('e',501),'body'=>'x'],'excerpt'],['/admin/news',['title'=>'t','excerpt'=>'e','body'=>'x','published_at'=>'not a date'],'published_at'],['/admin/news',['title'=>'t','excerpt'=>'e','body'=>'x','published_at'=>['2026-01-01']],'published_at'],
            ['/admin/activities',['title'=>'t','body'=>$big],'body'],['/admin/activities',['title'=>$max,'body'=>'x'],'title'],['/admin/activities',['title'=>'','body'=>'x'],'title']];
        foreach ($bad as [$url,$data,$field]) { $r=$admin->post($url,$data); $this->assertLessThan(500,$r->getStatusCode(),"{$url} {$field}"); $r->assertSessionHasErrors($field); }
        $this->assertSame($before,[CmsPage::count(),News::count()]);
        $admin->post('/admin/pages',['title'=>'t','slug'=>'limit','body'=>str_repeat('a',200000)])->assertRedirect(); $this->assertSame(1,CmsPage::where('slug','limit')->count()); // boundary accepted
    }
    public function test_slugs_are_constrained_and_unique(): void {
        $admin=$this->admin(); CmsPage::factory()->create(['slug'=>'taken','title'=>'x']); $other=CmsPage::factory()->create(['slug'=>'other','title'=>'y']);
        foreach (['../etc/passwd','a/b','..','.','a b','UPPER','Taken','-lead','trail-','dbl--dash','a%2Fb','a\\b','a.html','activity-sneaky','activity-','tést',"a\0b",'taken','<script>','a?b=1','a#b','%2e%2e'] as $slug) {
            $r=$admin->post('/admin/pages',['title'=>'t','slug'=>$slug,'body'=>'<p>b</p>']); $this->assertLessThan(500,$r->getStatusCode(),$slug); $r->assertSessionHasErrors('slug');
            $r=$admin->put("/admin/pages/{$other->id}",['title'=>'t','slug'=>$slug,'body'=>'<p>b</p>']); $this->assertLessThan(500,$r->getStatusCode(),$slug); $r->assertSessionHasErrors('slug');
        }
        $this->assertSame('other',$other->fresh()->slug); $this->assertSame(2,CmsPage::count());
        $admin->put("/admin/pages/{$other->id}",['title'=>'y2','slug'=>'other','body'=>'<p>b</p>'])->assertRedirect(); // keeping its own slug is not a collision
        $this->assertSame('y2',$other->fresh()->title);
    }
    public function test_navigation_pages_cannot_be_deleted_renamed_or_reached_through_the_activity_routes(): void {
        $admin=$this->admin(); $act=CmsPage::factory()->create(['slug'=>'activity-real-abcdef']);
        foreach (CmsPage::PROTECTED_SLUGS as $slug) {
            $p=CmsPage::factory()->create(['slug'=>$slug,'title'=>"T {$slug}"]);
            $admin->delete("/admin/pages/{$p->id}")->assertForbidden(); $this->assertTrue(CmsPage::whereKey($p->id)->exists(),$slug);
            $admin->put("/admin/pages/{$p->id}",['title'=>'t','slug'=>'renamed-away','body'=>'<p>b</p>'])->assertSessionHasErrors('slug'); $this->assertSame($slug,$p->fresh()->slug);
            $admin->delete("/admin/activities/{$p->id}")->assertNotFound(); $admin->put("/admin/activities/{$p->id}",['title'=>'t','body'=>'<p>b</p>'])->assertNotFound(); $admin->get("/admin/activities/{$p->id}")->assertNotFound(); $this->assertTrue(CmsPage::whereKey($p->id)->exists(),$slug);
            $admin->put("/admin/pages/{$p->id}",['title'=>'edited','slug'=>$slug,'body'=>'<p>b</p>'])->assertRedirect(); $this->assertSame('edited',$p->fresh()->title); // content stays editable
        }
        $this->assertSame(9,count(CmsPage::PROTECTED_SLUGS)); $this->assertSame(9,CmsPage::whereIn('slug',CmsPage::PROTECTED_SLUGS)->count());
        $admin->delete("/admin/pages/{$act->id}")->assertNotFound(); $admin->put("/admin/pages/{$act->id}",['title'=>'t','slug'=>'x','body'=>'b'])->assertNotFound(); $admin->get("/admin/pages/{$act->id}")->assertNotFound(); $this->assertTrue(CmsPage::whereKey($act->id)->exists());
        $admin->delete('/admin/pages/999999')->assertNotFound(); $admin->put('/admin/pages/999999',['title'=>'t','slug'=>'x','body'=>'b'])->assertNotFound();
        $free=CmsPage::factory()->create(['slug'=>'disposable']); $admin->delete("/admin/pages/{$free->id}")->assertRedirect(); $this->assertFalse(CmsPage::whereKey($free->id)->exists()); // control
    }
    public function test_mass_assignment_in_cms_payloads_is_ignored(): void {
        $admin=$this->admin(); $act=CmsPage::factory()->create(['slug'=>'activity-mass-abcdef','title'=>'A']); $page=CmsPage::factory()->create(['slug'=>'mass','title'=>'P']); $news=News::factory()->create(['published_at'=>null]); $issue=Issue::factory()->create(); $other=Volume::factory()->create();
        $admin->put("/admin/activities/{$act->id}",['title'=>'A2','body'=>'<p>b</p>','slug'=>'about-us','id'=>9999,'created_at'=>'2000-01-01'])->assertRedirect(); $act->refresh(); $this->assertSame('activity-mass-abcdef',$act->slug); $this->assertSame($act->id,CmsPage::where('slug','activity-mass-abcdef')->value('id'));
        $admin->put("/admin/pages/{$page->id}",['title'=>'P2','slug'=>'mass','body'=>'<p>b</p>','id'=>9999,'created_at'=>'2000-01-01'])->assertRedirect(); $this->assertSame($page->id,CmsPage::where('slug','mass')->value('id')); $this->assertNotSame('2000',CmsPage::find($page->id)->created_at->format('Y'));
        $admin->put("/admin/news/{$news->id}",['title'=>'N2','excerpt'=>'e','body'=>'<p>b</p>','id'=>9999,'created_at'=>'2000-01-01'])->assertRedirect(); $this->assertNotNull(News::find($news->id)); $this->assertNotSame('2000',News::find($news->id)->created_at->format('Y'));
        $admin->put("/admin/issues/{$issue->id}",['number'=>3,'year'=>2030,'volume_id'=>$other->id,'id'=>9999])->assertRedirect(); $this->assertSame($issue->volume_id,$issue->fresh()->volume_id); $this->assertSame(3,$issue->fresh()->number);
        $admin->post('/admin/activities',['title'=>'New','body'=>'<p>b</p>','slug'=>'about-us-hijack'])->assertRedirect(); $this->assertSame(0,CmsPage::where('slug','about-us-hijack')->count());
    }
    public function test_volumes_and_issues_validate_numbers_and_uniqueness(): void {
        $admin=$this->admin(); $v=Volume::factory()->create(['number'=>5]); $issue=Issue::factory()->create(['volume_id'=>$v->id,'number'=>1]); $issue2=Issue::factory()->create(['volume_id'=>$v->id,'number'=>2]);
        foreach ([0,-3,10000,'x','1 OR 1=1',[5],'',5] as $n) { $r=$admin->post('/admin/volumes',['number'=>$n,'year'=>2030]); $this->assertLessThan(500,$r->getStatusCode()); $r->assertSessionHasErrors('number'); }
        foreach ([1899,2201,'x',[1],null] as $y) { $r=$admin->post('/admin/volumes',['number'=>77,'year'=>$y]); $this->assertLessThan(500,$r->getStatusCode()); $r->assertSessionHasErrors('year'); }
        foreach ([0,10000,'x',1] as $n) $admin->post('/admin/issues',['volume_id'=>$v->id,'number'=>$n,'year'=>2030])->assertSessionHasErrors('number');
        foreach ([999999,'x',null,[1]] as $vid) { $r=$admin->post('/admin/issues',['volume_id'=>$vid,'number'=>9,'year'=>2030]); $this->assertLessThan(500,$r->getStatusCode()); $r->assertSessionHasErrors('volume_id'); }
        $admin->put("/admin/issues/{$issue2->id}",['number'=>1,'year'=>2030])->assertSessionHasErrors('number'); $admin->put("/admin/issues/{$issue2->id}",['number'=>0,'year'=>2030])->assertSessionHasErrors('number');
        $admin->put('/admin/issues/999999',['number'=>4,'year'=>2030])->assertNotFound();
        $this->assertSame(1,Volume::count()); $this->assertSame(2,Issue::count()); $this->assertSame(2,$issue2->fresh()->number);
    }

    // (7) logging
    public function test_every_cms_write_logs_activity_without_raw_bodies(): void {
        $admin=$this->admin(); $b='<p>'.self::MARK.'</p>'; $page=CmsPage::factory()->create(['slug'=>'logged','title'=>'x']); $act=CmsPage::factory()->create(['slug'=>'activity-logged-abcdef']); $news=News::factory()->create(); $v=Volume::factory()->create(); $issue=Issue::factory()->create(['volume_id'=>$v->id]); $gone=CmsPage::factory()->create(['slug'=>'gone']);
        $steps=[['post','/admin/pages',['title'=>self::MARK,'slug'=>'new-page','body'=>$b]],['put',"/admin/pages/{$page->id}",['title'=>self::MARK,'slug'=>'logged','body'=>$b]],['delete',"/admin/pages/{$gone->id}"],
            ['post','/admin/news',['title'=>self::MARK,'excerpt'=>self::MARK,'body'=>$b]],['put',"/admin/news/{$news->id}",['title'=>self::MARK,'excerpt'=>self::MARK,'body'=>$b]],['delete',"/admin/news/{$news->id}"],
            ['post','/admin/activities',['title'=>self::MARK,'body'=>$b]],['put',"/admin/activities/{$act->id}",['title'=>self::MARK,'body'=>$b]],['delete',"/admin/activities/{$act->id}"],
            ['post','/admin/volumes',['number'=>909,'year'=>2030]],['post','/admin/issues',['volume_id'=>$v->id,'number'=>909,'year'=>2030]],['put',"/admin/issues/{$issue->id}",['number'=>808,'year'=>2031]]];
        $this->assertCount(12,$steps);
        foreach ($steps as $s) { $before=$this->logs(); $admin->{$s[0]}($s[1],$s[2] ?? [])->assertRedirect(); $this->assertGreaterThan($before,$this->logs(),"no activity log for {$s[0]} {$s[1]}"); }
        $dump=json_encode(ActivityLog::query()->get(['action','properties'])->all()); $this->assertStringNotContainsString(self::MARK,$dump); $this->assertStringNotContainsString('<p>',$dump);
        // failed (invalid) writes must not log
        $before=$this->logs(); $admin->post('/admin/pages',['title'=>'','slug'=>'BAD','body'=>''])->assertSessionHasErrors(); $this->assertSame($before,$this->logs());
    }

    // Book of Abstracts exposure
    public function test_book_of_abstracts_lists_only_publicly_published_and_exposes_no_private_data(): void {
        $issue=Issue::factory()->create(); $owner=$this->makeUser('author',['name'=>'Olga Owner','email'=>'owner-secret@example.test']); $le=$this->makeUser('language_editor',['name'=>'Lena Lexer','email'=>'le-secret@example.test']); $rev=$this->makeUser('reviewer',['name'=>'Ravi Reviewer','email'=>'rev-secret@example.test']);
        $mk=function (string $status, string $title, ?string $at) use ($issue,$owner,$le,$rev) {
            $m=Manuscript::factory()->create(['status'=>$status,'title'=>$title,'issue_id'=>$issue->id,'published_at'=>$at,'user_id'=>$owner->id,'language_editor_id'=>$le->id,'doi'=>'10.1/'.md5($title),'pages'=>'1-2']);
            ManuscriptAuthor::factory()->create(['manuscript_id'=>$m->id,'name'=>'Pat Public','email'=>"author-secret-{$m->id}@example.test",'affiliation'=>'Univ']);
            ReviewAssignment::factory()->create(['submission_id'=>$m->id,'reviewer_id'=>$rev->id,'completed_at'=>now()]); File::factory()->create(['submission_id'=>$m->id,'kind'=>'published_pdf','path'=>"submissions/manuscript/{$m->id}/secretfile.pdf"]); return $m;
        };
        $past=now()->subDay(); $shown=$mk('published','VISIBLE-PUBLISHED',$past); $hidden=[];
        foreach (['draft','submitted','under_desk_review','under_review','accepted','copyediting','ready_for_publication','rejected','withdrawn','desk_rejected'] as $s) $hidden[]=$mk($s,'HIDDEN-'.strtoupper($s),$past); // status wins even with a past published_at
        $hidden[]=$mk('published','HIDDEN-FUTURE',now()->addDay()); $hidden[]=$mk('published','HIDDEN-NODATE',null); $hidden[]=$mk('published','HIDDEN-FARFUTURE',now()->addYears(5));
        foreach (['/book-of-abstracts','/book-of-abstracts?status=draft&include_hidden=1&issue=999&q=HIDDEN','/book-of-abstracts?page=-1&per_page=100000'] as $url) {
            $r=$this->get($url); $this->assertLessThan(500,$r->getStatusCode(),$url); $r->assertOk(); $json=json_encode($r->viewData('page')['props']);
            $this->assertStringContainsString('VISIBLE-PUBLISHED',$json); $this->assertStringNotContainsString('HIDDEN-',$json,$url);
            foreach (['secret','@example.test','Olga','Lena','Ravi','submissions/','.pdf','path','reviewer','assignments','language_editor','user_id','email','publication_checklist','comments'] as $needle) $this->assertStringNotContainsString($needle,$json,"{$url} leaks {$needle}");
        }
        $this->assertCount(1,$this->get('/book-of-abstracts')->viewData('page')['props']['issues'][0]['articles']);
        $this->assertSame($shown->id,$this->get('/book-of-abstracts')->viewData('page')['props']['issues'][0]['articles'][0]['id']);
        // an issue holding only hidden items is not listed at all
        $empty=Issue::factory()->create(['volume_id'=>$issue->volume_id,'number'=>2]); $mk2=Manuscript::factory()->create(['status'=>'accepted','issue_id'=>$empty->id,'title'=>'HIDDEN-ONLY-ISSUE']); $this->assertCount(1,$this->get('/book-of-abstracts')->viewData('page')['props']['issues']);
        // publicly readable without a session, nothing varies with the viewer
        auth()->logout(); $this->flushSession(); $this->get('/book-of-abstracts')->assertOk();
    }
}
