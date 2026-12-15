<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->only('login', 'password');
        $throttleKey = Str::lower($request->input('login')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['login' => 'Terlalu banyak percobaan login. Coba lagi nanti.'])->withInput();
        }

        $user = User::where(function ($q) use ($credentials) {
            $q->where('username', $credentials['login'])
                ->orWhere('email', $credentials['login']);
        })->first();

        if (! $user || ! $user->checkPassword($credentials['password'])) {
            RateLimiter::hit($throttleKey, 300);
            if ($user && ! $user->is_active) {
                return back()->withErrors(['login' => 'Akun tidak aktif. Hubungi administrator.'])->withInput();
            }
            if ($user) {
                $user->incrementFailedLogin();
                if ($user->isLocked()) {
                    return back()->withErrors(['login' => 'Akun terkunci karena terlalu banyak percobaan gagal.'])->withInput();
                }
            }

            return back()->withErrors(['login' => 'Username atau kata sandi salah.'])->withInput();
        }

        if (! $user->is_active) {
            return back()->withErrors(['login' => 'Akun tidak aktif. Hubungi administrator.'])->withInput();
        }

        if ($user->isLocked()) {
            return back()->withErrors(['login' => 'Akun terkunci. Coba lagi nanti.'])->withInput();
        }

        RateLimiter::clear($throttleKey);
        $user->resetFailedLogin();

        Auth::login($user, $request->boolean('remember'));

        $user->last_login_at = now();
        $user->save();

        session(['user_id' => $user->id, 'branch_id' => $user->branch_id, 'user_roles' => $user->roles->pluck('code')]);

        return redirect()->intended(route('home'));
    }
}
