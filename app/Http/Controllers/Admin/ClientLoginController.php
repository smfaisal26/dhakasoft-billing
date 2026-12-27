<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Lets an admin open a client's panel as that client, without their password, and come back.
 */
class ClientLoginController extends Controller
{
    /** Session key holding the id of the admin who is signed in as a client. */
    public const SESSION_KEY = 'client_login_admin_id';

    public function start(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);
        $adminId = $request->user()->id;
        Auth::login($user);
        $request->session()->forget('url.intended');
        $request->session()->put(self::SESSION_KEY, $adminId);

        return redirect()->route('client.dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $admin = User::find($request->session()->pull(self::SESSION_KEY));
        abort_unless($admin?->isAdmin() && $admin->status === 'active', 403);
        $client = $request->user();
        Auth::login($admin);
        $request->session()->forget('url.intended');

        return redirect()->route('admin.clients.show', $client);
    }
}
