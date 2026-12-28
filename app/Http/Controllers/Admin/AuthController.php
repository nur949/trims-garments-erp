<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        if ($user?->canAccessAdmin()) {
            return redirect()->to($user->canDo('dashboard') ? route('admin.dashboard') : $user->homeUrl());
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:200',
        ]);

        // Throttle per IP and per account, so an attacker cannot rotate either one.
        $ipKey = 'login-ip|'.$request->ip();
        $userKey = 'login-user|'.Str::lower($credentials['email']);
        $perAccount = max(3, (int) setting('login_max_attempts', 5));
        foreach ([$ipKey => $perAccount * 3, $userKey => $perAccount] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    'email' => 'Too many attempts. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.',
                ]);
            }
        }

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($ipKey, 900);
            RateLimiter::hit($userKey, 900);
            $this->history($request, $credentials['email'], false, User::where('email', $credentials['email'])->value('id'));

            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        $user = Auth::user();
        if (! $user->canAccessAdmin() || $user->companyIds() === []) {
            Auth::logout();
            $request->session()->invalidate();
            $this->history($request, $credentials['email'], false, $user->id);

            throw ValidationException::withMessages(['email' => 'This account has no role or no company yet. Ask an administrator.']);
        }

        RateLimiter::clear($ipKey);
        RateLimiter::clear($userKey);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $history = $this->history($request, $user->email, true, $user->id);
        $request->session()->put('login_history_id', $history->id);
        Activity::log('login', $user->name.' signed in');

        return redirect()->intended($user->canDo('dashboard') ? route('admin.dashboard') : $user->homeUrl());
    }

    public function logout(Request $request)
    {
        if ($id = $request->session()->get('login_history_id')) {
            LoginHistory::whereKey($id)->update(['logged_out_at' => now()]);
        }
        Activity::log('logout', $request->user()->name.' signed out');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    protected function history(Request $request, string $email, bool $successful, ?int $userId): LoginHistory
    {
        return LoginHistory::create([
            'user_id' => $userId,
            'email' => Str::limit(Str::lower($email), 190, ''),
            'successful' => $successful,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
