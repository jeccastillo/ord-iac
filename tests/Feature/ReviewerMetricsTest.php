<?php
namespace Tests\Feature;
use App\Models\{Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class ReviewerMetricsTest extends TestCase {
    use RefreshDatabase;
    private function reviewer(): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>'reviewer'],['name'=>'Reviewer'])); return $u; }
    public function test_average_uses_acceptance_or_creation_and_excludes_other_reviewers(): void {
        $this->travelTo(now()->startOfSecond()); $reviewer=$this->reviewer(); $other=$this->reviewer();
        ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'accepted_at'=>now()->subDays(3),'completed_at'=>now()->subDay()]);
        ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'accepted_at'=>null,'created_at'=>now()->subDays(4),'completed_at'=>now()->subDay()]);
        ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'completed_at'=>null]);
        ReviewAssignment::factory()->create(['reviewer_id'=>$other->id,'accepted_at'=>now()->subDays(100),'completed_at'=>now()]);
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer')->assertOk()->assertInertia(fn (Assert $p)=>$p->where('metrics.average_turnaround_days',2.5));
        $eic=User::factory()->create(); $eic->roles()->attach(Role::firstOrCreate(['slug'=>'eic'],['name'=>'Eic'])); $paper=Manuscript::factory()->create();
        $response=$this->actingAs($eic)->withSession(['active_role'=>'eic'])->get('/eic/manuscripts/'.$paper->id)->assertOk();
        $suggestions=$response->viewData('page')['props']['reviewerSuggestions'];
        $this->assertSame(2.5,collect($suggestions)->firstWhere('id',$reviewer->id)['avg_turnaround']);
    }
    public function test_average_is_null_with_no_completed_assignments(): void {
        $reviewer=$this->reviewer(); ReviewAssignment::factory()->create(['reviewer_id'=>$reviewer->id,'completed_at'=>null]);
        $this->actingAs($reviewer)->withSession(['active_role'=>'reviewer'])->get('/reviewer')->assertOk()->assertInertia(fn (Assert $p)=>$p->where('metrics.average_turnaround_days',null));
    }
}
