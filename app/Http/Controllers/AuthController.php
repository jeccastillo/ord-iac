<?php
namespace App\Http\Controllers;
use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
class AuthController extends Controller {
    public function loginPage() { return Inertia::render('Auth/Login', ['status'=>session('status'), 'ssoEnabled'=>collect(['google','microsoft'])->mapWithKeys(fn ($p)=>[$p => (bool) (config('services.iacademy_domain') && config('services.'.$p.'.client_id') && config('services.'.$p.'.client_secret') && config('services.'.$p.'.redirect') && ($p !== 'microsoft' || config('services.microsoft.tenant')))] )->all()]); }
    public function registerPage() { return Inertia::render('Auth/Register'); }
    public function register(RegisterRequest $request) {
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->validated());
            $role = Role::firstOrCreate(['slug'=>'author'], ['name'=>'Author']);
            $user->roles()->attach($role);
            return $user;
        });
        event(new Registered($user)); Auth::login($user); $request->session()->regenerate(); $request->session()->put('active_role','author');
        return redirect()->route('verification.notice');
    }
    public function login(Request $request) {
        $credentials = $request->validate(['email'=>['required','email'], 'password'=>['required','string']]);
        $key=mb_strtolower($credentials['email']).'|'.$request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,5)) return back()->withErrors(['email'=>'Too many login attempts. Please try again in '.\Illuminate\Support\Facades\RateLimiter::availableIn($key).' seconds.'])->onlyInput('email');
        if (!Auth::attempt($credentials, $request->boolean('remember'))) { \Illuminate\Support\Facades\RateLimiter::hit($key,60); return back()->withErrors(['email'=>'The provided credentials do not match our records.'])->onlyInput('email'); }
        \Illuminate\Support\Facades\RateLimiter::clear($key);
        $request->session()->regenerate(); $request->session()->put('active_role', $request->user()->roles()->value('slug'));
        return \App\Support\SafeIntendedRedirect::to($request);
    }
    public function logout(Request $request) { Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/'); }
    public function switchRole(Request $request) {
        $data=$request->validate(['role'=>['required','string']]);
        abort_unless($request->user()->roles()->where('slug',$data['role'])->exists(), 403);
        $request->session()->put('active_role',$data['role']); \App\Models\ActivityLog::create(['user_id'=>$request->user()->id,'action'=>'role_switched','properties'=>['role'=>$data['role']]]); return redirect('/dashboard');
    }
}





