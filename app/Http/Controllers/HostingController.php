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
        $emailAccounts = [];
        $databases = [];
        $databaseUsers = [];

        $hostingStatus = strtolower((string) $hosting->status);
        $provisioningStatus = strtolower((string) $hosting->provisioning_status);
        $managementUnavailable = $hostingStatus !== 'active'
            || in_array($provisioningStatus, ['failed', 'pending', 'processing', 'terminated'], true);

        if ($hosting->username && !$managementUnavailable) {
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

        $accessUnavailable = $managementUnavailable;

        if (!$accessUnavailable && $hosting->username && $hosting->server_hostname) {
            $whm = app(WhmApiService::class);

            try {
                $emailPayload = $whm->uapi($hosting, 'Email', 'list_pops');
                $emailAccounts = $this->uapiData($emailPayload);
            } catch (Throwable $exception) {
                report($exception);
                $emailAccountsError = 'Email account information is temporarily unavailable.';
            }

            try {
                $databasePayload = $whm->uapi($hosting, 'Mysql', 'list_databases');
                $databases = $this->uapiData($databasePayload);
            } catch (Throwable $exception) {
                report($exception);
                $databasesError = 'Database information is temporarily unavailable.';
            }

            try {
                $databaseUsersPayload = $whm->uapi($hosting, 'Mysql', 'list_users');
                $databaseUsers = $this->uapiData($databaseUsersPayload);
            } catch (Throwable $exception) {
                report($exception);
                $databaseUsersError = 'Database user information is temporarily unavailable.';
            }
        }

        $emailAccountsError = $emailAccountsError ?? null;
        $databasesError = $databasesError ?? null;
        $databaseUsersError = $databaseUsersError ?? null;

        return view('dashboard.hosting.show', compact(
            'hosting',
            'tickets',
            'accountSummary',
            'accountSummaryError',
            'emailAccounts',
            'emailAccountsError',
            'databases',
            'databasesError',
            'databaseUsers',
            'databaseUsersError',
            'accessUnavailable'
        ));
    }
}