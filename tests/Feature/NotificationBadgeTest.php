<?php
namespace Tests\Feature;
use App\Models\User;
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class NotificationBadgeTest extends TestCase {
    use RefreshDatabase;
    public function test_badge_updates_on_notification_response_and_only_marks_own_notifications_read(): void {
        $user=User::factory()->create(); $other=User::factory()->create();
        $user->notify(new StatusChanged('One','submitted')); $user->notify(new StatusChanged('Two','submitted')); $other->notify(new StatusChanged('Other','submitted'));
        $this->actingAs($user)->get('/')->assertInertia(fn (Assert $p)=>$p->where('unreadNotifications',2));
        $this->get('/notifications')->assertInertia(fn (Assert $p)=>$p->where('unreadNotifications',0));
        $this->assertSame(0,$user->unreadNotifications()->count()); $this->assertSame(1,$other->unreadNotifications()->count());
        $this->get('/')->assertInertia(fn (Assert $p)=>$p->where('unreadNotifications',0));
        $this->actingAs($other)->get('/')->assertInertia(fn (Assert $p)=>$p->where('unreadNotifications',1));
    }
}
