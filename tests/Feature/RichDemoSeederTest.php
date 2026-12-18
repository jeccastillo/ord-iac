<?php
namespace Tests\Feature;
use App\Models\{CmsPage,Manuscript,News,User};
use Database\Seeders\RichDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class RichDemoSeederTest extends TestCase {
    use RefreshDatabase;
    public function test_idempotent_rich_data_and_unread_notifications_are_preserved(): void {
        Storage::fake('local'); User::factory()->create(['email'=>'author@example.test']); $eic=User::factory()->create(['email'=>'eic@example.test']);
        (new RichDemoSeeder())->run(); (new RichDemoSeeder())->run();
        $this->assertSame(4,News::count()); $this->assertSame(3,CmsPage::where('slug','like','activity-demo-%')->count());
        $papers=Manuscript::where('title','like','Demo research %')->get(); $this->assertCount(6,$papers);
        $this->assertSame(2,$papers->pluck('issue_id')->unique()->count());
        $this->assertSame(6,$eic->notifications()->count()); $this->assertSame(6,$eic->unreadNotifications()->count());
        foreach ($papers as $paper) { $this->assertNotNull($paper->authors()->first()->affiliation); $this->assertTrue($paper->statusHistory()->where('to_status','accepted')->exists()); }
        $this->get('/')->assertOk()->assertInertia(fn ($p)=>$p->has('news',4)->has('activities',3));
        $eic->notifications()->first()->markAsRead(); (new RichDemoSeeder())->run();
        $this->assertSame(6,$eic->notifications()->count()); $this->assertSame(5,$eic->unreadNotifications()->count());
    }
    public function test_rich_demo_seeder_does_nothing_in_production(): void {
        $previous=$this->app['env']; $this->app['env']='production';
        try { (new RichDemoSeeder())->run(); $this->assertDatabaseCount('news',0); $this->assertDatabaseCount('cms_pages',0); $this->assertDatabaseCount('manuscripts',0); $this->assertDatabaseCount('notifications',0); } finally { $this->app['env']=$previous; }
    }
}
