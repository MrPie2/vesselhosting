<?php

namespace App\Http\Controllers;

use App\Models\Hosting;
use App\Services\WhmApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class DeploymentController
{
    public function index(Request $request)
    {
        $hostings = Auth::user()->hostings()->where('status', 'active')->whereNotNull('username')->whereNotNull('server_hostname')->latest()->get();
        $selectedHosting = $hostings->firstWhere('id', (int) $request->query('hosting'));
        if (!$selectedHosting && $hostings->count() === 1) $selectedHosting = $hostings->first();
        $repositories = [];
        $repositoryError = null;
        if ($selectedHosting) {
            try {
                $payload = app(WhmApiService::class)->uapi($selectedHosting, 'VersionControl', 'retrieve');
                $repositories = data_get($payload, 'data.uapi.data', data_get($payload, 'data.uapi.result.data', data_get($payload, 'data.result.data', [])));
                if (!is_array($repositories)) $repositories = [];
            } catch (Throwable $exception) {
                report($exception);
                $repositoryError = 'Git repositories could not be loaded. Confirm Git Version Control is enabled for this cPanel account.';
            }
        }
        return view('dashboard.deployment', compact('hostings', 'selectedHosting', 'repositories', 'repositoryError'));
    }

    public function storeRepository(Request $request)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'repository_url' => ['required', 'url', 'max:2048', 'regex:/^https:\/\//i'],
            'directory' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
        ]);
        $hosting = $this->hosting((int) $data['hosting_id']);
        $root = '/home/' . strtolower($hosting->username) . '/repositories/' . $data['directory'];
        try {
            app(WhmApiService::class)->uapi($hosting, 'VersionControl', 'create', [
                'type' => 'git',
                'name' => $data['name'],
                'repository_root' => $root,
                'source_repository' => json_encode(['remote_name' => 'origin', 'url' => $data['repository_url']], JSON_THROW_ON_ERROR),
            ]);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('dashboard.deployment', ['hosting' => $hosting->id])->withErrors(['deployment' => 'Could not connect this repository. Check the clone URL and cPanel Git Version Control availability.']);
        }
        return redirect()->route('dashboard.deployment', ['hosting' => $hosting->id])->with('status', 'Repository connected. Add a valid .cpanel.yml file before deploying.');
    }

    public function deploy(Request $request)
    {
        $data = $request->validate(['hosting_id' => ['required', 'integer'], 'repository_root' => ['required', 'string', 'max:512']]);
        $hosting = $this->hosting((int) $data['hosting_id']);
        $prefix = '/home/' . strtolower($hosting->username) . '/repositories/';
        $relative = str_starts_with($data['repository_root'], $prefix) ? substr($data['repository_root'], strlen($prefix)) : '';
        abort_unless($relative !== '' && preg_match('/^[A-Za-z0-9._\/-]+$/', $relative) && !str_contains($relative, '..'), 422);
        try {
            app(WhmApiService::class)->uapi($hosting, 'VersionControlDeployment', 'create', ['repository_root' => $data['repository_root']]);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('dashboard.deployment', ['hosting' => $hosting->id])->withErrors(['deployment' => 'Deployment could not start. Confirm .cpanel.yml exists and the repository is ready to deploy.']);
        }
        return redirect()->route('dashboard.deployment', ['hosting' => $hosting->id])->with('status', 'Deployment task submitted to cPanel.');
    }

    private function hosting(int $id): Hosting
    {
        $hosting = Hosting::query()->findOrFail($id);
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);
        abort_unless(strtolower((string) $hosting->status) === 'active' && !in_array(strtolower((string) $hosting->provisioning_status), ['failed', 'pending', 'processing', 'terminated'], true) && filled($hosting->username) && filled($hosting->server_hostname), 403);
        return $hosting;
    }
}
