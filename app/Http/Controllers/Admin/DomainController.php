<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Models\TldPrice;
use App\Services\Registrars\DomainManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DomainController extends Controller
{
    public function index(Request $request): View
    {
        $query = Domain::with('user');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($search = $request->query('q')) {
            $query->where('domain', 'like', "%{$search}%");
        }

        return view('admin.domains', ['domains' => $query->latest()->paginate(30)->withQueryString()]);
    }

    public function show(Domain $domain, DomainManager $manager): View
    {
        return view('admin.domain', [
            'domain' => $domain->load('user', 'invoiceItems.invoice'),
            'registrarEnabled' => $manager->enabled(),
            'registrarName' => $manager->registrarName(),
            'canRegister' => $manager->supportsRegistration(),
        ]);
    }

    public function update(Request $request, Domain $domain, DomainManager $manager): RedirectResponse
    {
        $data = $request->validate([
            'status' => 'required|in:pending,active,expired,cancelled,failed',
            'registration_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'custom_renew_price' => 'nullable|numeric|min:1|max:10000000',
            'registrar' => 'nullable|string|max:50',
            'registrar_order_id' => 'nullable|string|max:100',
        ]);
        $data['auto_renew'] = $request->boolean('auto_renew');
        $data['auto_register'] = $request->boolean('auto_register');
        if ($data['status'] === 'active' && blank($data['registrar'] ?? $domain->registrar) && $manager->enabled()) {
            $data['registrar'] = $manager->registrarName();
        }
        $domain->update($data);
        $domain->log('admin: details edited by '.$request->user()->name.'.');
        $manager->applyAutoRenew($domain);

        return back()->with('ok', 'ডোমেইন আপডেট হয়েছে।');
    }

    public function action(Request $request, Domain $domain, DomainManager $manager): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:register,renew,sync', 'years' => 'nullable|integer|min:1|max:10']);
        $years = (int) ($data['years'] ?? 1);
        if ($data['action'] !== 'sync') {
            $domain->forceFill(['auto_register' => true])->save();
        }
        $ok = match ($data['action']) {
            'register' => $manager->register($domain, $years),
            'renew' => $manager->renew($domain, $years),
            'sync' => $manager->sync($domain),
        };

        return back()->with($ok ? 'ok' : 'err', Str::afterLast((string) $domain->fresh()->registrar_log, "\n"));
    }

    public function tlds(): View
    {
        return view('admin.tlds', ['tlds' => TldPrice::orderBy('sort')->orderBy('tld')->get()]);
    }

    public function tldSave(Request $request, ?TldPrice $tld = null): RedirectResponse
    {
        $request->merge(['tld' => ltrim(strtolower(trim((string) $request->input('tld'))), '.')]);
        $data = $request->validate([
            // Adding an extension that exists updates it, but renaming one to another that exists is a mistake.
            'tld' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9]+(\.[a-z0-9]+)*$/', ...($tld ? [Rule::unique('tld_prices')->ignore($tld->id)] : [])],
            'register_price' => 'required|numeric|min:0',
            'renew_price' => 'required|numeric|min:0',
            'transfer_price' => 'nullable|numeric|min:0',
            'sort' => 'nullable|integer',
        ]);
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['auto_register'] = $request->boolean('auto_register');
        $data['active'] = $request->boolean('active');
        $tld ??= TldPrice::firstOrNew(['tld' => $data['tld']]);
        $tld->fill($data)->save();

        return back()->with('ok', '.'.$tld->tld.' সেভ হয়েছে।');
    }

    public function tldDelete(TldPrice $tld): RedirectResponse
    {
        $tld->delete();

        return back()->with('ok', 'TLD মুছে ফেলা হয়েছে।');
    }
}
