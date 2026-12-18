<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash,Password};
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
class PasswordController extends Controller {
    public function requestForm() { return Inertia::render('Auth/ForgotPassword',['status'=>session('status')]); }
    public function email(Request $request) { $request->validate(['email'=>['required','email']]); $status=Password::sendResetLink($request->only('email')); if ($status === Password::RESET_LINK_SENT) { $user=User::where('email',$request->input('email'))->first(); if ($user) \App\Models\ActivityLog::create(['user_id'=>$user->id,'action'=>'password_reset_requested']); } return $status === Password::RESET_LINK_SENT ? back()->with('status',__($status)) : back()->withErrors(['email'=>__($status)]); }
    public function resetForm(Request $request,string $token) { return Inertia::render('Auth/ResetPassword',['token'=>$token,'email'=>$request->query('email')]); }
    public function reset(Request $request) {
        $data=$request->validate(['token'=>['required'],'email'=>['required','email'],'password'=>['required','confirmed',PasswordRule::defaults()]]);
        $status=Password::reset($data,function (User $user,string $password) { $user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save(); event(new PasswordReset($user)); });
        return $status === Password::PASSWORD_RESET ? redirect()->route('login')->with('status',__($status)) : back()->withErrors(['email'=>__($status)]);
    }
}

