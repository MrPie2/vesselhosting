<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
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
                $hostname = trim((string) ($hosting->server_hostname ?: config('services.whm.hostname')));
                $username = (string) config('services.whm.username');
                $token = (string) config('services.whm.token');

                if ($hostname === '' || $username === '' || $token === '') {
                    throw new \RuntimeException('WHM connection is not configured.');
                }

                $hostname = preg_replace('#^https?://#i', '', $hostname);
                $hostname = preg_replace('/:2087$/', '', $hostname);

                $response = Http::withHeaders([
                    'Authorization' => 'whm ' . $username . ':' . $token,
                    'Accept' => 'application/json',
                ])->timeout(20)->get('https://' . $hostname . ':2087/json-api/accountsummary', [
                    'api.version' => 1,
                    'user' => $hosting->username,
                ]);

                $payload = $response->json();
                if ($response->failed() || !is_array($payload) || (int) data_get($payload, 'metadata.result', 1) !== 1) {
                    throw new \RuntimeException((string) data_get($payload, 'metadata.reason', 'WHM account summary is currently unavailable.'));
                }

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