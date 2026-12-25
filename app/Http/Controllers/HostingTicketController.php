<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Mail\HostingSuspensionRequested;
use App\Notifications\VesselhostNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class HostingTicketController
{
    public function store(Request $request, Hosting $hosting)
    {
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);
        abort_if(
            strtolower((string) $hosting->status) === 'terminated'
            || strtolower((string) $hosting->provisioning_status) === 'terminated',
            403,
            'A terminated hosting account cannot create requests.'
        );

        $data = $request->validate([
            'type' => ['required', 'in:support,suspension'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        if ($data['type'] === 'suspension') {
            $data['subject'] = 'Hosting suspension request: ' . $hosting->domain;
        }

        $ticket = SupportTicket::create([
            'user_id' => (string) Auth::id(),
            'hosting_id' => $hosting->id,
            'type' => $data['type'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        if ($data['type'] === 'suspension') {
            $adminUrl = '/admin/hosting?focus_hosting=' . $hosting->id
                . '#suspend-button-' . $hosting->id;

            $ticket->load(['user', 'hosting.plan']);

            User::where('role', 'admin')->get()->each(function (User $admin) use ($hosting, $ticket, $adminUrl) {
                $admin->notify(new VesselhostNotification(
                    'Hosting suspension requested',
                    ($ticket->user?->name ?: 'A customer') . ' requested suspension of ' . ($hosting->domain ?: 'hosting account #' . $hosting->id) . '. Review the request before taking action.',
                    $adminUrl,
                    'suspension_request',
                    'in_app'
                ));

                if (filled($admin->email)) {
                    try {
                        Mail::to($admin->email)->send(new HostingSuspensionRequested($ticket, true));
                    } catch (\\Throwable $exception) {
                        Log::warning('Hosting suspension admin email failed.', [
                            'ticket_id' => $ticket->id,
                            'admin_id' => $admin->id,
                            'email' => $admin->email,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

            if (filled($ticket->user?->email)) {
                try {
                    Mail::to($ticket->user->email)->send(new HostingSuspensionRequested($ticket));
                } catch (\\Throwable $exception) {
                    Log::warning('Hosting suspension customer confirmation email failed.', [
                        'ticket_id' => $ticket->id,
                        'user_id' => $ticket->user_id,
                        'email' => $ticket->user->email,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        return back()->with('status', $data['type'] === 'suspension'
            ? 'Your suspension request has been sent to Vesselhost support. The account remains active until the request is reviewed.'
            : 'Your support ticket has been submitted.');
    }
}