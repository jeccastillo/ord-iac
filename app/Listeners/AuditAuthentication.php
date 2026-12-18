<?php
namespace App\Listeners;
use App\Models\ActivityLog;
use Illuminate\Auth\Events\{Login,Logout,PasswordReset,Registered};
class AuditAuthentication {
    public function handle(object $event): void {
        $action = match (true) {
            $event instanceof Login => 'login',
            $event instanceof Logout => 'logout',
            $event instanceof Registered => 'registered',
            $event instanceof PasswordReset => 'password_reset',
            default => null,
        };
        if ($event instanceof Login && $event->user) { $event->user->forceFill(['last_login_at'=>now()])->save(); if (request()->hasSession()) request()->session()->put('auth_session_version',(int) $event->user->auth_session_version); }
        if ($action && $event->user) ActivityLog::create(['user_id'=>$event->user->getAuthIdentifier(), 'action'=>$action]);
    }
}


