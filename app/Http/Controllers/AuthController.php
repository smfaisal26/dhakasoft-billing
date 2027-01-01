<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\ClientLoginController;
use App\Models\User;
use App\Services\Meta\MetaTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($cred + ['status' => 'active'], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The email or password is incorrect.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->isAdmin() ? route('admin.dashboard') : route('client.dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request, MetaTracking $meta)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:500',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create($data + ['role' => 'client']);
        Auth::login($user);
        $request->session()->regenerate();
        $meta->action($request, 'CompleteRegistration');

        return redirect()->intended(route('client.dashboard'));
    }

    public function logout(Request $request)
    {
        if ($request->session()->has(ClientLoginController::SESSION_KEY)) {
            // An admin is in the client's panel: a full logout would also sign the client out of their own devices.
            Auth::logoutCurrentDevice();
        } else {
            Auth::logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
