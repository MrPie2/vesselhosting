<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Services\WhmApiService;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class HostingServiceController
{
    public function storeEmail(Request $request, Hosting $hosting)
    {
        $this->assertManageable($hosting);
        $data = $request->validate([
            'email' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9._+-]+$/'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
            'quota' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $domain = strtolower(trim((string) ($hosting->domain)));
        abort_unless($domain !== '' && filter_var('mail@'.$domain, FILTER_VALIDATE_EMAIL), 422, 'A valid hosting domain is required.');

        try {
            app(WhmApiService::class)->uapi($hosting, 'Email', 'add_pop', [
                'email' => $data['email'],
                'domain' => $domain,
                'password' => $data['password'],
                'quota' => (int) $data['quota'],
                'send_welcome_email' => 0,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'The email account could not be created. Check the details or contact support.'])->withInput($request->except('password'));
        }

        app(ActivityLogger::class)->log('hosting.email.created', 'hosting_services', 'Email account ' . $data['email'] . '@' . $domain . ' created.', $hosting, 'success', ['email' => $data['email'] . '@' . $domain], $hosting->user_id);
        return back()->with('status', 'Email account created successfully.');
    }

    public function destroyEmail(Request $request, Hosting $hosting)
    {
        $this->assertManageable($hosting);
        $data = $request->validate([
            'email_address' => ['required', 'email:rfc', 'max:254'],
        ]);

        try {
            app(WhmApiService::class)->uapi($hosting, 'Email', 'delete_pop', [
                'email' => strtolower($data['email_address']),
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'The email account could not be deleted.']);
        }

        app(ActivityLogger::class)->log('hosting.email.deleted', 'hosting_services', 'Email account ' . $data['email_address'] . ' deleted.', $hosting, 'warning', ['email' => $data['email_address']], $hosting->user_id);
        return back()->with('status', 'Email account deleted.');
    }

    public function storeDatabase(Request $request, Hosting $hosting)
    {
        $this->assertManageable($hosting);
        $data = $request->validate([
            'database' => ['required', 'string', 'min:1', 'max:40', 'regex:/^[a-zA-Z0-9_]+$/'],
        ]);

        try {
            app(WhmApiService::class)->uapi($hosting, 'Mysql', 'create_database', [
                'name' => $data['database'],
                'prefix-size' => 16,
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'The database could not be created. Check the name or contact support.'])->withInput();
        }

        app(ActivityLogger::class)->log('hosting.database.created', 'hosting_services', 'Database ' . $data['database'] . ' created.', $hosting, 'success', ['database' => $data['database']], $hosting->user_id);
        return back()->with('status', 'Database created successfully.');
    }

    public function storeDatabaseUser(Request $request, Hosting $hosting)
    {
        $this->assertManageable($hosting);
        $data = $request->validate([
            'database' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_]+$/'],
            'database_user' => ['required', 'string', 'min:1', 'max:16', 'regex:/^[a-zA-Z0-9_]+$/'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);

        $service = app(WhmApiService::class);
        try {
            $listed = $service->uapi($hosting, 'Mysql', 'list_databases');
            $databases = $this->uapiData($listed);
            $ownedNames = collect($databases)->map(function ($database) {
                if (is_string($database)) {
                    return $database;
                }
                return (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '');
            })->filter()->all();

            abort_unless(in_array($data['database'], $ownedNames, true), 404, 'Database not found on this hosting account.');

            $service->uapi($hosting, 'Mysql', 'create_user', [
                'name' => $data['database_user'],
                'password' => $data['password'],
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'The database user could not be created. Check the username or contact support.']);
        }

        try {
            $service->uapi($hosting, 'Mysql', 'set_privileges_on_database', [
                'user' => $data['database_user'],
                'database' => $data['database'],
                'privileges' => 'ALL PRIVILEGES',
            ]);
        } catch (Throwable $exception) {
            report($exception);
            try {
                $service->uapi($hosting, 'Mysql', 'delete_user', [
                    'name' => $data['database_user'],
                ]);
            } catch (Throwable $rollbackException) {
                report($rollbackException);
            }

            return back()->withErrors(['hosting_service' => 'The database user was created, but its permissions could not be assigned. The system attempted to remove the new user; please verify in cPanel.']);
        }

        app(ActivityLogger::class)->log('hosting.database_user.created', 'hosting_services', 'Database user ' . $data['database_user'] . ' created for database ' . $data['database'] . '.', $hosting, 'success', ['database' => $data['database'], 'database_user' => $data['database_user']], $hosting->user_id);
        return back()->with('status', 'Database user created and granted access to the selected database.');
    }

    public function destroyDatabase(Request $request, Hosting $hosting)
    {
        $this->assertManageable($hosting);
        $data = $request->validate([
            'database' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_]+$/'],
        ]);

        try {
            $service = app(WhmApiService::class);
            $listed = $service->uapi($hosting, 'Mysql', 'list_databases');
            $databases = $this->uapiData($listed);
            $ownedNames = collect($databases)->map(function ($database) {
                if (is_string($database)) {
                    return $database;
                }
                return (string) ($database['database'] ?? $database['name'] ?? $database['db'] ?? '');
            })->filter()->all();

            abort_unless(in_array($data['database'], $ownedNames, true), 404, 'Database not found on this hosting account.');

            $service->uapi($hosting, 'Mysql', 'delete_database', [
                'name' => $data['database'],
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'The database could not be deleted.']);
        }

        app(ActivityLogger::class)->log('hosting.database.deleted', 'hosting_services', 'Database ' . $data['database'] . ' deleted.', $hosting, 'warning', ['database' => $data['database']], $hosting->user_id);
        return back()->with('status', 'Database deleted.');
    }

    public function phpMyAdmin(Hosting $hosting)
    {
        $this->assertManageable($hosting);

        try {
            $service = app(WhmApiService::class);
            $server = $service->serverFor($hosting);
            $payload = $service->request($hosting, 'create_user_session', [
                'user' => strtolower((string) $hosting->username),
                'service' => 'cpaneld',
                'goto_app' => 'phpMyAdmin',
            ]);

            $url = (string) data_get($payload, 'data.url', '');
            $parts = parse_url($url);
            abort_unless(
                is_array($parts)
                && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
                && strtolower((string) ($parts['host'] ?? '')) === $server['hostname']
                && isset($parts['path']),
                502,
                'The server returned an invalid phpMyAdmin session URL.'
            );

            app(ActivityLogger::class)->log('hosting.phpmyadmin.opened', 'hosting_services', 'Customer opened phpMyAdmin for ' . $hosting->domain . '.', $hosting, 'info', [], $hosting->user_id);
            return redirect()->away($url);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['hosting_service' => 'phpMyAdmin could not be opened. Please contact support if the problem continues.']);
        }
    }

    private function assertManageable(Hosting $hosting): void
    {
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);

        $status = strtolower((string) $hosting->status);
        $provisioning = strtolower((string) $hosting->provisioning_status);

        abort_unless(
            $status === 'active'
            && !in_array($provisioning, ['failed', 'pending', 'processing', 'terminated'], true)
            && filled($hosting->username)
            && filled($hosting->server_hostname),
            403,
            'This hosting account is not currently available for server management.'
        );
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
}
