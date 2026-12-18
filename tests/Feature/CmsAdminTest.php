<?php
namespace Tests\Feature;
use App\Models\{ActivityLog,CmsPage,Issue,News,Role,User,Volume};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class CmsAdminTest extends TestCase {
    use RefreshDatabase;
    private const HOSTILE = '<p onclick="x()">Hi</p><script>alert(1)</script><a href="javascript:alert(2)" onmouseover="y()">link</a><img src=x onerror=alert(3)><iframe src="//evil"></iframe>';
    protected function setUp(): void { parent::setUp(); config(['inertia.testing.ensure_pages_exist'=>false]); }
    private function as(string $role): static { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $this->actingAs($u)->withSession(['active_role'=>$role]); }
    private function assertClean(string $html): void { foreach (['<script','onclick','onmouseover','onerror','javascript:','<iframe','<img'] as $bad) $this->assertStringNotContainsString($bad,$html); $this->assertStringContainsString('Hi',$html); }
    public function test_every_other_role_gets_403_on_every_cms_route(): void {
        $page=CmsPage::factory()->create(); $news=News::factory()->create(); $issue=Issue::factory()->create();
        foreach (['author','reviewer','eic','language_editor','pi','evaluator','director'] as $role) {
            $t=$this->as($role);
            foreach (['/admin/content','/admin/pages','/admin/pages/'.$page->id,'/admin/news','/admin/news/'.$news->id,'/admin/activities'] as $uri) $t->get($uri)->assertForbidden();
            foreach (['/admin/pages','/admin/news','/admin/activities','/admin/volumes','/admin/issues'] as $uri) $t->post($uri,['title'=>'x'])->assertForbidden();
            $t->put('/admin/pages/'.$page->id,['title'=>'x'])->assertForbidden();
            $t->delete('/admin/pages/'.$page->id)->assertForbidden();
            $t->put('/admin/news/'.$news->id,['title'=>'x'])->assertForbidden();
            $t->delete('/admin/news/'.$news->id)->assertForbidden();
            $t->put('/admin/issues/'.$issue->id,['number'=>9,'year'=>2024])->assertForbidden();
        }
        $this->assertDatabaseCount('volumes',1);
    }
    public function test_admin_role_is_required_even_if_user_holds_it_but_is_acting_as_another(): void {
        $u=User::factory()->create(); foreach (['research_admin','author'] as $r) $u->roles()->attach(Role::firstOrCreate(['slug'=>$r],['name'=>$r]));
        $this->actingAs($u)->withSession(['active_role'=>'author'])->get('/admin/content')->assertForbidden();
    }
    public function test_content_overview_props(): void {
        CmsPage::factory()->create(['slug'=>'plain-page']); CmsPage::factory()->create(['slug'=>'activity-one']); News::factory()->create();
        $issue=Issue::factory()->create();
        $this->as('research_admin')->get('/admin/content')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Admin/Content')
            ->has('pages',1,fn ($x)=>$x->hasAll(['id','title','slug','updated_at']))->has('news',1,fn ($x)=>$x->hasAll(['id','title','published_at']))
            ->has('activities',1)->has('issues',1,fn ($x)=>$x->hasAll(['id','label','year','articles_count'])->where('id',$issue->id)->etc())->has('volumes',1));
    }
    public function test_page_crud_is_sanitized_validated_and_logged(): void {
        $t=$this->as('research_admin');
        $t->post('/admin/pages',['title'=>'Policy','slug'=>'policy','body'=>self::HOSTILE])->assertRedirect();
        $page=CmsPage::where('slug','policy')->firstOrFail(); $this->assertClean($page->body);
        $t->get('/admin/pages/'.$page->id)->assertInertia(fn (Assert $p)=>$p->component('Admin/PageEdit')->where('page.id',$page->id)->has('page.body')->has('page.slug')->has('page.title'));
        $t->put('/admin/pages/'.$page->id,['title'=>'Policy 2','slug'=>'policy','body'=>self::HOSTILE.'<p>more</p>'])->assertRedirect();
        $this->assertSame('Policy 2',$page->fresh()->title); $this->assertClean($page->fresh()->body);
        $this->get('/pages/policy')->assertInertia(fn (Assert $p)=>$p->where('page.title','Policy 2'));
        $this->assertClean(CmsPage::whereSlug('policy')->value('body'));
        $t->delete('/admin/pages/'.$page->id)->assertRedirect(); $this->assertModelMissing($page);
        foreach (['cms_page_created','cms_page_updated','cms_page_deleted'] as $a) $this->assertDatabaseHas('activity_logs',['action'=>$a]);
        $this->assertStringNotContainsString('script',json_encode(ActivityLog::pluck('properties')));
        $this->assertStringNotContainsString('alert',json_encode(ActivityLog::all()->toArray()));
    }
    public function test_unsanitized_output_is_still_clean_for_legacy_rows(): void {
        CmsPage::factory()->create(['slug'=>'legacy','body'=>self::HOSTILE]);
        $this->get('/pages/legacy')->assertInertia(fn (Assert $p)=>$p->where('page.body',fn ($b)=>!preg_match('/<script|onclick|onmouseover|javascript:|<iframe|<img/i',$b)));
    }
    public function test_page_slug_validation(): void {
        CmsPage::factory()->create(['slug'=>'taken']); $t=$this->as('research_admin');
        $t->post('/admin/pages',['title'=>'A','slug'=>'taken','body'=>'x'])->assertSessionHasErrors('slug');
        foreach (['Bad Slug','UPPER','a_b','activity-x','../x',''] as $s) $t->post('/admin/pages',['title'=>'A','slug'=>$s,'body'=>'x'])->assertSessionHasErrors('slug');
        $t->post('/admin/pages',['title'=>'','slug'=>'ok','body'=>''])->assertSessionHasErrors(['title','body']);
        $this->assertDatabaseMissing('cms_pages',['slug'=>'ok']);
    }
    public function test_seeded_nav_pages_cannot_be_deleted_or_renamed(): void {
        $t=$this->as('research_admin');
        foreach (CmsPage::PROTECTED_SLUGS as $slug) { $p=CmsPage::factory()->create(['slug'=>$slug]); $t->delete('/admin/pages/'.$p->id)->assertForbidden(); $this->assertModelExists($p); }
        $p=CmsPage::whereSlug('about-us')->first();
        $t->put('/admin/pages/'.$p->id,['title'=>'About','slug'=>'about','body'=>'x'])->assertSessionHasErrors('slug'); $this->assertSame('about-us',$p->fresh()->slug);
        $t->put('/admin/pages/'.$p->id,['title'=>'About new','slug'=>'about-us','body'=>'<p>x</p>'])->assertSessionHasNoErrors(); $this->assertSame('About new',$p->fresh()->title);
    }
    public function test_news_crud_sanitized_and_logged(): void {
        $t=$this->as('research_admin');
        $t->post('/admin/news',['title'=>'N','excerpt'=>'<b>Short</b>','body'=>self::HOSTILE,'published_at'=>'2025-01-01 10:00:00'])->assertRedirect();
        $n=News::firstOrFail(); $this->assertClean($n->body); $this->assertSame('Short',$n->excerpt);
        $t->get('/admin/news/'.$n->id)->assertInertia(fn (Assert $p)=>$p->component('Admin/NewsEdit')->where('news.id',$n->id)->hasAll(['news.title','news.excerpt','news.body','news.published_at']));
        $t->put('/admin/news/'.$n->id,['title'=>'N2','excerpt'=>'e','body'=>self::HOSTILE,'published_at'=>null])->assertRedirect(); $this->assertNull($n->fresh()->published_at); $this->assertClean($n->fresh()->body);
        $t->post('/admin/news',['title'=>'N','excerpt'=>'e','body'=>'b','published_at'=>'not a date'])->assertSessionHasErrors('published_at');
        $t->delete('/admin/news/'.$n->id)->assertRedirect(); $this->assertModelMissing($n);
        foreach (['news_created','news_updated','news_deleted'] as $a) $this->assertDatabaseHas('activity_logs',['action'=>$a]);
        $this->assertStringNotContainsString('alert',json_encode(ActivityLog::all()->toArray()));
    }
    public function test_activity_crud_appears_on_home(): void {
        $t=$this->as('research_admin');
        $t->post('/admin/activities',['title'=>'Open day','body'=>self::HOSTILE])->assertRedirect();
        $a=CmsPage::where('slug','like','activity-%')->firstOrFail(); $this->assertClean($a->body);
        $t->get('/admin/activities/'.$a->id)->assertInertia(fn (Assert $p)=>$p->component('Admin/ActivityEdit')->where('activity.id',$a->id)->hasAll(['activity.title','activity.body']));
        $t->put('/admin/activities/'.$a->id,['title'=>'Open day 2','body'=>'<p>Hi</p>'])->assertRedirect(); $this->assertSame('activity-',substr($a->fresh()->slug,0,9));
        $this->get('/')->assertInertia(fn (Assert $p)=>$p->where('activities.0.title','Open day 2'));
        $t->delete('/admin/activities/'.$a->id)->assertRedirect(); $this->assertModelMissing($a);
        $normal=CmsPage::factory()->create(['slug'=>'normal']); $t->put('/admin/activities/'.$normal->id,['title'=>'x','body'=>'y'])->assertNotFound();
        foreach (['activity_created','activity_updated','activity_deleted'] as $x) $this->assertDatabaseHas('activity_logs',['action'=>$x]);
    }
    public function test_volumes_and_issues(): void {
        $t=$this->as('research_admin');
        $t->post('/admin/volumes',['number'=>3,'year'=>2025])->assertRedirect(); $v=Volume::firstOrFail();
        $t->post('/admin/volumes',['number'=>3,'year'=>2026])->assertSessionHasErrors('number');
        $t->post('/admin/issues',['volume_id'=>$v->id,'number'=>1,'year'=>2025])->assertRedirect(); $i=Issue::firstOrFail();
        $t->post('/admin/issues',['volume_id'=>$v->id,'number'=>1,'year'=>2025])->assertSessionHasErrors('number');
        $t->post('/admin/issues',['volume_id'=>999,'number'=>2,'year'=>2025])->assertSessionHasErrors('volume_id');
        $t->post('/admin/issues',['volume_id'=>$v->id,'number'=>2,'year'=>2025])->assertRedirect(); $j=Issue::where('number',2)->firstOrFail();
        $t->put('/admin/issues/'.$j->id,['number'=>1,'year'=>2025])->assertSessionHasErrors('number');
        $t->put('/admin/issues/'.$j->id,['number'=>2,'year'=>2026])->assertSessionHasNoErrors(); $this->assertSame(2026,$j->fresh()->year);
        $t->put('/admin/issues/'.$i->id,['number'=>1,'year'=>2025])->assertSessionHasNoErrors();
        foreach (['volume_created','issue_created','issue_updated'] as $x) $this->assertDatabaseHas('activity_logs',['action'=>$x]);
    }
}
