<?php

namespace App\Http\Controllers;

use App\Models\ManagedServer;
use Illuminate\Http\Request;

class AdminServerController
{
    public function index()
    {
        $diskPath = base_path();
        $diskTotal = @disk_total_space($diskPath);
        $diskFree = @disk_free_space($diskPath);
        $memory = $this->memoryStats();
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        $cpuCores = $this->cpuCores();

        $currentServer = [
            'name' => gethostname() ?: 'Current application server',
            'hostname' => gethostname() ?: 'Unavailable',
            'ip' => request()->server('SERVER_ADDR') ?: gethostbyname(gethostname() ?: 'localhost'),
            'os' => php_uname('s') . ' ' . php_uname('r'),
            'architecture' => php_uname('m'),
            'php' => PHP_VERSION,
            'web_server' => request()->server('SERVER_SOFTWARE') ?: 'Not reported by web server',
            'cpu_cores' => $cpuCores,
            'load' => is_array($load) ? array_map(fn ($value) => round((float) $value, 2), $load) : null,
            'ram_total' => $memory['total'],
            'ram_used' => $memory['used'],
            'ram_percent' => $memory['percent'],
            'disk_total' => is_numeric($diskTotal) ? (int) $diskTotal : null,
            'disk_free' => is_numeric($diskFree) ? (int) $diskFree : null,
            'disk_used' => is_numeric($diskTotal) && is_numeric($diskFree) ? max(0, (int) $diskTotal - (int) $diskFree) : null,
            'disk_percent' => is_numeric($diskTotal) && $diskTotal > 0 && is_numeric($diskFree) ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1) : null,
            'uptime' => $this->uptime(),
            'checked_at' => now(),
        ];

        $servers = ManagedServer::latest()->paginate(15);

        return view('admin.servers', compact('currentServer', 'servers'));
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

        return redirect()->route('admin.servers')->with('status', 'Server added to the registry. Install/connect its monitoring agent in a later integration step to receive live metrics.');
    }

    private function memoryStats(): array
    {
        $path = '/proc/meminfo';
        if (!is_readable($path)) return ['total' => null, 'used' => null, 'percent' => null];

        $contents = @file_get_contents($path);
        if ($contents === false) return ['total' => null, 'used' => null, 'percent' => null];

        preg_match('/^MemTotal:\s+(\d+)\s+kB/m', $contents, $totalMatch);
        preg_match('/^MemAvailable:\s+(\d+)\s+kB/m', $contents, $availableMatch);
        if (!isset($totalMatch[1], $availableMatch[1]) || (int) $totalMatch[1] <= 0) {
            return ['total' => null, 'used' => null, 'percent' => null];
        }

        $total = (int) $totalMatch[1] * 1024;
        $used = max(0, $total - ((int) $availableMatch[1] * 1024));
        return ['total' => $total, 'used' => $used, 'percent' => round(($used / $total) * 100, 1)];
    }

    private function cpuCores(): ?int
    {
        if (!is_readable('/proc/cpuinfo')) return null;
        $contents = @file_get_contents('/proc/cpuinfo');
        if ($contents === false) return null;
        preg_match_all('/^processor\s*:/m', $contents, $matches);
        return count($matches[0]) ?: null;
    }

    private function uptime(): ?string
    {
        if (!is_readable('/proc/uptime')) return null;
        $contents = @file_get_contents('/proc/uptime');
        if ($contents === false) return null;
        $seconds = (int) floor((float) strtok(trim($contents), ' '));
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        return ($days ? $days . 'd ' : '') . $hours . 'h ' . $minutes . 'm';
    }
}