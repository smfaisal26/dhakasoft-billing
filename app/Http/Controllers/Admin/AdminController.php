<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AccountDetails;
use App\Services\Billing;
use App\Services\Provisioning\Provisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        if (config('app.sms_only')) {
            return app(SmsController::class)->index();
        }

        $monthStart = now()->startOfMonth();

        return view('admin.dashboard', [
            'stats' => [
                'clients' => User::where('role', 'client')->count(),
                'active_services' => Service::where('status', 'active')->count(),
                'unpaid_total' => Invoice::where('status', 'unpaid')->sum('total'),
                'overdue_count' => Invoice::where('status', 'unpaid')->whereDate('due_date', '<', today())->count(),
                'income_month' => Payment::where('status', 'completed')->where('updated_at', '>=', $monthStart)->sum('amount'),
                'open_tickets' => Ticket::whereIn('status', ['open', 'customer_reply'])->count(),
                'pending_manual' => Payment::where('gateway', 'manual')->where('status', 'pending')->count(),
            ],
            'recentInvoices' => Invoice::with('user')->latest()->take(8)->get(),
            'monthly' => Payment::where('status', 'completed')->where('updated_at', '>=', now()->startOfMonth()->subMonths(5))
                ->get(['amount', 'updated_at'])->groupBy(fn ($p) => $p->updated_at->format('Y-m'))->map->sum('amount'),
        ]);
    }

    // ---------- Clients ----------
    public function clients(Request $request)
    {
        // The SMS site lists admins too: they send from their own balance.
        $q = config('app.sms_only')
            ? User::with('smsParent')->withCount('smsClients')->when($request->query('role') === 'reseller', fn ($w) => $w->where('sms_role', 'reseller'))
            : User::where('role', 'client')->withCount('services');
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }

        return view('admin.clients', ['clients' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function clientForm(?User $user = null)
    {
        return view('admin.client-form', ['client' => $user ?? new User]);
    }

    public function clientSave(Request $request, AccountDetails $details, ?User $user = null)
    {
        $user ??= new User(['role' => 'client']);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive',
            'password' => [$user->exists ? 'nullable' : 'required', 'nullable', 'string', 'min:8'],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->fill($data)->save();
        $page = redirect()->route('admin.clients.show', $user);
        if (! $user->wasRecentlyCreated || $user->status !== 'active') {
            return $page->with('ok', 'ক্লায়েন্ট সেভ হয়েছে।');
        }

        $sent = $details->send($user);
        $ways = array_keys(array_filter(['ইমেইলে' => $sent['email'], 'SMS-এ' => $sent['sms']]));
        $failed = array_keys(array_filter(['ইমেইল' => ! $sent['email'], 'SMS' => $sent['sms'] === false]));
        if ($failed) {
            $page->with('err', implode(' ও ', $failed).' পাঠানো নিশ্চিত হয়নি। লগইনের তথ্য ক্লায়েন্টকে নিজে জানিয়ে দিন।');
        }

        return $page->with('ok', 'ক্লায়েন্ট সেভ হয়েছে।'
            .($ways ? ' লগইনের তথ্য '.implode(' ও ', $ways).' পাঠানো হয়েছে। পাসওয়ার্ড তাতে নেই, ক্লায়েন্টকে নিজে জানিয়ে দিন।' : '')
            .($sent['sms'] === null ? ' সঠিক মোবাইল নম্বর নেই, তাই SMS যায়নি।' : ''));
    }

    public function client(User $user)
    {
        return view('admin.client', [
            'client' => $user->load(['services.product', 'invoices' => fn ($q) => $q->latest(), 'tickets' => fn ($q) => $q->latest()]),
            'products' => Product::where('active', true)->whereIn('type', array_keys(Product::types()))->get(),
        ] + (config('app.sms_only') ? SmsController::accountData($user) : []));
    }

    // ---------- Products ----------
    public function products()
    {
        return view('admin.products', ['products' => Product::withCount('services')->whereIn('type', array_keys(Product::types()))->orderBy('sort')->get()]);
    }

    public function productForm(?Product $product = null)
    {
        return view('admin.product-form', [
            'product' => $product ?? new Product(['type' => array_key_first(Product::types()), 'active' => true, 'requires_domain' => true, 'module' => 'none']),
            'servers' => Server::orderBy('name')->get(),
        ]);
    }

    public function productSave(Request $request, ?Product $product = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'type' => ['required', Rule::in(array_keys(Product::types()))],
            'module' => 'nullable|in:none,cpanel',
            'server_id' => 'nullable|exists:servers,id',
            'package_name' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:5000',
            'price_monthly' => 'nullable|numeric|min:0',
            'price_yearly' => 'nullable|numeric|min:0',
            'setup_fee' => 'nullable|numeric|min:0',
            'sort' => 'nullable|integer',
            'price_once' => 'exclude_unless:type,sms|required|numeric|decimal:0,2|min:1|max:10000000',
            'sms_rate' => 'exclude_unless:type,sms|required|numeric|decimal:0,4|min:0.01|max:1000',
            'sms_masking' => 'exclude_unless:type,sms|required|boolean',
            'sms_validity' => 'exclude_unless:type,sms|nullable|string|max:60',
        ], ['price_once.required' => 'রিচার্জের পরিমাণ লিখুন।', 'sms_rate.required' => 'প্রতি SMS-এর রেট লিখুন।']);
        $isSms = $data['type'] === Product::SMS;
        if ($isSms) {
            $data['price_monthly'] = $data['price_yearly'] = $data['setup_fee'] = null;
        }
        $data += ['price_once' => null, 'sms_rate' => null, 'sms_masking' => false, 'sms_validity' => null];
        $data['price_monthly'] ??= null;
        $data['price_yearly'] ??= null;
        if (! $isSms && $data['price_monthly'] === null && $data['price_yearly'] === null) {
            return back()->withInput()->withErrors(['price_monthly' => 'অন্তত একটি দাম (মাসিক বা বার্ষিক) দিন।']);
        }
        $isHosting = $data['type'] === Product::HOSTING;
        $data['module'] = $isHosting ? $data['module'] ?? 'none' : 'none';
        $data['server_id'] = $isHosting ? $data['server_id'] ?? null : null;
        $data['package_name'] = $isHosting ? $data['package_name'] ?? null : null;
        $data['setup_fee'] ??= 0;
        $data['sort'] ??= 0;
        $data['active'] = $request->boolean('active');
        $data['requires_domain'] = ! $isSms && $request->boolean('requires_domain');
        $product ??= new Product;
        $product->fill($data)->save();

        return redirect()->route('admin.products')->with('ok', 'প্রোডাক্ট সেভ হয়েছে।');
    }

    // ---------- Services ----------
    public function services(Request $request)
    {
        $q = Service::with('user', 'product');
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return view('admin.services', ['services' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function service(Service $service)
    {
        return view('admin.service', ['service' => $service->load('user', 'product', 'server', 'invoiceItems.invoice')]);
    }

    public function serviceUpdate(Request $request, Service $service)
    {
        $data = $request->validate([
            'domain' => 'nullable|string|max:190',
            'billing_cycle' => 'required|in:monthly,yearly',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:pending,active,suspended,cancelled',
            'next_due_date' => 'nullable|date',
            'admin_notes' => 'nullable|string|max:5000',
        ]);
        $service->update($data);

        return back()->with('ok', 'সার্ভিস আপডেট হয়েছে।');
    }

    public function serviceModule(Request $request, Service $service, Provisioner $provisioner, Billing $billing): RedirectResponse
    {
        $action = $request->validate(['action' => 'required|in:create,suspend,unsuspend,terminate,change_package,reset_password,welcome'])['action'];
        $service->load('product.server', 'server', 'user');
        if ($action === 'welcome') {
            $billing->sendWelcome($service);

            return back()->with('ok', 'ওয়েলকাম ইমেইল পাঠানো হয়েছে।');
        }
        $ok = match ($action) {
            'create' => $provisioner->create($service),
            'suspend' => $provisioner->suspend($service, 'Suspended by admin'),
            'unsuspend' => $provisioner->unsuspend($service),
            'terminate' => $provisioner->terminate($service),
            'change_package' => $provisioner->changePackage($service),
            'reset_password' => $provisioner->resetPassword($service),
        };
        if ($ok) {
            $status = ['create' => 'active', 'suspend' => 'suspended', 'unsuspend' => 'active', 'terminate' => 'cancelled'][$action] ?? null;
            if ($status) {
                $service->update(['status' => $status]);
            }
            if ($action === 'create') {
                $billing->sendWelcome($service->fresh(['server', 'user', 'product']));
            }
        }
        $last = Str::afterLast((string) $service->fresh()->provision_log, "\n");

        return back()->with($ok ? 'ok' : 'err', $last ?: 'এই প্রোডাক্টে cPanel মডিউল চালু নেই।');
    }

    public function serviceCreate(Request $request, User $user, Billing $billing)
    {
        $product = Product::whereIn('type', array_keys(Product::types()))->findOrFail($request->input('product_id'));
        if ($product->isSmsPack()) {
            if ($user->sms_parent_id !== null) {
                return back()->with('err', 'এই ক্লায়েন্ট তার রিসেলারের কাছ থেকে SMS ব্যালান্স পান, তাই প্যাকেজ দেওয়া যাবে না।');
            }
            $request->merge(['billing_cycle' => 'once']);
        }
        $data = $request->validate([
            'billing_cycle' => ['required', Rule::in(array_keys($product->cycles()))],
            'domain' => 'nullable|string|max:190',
        ]);
        $invoice = $billing->placeOrder($user, $product, $data['billing_cycle'], $data['domain'] ?? null);

        return redirect()->route('admin.invoices.show', $invoice)->with('ok', 'অর্ডার ও ইনভয়েস তৈরি হয়েছে।');
    }

    // ---------- Invoices ----------
    public function invoices(Request $request)
    {
        $q = Invoice::with('user');
        if ($request->query('status') === 'overdue') {
            $q->where('status', 'unpaid')->whereDate('due_date', '<', today());
        } elseif ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return view('admin.invoices', ['invoices' => $q->latest()->paginate(25)->withQueryString()]);
    }

    public function invoice(Invoice $invoice)
    {
        return view('invoice', ['invoice' => $invoice->load('items', 'payments', 'user'), 'admin' => true]);
    }

    public function receipt(Invoice $invoice)
    {
        abort_unless($invoice->hasReceipt(), 404);

        return view('receipt', ['invoice' => $invoice->load('items', 'payments', 'user'), 'admin' => true]);
    }

    public function invoiceForm(Request $request)
    {
        return view('admin.invoice-form', ['clients' => User::where('role', 'client')->orderBy('name')->get(), 'selected' => $request->query('user')]);
    }

    public function invoiceStore(Request $request, Billing $billing)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'due_date' => 'required|date',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.quantity' => 'nullable|numeric|decimal:0,2|min:0.01|max:99999999',
            'items.*.rate' => 'nullable|numeric|decimal:0,4|between:-99999999,99999999',
            'items.*.sms_topup' => 'nullable|boolean',
        ]);
        $items = collect($data['items'])->filter(fn ($i) => filled($i['description'] ?? null) && filled($i['rate'] ?? null))
            ->map(function ($i) {
                $quantity = $i['quantity'] ?? 1;

                return [
                    'description' => $i['description'],
                    'quantity' => $quantity,
                    'rate' => $i['rate'],
                    'amount' => round((float) $quantity * (float) $i['rate'], 2),
                    'sms_topup' => ! config('app.sms_url') && ($i['sms_topup'] ?? false),
                ];
            })->values()->all();
        if (! $items) {
            return back()->withInput()->withErrors(['items' => 'অন্তত একটি আইটেম দিন।']);
        }
        if (round(array_sum(array_column($items, 'amount')), 2) < 0) {
            return back()->withInput()->withErrors(['items' => 'ইনভয়েসের মোট টাকা শূন্যের কম হতে পারবে না।']);
        }
        $invoice = $billing->settleIfFree($billing->createInvoice(User::findOrFail($data['user_id']), $items, Carbon::parse($data['due_date']), $data['notes'] ?? null));

        return redirect()->route('admin.invoices.show', $invoice)->with('ok', 'ইনভয়েস তৈরি হয়েছে।');
    }

    public function invoicePay(Request $request, Invoice $invoice, Billing $billing)
    {
        abort_unless($invoice->status === 'unpaid', 422);
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string|max:50',
            'trx_id' => 'nullable|string|max:100',
        ]);
        $payment = Payment::create([
            'invoice_id' => $invoice->id, 'user_id' => $invoice->user_id, 'gateway' => 'manual',
            'trx_id' => $data['trx_id'] ?? null, 'amount' => $data['amount'], 'status' => 'pending', 'note' => $data['method'].' (admin)',
        ]);
        $billing->completePayment($payment);

        return back()->with('ok', 'পেমেন্ট যোগ হয়েছে।');
    }

    public function invoiceCancel(Invoice $invoice)
    {
        abort_unless($invoice->status === 'unpaid', 422);
        $invoice->update(['status' => 'cancelled']);
        // An order that is never paid should not keep the domain or service waiting forever.
        $invoice->load('items.domain', 'items.service');
        foreach ($invoice->items as $item) {
            if ($item->domain_action === 'register' && $item->domain?->status === 'pending') {
                $item->domain->update(['status' => 'cancelled']);
            }
            if ($item->service?->status === 'pending') {
                $item->service->update(['status' => 'cancelled']);
            }
        }

        return back()->with('ok', 'ইনভয়েস বাতিল হয়েছে।');
    }

    // ---------- Payments ----------
    public function payments(Request $request)
    {
        $q = Payment::with('user', 'invoice');
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('gateway')) {
            $q->where('gateway', $request->gateway);
        }

        return view('admin.payments', ['payments' => $q->latest()->paginate(30)->withQueryString()]);
    }

    public function paymentApprove(Payment $payment, Billing $billing)
    {
        abort_unless($payment->status === 'pending', 422);
        $billing->completePayment($payment);

        return back()->with('ok', 'পেমেন্ট অনুমোদিত হয়েছে।');
    }

    public function paymentReject(Payment $payment, Billing $billing)
    {
        abort_unless($payment->status === 'pending', 422);
        $payment->update(['status' => 'rejected']);
        $billing->notify($payment->user, 'Payment could not be verified - '.$payment->invoice->number,
            "Dear {$payment->user->name},\n\nWe could not verify your payment (TrxID {$payment->trx_id}, ".Billing::money($payment->amount).") for invoice {$payment->invoice->number}.\n"
            .'Please check the details and submit again, or open a support ticket: '.route('client.invoices.show', $payment->invoice));

        return back()->with('ok', 'পেমেন্ট বাতিল করা হয়েছে।');
    }

    // ---------- Settings ----------
    public function settings()
    {
        return view('admin.settings', ['s' => collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)])]);
    }

    public function settingsSave(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'company_address' => 'nullable|string|max:500',
            'company_email' => 'nullable|email',
            'support_email' => 'nullable|email',
            'company_phone' => 'nullable|string|max:50',
            'currency' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:5',
            'invoice_prefix' => 'nullable|string|max:20',
            'invoice_days_before_due' => 'required|integer|min:0|max:60',
            'reminder_days_before_due' => 'required|integer|min:0|max:60',
            'suspend_days_after_due' => 'required|integer|min:0|max:90',
            'manual_payment_instructions' => 'nullable|string|max:2000',
            'bkash_manual_number' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'nagad_manual_number' => ['nullable', 'regex:/^01[3-9]\d{8}$/'],
            'rocket_manual_number' => ['nullable', 'regex:/^01[3-9]\d{8,9}$/'],
            'bkash_manual_type' => 'required|in:personal,agent,merchant',
            'nagad_manual_type' => 'required|in:personal,agent,merchant',
            'rocket_manual_type' => 'required|in:personal,agent,merchant',
            'bank_details' => 'nullable|string|max:1000',
        ]);
        Setting::put($data);

        return back()->with('ok', 'সেটিংস সেভ হয়েছে।');
    }

    public function runCron(Billing $billing)
    {
        $s = $billing->runDaily();

        return back()->with('ok', "ক্রন চালানো হয়েছে: {$s['invoices']} ইনভয়েস, {$s['reminders']} রিমাইন্ডার, {$s['suspended']} সাসপেন্ড।");
    }
}
