<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use Illuminate\Support\Facades\Auth;

class CustomerSupportController
{
    public function index()
    {
        $tickets = SupportTicket::with('hosting')
            ->where('user_id', (string) Auth::id())
            ->latest()
            ->paginate(20);

        return view('dashboard.support', compact('tickets'));
    }
}
