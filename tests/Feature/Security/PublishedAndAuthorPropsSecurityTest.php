<?php
namespace Tests\Feature\Security;

use App\Models\{Issue,Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishedAndAuthorPropsSecurityTest extends TestCase
{
    use RefreshDatabase;
    private function author(): User { $user=User::factory()->create(); $user->roles()->attach(Role::firstOrCreate(['slug'=>'author'],['name'=>'Author'])); return $user; }
    private function authorPage(User $user, Manuscript $paper): array { $r=$this->actingAs($user)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$paper->id)->assertOk(); return $r->viewData('page'); }
    private function review(Manuscript $paper, bool $completed): void {
        $reviewer=User::factory()->create(['name'=>'SecretReviewerName','email'=>($completed ? 'secret-reviewer@example.test' : 'secret-second@example.test')]);
        $assignment=ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id,'completed_at'=>$completed ? now() : null]);
        $assignment->review()->create(['scores'=>['originality'=>5,'methodology'=>4],'comments_to_authors'=>$completed ? 'AuthorVisibleFeedback' : 'UnfinishedFeedback','comments_confidential'=>'SecretReviewText','recommendation'=>'major_revisions']);
    }
    public function test_author_page_exposes_only_completed_author_feedback_after_decision(): void {
        $author=$this->author(); $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'major_revisions','submitted_at'=>now()->subDay()]);
        $this->review($paper,true); $this->review($paper,false);
        $paper->decisions()->create(['user_id'=>$author->id,'decision'=>'major_revisions','notes'=>'Decision note','revision_due_at'=>now()->addDays(5)]);
        foreach (['everyone','reviewers','confidential','staff'] as $v) $paper->comments()->create(['user_id'=>$author->id,'visibility'=>$v,'body'=>'NoteMarker_'.$v]);
        $page=$this->authorPage($author,$paper); $json=json_encode($page,JSON_THROW_ON_ERROR);
        foreach (['SecretReviewerName','secret-reviewer@example.test','SecretReviewText','UnfinishedFeedback','NoteMarker_reviewers','NoteMarker_confidential','NoteMarker_staff','"scores"','"recommendation"','"reviewer_id"','"review_assignment_id"','"comments_confidential"'] as $secret) $this->assertStringNotContainsString($secret,$json);
        $data=$page['props']['manuscript']; $reviews=collect($data['reviewComments'])->toArray();
        $this->assertCount(1,$reviews); $this->assertSame('Reviewer 1',$reviews[0]['reviewer_label']); $this->assertSame('AuthorVisibleFeedback',$reviews[0]['comments_to_authors']);
        $this->assertStringContainsString('NoteMarker_everyone',$json); $this->assertNotEmpty($data['decision']['revision_due_at']);
        $dashboard=$this->get('/author')->assertOk()->viewData('page');
        $row=collect($dashboard['props']['manuscripts'])->firstWhere('id',$paper->id);
        $this->assertNotNull($row); $this->assertNotEmpty($row['reference']); $this->assertNotEmpty($row['submitted_at']);
    }
    public function test_author_receives_no_review_comments_before_a_decision(): void {
        $author=$this->author(); $paper=Manuscript::factory()->create(['user_id'=>$author->id,'status'=>'under_review']); $this->review($paper,true);
        $page=$this->authorPage($author,$paper); $this->assertSame([],$page['props']['manuscript']['reviewComments']); $this->assertStringNotContainsString('AuthorVisibleFeedback',json_encode($page,JSON_THROW_ON_ERROR));
    }
    private function paper(Issue $issue,string $title,string $status,$publishedAt): Manuscript {
        $paper=Manuscript::factory()->create(['issue_id'=>$issue->id,'title'=>$title,'status'=>$status,'published_at'=>$publishedAt,'subject_area'=>'Physics']);
        $paper->authors()->create(['name'=>'Public Author','email'=>'private-author@example.test','affiliation'=>'Research Institute']);
        $paper->files()->create(['kind'=>'identified','version'=>1,'path'=>'secret/private-file.pdf','original_name'=>'private-file.pdf','mime_type'=>'application/pdf','uploaded_by'=>$paper->user_id]);
        return $paper;
    }
    public function test_public_article_archive_and_related_exclude_unpublished_and_private_data(): void {
        $issue=Issue::factory()->create(); $public=$this->paper($issue,'PublicMain','published',now()->subDays(2)); $this->paper($issue,'PublicRelated','published',now()->subDay());
        $draft=$this->paper($issue,'SecretDraft','draft',now()->subDay()); $future=$this->paper($issue,'SecretFuture','published',now()->addDay()); $unpublished=$this->paper($issue,'SecretSubmitted','submitted',now()->subDay());
        foreach (['/articles/'.$public->id,'/archive?subject_area=Physics','/'] as $url) {
            $page=$this->get($url)->assertOk()->viewData('page'); $json=json_encode($page,JSON_THROW_ON_ERROR);
            foreach (['SecretDraft','SecretFuture','SecretSubmitted','private-author@example.test','secret/private-file.pdf','private-file.pdf'] as $secret) $this->assertStringNotContainsString($secret,$json);
            $this->assertStringContainsString('PublicMain',$json);
            if (str_starts_with($url,'/articles/')) { $this->assertStringContainsString('PublicRelated',$json); $this->assertSame('Research Institute',$page['props']['article']['authors'][0]['affiliation']); }
        }
        foreach ([$draft,$future,$unpublished] as $paper) $this->get('/articles/'.$paper->id)->assertNotFound();
    }
    public function test_public_pdf_url_requires_published_pdf_kind_and_mime(): void {
        $issue=Issue::factory()->create(); $paper=$this->paper($issue,'PublicPdfTest','published',now()->subDay());
        $this->assertNull($this->get('/articles/'.$paper->id)->assertOk()->viewData('page')['props']['article']['pdf_url']);
        $file=$paper->files()->create(['kind'=>'published_pdf','version'=>1,'path'=>'secret/document.bin','original_name'=>'document.bin','mime_type'=>'text/plain','uploaded_by'=>$paper->user_id]);
        $this->assertNull($this->get('/articles/'.$paper->id)->assertOk()->viewData('page')['props']['article']['pdf_url']);
        $file->update(['mime_type'=>'application/pdf']);
        $this->assertSame(route('article.pdf',$paper->id),$this->get('/articles/'.$paper->id)->assertOk()->viewData('page')['props']['article']['pdf_url']);
        $paper->update(['status'=>'draft']); $this->get('/articles/'.$paper->id)->assertNotFound();
    }
}



