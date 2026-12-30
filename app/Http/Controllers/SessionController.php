<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create()
    {
        return view('login');
    }

    public function store(Request $request)
    {
        $data = $request->validate(['username' => 'required|string|max:60', 'password' => 'required|string|max:200'], ['required' => __('اكتب اسم المستخدم وكلمة المرور.')]);
        $keys = ['login:'.sha1(mb_strtolower($data['username'])).'|'.$request->ip() => 5, 'login-ip:'.$request->ip() => 30];

        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['username' => __('محاولات كثيرة. جرّب بعد :n ثانية.', ['n' => RateLimiter::availableIn($key)])]);
            }
        }
        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'is_active' => true])) {
            foreach (array_keys($keys) as $key) {
                RateLimiter::hit($key, 60);
            }
            Audit::log('login.failed');
            throw ValidationException::withMessages(['username' => __('اسم المستخدم أو كلمة المرور غير صحيحة.')]);
        }
        RateLimiter::clear(array_key_first($keys));
        $request->session()->regenerate();
        $request->session()->put('locale', $request->user()->locale);
        Audit::log('login');

        return redirect()->intended(route('home'))->withCookie(cookie()->forever('theme', $request->user()->theme));
    }

    public function destroy(Request $request)
    {
        Audit::log('logout');
        $locale = app()->getLocale();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('locale', $locale);

        return redirect()->route('login');
    }

    /** Language and appearance: kept for this browser, and for the account when signed in. */
    public function preferences(Request $request)
    {
        $data = $request->validate(['locale' => 'nullable|in:ar,en', 'theme' => 'nullable|in:auto,light,dark']);
        $data = array_filter($data);
        $request->user()?->update($data);
        if (isset($data['locale'])) {
            $request->session()->put('locale', $data['locale']);
        }

        return back()->withCookies(isset($data['theme']) ? [cookie()->forever('theme', $data['theme'])] : []);
    }
}
