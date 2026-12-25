<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Services\WhmApiService;
use Illuminate\Support\Facades\Auth;
use Throwable;

class HostingController
{
    public function index()
    {
        $hostings = Auth::user()->hostings()->with('plan', 'domain')->latest()->paginate(12);
        $loginUrl = null;

        return view('dashboard.hosting.index', compact('hostings', 'loginUrl'));
    }

    public function show(Hosting $hosting)
    {
        // user_id is stored as a string in the hostings table.
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);

        $hosting->load(['plan', 'domain']);
        $tickets = $hosting->supportTickets()->latest()->take(5)->get();
        $accountSummary = null;
        $accountSummaryError = null;

        if ($hosting->username && !in_array(strtolower((string) $hosting->status), ['suspended', 'terminated'], true)) {
            try {
                $payload = app(WhmApiService::class)->request($hosting, 'accountsummary', [
                    'user' => strtolower((string) $hosting->username),
                ]);

                $accountSummary = data_get($payload, 'data.acct.0', data_get($payload, 'data.acct'));
            } catch (Throwable $exception) {
                report($exception);
                $accountSummaryError = 'Live server usage information is temporarily unavailable.';
            }
        }

        $accessUnavailable = in_array(strtolower((string) $hosting->status), ['suspended', 'terminated'], true)
            || strtolower((string) $hosting->provisioning_status) === 'terminated';

        return view('dashboard.hosting.show', compact(
            'hosting',
            'tickets',
            'accountSummary',
            'accountSummaryError',
            'accessUnavailable'
        ));
    }
}