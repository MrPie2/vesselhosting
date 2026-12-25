<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerSupportController
{
    public function index()
    {
        $tickets = SupportTicket::with(['hosting', 'messages.sender'])
            ->where('user_id', (string) Auth::id())
            ->latest()
            ->paginate(20);

        $hostings = Hosting::where('user_id', (string) Auth::id())
            ->orderByDesc('created_at')
            ->get(['id', 'domain', 'status', 'provisioning_status']);

        return view('dashboard.support', compact('tickets', 'hostings'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $hosting = Hosting::where('id', $data['hosting_id'])
            ->where('user_id', (string) Auth::id())
            ->firstOrFail();

        abort_if(
            strtolower((string) $hosting->status) === 'terminated'
            || strtolower((string) $hosting->provisioning_status) === 'terminated',
            403,
            'A terminated hosting account cannot create support requests.'
        );

        SupportTicket::create([
            'user_id' => (string) Auth::id(),
            'hosting_id' => $hosting->id,
            'type' => 'support',
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        return redirect()->route('dashboard.support')
            ->with('status', 'Your support request has been submitted successfully.');
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        abort_unless((string) $ticket->user_id === (string) Auth::id(), 404);
        abort_if($ticket->status === 'closed', 422, 'This ticket is closed and can no longer receive replies.');

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_id' => Auth::id(),
            'sender_role' => 'customer',
            'message' => $data['message'],
        ]);

        $ticket->update(['status' => 'open']);

        return redirect()->route('dashboard.support')
            ->with('status', 'Your reply has been sent to Vesselhost support.');
    }
}
