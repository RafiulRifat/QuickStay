<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class GuestLanguage
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->status!=='active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403);
        }
        if ($request->isMethod('get') && in_array($request->query('lang'), ['en', 'bn'], true)) {
            $request->session()->put('lang', $request->query('lang'));
        }
        app()->setLocale($request->session()->get('lang', 'en'));
        return $next($request);
    }
}
