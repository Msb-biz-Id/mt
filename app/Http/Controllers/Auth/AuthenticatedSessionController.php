<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if (! $request->user()->is_active) {
            app(ActivityLogger::class)->log('auth.logout', 'Logout: '.$request->user()->email, $request->user(), [], $request);
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun tidak aktif.']);
        }

        $request->session()->regenerate();
        app(ActivityLogger::class)->log('auth.login', 'Login: '.$request->user()->email, $request->user(), [], $request);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        app(ActivityLogger::class)->log('auth.logout', 'Logout: '.$request->user()->email, $request->user(), [], $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
