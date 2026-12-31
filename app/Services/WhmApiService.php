<?php

namespace App\Services;

use App\Models\Hosting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhmApiService
{
    /**
     * Resolve WHM credentials by the hostname saved on the hosting account.
     * WHM_SERVERS is a JSON object keyed by hostname in config/services.php.
     */
    public function serverFor(Hosting $hosting): array
    {
        $assignedHostname = $this->normalizeHostname((string) $hosting->server_hostname);
        if ($assignedHostname === '') {
            throw new RuntimeException('This hosting account has no assigned server hostname.');
        }

        $servers = (array) config('services.whm.servers', []);
        foreach ($servers as $hostname => $credentials) {
            if ($this->normalizeHostname((string) $hostname) === $assignedHostname) {
                $credentials = (array) $credentials;
                $username = trim((string) ($credentials['username'] ?? ''));
                $token = trim((string) ($credentials['token'] ?? ''));
                if ($username === '' || $token === '') {
                    throw new RuntimeException('WHM credentials are incomplete for the assigned hosting server.');
                }

                return [
                    'hostname' => $assignedHostname,
                    'username' => $username,
                    'token' => $token,
                ];
            }
        }

        // Backwards compatibility: the legacy single-server variables may only
        // be used when their hostname exactly matches the account's assigned host.
        $legacyHostname = $this->normalizeHostname((string) config('services.whm.hostname'));
        if ($legacyHostname !== '' && hash_equals($legacyHostname, $assignedHostname)) {
            $username = trim((string) config('services.whm.username'));
            $token = trim((string) config('services.whm.token'));
            if ($username !== '' && $token !== '') {
                return [
                    'hostname' => $assignedHostname,
                    'username' => $username,
                    'token' => $token,
                ];
            }
        }

        throw new RuntimeException('No WHM credentials are configured in .env for the hosting account assigned to ' . $assignedHostname . '.');
    }

    /**
     * Resolve the primary WHM server configured for infrastructure monitoring.
     * WHM_SERVERS is keyed by server hostname; legacy single-server variables
     * remain supported for existing installations.
     */
    public function primaryServer(): array
    {
        $servers = (array) config('services.whm.servers', []);
        foreach ($servers as $hostname => $credentials) {
            $credentials = (array) $credentials;
            $username = trim((string) ($credentials['username'] ?? ''));
            $token = trim((string) ($credentials['token'] ?? ''));
            $hostname = $this->normalizeHostname((string) $hostname);

            if ($hostname !== '' && $username !== '' && $token !== '') {
                return ['hostname' => $hostname, 'username' => $username, 'token' => $token];
            }
        }

        $hostname = $this->normalizeHostname((string) config('services.whm.hostname'));
        $username = trim((string) config('services.whm.username'));
        $token = trim((string) config('services.whm.token'));

        if ($hostname !== '' && $username !== '' && $token !== '') {
            return ['hostname' => $hostname, 'username' => $username, 'token' => $token];
        }

        throw new RuntimeException('No complete WHM server credentials are configured in the production .env file.');
    }

    /**
     * Make a read-only WHM API 1 request using an explicitly resolved server.
     */
    public function requestServer(array $server, string $function, array $parameters = []): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'whm ' . $server['username'] . ':' . $server['token'],
            'Accept' => 'application/json',
        ])->timeout(20)->get(
            'https://' . $server['hostname'] . ':2087/json-api/' . $function,
            ['api.version' => 1] + $parameters
        );

        $payload = $response->json();
        if ($response->failed() || !is_array($payload)) {
            throw new RuntimeException('WHM ' . $function . ' request failed (HTTP ' . $response->status() . ').');
        }

        if ((int) data_get($payload, 'metadata.result', 1) !== 1) {
            throw new RuntimeException((string) data_get($payload, 'metadata.reason', 'WHM rejected the request.'));
        }

        return $payload;
    }

    public function request(Hosting $hosting, string $function, array $parameters = []): array
    {
        $server = $this->serverFor($hosting);
        $response = Http::withHeaders([
            'Authorization' => 'whm ' . $server['username'] . ':' . $server['token'],
            'Accept' => 'application/json',
        ])->timeout(30)->get(
            'https://' . $server['hostname'] . ':2087/json-api/' . $function,
            ['api.version' => 1] + $parameters
        );

        $payload = $response->json();
        if ($response->failed() || !is_array($payload)) {
            throw new RuntimeException('WHM ' . $function . ' request failed: ' . ($response->body() ?: 'Invalid response.'));
        }

        if ((int) data_get($payload, 'metadata.result', 1) !== 1) {
            throw new RuntimeException((string) data_get($payload, 'metadata.reason', 'WHM rejected the request.'));
        }

        return $payload;
    }

    public function uapi(Hosting $hosting, string $module, string $function, array $parameters = []): array
    {
        $server = $this->serverFor($hosting);
        $response = Http::withHeaders([
            'Authorization' => 'whm ' . $server['username'] . ':' . $server['token'],
            'Accept' => 'application/json',
        ])->timeout(30)->get(
            'https://' . $server['hostname'] . ':2087/json-api/uapi_cpanel',
            [
                'api.version' => 1,
                'cpanel.user' => strtolower((string) $hosting->username),
                'cpanel.module' => $module,
                'cpanel.function' => $function,
            ] + $parameters
        );

        $payload = $response->json();
        if ($response->failed() || !is_array($payload)) {
            throw new RuntimeException('cPanel ' . $module . '::' . $function . ' request failed: ' . ($response->body() ?: 'Invalid response.'));
        }

        if ((int) data_get($payload, 'metadata.result', 1) !== 1) {
            throw new RuntimeException((string) data_get($payload, 'metadata.reason', 'WHM rejected the cPanel API request.'));
        }

        $uapiResult = data_get($payload, 'data.uapi');
        $uapiStatus = data_get(
            $uapiResult,
            'status',
            data_get($uapiResult, 'result.status', data_get($payload, 'result.status', 1))
        );

        if ((int) $uapiStatus !== 1) {
            $errors = data_get(
                $uapiResult,
                'errors',
                data_get($uapiResult, 'result.errors', data_get($payload, 'result.errors', []))
            );
            $message = is_array($errors) ? (string) ($errors[0] ?? '') : (string) $errors;
            throw new RuntimeException($message !== '' ? $message : 'cPanel rejected the requested operation.');
        }

        return $payload;
    }

    public function api2(Hosting $hosting, string $module, string $function, array $parameters = []): array
    {
        $server = $this->serverFor($hosting);
        $response = Http::withHeaders([
            'Authorization' => 'whm ' . $server['username'] . ':' . $server['token'],
            'Accept' => 'application/json',
        ])->timeout(30)->get(
            'https://' . $server['hostname'] . ':2087/json-api/cpanel',
            [
                'cpanel_jsonapi_user' => strtolower((string) $hosting->username),
                'cpanel_jsonapi_apiversion' => 2,
                'cpanel_jsonapi_module' => $module,
                'cpanel_jsonapi_func' => $function,
            ] + $parameters
        );

        $payload = $response->json();
        if ($response->failed() || !is_array($payload)) {
            throw new RuntimeException('cPanel API 2 ' . $module . '::' . $function . ' request failed: ' . ($response->body() ?: 'Invalid response.'));
        }

        if ((int) data_get($payload, 'cpanelresult.event.result', 0) !== 1
            && (int) data_get($payload, 'cpanelresult.data.0.result', 0) !== 1) {
            $reason = data_get($payload, 'cpanelresult.data.0.reason')
                ?: data_get($payload, 'cpanelresult.error')
                ?: 'cPanel rejected the API 2 request.';
            throw new RuntimeException((string) $reason);
        }

        return $payload;
    }

    private function normalizeHostname(string $hostname): string
    {
        $hostname = strtolower(trim($hostname));
        $hostname = preg_replace('#^https?://#i', '', $hostname);
        return rtrim((string) preg_replace('/:\d+$/', '', $hostname), '.');
    }
}
