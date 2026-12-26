<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        $demoUsers = User::whereIn('role', array_map(fn (UserRole $r) => $r->value, UserRole::cases()))
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'pm' THEN 2 WHEN 'po' THEN 3 WHEN 'developer' THEN 4 WHEN 'qa' THEN 5 ELSE 6 END")
            ->get()
            ->unique('role');

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('projects.index'));
        }

        return back()
            ->withErrors(['email' => 'The provided credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function quickLogin(Request $request, string $role): RedirectResponse
    {
        $userRole = UserRole::tryFrom($role);
        abort_if($userRole === null, 404);

        $user = User::where('role', $userRole->value)->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('projects.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
