<?php

namespace App\Http\Controllers;

use App\Models\ManagedServer;
use App\Services\WhmApiService;
use Illuminate\Http\Request;
use Throwable;

class AdminServerController
{
    public function index(WhmApiService $whm)
    {
        $currentServer = null;
        $connectionError = null;

        try {
            $server = $whm->primaryServer();
            $version = $whm->requestServer($server, 'version');
            $hostname = $whm->requestServer($server, 'gethostname');
            $publicIp = $whm->requestServer($server, 'get_public_ip');
            $load = $whm->requestServer($server, 'systemloadavg');

            $versionData = (array) data_get($version, 'data', []);
            $hostnameData = (array) data_get($hostname, 'data', []);
            $publicIpData = (array) data_get($publicIp, 'data', []);
            $loadData = (array) data_get($load, 'data', []);

            $currentServer = [
                'name' => (string) ($hostnameData['hostname'] ?? $server['hostname']),
                'hostname' => (string) ($hostnameData['hostname'] ?? $server['hostname']),
                'ip' => (string) ($publicIpData['ip'] ?? $publicIpData['public_ip'] ?? $hostnameData['ip'] ?? 'Not returned by WHM'),
                'os' => 'Not exposed by current reseller WHM API permissions',
                'kernel' => 'Not exposed by current reseller WHM API permissions',
                'cpanel' => (string) ($versionData['version'] ?? 'Not returned by WHM'),
                'apache' => 'Agent/API permission required',
                'mysql' => 'Agent/API permission required',
                'load' => $loadData,
                'ram_total' => null,
                'ram_used' => null,
                'ram_percent' => null,
                'disk_total' => null,
                'disk_free' => null,
                'disk_used' => null,
                'disk_percent' => null,
                'checked_at' => now(),
            ];
        } catch (Throwable $exception) {
            report($exception);
            $connectionError = $exception->getMessage();
        }

        $servers = ManagedServer::latest()->paginate(15);

        return view('admin.servers', compact('currentServer', 'connectionError', 'servers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'ip'],
            'role' => ['required', 'in:web,whm,dns,database,storage,backup,other'],
            'provider' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['status'] = 'pending';
        $server = ManagedServer::create($data);

        app(\App\Services\ActivityLogger::class)->log(
            'server.registered',
            'infrastructure',
            'A server was added to the Vesselhost server registry: ' . $server->name . '.',
            $server,
            'info',
            ['role' => $server->role, 'hostname' => $server->hostname, 'ip_address' => $server->ip_address],
            $request->user()->id
        );

        return redirect()->route('admin.servers')->with('status', 'Server added to the registry. Connect its WHM API credentials or monitoring agent to receive live server information.');
    }
}
