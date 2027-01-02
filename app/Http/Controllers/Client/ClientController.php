<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Services\Billing;
use App\Services\Meta\MetaTracking;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function dashboard(Request $request)
    {
        $u = $request->user();
        if (config('app.sms_only') && $u->hasSmsMenu()) {
            return app(SmsController::class)->index($request);
        }

        return view('client.dashboard', [
            'activeServices' => $u->services()->where('status', 'active')->count(),
            'unpaidInvoices' => $u->invoices()->where('status', 'unpaid')->get(),
            'openTickets' => $u->tickets()->where('status', '!=', 'closed')->count(),
            'services' => $u->services()->with('product')->latest()->take(5)->get(),
        ]);
    }

    public function orderForm(Request $request, Product $product, MetaTracking $meta)
    {
        abort_unless($product->active && $product->isOpenTo($request->user()), 404);
        $meta->onPage('AddToCart', $meta::content($product->name));

        return view('client.order', ['product' => $product, 'hasCoupons' => Coupon::where('active', true)->exists()]);
    }

    public function placeOrder(Request $request, Product $product, Billing $billing, MetaTracking $meta)
    {
        abort_unless($product->active && $product->isOpenTo($request->user()), 404);
        if ($request->filled('domain')) {
            $request->merge(['domain' => preg_replace('#^(https?://)?(www\.)?|[/?\#].*$#i', '', strtolower(trim((string) $request->input('domain'))))]);
        }
        $data = $request->validate([
            'billing_cycle' => ['required', Rule::in(array_keys($product->cycles()))],
            'domain' => [$product->requires_domain ? 'required' : 'nullable', 'nullable', 'string', 'max:190', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+$/i'],
        ]);
        $coupon = null;
        if ($request->filled('coupon') && ! $product->isSmsPack()) {
            $coupon = Coupon::findUsable($request->input('coupon'), 'hosting');
            if (! $coupon) {
                return back()->withInput()->withErrors(['coupon' => 'কুপন কোডটা সঠিক নয় বা মেয়াদ শেষ।']);
            }
        }
        $domain = $data['domain'] ?? null;
        if ($domain && $product->module === 'cpanel' && Service::where('domain', $domain)->whereIn('status', ['pending', 'active', 'suspended'])->exists()) {
            return back()->withInput()->withErrors(['domain' => 'এই ডোমেইনে আগে থেকেই একটা হোস্টিং আছে।']);
        }
        $invoice = $billing->placeOrder($request->user(), $product, $data['billing_cycle'], $domain, $coupon);
        $meta->ordered($request, $invoice, $product->name);

        return redirect()->route('client.invoices.show', $invoice)->with('ok', $product->isSmsPack() ? 'অর্ডার হয়েছে। পেমেন্ট হলেই SMS ব্যালান্সে টাকা যোগ হবে।' : 'অর্ডার হয়েছে। পেমেন্ট করলেই সার্ভিস চালু হবে।');
    }

    public function services(Request $request)
    {
        return view('client.services', ['services' => $request->user()->services()->with('product')->latest()->paginate(20)]);
    }

    public function service(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 404);

        return view('client.service', ['service' => $service->load('product', 'server', 'invoiceItems.invoice')]);
    }

    public function invoices(Request $request)
    {
        return view('client.invoices', ['invoices' => $request->user()->invoices()->latest()->paginate(20)]);
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        return view('invoice', ['invoice' => $invoice->load('items', 'payments', 'user'), 'admin' => false]);
    }

    public function receipt(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id && $invoice->hasReceipt(), 404);

        return view('receipt', ['invoice' => $invoice->load('items', 'payments', 'user'), 'admin' => false]);
    }

    public function profile(Request $request)
    {
        return view('client.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:500',
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $request->user()->update($data);

        return back()->with('ok', 'প্রোফাইল আপডেট হয়েছে।');
    }
}
