<?php

namespace App\Http\Controllers;

use App\Models\DeploymentProject;
use App\Models\GithubConnection;
use App\Models\Hosting;
use App\Services\DeploymentSshKeyService;
use App\Services\GithubUserTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DeploymentController
{
    public function index()
    {
        $hostings = Auth::user()->hostings()
            ->where('status', 'active')
            ->whereNotNull('username')
            ->whereNotNull('server_hostname')
            ->latest()
            ->get();

        $projects = DeploymentProject::with(['hosting', 'deployments' => fn ($query) => $query->limit(5)])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $githubConnection = GithubConnection::where('user_id', Auth::id())->first();

        return view('dashboard.deployment', compact('hostings', 'projects', 'githubConnection'));
    }

    public function redirectToGithub(Request $request)
    {
        $clientId = config('services.github_deployment.client_id');
        $redirect = config('services.github_deployment.redirect');
        $appSlug = config('services.github_deployment.app_slug');

        if (!$clientId || !$redirect || !config('services.github_deployment.client_secret') || !$appSlug) {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'GitHub App authorization is not configured. Please contact Vesselhost support.']);
        }

        if ($request->filled('installation_id') && $request->query('setup_action') === 'install') {
            $request->session()->put('github_installation_id', (int) $request->query('installation_id'));
        }

        $installationId = $request->session()->get('github_installation_id')
            ?: GithubConnection::where('user_id', Auth::id())->value('installation_id');

        if (!$installationId) {
            return redirect()->away('https://github.com/apps/' . rawurlencode($appSlug) . '/installations/new');
        }

        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $request->session()->put(['github_oauth_state' => $state, 'github_oauth_verifier' => $verifier]);

        return redirect()->away('https://github.com/login/oauth/authorize?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirect,
            'state' => $state,
            'allow_signup' => 'false',
            'scope' => 'offline_access',
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]));
    }

    public function githubCallback(Request $request)
    {
        $expectedState = (string) $request->session()->pull('github_oauth_state');
        $codeVerifier = (string) $request->session()->pull('github_oauth_verifier');
        $installationId = $request->session()->pull('github_installation_id')
            ?: GithubConnection::where('user_id', Auth::id())->value('installation_id');
        if (!$expectedState || !$codeVerifier || !hash_equals($expectedState, (string) $request->query('state'))) {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'GitHub authorization could not be verified. Please try connecting again.']);
        }

        if ($request->filled('error')) {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'GitHub authorization was cancelled or denied.']);
        }

        $code = (string) $request->query('code');
        if ($code === '') {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'GitHub did not return an authorization code.']);
        }

        try {
            $tokenResponse = Http::asForm()->acceptJson()->timeout(20)->post('https://github.com/login/oauth/access_token', [
                'client_id' => config('services.github_deployment.client_id'),
                'client_secret' => config('services.github_deployment.client_secret'),
                'code' => $code,
                'redirect_uri' => config('services.github_deployment.redirect'),
                'code_verifier' => $codeVerifier,
            ]);

            if (!$tokenResponse->successful() || !$tokenResponse->json('access_token')) {
                throw new RuntimeException('GitHub did not issue an access token.');
            }

            $accessToken = (string) $tokenResponse->json('access_token');
            $profileResponse = Http::acceptJson()->withToken($accessToken)->timeout(20)->get('https://api.github.com/user');
            $profileResponse->throw();
            $profile = $profileResponse->json();

            GithubConnection::updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'github_user_id' => (string) ($profile['id'] ?? ''),
                    'installation_id' => $installationId,
                    'github_login' => (string) $profile['login'],
                    'access_token' => $accessToken,
                    'refresh_token' => $tokenResponse->json('refresh_token'),
                    'expires_at' => $tokenResponse->json('expires_in')
                        ? now()->addSeconds((int) $tokenResponse->json('expires_in'))
                        : null,
                    'refresh_token_expires_at' => $tokenResponse->json('refresh_token_expires_in')
                        ? now()->addSeconds((int) $tokenResponse->json('refresh_token_expires_in'))
                        : null,
                    'connected_at' => now(),
                ]
            );

            return redirect()->route('dashboard.deployment')
                ->with('status', 'GitHub account @' . $profile['login'] . ' connected. Repositories will remain owned by your GitHub account.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'Vesselhost could not complete GitHub authorization. Please try again.']);
        }
    }

    public function connect(Request $request, GithubUserTokenService $tokens)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'repository_url' => ['required', 'url', 'max:2048'],
            'branch' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'deploy_path' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'ci_cd_enabled' => ['nullable', 'boolean'],
            'run_migrations' => ['nullable', 'boolean'],
        ]);

        $this->validateDeployPath($data['deploy_path']);
        $hosting = $this->ownedActiveHosting($data['hosting_id']);
        $connection = GithubConnection::where('user_id', Auth::id())->first();

        if (!$connection) {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'Connect your GitHub account before linking a repository.']);
        }

        $parts = parse_url($data['repository_url']);
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = explode('/', preg_replace('/\.git$/i', '', $path));

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'github.com'
            || count($segments) !== 2
            || !preg_match('/^[A-Za-z0-9_.-]+$/', $segments[0])
            || !preg_match('/^[A-Za-z0-9_.-]+$/', $segments[1])) {
            throw ValidationException::withMessages([
                'repository_url' => 'Enter a valid GitHub repository URL, such as https://github.com/username/repository.',
            ]);
        }

        [$owner, $repository] = $segments;

        try {
            $token = $tokens->accessToken($connection);
            $api = Http::acceptJson()->withToken($token)->timeout(25);
            $repoResponse = $api->get("https://api.github.com/repos/{$owner}/{$repository}");

            if ($repoResponse->status() === 404) {
                return back()->withInput()->with('repo_creation_prompt', [
                    'repository_name' => $repository,
                    'repository_owner' => $owner,
                    'hosting_id' => $hosting->id,
                    'branch' => $data['branch'] ?? '',
                    'deploy_path' => $data['deploy_path'],
                    'ci_cd_enabled' => $request->boolean('ci_cd_enabled'),
                    'run_migrations' => $request->boolean('run_migrations'),
                ]);
            }

            if ($repoResponse->status() === 401 || $repoResponse->status() === 403) {
                throw new RuntimeException('GitHub denied access. Check the GitHub App permissions and reconnect if necessary.');
            }

            $repoResponse->throw();
            $repoData = $repoResponse->json();
            $this->ensureInstallationRepositoryAccess($api, $connection, (int) $repoData['id']);
            $contentsResponse = $api->get("https://api.github.com/repos/{$owner}/{$repository}/contents");
            $contentsResponse->throw();

            $rootFiles = collect($contentsResponse->json())->pluck('name')->filter()
                ->map(fn ($name) => strtolower($name))->all();
            $projectType = $this->detectProjectType($api, $owner, $repository, $rootFiles);
            $branch = trim((string) ($data['branch'] ?? '')) ?: (string) ($repoData['default_branch'] ?? 'main');

            DeploymentProject::create([
                'user_id' => Auth::id(),
                'hosting_id' => $hosting->id,
                'repository_url' => "https://github.com/{$owner}/{$repository}.git",
                'repository_owner' => $owner,
                'repository_name' => $repository,
                'branch' => $branch,
                'project_type' => $projectType,
                'deploy_path' => trim($data['deploy_path'], '/'),
                'ci_cd_enabled' => $request->boolean('ci_cd_enabled'),
                'run_migrations' => $request->boolean('run_migrations'),
                'github_token' => null,
                'status' => 'connected',
            ]);

            return redirect()->route('dashboard.deployment')
                ->with('status', ucfirst($projectType) . ' project connected and inspected successfully. Deployment execution is the next setup stage.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'deployment' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Could not inspect this GitHub repository. Check your GitHub connection and repository access.',
            ]);
        }
    }

    public function createRepository(Request $request, GithubUserTokenService $tokens)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'repository_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.-]+$/'],
            'branch' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'deploy_path' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'ci_cd_enabled' => ['nullable', 'boolean'],
            'run_migrations' => ['nullable', 'boolean'],
        ]);

        $this->validateDeployPath($data['deploy_path']);
        $hosting = $this->ownedActiveHosting($data['hosting_id']);
        $connection = GithubConnection::where('user_id', Auth::id())->first();

        if (!$connection) {
            return redirect()->route('dashboard.deployment')
                ->withErrors(['github' => 'Connect your GitHub account before creating a repository.']);
        }

        $prompt = [
            'repository_name' => $data['repository_name'],
            'repository_owner' => $connection->github_login,
            'hosting_id' => $hosting->id,
            'branch' => $data['branch'] ?? '',
            'deploy_path' => $data['deploy_path'],
            'ci_cd_enabled' => (bool) ($data['ci_cd_enabled'] ?? false),
            'run_migrations' => (bool) ($data['run_migrations'] ?? false),
        ];

        try {
            $token = $tokens->accessToken($connection);
            $api = Http::acceptJson()->withToken($token)->timeout(30);
            $profileResponse = $api->get('https://api.github.com/user');
            $profileResponse->throw();
            $profile = $profileResponse->json();

            if (strcasecmp((string) $profile['login'], (string) $connection->github_login) !== 0) {
                throw new RuntimeException('The connected GitHub identity changed. Reconnect your account before creating a repository.');
            }

            // GitHub creates the repository directly in the authenticated customer's account.
            $createResponse = $api->post('https://api.github.com/user/repos', [
                'name' => $data['repository_name'],
                'private' => true,
                'auto_init' => true,
                'description' => 'Application repository created by its owner through Vesselhost.',
            ]);

            if ($createResponse->status() === 422) {
                return back()->withInput()->with('repo_creation_prompt', $prompt)
                    ->withErrors(['repository_name' => 'That repository name is already in use in your GitHub account. Connect the existing repository instead or choose another name.']);
            }

            if ($createResponse->status() === 403) {
                throw new RuntimeException('GitHub did not grant repository-creation permission to this app. Review the GitHub App permissions and reconnect.');
            }

            $createResponse->throw();
            $repositoryData = $createResponse->json();
            $this->ensureInstallationRepositoryAccess($api, $connection, (int) $repositoryData['id']);
            $owner = (string) data_get($repositoryData, 'owner.login', $connection->github_login);
            $repository = (string) $repositoryData['name'];
            $fullName = $owner . '/' . $repository;
            $rootFilesResponse = $api->get("https://api.github.com/repos/{$fullName}/contents");
            $rootFilesResponse->throw();
            $rootFiles = collect($rootFilesResponse->json())->pluck('name')->filter()
                ->map(fn ($name) => strtolower($name))->all();
            $branch = trim((string) ($data['branch'] ?? '')) ?: (string) data_get($repositoryData, 'default_branch', 'main');
            $projectType = $this->detectProjectType($api, $owner, $repository, $rootFiles);

            DeploymentProject::create([
                'user_id' => Auth::id(),
                'hosting_id' => $hosting->id,
                'repository_url' => "https://github.com/{$fullName}.git",
                'repository_owner' => $owner,
                'repository_name' => $repository,
                'branch' => $branch,
                'project_type' => $projectType,
                'deploy_path' => trim($data['deploy_path'], '/'),
                'ci_cd_enabled' => (bool) ($data['ci_cd_enabled'] ?? false),
                'run_migrations' => (bool) ($data['run_migrations'] ?? false),
                'github_token' => null,
                'status' => 'connected',
            ]);

            return redirect()->route('dashboard.deployment')
                ->with('status', "Private repository {$fullName} was created in your GitHub account. You remain its owner.");
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('repo_creation_prompt', $prompt)->withErrors([
                'deployment' => $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'GitHub repository creation failed. Check the GitHub App permissions and try again.',
            ]);
        }
    }

    public function prepareSsh(Request $request, DeploymentProject $project, DeploymentSshKeyService $sshKeys)
    {
        abort_unless((string) $project->user_id === (string) Auth::id(), 404);

        try {
            $sshKeys->provision($project);
            app(\App\Services\ActivityLogger::class)->log('deployment.ssh_key.prepared', 'deployment', 'Dedicated deployment SSH key prepared for ' . $project->repository_owner . '/' . $project->repository_name . '.', $project, 'success', ['repository' => $project->repository_owner . '/' . $project->repository_name, 'hosting_id' => $project->hosting_id], $project->user_id);

            return redirect()->route('dashboard.deployment')
                ->with('status', 'A dedicated SSH key was generated and authorized for this cPanel account. The deployment executor is the next step.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('dashboard.deployment')
                ->withErrors(['deployment' => 'SSH key setup failed: ' . $exception->getMessage()]);
        }
    }

    private function ensureInstallationRepositoryAccess($api, GithubConnection $connection, int $repositoryId): void
    {
        if (!$connection->installation_id) {
            throw new RuntimeException('Your GitHub App installation is missing. Reconnect your GitHub account.');
        }

        $installationsResponse = $api->get('https://api.github.com/user/installations');
        $installationsResponse->throw();
        $installation = collect($installationsResponse->json('installations', []))
            ->first(fn ($item) => (int) ($item['id'] ?? 0) === (int) $connection->installation_id);

        if (!$installation) {
            throw new RuntimeException('Vesselhost no longer has an active GitHub App installation on this account. Reinstall the app and reconnect.');
        }

        if (($installation['repository_selection'] ?? null) === 'all') {
            return;
        }

        $addResponse = $api->put(
            "https://api.github.com/user/installations/{$connection->installation_id}/repositories/{$repositoryId}"
        );

        if (!in_array($addResponse->status(), [204, 304], true)) {
            throw new RuntimeException('GitHub connected your account, but this repository could not be added to the app installation. Grant the GitHub App "GitHub App installation repository access: Read and write" permission, then reconnect.');
        }
    }

    private function ownedActiveHosting(int|string $hostingId): Hosting
    {
        $hosting = Hosting::query()->findOrFail($hostingId);
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);
        abort_unless(
            strtolower((string) $hosting->status) === 'active'
            && filled($hosting->username)
            && filled($hosting->server_hostname),
            403,
            'Choose an active hosting account with a configured cPanel username and server.'
        );

        return $hosting;
    }

    private function validateDeployPath(string $path): void
    {
        if (preg_match('/(^|\/)\.\.?($|\/)/', $path) || str_contains($path, '\\')) {
            throw ValidationException::withMessages([
                'deploy_path' => 'Choose a relative directory without dot segments or backslashes.',
            ]);
        }
    }

    private function detectProjectType($api, string $owner, string $repository, array $rootFiles): string
    {
        if (in_array('artisan', $rootFiles, true) && in_array('composer.json', $rootFiles, true)) {
            return 'laravel';
        }

        if (in_array('composer.json', $rootFiles, true)) {
            $response = $api->get("https://api.github.com/repos/{$owner}/{$repository}/contents/composer.json");

            if ($response->successful()) {
                $encoded = (string) data_get($response->json(), 'content', '');
                $composer = json_decode(base64_decode(str_replace("\n", '', $encoded)), true);

                if (isset($composer['require']['laravel/framework']) || isset($composer['require-dev']['laravel/framework'])) {
                    return 'laravel';
                }
            }
        }

        if (in_array('package.json', $rootFiles, true)) {
            return 'nodejs';
        }

        if (in_array('index.php', $rootFiles, true) || in_array('composer.json', $rootFiles, true) || in_array('public', $rootFiles, true)) {
            return 'php';
        }

        return 'unknown';
    }
}
