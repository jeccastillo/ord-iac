<?php
namespace Tests\Feature\Security;

use App\Models\{Manuscript, ReviewAssignment, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentFlowVisibilityTest extends TestCase
{
    use RefreshDatabase;
    private User $author;
    private User $eic;
    private User $reviewer;
    private User $staff;
    private Manuscript $paper;
    private ReviewAssignment $assignment;

    private function userWithRole(string $role): User
    {
        $user=User::factory()->create();
        $user->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role]));
        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->author=$this->userWithRole('author');
        $this->eic=$this->userWithRole('eic');
        $this->reviewer=$this->userWithRole('reviewer');
        $this->staff=$this->userWithRole('research_admin');
        $this->paper=Manuscript::factory()->create(['user_id'=>$this->author->id,'status'=>'under_review']);
        $this->assignment=ReviewAssignment::factory()->create(['submission_id'=>$this->paper->id,'reviewer_id'=>$this->reviewer->id]);
        foreach (['everyone','reviewers','confidential','staff'] as $visibility) {
            $this->actingAs($this->eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$this->paper->id.'/comments',['body'=>'VIS-'.$visibility,'visibility'=>$visibility])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame(['everyone','reviewers','confidential','staff'],$this->paper->comments()->orderBy('id')->get()->map(fn ($c)=>$c->visibility->value)->all());
        $this->actingAs($this->reviewer)->withSession(['active_role'=>'reviewer'])->post('/reviewer/assignments/'.$this->assignment->id,['scores'=>['originality'=>4,'methodology'=>4,'clarity'=>4,'literature'=>4],'comments_to_authors'=>'Author feedback','comments_confidential'=>'CONFIDENTIAL-MARKER','recommendation'=>'major_revisions'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->eic)->withSession(['active_role'=>'eic'])->post('/eic/manuscripts/'.$this->paper->id.'/decide',['decision'=>'major_revisions','comments'=>'Please revise'])->assertRedirect()->assertSessionHasNoErrors();
    }
    public function test_author_manuscript_hides_restricted_comments_and_review(): void
    {
        $response=$this->actingAs($this->author)->withSession(['active_role'=>'author'])->get('/author/manuscripts/'.$this->paper->id)->assertOk()->assertSee('VIS-everyone');
        foreach (['VIS-reviewers','VIS-confidential','VIS-staff','CONFIDENTIAL-MARKER'] as $marker) $response->assertDontSee($marker);
    }
    public function test_author_notifications_never_include_comment_text_in_body_or_url(): void
    {
        $response=$this->actingAs($this->author)->withSession(['active_role'=>'author'])->get('/notifications')->assertOk();
        $notifications=$response->viewData('page')['props']['notifications']['data'];
        $this->assertNotEmpty($notifications);
        foreach ($notifications as $notification) {
            foreach (['VIS-everyone','VIS-reviewers','VIS-confidential','VIS-staff','CONFIDENTIAL-MARKER'] as $marker) {
                $this->assertStringNotContainsString($marker, $notification['body'] ?? '');
                $this->assertStringNotContainsString($marker, $notification['url'] ?? '');
            }
        }
    }
    public function test_reviewer_sees_permitted_comments_without_restricted_comments(): void
    {
        $response=$this->actingAs($this->reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer/assignments/'.$this->assignment->id)->assertOk();
        foreach (['VIS-confidential','VIS-staff'] as $marker) $response->assertDontSee($marker);
        $response->assertSee('VIS-everyone')->assertSee('VIS-reviewers');
    }
    public function test_eic_sees_all_comments_and_confidential_review(): void
    {
        $response=$this->actingAs($this->eic)->withSession(['active_role'=>'eic'])->get('/eic/manuscripts/'.$this->paper->id)->assertOk();
        foreach (['VIS-everyone','VIS-reviewers','VIS-confidential','VIS-staff','CONFIDENTIAL-MARKER'] as $marker) $response->assertSee($marker);
    }
    public function test_staff_without_manuscript_access_cannot_read_comments_or_review(): void
    {
        $this->actingAs($this->staff)->withSession(['active_role'=>'research_admin'])->get('/eic/manuscripts/'.$this->paper->id)->assertForbidden();
        $this->get('/author/manuscripts/'.$this->paper->id)->assertForbidden();
        $this->get('/reviewer/assignments/'.$this->assignment->id)->assertForbidden();
    }
}
