<?php
namespace Tests\Feature\Security;

use App\Models\{Manuscript,ReviewAssignment,Role,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Auth,Hash,Notification,Storage};
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SsoPdfNotificationSecurityTest extends TestCase
{
    use RefreshDatabase;
    private ?string $root=null;
    protected function setUp(): void { parent::setUp(); config(['services.iacademy_domain'=>'iacademy.edu.ph','services.google.client_id'=>'client','services.google.client_secret'=>'secret','services.google.redirect'=>'https://example.test/callback']); }
    protected function tearDown(): void { if ($this->root) (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->root); parent::tearDown(); }
    private function user(string $role): User { $u=User::factory()->create(); $u->roles()->attach(Role::firstOrCreate(['slug'=>$role],['name'=>$role])); return $u; }
    private function privateDisk(): void { $this->root=sys_get_temp_dir().DIRECTORY_SEPARATOR.'ord-pdf-'.bin2hex(random_bytes(8)); Storage::set('local',Storage::build(['driver'=>'local','root'=>$this->root,'throw'=>true])); }
    private function socialIdentity(): void { $identity=(new SocialUser)->setRaw(['email_verified'=>true])->map(['id'=>'trusted-provider-id','name'=>'Legitimate user','email'=>'victim@iacademy.edu.ph']); $driver=\Mockery::mock(); $driver->shouldReceive('user')->once()->andReturn($identity); Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver); }
    public function test_institutional_email_password_registration_is_rejected(): void {
        Notification::fake();
        $this->post('/register',['name'=>'Attacker','email'=>'victim@iacademy.edu.ph','password'=>'attackerpassword123','password_confirmation'=>'attackerpassword123'])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users',['email'=>'victim@iacademy.edu.ph']);
    }
    public function test_sso_callback_does_not_preserve_attackers_password_on_existing_account(): void {
        Notification::fake();
        $this->post('/register',['name'=>'Attacker','email'=>'victim@iacademy.edu.ph','password'=>'attackerpassword123','password_confirmation'=>'attackerpassword123']);
        $account=User::where('email','victim@iacademy.edu.ph')->first();
        // Simulate an existing legacy account once institutional registration is blocked.
        if (!$account) $account=User::factory()->create(['email'=>'victim@iacademy.edu.ph','password'=>Hash::make('attackerpassword123'),'email_verified_at'=>null]);
        Auth::logout(); $this->socialIdentity();
        $this->get('/auth/google/callback')->assertRedirect('/dashboard'); $this->assertAuthenticated();
        $account->refresh();
        $this->assertFalse(Hash::check('attackerpassword123',$account->password), 'The pre-existing attacker password remains valid after the SSO callback.');
    }
    public static function pdfCases(): array { return [ 'draft'=>['draft',-1,'published_pdf','application/pdf',404], 'future'=>['published',1,'published_pdf','application/pdf',404], 'identified'=>['published',-1,'identified','application/pdf',404], 'anonymized'=>['published',-1,'anonymized','application/pdf',404], 'wrong mime'=>['published',-1,'published_pdf','text/plain',404], 'public'=>['published',-1,'published_pdf','application/pdf',200] ]; }
    #[DataProvider('pdfCases')]
    public function test_pdf_route_requires_published_article_and_explicit_public_pdf(string $status,int $days,string $kind,string $mime,int $expected): void {
        $this->privateDisk(); $paper=Manuscript::factory()->create(['status'=>$status,'published_at'=>now()->addDays($days)]);
        Storage::disk('local')->put('content.pdf','pdf marker');
        $paper->files()->create(['kind'=>$kind,'version'=>1,'path'=>'content.pdf','original_name'=>'content.pdf','mime_type'=>$mime,'uploaded_by'=>$paper->user_id]);
        $this->get('/articles/'.$paper->id.'/pdf')->assertStatus($expected);
    }
    public static function linkRoles(): array { return [['author'],['reviewer'],['eic']]; }
    #[DataProvider('linkRoles')]
    public function test_notification_links_obey_item_access_and_notification_ownership(string $role): void {
        $recipient=$this->user($role); $other=$this->user('author'); $own=Manuscript::factory()->create(['user_id'=>$role==='author'?$recipient->id:$other->id]); $foreign=Manuscript::factory()->create(['user_id'=>$other->id]);
        if ($role==='reviewer') $assignment=ReviewAssignment::factory()->create(['submission_id'=>$own->id,'reviewer_id'=>$recipient->id]);
        foreach ([['own',$own],['foreign',$foreign]] as [$label,$paper]) $recipient->notifications()->create(['id'=>(string)\Illuminate\Support\Str::uuid(),'type'=>'test','data'=>['title'=>$label,'manuscript_id'=>$paper->id]]);
        $other->notifications()->create(['id'=>(string)\Illuminate\Support\Str::uuid(),'type'=>'test','data'=>['title'=>'other-users-notification','manuscript_id'=>$foreign->id]]);
        $response=$this->actingAs($recipient)->withSession(['active_role'=>$role])->get('/notifications')->assertOk()->assertDontSee('other-users-notification');
        $items=collect($response->viewData('page')['props']['notifications']['data'])->keyBy('title');
        $expected=match($role) {'author'=>route('author.manuscripts.show',$own,false),'reviewer'=>route('reviewer.review.show',$assignment,false),'eic'=>route('eic.manuscripts.show',$own,false)};
        $this->assertSame($expected,$items['own']['url']);
        if ($role==='eic') $this->assertSame(route('eic.manuscripts.show',$foreign,false),$items['foreign']['url']); else $this->assertNull($items['foreign']['url']);
    }
}

