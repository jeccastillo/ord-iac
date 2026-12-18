<?php
namespace Tests\Feature;
use App\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class PublicPagesTest extends TestCase {
    use RefreshDatabase;
    public function test_cms_markup_is_safe_when_rendered_as_html(): void {
        CmsPage::factory()->create(['slug'=>'about-us','body'=>'<img src=x onerror=alert(1)><script>alert(2)</script><p>Safe & sound</p>']);
        $this->get('/pages/about-us')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Page')->where('page.body','<p>Safe &amp; sound</p>'));
    }
    public function test_safe_markup_and_links_are_preserved_and_dangerous_attributes_removed(): void {
        $html='<h2 onclick="alert(1)">Heading</h2><p><strong>Bold</strong> <em>emphasis</em><br><a href="https://example.org" onmouseover="bad()">safe</a><a href="javascript:alert(1)">bad</a><a href="mailto:person@example.org">mail</a></p><ul><li>One</li></ul><ol><li>Two</li></ol><blockquote>Quote</blockquote><h3>Subheading</h3>';
        CmsPage::factory()->create(['slug'=>'safe','body'=>$html]);
        $this->get('/pages/safe')->assertOk()->assertInertia(fn (Assert $page)=>$page->component('Public/Page')->where('page.body','<h2>Heading</h2><p><strong>Bold</strong> <em>emphasis</em><br><a href="https://example.org">safe</a><a>bad</a><a href="mailto:person@example.org">mail</a></p><ul><li>One</li></ul><ol><li>Two</li></ol><blockquote>Quote</blockquote><h3>Subheading</h3>'));
    }
    public function test_home_uses_public_component(): void {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home')->has('news')->has('latestArticles')->has('activities'));
    }
}


