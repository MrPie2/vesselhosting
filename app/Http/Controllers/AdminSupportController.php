<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Notifications\VesselhostNotification;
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
        $ticket->user?->notify(new VesselhostNotification(
            'New reply from Vesselhost Support',
            'Our support team has replied to your ticket: ' . $ticket->subject,
            '/dashboard/support',
            'support_reply',
            'in_app'
        ));

        return back()->with('status', 'Your reply has been sent to the customer.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $previousStatus = $ticket->status;
        $ticket->update(['status' => $data['status']]);

        if ($previousStatus !== $data['status'] && in_array($data['status'], ['resolved', 'closed'], true)) {
            $ticket->user?->notify(new VesselhostNotification(
                'Support ticket status updated',
                'Your ticket "' . $ticket->subject . '" is now ' . str_replace('_', ' ', $data['status']) . '.',
                '/dashboard/support',
                'support_status',
                'in_app'
            ));
        }

        return back()->with('status', 'Support ticket status updated.');
    }
}
