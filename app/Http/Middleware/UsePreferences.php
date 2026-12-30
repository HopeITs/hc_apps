<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

class UsePreferences
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }
        $locale = $request->session()->get('locale', 'ar');
        app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'ar');
        $theme = $request->user()->theme ?? $request->cookie('theme');
        View::share('theme', in_array($theme, ['light', 'dark'], true) ? $theme : 'auto');

        View::share('sep', app()->getLocale() === 'ar' ? '، ' : ', ');

        return $next($request);
    }
}
