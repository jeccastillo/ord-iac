<?php
namespace App\Http\Controllers;
use App\Models\{Role,SocialIdentity,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
class SsoController extends Controller {
    private function checkProvider(string $provider): void { abort_unless(in_array($provider,['google','microsoft'],true),404); abort_unless(config('services.iacademy_domain') && config("services.$provider.client_id") && config("services.$provider.client_secret") && config("services.$provider.redirect"),503); }
    public function redirect(string $provider) { $this->checkProvider($provider); return Socialite::driver($provider)->redirect(); }
    public function callback(Request $request,string $provider) {
        $this->checkProvider($provider); $identity=Socialite::driver($provider)->user();
        $email=strtolower(trim((string)$identity->getEmail())); $domain=strtolower(trim((string)config('services.iacademy_domain'))); $providerId=(string)$identity->getId();
        abort_unless(filter_var($email,FILTER_VALIDATE_EMAIL) && substr(strrchr($email,'@') ?: '',1) === $domain,403);
        if ($provider === 'google') abort_unless(($identity->user['email_verified'] ?? false) === true,403);
        abort_unless($providerId !== '' && strlen($providerId)<=255,403);
        $user=DB::transaction(function () use ($identity,$email,$provider,$providerId) {
            $linked=SocialIdentity::where('provider',$provider)->where('provider_id',$providerId)->lockForUpdate()->first();
            if ($linked) return User::whereKey($linked->user_id)->lockForUpdate()->firstOrFail();
            $user=User::where('email',$email)->lockForUpdate()->first();
            if (!$user) { $user=User::create(['name'=>$identity->getName() ?: $email,'email'=>$email,'password'=>Str::random(64)]); $role=Role::firstOrCreate(['slug'=>'author'],['name'=>'Author']); $user->roles()->attach($role); }
            else {
                abort_if(SocialIdentity::where('user_id',$user->id)->exists(),403,'Account is already linked to another identity.');
                if (!$user->hasVerifiedEmail()) {
                    $user->forceFill(['password'=>Str::random(64),'remember_token'=>Str::random(60),'auth_session_version'=>$user->auth_session_version+1]);
                    DB::table(config('auth.passwords.users.table','password_reset_tokens'))->where('email',$user->email)->delete();
                    if (config('session.driver') === 'database') DB::connection(config('session.connection'))->table(config('session.table','sessions'))->where('user_id',$user->id)->delete();
                }
            }
            $user->forceFill(['email_verified_at'=>$user->email_verified_at ?? now()])->save();
            SocialIdentity::create(['user_id'=>$user->id,'provider'=>$provider,'provider_id'=>$providerId]);
            return $user;
        });
        Auth::login($user); $request->session()->regenerate(); $request->session()->put('active_role',$user->roles()->value('slug'));
        return \App\Support\SafeIntendedRedirect::to($request);
    }
}

