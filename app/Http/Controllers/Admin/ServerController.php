<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Server;
use App\Services\Provisioning\Provisioner;
use App\Services\Provisioning\ProvisioningException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServerController extends Controller
{
    public function index(): View
    {
        return view('admin.servers', ['servers' => Server::withCount(['services' => fn ($q) => $q->whereIn('status', ['active', 'suspended'])])->get()]);
    }

    public function form(?Server $server = null): View
    {
        return view('admin.server-form', ['server' => $server ?? new Server(['port' => 2087, 'username' => 'root', 'verify_ssl' => true, 'active' => true])]);
    }

    public function save(Request $request, ?Server $server = null): RedirectResponse
    {
        $server ??= new Server;
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'hostname' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9.-]+$/i'],
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'required|string|max:50',
            'api_token' => [$server->exists ? 'nullable' : 'required', 'nullable', 'string', 'max:255'],
            'nameserver1' => 'nullable|string|max:190',
            'nameserver2' => 'nullable|string|max:190',
            'max_accounts' => 'nullable|integer|min:0',
        ]);
        if (empty($data['api_token'])) {
            unset($data['api_token']);
        }
        $data['max_accounts'] = (int) ($data['max_accounts'] ?? 0);
        $data['verify_ssl'] = $request->boolean('verify_ssl');
        $data['active'] = $request->boolean('active');
        $server->fill($data)->save();

        return redirect()->route('admin.servers')->with('ok', 'সার্ভার সেভ হয়েছে।');
    }

    public function test(Server $server, Provisioner $provisioner): RedirectResponse
    {
        try {
            $api = $provisioner->api($server);
            $version = $api->version();
            $packages = $api->packages();
        } catch (ProvisioningException $e) {
            return back()->with('err', 'কানেকশন ব্যর্থ: '.$e->getMessage());
        }

        return back()->with('ok', "কানেকশন সফল। WHM {$version}। প্যাকেজ: ".($packages ? implode(', ', $packages) : 'কোনোটি নেই'));
    }
}
