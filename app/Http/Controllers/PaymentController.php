<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Billing;
use App\Services\Gateways\BkashGateway;
use App\Services\Gateways\SslcommerzGateway;
use App\Services\ManualPaymentMethods;
use App\Services\Meta\MetaTracking;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private const UNCONFIRMED = 'পেমেন্টটা এখনো নিশ্চিত করা যায়নি। আবার পে করবেন না, আমাদের সাথে যোগাযোগ করুন।';

    private function ownedUnpaid(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
        abort_unless($invoice->status === 'unpaid', 422, 'Invoice is not payable');
    }

    private function due(Invoice $invoice): float
    {
        return round((float) $invoice->total - (float) $invoice->payments()->where('status', 'completed')->sum('amount'), 2);
    }

    // ---------- bKash ----------
    public function bkashStart(Request $request, Invoice $invoice, BkashGateway $bkash)
    {
        $this->ownedUnpaid($request, $invoice);
        $amount = $this->due($invoice);
        try {
            $res = $bkash->create($amount, $invoice->number, (string) ($request->user()->phone ?: $request->user()->id), route('pay.bkash.callback'));
        } catch (\Throwable $e) {
            Log::error($e->getMessage());

            return back()->with('err', 'bKash পেমেন্ট শুরু করা যায়নি। পরে আবার চেষ্টা করুন।');
        }
        Payment::create([
            'invoice_id' => $invoice->id, 'user_id' => $invoice->user_id, 'gateway' => 'bkash',
            'reference' => $res['paymentID'], 'amount' => $amount, 'status' => 'pending',
        ]);

        return redirect()->away($res['bkashURL']);
    }

    public function bkashCallback(Request $request, BkashGateway $bkash, Billing $billing)
    {
        $payment = Payment::where('gateway', 'bkash')->where('reference', (string) $request->query('paymentID'))->firstOrFail();
        $back = redirect()->route('client.invoices.show', $payment->invoice_id);
        if ($payment->status === 'completed') {
            return $back->with('ok', 'পেমেন্ট সম্পন্ন হয়েছে।');
        }
        if ($request->query('status') !== 'success') {
            $payment->update(['status' => 'failed', 'note' => 'status='.$request->query('status')]);

            return $back->with('err', 'পেমেন্ট বাতিল বা ব্যর্থ হয়েছে।');
        }
        try {
            $res = $bkash->execute($payment->reference);
        } catch (\Throwable $e) {
            Log::error('bKash execute: '.$e->getMessage()); // the money may have moved, so the payment stays pending

            return $back->with('err', self::UNCONFIRMED);
        }
        if (($res['transactionStatus'] ?? '') === 'Completed' && abs((float) ($res['amount'] ?? 0) - (float) $payment->amount) < 0.01) {
            $billing->completePayment($payment, $res['trxID'] ?? null, ['bkash' => $res]);

            return $back->with('ok', 'bKash পেমেন্ট সম্পন্ন হয়েছে। TrxID: '.($res['trxID'] ?? ''));
        }
        $payment->update(['status' => 'failed', 'meta' => ['bkash' => $res]]);

        return $back->with('err', 'পেমেন্ট ব্যর্থ: '.($res['statusMessage'] ?? 'Unknown error'));
    }

    // ---------- SSLCommerz ----------
    public function sslStart(Request $request, Invoice $invoice, SslcommerzGateway $ssl)
    {
        $this->ownedUnpaid($request, $invoice);
        $user = $request->user();
        $amount = $this->due($invoice);
        $tran = 'SSL'.$invoice->id.'-'.Str::upper(Str::random(10));
        $payment = Payment::create([
            'invoice_id' => $invoice->id, 'user_id' => $user->id, 'gateway' => 'sslcommerz',
            'reference' => $tran, 'amount' => $amount, 'status' => 'pending',
        ]);
        try {
            $url = $ssl->initiate([
                'total_amount' => number_format($amount, 2, '.', ''),
                'tran_id' => $tran,
                'success_url' => route('pay.ssl.return'),
                'fail_url' => route('pay.ssl.return'),
                'cancel_url' => route('pay.ssl.return'),
                'ipn_url' => route('pay.ssl.ipn'),
                'cus_name' => $user->name,
                'cus_email' => $user->email,
                'cus_phone' => $user->phone ?: '01700000000',
                'cus_add1' => $user->address ?: 'Dhaka',
                'cus_city' => 'Dhaka',
                'product_name' => 'Invoice '.$invoice->number,
            ]);
        } catch (\Throwable $e) {
            Log::error($e->getMessage());
            $payment->update(['status' => 'failed', 'note' => Str::limit($e->getMessage(), 250)]);

            return back()->with('err', 'SSLCommerz পেমেন্ট শুরু করা যায়নি।');
        }

        return redirect()->away($url);
    }

    /** Validate a val_id with SSLCommerz and apply it. Returns the payment, or null. */
    private function sslVerify(Request $request, SslcommerzGateway $ssl, Billing $billing): ?Payment
    {
        $payment = Payment::where('gateway', 'sslcommerz')->where('reference', (string) $request->input('tran_id'))->first();
        if (! $payment || $payment->status === 'completed') {
            return $payment;
        }
        $valId = (string) $request->input('val_id');
        if ($valId === '') {
            $payment->update(['status' => 'failed', 'note' => 'status='.$request->input('status')]);

            return $payment;
        }
        $res = $ssl->validate($valId);
        $ok = in_array($res['status'] ?? '', ['VALID', 'VALIDATED'], true)
            && ($res['tran_id'] ?? '') === $payment->reference
            && abs((float) ($res['amount'] ?? 0) - (float) $payment->amount) < 0.01;
        if ($ok) {
            $billing->completePayment($payment, $res['bank_tran_id'] ?? $valId, ['sslcommerz' => $res]);
        } else {
            $payment->update(['status' => 'failed', 'meta' => ['sslcommerz' => $res]]);
        }

        return $payment->fresh();
    }

    public function sslReturn(Request $request, SslcommerzGateway $ssl, Billing $billing)
    {
        try {
            $payment = $this->sslVerify($request, $ssl, $billing);
        } catch (ConnectionException $e) {
            Log::error('SSLCommerz validate: '.$e->getMessage()); // SSLCommerz also calls the IPN address, which tries again
            $payment = Payment::where('gateway', 'sslcommerz')->where('reference', (string) $request->input('tran_id'))->first();

            return redirect()->route('client.invoices.show', $payment->invoice_id)->with('err', self::UNCONFIRMED);
        }
        if (! $payment) {
            return redirect()->route('client.invoices');
        }
        $back = redirect()->route('client.invoices.show', $payment->invoice_id);

        return $payment->status === 'completed'
            ? $back->with('ok', 'পেমেন্ট সম্পন্ন হয়েছে।')
            : $back->with('err', 'পেমেন্ট সম্পন্ন হয়নি।');
    }

    public function sslIpn(Request $request, SslcommerzGateway $ssl, Billing $billing)
    {
        $this->sslVerify($request, $ssl, $billing);

        return response('OK');
    }

    // ---------- Manual ----------
    public function manualSubmit(Request $request, Invoice $invoice, Billing $billing, MetaTracking $meta)
    {
        $this->ownedUnpaid($request, $invoice);
        $methods = ManualPaymentMethods::available();
        $data = $request->validate([
            'method' => ['required', 'in:'.implode(',', array_keys($methods))],
            'sender' => ['required', 'string', 'max:100', $request->input('method') === 'bank' ? 'min:3' : 'regex:/^01[3-9]\\d{8,9}$/'],
            'trx_id' => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Za-z0-9\\-]+$/'],
            'amount' => 'required|numeric|min:1|max:10000000',
        ], [
            'sender.regex' => 'সঠিক মোবাইল নম্বর দিন (যেমন 017XXXXXXXX)।',
            'trx_id.regex' => 'Transaction ID-তে শুধু অক্ষর আর সংখ্যা থাকবে।',
        ]);
        $trxId = strtoupper($data['trx_id']);
        $used = Payment::where('gateway', 'manual')->where('trx_id', $trxId)->whereIn('status', ['pending', 'completed'])->exists();
        if ($used) {
            return back()->withInput()->withErrors(['trx_id' => 'এই Transaction ID আগেই জমা দেওয়া হয়েছে।']);
        }
        $label = $methods[$data['method']]['label'];
        $payment = Payment::create([
            'invoice_id' => $invoice->id, 'user_id' => $invoice->user_id, 'gateway' => 'manual',
            'trx_id' => $trxId, 'amount' => $data['amount'], 'status' => 'pending',
            'note' => $label.' from '.$data['sender'],
            'meta' => ['method' => $data['method'], 'sender' => $data['sender']],
        ]);

        if ($invoice->meta_visitor) {
            $meta->action($request, 'AddPaymentInfo', $meta::content($invoice->meta_visitor['content'], (float) $payment->amount), 'payment-'.$payment->id);
        }

        $adminEmail = Setting::get('company_email');
        if (filled($adminEmail)) {
            $billing->notifyAddress($adminEmail, 'New manual payment to verify - '.$invoice->number,
                "{$request->user()->name} submitted a {$label} payment.\n\nInvoice: {$invoice->number}\nAmount: ".Billing::money($payment->amount)
                ."\nSender: {$data['sender']}\nTrxID: {$trxId}\n\nApprove or reject: ".route('admin.payments', ['status' => 'pending']));
        }

        return back()->with('ok', 'পেমেন্টের তথ্য জমা হয়েছে। যাচাই হলেই ইমেইলে জানানো হবে আর সার্ভিস চালু হবে।');
    }
}
