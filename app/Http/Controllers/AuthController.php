<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Support\LoginAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $username = $credentials['username'];
        $user = User::where('username', $username)->where('active', 'Y')->first();

        if (! $user) {
            $known = User::where('username', $username)->value('user_id');
            LoginAudit::record($request, LoginAudit::FAILED, $username, $known, $known ? 'account not active' : 'unknown username');

            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Invalid username or account not active']);
        }

        // Password still stored as plain text: force the user to set a hashed one first.
        if ($user->hasPlainTextPassword($credentials['password'])) {
            LoginAudit::record($request, LoginAudit::PASSWORD_CHANGE_REQUIRED, $user->username, $user->user_id, 'plain-text password');
            $request->session()->put('password_change_username', $user->username);

            return redirect()->route('password.change');
        }

        if (! password_verify($credentials['password'], $user->password_hash)) {
            LoginAudit::record($request, LoginAudit::FAILED, $user->username, $user->user_id, 'wrong password');

            return back()->withInput($request->only('username'))
                ->withErrors(['password' => 'Invalid password']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Last login, on the database clock (the app clock is UTC, the server's is Nepal time).
        User::whereKey($user->getKey())->update(['last_login' => DB::raw('GETDATE()')]);
        LoginAudit::record($request, LoginAudit::SUCCESS, $user->username, $user->user_id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = Auth::user()) {
            LoginAudit::record($request, LoginAudit::LOGOUT, $user->username, $user->user_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
