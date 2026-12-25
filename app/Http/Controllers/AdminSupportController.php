<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSupportController
{
    public function index()
    {
        $tickets = SupportTicket::with(['user', 'hosting', 'messages.sender'])
            ->latest()
            ->paginate(25);

        $ticketCounts = [
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'closed' => SupportTicket::where('status', 'closed')->count(),
        ];

        return view('admin.support', compact('tickets', 'ticketCounts'));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        abort_if($ticket->status === 'closed', 422, 'This ticket is closed and can no longer receive replies.');

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_id' => Auth::id(),
            'sender_role' => 'admin',
            'message' => $data['message'],
        ]);

        $ticket->update(['status' => 'in_progress']);

        return back()->with('status', 'Your reply has been sent to the customer.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $ticket->update(['status' => $data['status']]);

        return back()->with('status', 'Support ticket status updated.');
    }
}
