<?php
namespace Tests\Feature;
use App\Models\{ExpertiseTag,Issue,Manuscript,Role,User,Volume};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class PhaseTwoPropsTest extends TestCase {
    use RefreshDatabase;
    private function role(string $slug): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>$slug],['name'=>$slug])); return $user; }
    public function test_article_related_and_archive_props_only_show_published_content(): void {
        ExpertiseTag::factory()->create(['name'=>'Science']); $issue=Issue::factory()->create(['volume_id'=>Volume::factory()->create()->id]);
        $main=Manuscript::factory()->create(['issue_id'=>$issue->id,'subject_area'=>'Science','article_type'=>'original_research','status'=>'published','submitted_at'=>now()->subDays(10),'published_at'=>now()->subDay()]);
        $main->authors()->create(['name'=>'Writer','affiliation'=>'University']); $main->statusHistory()->create(['to_status'=>'accepted']);
        $main->files()->create(['uploaded_by'=>$main->user_id,'kind'=>'published_pdf','version'=>1,'path'=>'public.pdf','original_name'=>'public.pdf','mime_type'=>'application/pdf']);
        for ($i=0;$i<4;$i++) Manuscript::factory()->create(['issue_id'=>$issue->id,'status'=>'published','published_at'=>now()->subDay()]);
        $private=Manuscript::factory()->create(['issue_id'=>$issue->id,'title'=>'PRIVATE DRAFT','status'=>'draft']);
        $future=Manuscript::factory()->create(['issue_id'=>$issue->id,'title'=>'FUTURE PAPER','status'=>'published','published_at'=>now()->addDay()]);
        $this->get('/articles/'.$main->id)->assertOk()->assertDontSee('PRIVATE DRAFT')->assertDontSee('FUTURE PAPER')->assertInertia(fn (Assert $p)=>$p->where('article.subject_area','Science')->where('article.article_type_label','Original research')->where('article.authors.0.name','Writer')->where('article.authors.0.affiliation','University')->where('article.received_at',$main->submitted_at->toISOString())->where('article.accepted_at',fn ($date)=>is_string($date))->has('related',3));
        $this->get('/archive?subject_area=Science')->assertInertia(fn (Assert $p)=>$p->where('filters.subject_area','Science')->has('subjectAreas')->where('issues.0.articles.0.id',$main->id)->where('issues.0.articles.0.pdf_url',route('article.pdf',$main->id)));
    }
    public function test_author_receives_only_everyone_comments_and_revision_deadline(): void {
        Notification::fake(); $author=$this->role('author'); $eic=$this->role('eic'); $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'under_review','submitted_at'=>now()->subDay()]);
        foreach (['everyone','reviewers','confidential','staff'] as $v) $paper->comments()->create(['user_id'=>$eic->id,'visibility'=>$v,'body'=>'marker-'.$v]);
        $due=now()->addDays(10)->toDateString();
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'major_revisions','revision_deadline'=>$due])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('decisions',['submission_id'=>$paper->id,'revision_due_at'=>$due]);
        $this->actingAs($author)->withSession(['active_role'=>'author'])->get('/author')->assertInertia(fn (Assert $p)=>$p->where('manuscripts.0.reference',sprintf('ORD-ART-%s-%03d',$paper->submitted_at->format('Y'),$paper->id))->where('manuscripts.0.submitted_at',$paper->submitted_at->toISOString()));
        $this->get('/author/manuscripts/'.$paper->id)->assertDontSee('marker-reviewers')->assertDontSee('marker-confidential')->assertDontSee('marker-staff')->assertInertia(fn (Assert $p)=>$p->has('manuscript.reviewComments',0)->where('manuscript.comments.0.body','marker-everyone')->where('manuscript.decision.revision_due_at',$due));
    }
    public function test_deadline_must_be_future_and_only_on_revision_decisions(): void {
        $eic=$this->role('eic'); $paper=Manuscript::factory()->create(['status'=>'under_review']);
        $this->actingAs($eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'minor_revisions','revision_deadline'=>now()->subDay()->toDateString()])->assertSessionHasErrors('revision_deadline');
        $this->post('/eic/manuscripts/'.$paper->id.'/decide',['decision'=>'accept','revision_deadline'=>now()->addDay()->toDateString()])->assertSessionHasErrors('revision_deadline');
        $this->assertDatabaseCount('decisions',0);
    }
}

