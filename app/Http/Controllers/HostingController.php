<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Services\ActivityLogger;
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

    public function loginToCpanel(Hosting $hosting)
    {
        return $this->createCpanelSession($hosting);
    }

    public function loginToCpanelApiTokens(Hosting $hosting)
    {
        return $this->createCpanelSession($hosting, 'api_tokens');
    }

    private function createCpanelSession(Hosting $hosting, ?string $gotoApp = null)
    {
        // Never allow a customer to create a cPanel session for another customer's account.
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);

        $status = strtolower((string) $hosting->status);
        $provisioningStatus = strtolower((string) $hosting->provisioning_status);

        abort_unless(
            $status === 'active'
            && !in_array($provisioningStatus, ['failed', 'pending', 'processing', 'terminated'], true)
            && filled($hosting->username)
            && filled($hosting->server_hostname),
            403,
            'This hosting account is not currently available for cPanel access.'
        );

        try {
            $whm = app(WhmApiService::class);
            $server = $whm->serverFor($hosting);
            $sessionParams = [
                'user' => strtolower((string) $hosting->username),
                'service' => 'cpaneld',
            ];

            if ($gotoApp !== null) {
                $sessionParams['goto_app'] = $gotoApp;
            }

            $payload = $whm->request($hosting, 'create_user_session', $sessionParams);
            $url = (string) data_get($payload, 'data.url', '');
            $parts = parse_url($url);

            abort_unless(
                is_array($parts)
                && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
                && strtolower((string) ($parts['host'] ?? '')) === $server['hostname']
                && isset($parts['path']),
                502,
                'The server returned an invalid cPanel login session URL.'
            );

            $action = $gotoApp === 'api_tokens' ? 'hosting.cpanel.api_tokens' : 'hosting.cpanel.login';
            $description = $gotoApp === 'api_tokens'
                ? 'Customer opened cPanel API token management for ' . ($hosting->domain ?: $hosting->username) . '.'
                : 'Customer opened cPanel for ' . ($hosting->domain ?: $hosting->username) . '.';

            app(ActivityLogger::class)->log($action, 'hosting_services', $description, $hosting, 'info', ['username' => $hosting->username], $hosting->user_id);
            return redirect()->away($url);
        } catch (Throwable $exception) {
            report($exception);
            app(ActivityLogger::class)->logException($exception, [
                'source' => $gotoApp === 'api_tokens' ? 'customer_cpanel_api_tokens' : 'customer_cpanel_login',
                'hosting_id' => $hosting->getKey(),
                'hosting_username' => $hosting->username,
                'server_hostname' => $hosting->server_hostname,
            ]);

            return redirect()->route('dashboard.hosting')
                ->withErrors(['cpanel_login' => $gotoApp === 'api_tokens'
                    ? 'Unable to open cPanel API token management right now. The failure has been recorded. Please try again or contact support.'
                    : 'Unable to open cPanel right now. The failure has been recorded. Please try again or contact support.']);
        }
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
        $databaseNames = [];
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

        $diskUsedBytes = $this->parseStorageBytes(data_get($accountSummary, 'diskused'));
        $diskLimitRaw = data_get($accountSummary, 'disklimit');
        $diskLimitBytes = $this->parseStorageBytes($diskLimitRaw);
        $diskUnlimited = strtolower(trim((string) $diskLimitRaw)) === 'unlimited';
        $diskAvailable = $diskUsedBytes !== null && ($diskLimitBytes !== null || $diskUnlimited);

        $bandwidthUsedBytes = null;
        $bandwidthLimitRaw = data_get($accountSummary, 'bwlimit', data_get($accountSummary, 'bandwidthlimit'));
        $bandwidthLimitBytes = $this->parseStorageBytes($bandwidthLimitRaw);
        if ($bandwidthLimitRaw === null || $bandwidthLimitRaw === '') {
            $bandwidthLimitRaw = $hosting->plan?->bandwidth;
            $bandwidthLimitBytes = $this->parseStorageBytes($bandwidthLimitRaw);
        }
        $bandwidthUnlimited = strtolower(trim((string) $bandwidthLimitRaw)) === 'unlimited'
            || (is_numeric($bandwidthLimitRaw) && (float) $bandwidthLimitRaw === 0.0);

        $bandwidthUsageError = null;
        if ($hosting->username && !$managementUnavailable) {
            try {
                $bandwidthPayload = app(WhmApiService::class)->uapi($hosting, 'Stats', 'get_bandwidth');
                $bandwidthRows = data_get(
                    $bandwidthPayload,
                    'data.uapi.result.data',
                    data_get($bandwidthPayload, 'data.uapi.data', [])
                );
                if (!is_array($bandwidthRows)) {
                    $bandwidthRows = [];
                }

                $monthStart = now()->startOfMonth()->timestamp;
                $bandwidthUsedBytes = 0;
                foreach ($bandwidthRows as $bandwidthRow) {
                    if (!is_array($bandwidthRow)) {
                        continue;
                    }

                    $recordMonth = (int) ($bandwidthRow['month_start'] ?? 0);
                    if ($recordMonth > 0 && $recordMonth < $monthStart) {
                        continue;
                    }

                    $bandwidthUsedBytes += max(0, (int) ($bandwidthRow['bytes'] ?? 0));
                }
            } catch (Throwable $exception) {
                report($exception);
                $bandwidthUsageError = 'Monthly bandwidth usage is temporarily unavailable.';
            }
        }

        $diskRemainingBytes = $diskLimitBytes !== null && $diskUsedBytes !== null
            ? max(0, $diskLimitBytes - $diskUsedBytes)
            : null;
        $bandwidthRemainingBytes = $bandwidthLimitBytes !== null && $bandwidthUsedBytes !== null
            ? max(0, $bandwidthLimitBytes - $bandwidthUsedBytes)
            : null;

        $diskUsedPercent = $diskLimitBytes > 0 && $diskUsedBytes !== null
            ? min(100, round(($diskUsedBytes / $diskLimitBytes) * 100, 1))
            : 0;
        $bandwidthUsedPercent = $bandwidthLimitBytes > 0 && $bandwidthUsedBytes !== null
            ? min(100, round(($bandwidthUsedBytes / $bandwidthLimitBytes) * 100, 1))
            : 0;

        $diskUsedFormatted = $this->formatStorageBytes($diskUsedBytes);
        $diskRemainingFormatted = $this->formatStorageBytes($diskRemainingBytes);
        $diskLimitFormatted = $this->formatStorageBytes($diskLimitBytes);
        $bandwidthUsedFormatted = $this->formatStorageBytes($bandwidthUsedBytes);
        $bandwidthRemainingFormatted = $this->formatStorageBytes($bandwidthRemainingBytes);
        $bandwidthLimitFormatted = $this->formatStorageBytes($bandwidthLimitBytes);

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
                $databaseNames = collect($databases)->map(function ($database) {
                    if (is_string($database)) {
                        return trim($database);
                    }

                    return is_array($database)
                        ? trim((string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? ''))
                        : '';
                })->filter()->unique()->values()->all();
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
            'databaseNames',
            'databasesError',
            'databaseUsers',
            'databaseUsersError',
            'accessUnavailable',
            'diskAvailable',
            'diskUnlimited',
            'diskUsedFormatted',
            'diskRemainingFormatted',
            'diskLimitFormatted',
            'diskUsedPercent',
            'bandwidthUsageError',
            'bandwidthUsedBytes',
            'bandwidthUnlimited',
            'bandwidthLimitBytes',
            'bandwidthUsedFormatted',
            'bandwidthRemainingFormatted',
            'bandwidthLimitFormatted',
            'bandwidthUsedPercent'
        ));
    }
    private function uapiData(array $payload): array
    {
        $candidates = [
            data_get($payload, 'data.uapi.data'),
            data_get($payload, 'data.uapi.result.data'),
            data_get($payload, 'data.result.data'),
            data_get($payload, 'result.data'),
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate)) {
                return $candidate;
            }
        }

        return [];
    }

    private function parseStorageBytes(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim((string) $value);
        if (strtolower($value) === 'unlimited' || !preg_match('/^([\d,.]+)\s*([kmgtpe]?)(?:i?b)?$/i', $value, $matches)) {
            return null;
        }

        $number = (float) str_replace(',', '', $matches[1]);
        $unit = strtoupper($matches[2] ?? '');
        $power = match ($unit) {
            'K' => 1,
            'M' => 2,
            'G' => 3,
            'T' => 4,
            'P' => 5,
            'E' => 6,
            default => 0,
        };

        return $number * (1024 ** $power);
    }

    private function formatStorageBytes(?float $bytes): string
    {
        if ($bytes === null) {
            return 'Not reported';
        }

        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $unitIndex = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return number_format($bytes / (1024 ** $unitIndex), 2) . ' ' . $units[$unitIndex];
    }

}