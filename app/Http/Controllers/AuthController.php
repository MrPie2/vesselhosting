<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            app(ActivityLogger::class)->log(
                'auth.login.failed',
                'authentication',
                'Failed login attempt for ' . $credentials['email'],
                null,
                'warning',
                ['email' => $credentials['email']]
            );

            return back()->withErrors([
                'email' => 'The credentials do not match our records.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        app(ActivityLogger::class)->log(
            'auth.login.succeeded',
            'authentication',
            'User ' . $user->email . ' signed in successfully.',
            $user,
            'success',
            ['email' => $user->email],
            $user->id
        );

        if ($user->role !== 'admin' && $user->verification_required_at && !$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $user->role === 'admin'
            ? redirect()->intended(route('admin.home'))
            : redirect()->intended(route('dashboard.home'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create($data);
        $user->forceFill(['verification_required_at' => now()])->save();
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        app(ActivityLogger::class)->log(
            'auth.registered',
            'authentication',
            'New customer account registered: ' . $user->email,
            $user,
            'success',
            ['email' => $user->email],
            $user->id
        );

        return redirect()->route('verification.notice');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            app(ActivityLogger::class)->log(
                'auth.logout',
                'authentication',
                'User ' . $user->email . ' signed out.',
                $user,
                'info',
                ['email' => $user->email],
                $user->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
