<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        SupportTicket::create([
            'user_id' => (string) Auth::id(),
            'hosting_id' => $hosting->id,
            'type' => $data['type'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        return back()->with('status', $data['type'] === 'suspension'
            ? 'Your suspension request has been sent to Vesselhost support. The account remains active until the request is reviewed.'
            : 'Your support ticket has been submitted.');
    }
}