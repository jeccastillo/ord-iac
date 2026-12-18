<?php
namespace Tests\Feature;
use App\Enums\ManuscriptStatus;
use App\Models\{Comment,File,Manuscript,ReviewAssignment,Role,User};
use App\Notifications\StatusChanged;
use App\Policies\{CommentPolicy,FilePolicy,ManuscriptPolicy};
use App\Services\{FileStore,StatusTransition};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Notification,Storage};
use Tests\TestCase;
class BackendSecurityTest extends TestCase {
    use RefreshDatabase;
    private function role(User $user, string $slug): void { $role = Role::firstOrCreate(['slug'=>$slug], ['name'=>$slug]); $user->roles()->attach($role); }
    public function test_transition_records_history_and_notifies_and_rejects_invalid_transition(): void {
        Notification::fake();
        $author = User::factory()->create(); $actor = User::factory()->create();
        $paper = Manuscript::factory()->create(['user_id'=>$author->id]);
        app(StatusTransition::class)->transition($paper, ManuscriptStatus::Submitted, $actor);
        $this->assertSame(ManuscriptStatus::Submitted, $paper->fresh()->status);
        $this->assertDatabaseHas('status_history', ['submission_id'=>$paper->id,'from_status'=>'draft','to_status'=>'submitted']);
        $this->assertDatabaseHas('activity_logs', ['submission_id'=>$paper->id,'action'=>'status_changed']);
        Notification::assertSentTo($author, StatusChanged::class);
        try { app(StatusTransition::class)->transition($paper, ManuscriptStatus::Published, $actor); $this->fail('Invalid transition accepted'); } catch (\DomainException $e) { $this->assertSame(ManuscriptStatus::Submitted, $paper->fresh()->status); }
    }
    public function test_files_are_private_versioned_and_reviewers_only_access_assigned_anonymous_files(): void {
        Storage::fake('local');
        $author = User::factory()->create(); $reviewer = User::factory()->create(); $other = User::factory()->create(); $eic = User::factory()->create();
        $this->role($reviewer, 'reviewer'); $this->role($other, 'reviewer'); $this->role($eic, 'eic');
        $paper = Manuscript::factory()->create(['user_id'=>$author->id]);
        ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        $store = app(FileStore::class);
        $first = $store->store($paper, UploadedFile::fake()->create('paper.pdf', 5, 'application/pdf'), 'anonymized', $author);
        $second = $store->store($paper, UploadedFile::fake()->create('paper.pdf', 5, 'application/pdf'), 'anonymized', $author);
        $identified = $store->store($paper, UploadedFile::fake()->create('named.pdf', 5, 'application/pdf'), 'identified', $author);
        $this->assertSame(2, $second->version); Storage::disk('local')->assertExists($first->path);
        $policy = new FilePolicy(); session(['active_role'=>'reviewer']);
        $this->assertTrue($policy->view($reviewer, $first)); $this->assertFalse($policy->view($reviewer, $identified)); $this->assertFalse($policy->view($other, $first));
        session(['active_role'=>'eic']); $this->assertTrue($policy->view($eic, $identified)); $this->assertFalse($policy->view($reviewer, $identified));
    }
    public function test_comments_and_manuscripts_are_scoped_to_roles_and_assignments(): void {
        $author=User::factory()->create(); $reviewer=User::factory()->create(); $outsider=User::factory()->create(); $eic=User::factory()->create();
        foreach ([[$author,'author'],[$reviewer,'reviewer'],[$outsider,'reviewer'],[$eic,'eic']] as [$user,$role]) $this->role($user,$role);
        $paper=Manuscript::factory()->create(['user_id'=>$author->id]); ReviewAssignment::factory()->create(['submission_id'=>$paper->id,'reviewer_id'=>$reviewer->id]);
        foreach (['everyone','reviewers','confidential','staff'] as $visibility) Comment::factory()->create(['submission_id'=>$paper->id,'visibility'=>$visibility]);
        $this->assertSame(1, Comment::visibleTo($author,'author')->count());
        $this->assertSame(2, Comment::visibleTo($reviewer,'reviewer')->count());
        $this->assertSame(0, Comment::visibleTo($outsider,'reviewer')->count());
        $this->assertSame(4, Comment::visibleTo($eic,'eic')->count());
        $this->assertSame(0, Comment::visibleTo($reviewer,'eic')->count());
        session(['active_role'=>'reviewer']); $this->assertTrue((new ManuscriptPolicy)->view($reviewer,$paper)); $this->assertFalse((new ManuscriptPolicy)->view($outsider,$paper));
        $confidential=Comment::where('visibility','confidential')->first(); $this->assertFalse((new CommentPolicy)->view($reviewer,$confidential));
    }
}
