<?php
namespace Tests\Feature;
use App\Models\{Issue,Manuscript,ManuscriptAuthor,Volume};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class BookOfAbstractsTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['inertia.testing.ensure_pages_exist'=>false]); }
    private function paper(Issue $i, array $a=[]): Manuscript { $m=Manuscript::factory()->create($a+['issue_id'=>$i->id,'status'=>'published','published_at'=>now()->subDay()]); ManuscriptAuthor::factory()->create(['manuscript_id'=>$m->id,'name'=>'Ada','email'=>'secret-author@example.test']); return $m; }
    public function test_lists_only_published_articles_grouped_newest_first_without_private_data(): void {
        $v1=Volume::factory()->create(['number'=>1,'year'=>2024]); $v2=Volume::factory()->create(['number'=>2,'year'=>2025]);
        $old=Issue::factory()->create(['volume_id'=>$v1->id,'number'=>1,'year'=>2024]); $new=Issue::factory()->create(['volume_id'=>$v2->id,'number'=>1,'year'=>2025]);
        $this->paper($old,['title'=>'Old paper']); $a=$this->paper($new,['title'=>'New paper']);
        foreach (['draft','copyediting','ready_for_publication','accepted','submitted'] as $s) $this->paper($new,['title'=>'Hidden '.$s,'status'=>$s]);
        $this->paper($new,['title'=>'Hidden future','published_at'=>now()->addDay()]);
        $empty=Issue::factory()->create(['volume_id'=>$v2->id,'number'=>2,'year'=>2025]); $this->paper($empty,['title'=>'Hidden null','status'=>'accepted']);
        $res=$this->get('/book-of-abstracts')->assertOk()->assertInertia(fn (Assert $p)=>$p->component('Public/BookOfAbstracts')->has('issues',2)
            ->where('issues.0.volume',2)->where('issues.0.year',2025)->where('issues.1.volume',1)
            ->has('issues.0.articles',1,fn ($x)=>$x->where('id',$a->id)->where('title','New paper')->hasAll(['abstract','keywords','authors.0.name','authors.0.affiliation'])->missing('doi')->etc()));
        $json=json_encode($res->viewData('page')['props']);
        $this->assertStringNotContainsString('Hidden',$json);
        foreach (['secret-author','@example.test','published_pdf','"path"','"email"','reviewer','language_editor'] as $leak) $this->assertStringNotContainsString($leak,$json);
    }
    public function test_page_is_public(): void { $this->get('/book-of-abstracts')->assertOk(); }
}
