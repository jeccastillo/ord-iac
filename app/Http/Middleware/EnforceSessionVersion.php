<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
class EnforceSessionVersion {
    public function handle(Request $request, Closure $next): Response {
        $user=$request->user();
        if ($user && (int) $request->session()->get('auth_session_version',0) !== (int) $user->auth_session_version) {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
            return redirect()->route('login');
        }
        return $next($request);
    }
}
