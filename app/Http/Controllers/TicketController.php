<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Billing;
use Illuminate\Http\Request;

/** Shared by client and admin areas. */
class TicketController extends Controller
{
    private function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless($request->user()->isAdmin() || $ticket->user_id === $request->user()->id, 404);
    }

    public function index(Request $request)
    {
        $admin = $request->routeIs('admin.*');
        $q = Ticket::with('user')->orderByRaw("case status when 'closed' then 1 else 0 end")->latest('last_reply_at');
        if (! $admin) {
            $q->where('user_id', $request->user()->id);
        } elseif ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return view('tickets.index', ['tickets' => $q->paginate(25)->withQueryString(), 'admin' => $admin]);
    }

    public function create(Request $request)
    {
        return view('tickets.create', ['services' => $request->user()->services()->with('product')->get()]);
    }

    private function notifyAdmin(Billing $billing, Ticket $ticket, string $message, string $what): void
    {
        $adminEmail = Setting::get('company_email');
        if (filled($adminEmail)) {
            $billing->notifyAddress($adminEmail, "Ticket #{$ticket->id} {$what}: {$ticket->subject}",
                "{$ticket->user->name}:\n\n{$message}\n\nView: ".route('admin.tickets.show', $ticket));
        }
    }

    public function store(Request $request, Billing $billing)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:190',
            'department' => 'required|in:support,billing,sales',
            'priority' => 'required|in:low,medium,high',
            'service_id' => 'nullable|integer',
            'message' => 'required|string|max:10000',
        ]);
        $serviceId = $request->user()->services()->whereKey($data['service_id'] ?? 0)->value('id');
        $ticket = $request->user()->tickets()->create([
            'subject' => $data['subject'], 'department' => $data['department'], 'priority' => $data['priority'],
            'service_id' => $serviceId, 'status' => 'open', 'last_reply_at' => now(),
        ]);
        $ticket->replies()->create(['user_id' => $request->user()->id, 'message' => $data['message']]);
        $this->notifyAdmin($billing, $ticket, $data['message'], 'opened');

        return redirect()->route('client.tickets.show', $ticket)->with('ok', 'টিকেট খোলা হয়েছে।');
    }

    public function show(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);

        return view('tickets.show', ['ticket' => $ticket->load('replies.user', 'user', 'service.product'), 'admin' => $request->routeIs('admin.*')]);
    }

    public function reply(Request $request, Ticket $ticket, Billing $billing)
    {
        $this->authorizeTicket($request, $ticket);
        $data = $request->validate(['message' => 'required|string|max:10000', 'close' => 'nullable|boolean']);
        $isAdmin = $request->routeIs('admin.*');
        $ticket->replies()->create(['user_id' => $request->user()->id, 'message' => $data['message']]);
        $ticket->update([
            'status' => $request->boolean('close') ? 'closed' : ($isAdmin ? 'answered' : 'customer_reply'),
            'last_reply_at' => now(),
        ]);
        if ($isAdmin) {
            $billing->notify($ticket->user, "Ticket #{$ticket->id} reply: {$ticket->subject}",
                $data['message']."\n\nView: ".route('client.tickets.show', $ticket));
        } else {
            $this->notifyAdmin($billing, $ticket, $data['message'], 'reply');
        }

        return back()->with('ok', 'রিপ্লাই পাঠানো হয়েছে।');
    }

    public function close(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->update(['status' => 'closed']);

        return back()->with('ok', 'টিকেট বন্ধ করা হয়েছে।');
    }
}
