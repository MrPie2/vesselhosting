<?php

namespace App\Http\Controllers;

use App\Models\Domain;
use App\Models\Hosting;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;

class AdminCustomerController
{
    public function show(User $customer)
    {
        abort_unless($customer->role === 'customer', 404);

        $customer->load([
            'domains' => fn ($query) => $query->latest(),
            'hostings.plan',
            'orders.items',
        ]);

        $tickets = SupportTicket::with(['hosting', 'messages.sender'])
            ->where('user_id', $customer->id)
            ->latest()
            ->get();

        $summary = [
            'hosting' => $customer->hostings->count(),
            'domains' => $customer->domains->count(),
            'orders' => $customer->orders->count(),
            'open_tickets' => $tickets->whereIn('status', ['open', 'in_progress'])->count(),
        ];

        return view('admin.customer-show', compact('customer', 'tickets', 'summary'));
    }
}
