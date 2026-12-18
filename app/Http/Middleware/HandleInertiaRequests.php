<?php
namespace App\Http\Middleware;
use Illuminate\Http\Request;
use Inertia\Middleware;
class HandleInertiaRequests extends Middleware {
    protected $rootView = 'app';
    public function share(Request $request): array {
        $user = $request->user();
        $roles = $user ? $user->roles()->pluck('slug')->all() : [];
        $active = $request->session()->get('active_role');
        if (!in_array($active, $roles, true)) { $active = null; $request->session()->forget('active_role'); }
        return [...parent::share($request), 'auth'=>['user'=>$user ? $user->only('id','name','email') : null, 'roles'=>$roles, 'activeRole'=>$active], 'unreadNotifications'=>fn () => $user ? $user->unreadNotifications()->count() : 0, 'flash'=>['success'=>$request->session()->get('success'), 'error'=>$request->session()->get('error')]];
    }
}

