<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClientMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientMenuController extends Controller
{
    public function index(): View
    {
        return view('admin.client-menus', ['clients' => User::where('role', 'client')->with('smsParent')->latest()->paginate(25)]);
    }

    /** The menus every client gets unless one is given their own. */
    public function saveDefaults(Request $request): RedirectResponse
    {
        $selected = $this->selected($request);
        Setting::put([
            'client_hidden_menus' => json_encode(ClientMenu::hiddenFrom($selected)),
            'sms_enabled' => in_array(ClientMenu::SMS, $selected, true) ? '1' : '0',
        ]);

        return back()->with('ok', 'সবার জন্য মেনু সেভ হয়েছে।');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $own = $request->validate(['mode' => 'required|in:default,own'])['mode'] === 'own';
        $selected = $this->selected($request);
        $sms = in_array(ClientMenu::SMS, $selected, true);
        if ($own && $sms && ! $user->hasSmsMenu()) {
            $user->forceFill(['sms_active' => true]);
        }
        $user->forceFill([
            'hidden_menus' => $own ? ClientMenu::hiddenFrom($selected) : null,
            'sms_menu' => $own ? $sms : null,
        ])->save();

        return back()->with('ok', "{$user->name}-এর মেনু সেভ হয়েছে।");
    }

    /** @return list<string> */
    private function selected(Request $request): array
    {
        return $request->validate(['menus' => 'nullable|array', 'menus.*' => ['string', Rule::in(array_keys(ClientMenu::items()))]])['menus'] ?? [];
    }
}
