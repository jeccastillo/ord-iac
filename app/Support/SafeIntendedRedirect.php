<?php
namespace App\Support;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
class SafeIntendedRedirect {
    public static function to(Request $request): RedirectResponse {
        $url=$request->session()->pull('url.intended');
        if (!is_string($url) || !str_starts_with($url,'/') || str_starts_with($url,'//') || preg_match('/[\x00-\x1f\x7f\\\\]|%2f|%5c|%0[ad]/i', $url)) $url='/dashboard';
        return redirect()->to($url);
    }
}
