<?php

namespace App\Http\Controllers;

use App\Models\DeploymentProject;
use App\Models\Hosting;
use App\Services\DeploymentSshKeyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;
use RuntimeException;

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

        return view('dashboard.deployment', compact('hostings', 'projects'));
    }

    public function connect(Request $request)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'repository_url' => ['required', 'url', 'max:2048'],
            'github_token' => ['nullable', 'string', 'max:500'],
            'branch' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'deploy_path' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'ci_cd_enabled' => ['nullable', 'boolean'],
            'run_migrations' => ['nullable', 'boolean'],
        ]);

        if (preg_match('/(^|\/)\.\.?($|\/)/', $data['deploy_path']) || str_contains($data['deploy_path'], '\\')) {
            throw ValidationException::withMessages([
                'deploy_path' => 'Choose a relative directory without dot segments or backslashes.',
            ]);
        }

        if ($request->boolean('ci_cd_enabled') && blank($data['github_token'] ?? null)) {
            throw ValidationException::withMessages([
                'github_token' => 'CI/CD setup requires a GitHub fine-grained token with Contents and Workflows write access for this repository.',
            ]);
        }

        $hosting = Hosting::query()->findOrFail($data['hosting_id']);
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);
        abort_unless(
            strtolower((string) $hosting->status) === 'active'
            && filled($hosting->username)
            && filled($hosting->server_hostname),
            403,
            'Choose an active hosting account with a configured cPanel username and server.'
        );

        $parts = parse_url($data['repository_url']);
        $repositoryPath = trim((string) ($parts['path'] ?? ''), '/');
        $segments = explode('/', preg_replace('/\.git$/i', '', $repositoryPath));

        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'github.com'
            || count($segments) !== 2
            || !preg_match('/^[A-Za-z0-9_.-]+$/', $segments[0])
            || !preg_match('/^[A-Za-z0-9_.-]+$/', $segments[1])) {
            throw ValidationException::withMessages([
                'repository_url' => 'Enter a valid GitHub repository URL, such as https://github.com/owner/repository.',
            ]);
        }

        [$owner, $repository] = $segments;
        $token = trim((string) ($data['github_token'] ?? ''));
        $api = Http::acceptJson()->timeout(20);

        if ($token !== '') {
            $api = $api->withToken($token);
        }

        try {
            $repoResponse = $api->get("https://api.github.com/repos/{$owner}/{$repository}");

            if ($repoResponse->status() === 404) {
                return back()
                    ->withInput($request->except('github_token'))
                    ->with('repo_creation_prompt', [
                        'repository_name' => $repository,
                        'hosting_id' => $hosting->id,
                        'branch' => $data['branch'] ?? '',
                        'deploy_path' => $data['deploy_path'],
                        'ci_cd_enabled' => $request->boolean('ci_cd_enabled'),
                        'run_migrations' => $request->boolean('run_migrations'),
                    ]);
            }

            if ($repoResponse->status() === 401 || $repoResponse->status() === 403) {
                throw ValidationException::withMessages([
                    'github_token' => 'GitHub rejected the token or its permissions. Check the token and repository access.',
                ]);
            }

            $repoResponse->throw();
            $repoData = $repoResponse->json();

            $contentsResponse = $api->get("https://api.github.com/repos/{$owner}/{$repository}/contents");
            $contentsResponse->throw();

            $rootFiles = collect($contentsResponse->json())
                ->pluck('name')
                ->filter()
                ->map(fn ($name) => strtolower($name))
                ->all();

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
                'github_token' => $token !== '' ? $token : null,
                'status' => 'connected',
            ]);

            return redirect()->route('dashboard.deployment')
                ->with('status', ucfirst($projectType) . ' project connected and inspected successfully. Deployment execution is the next setup stage.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput($request->except('github_token'))
                ->withErrors(['deployment' => 'Could not inspect this GitHub repository. Confirm its URL, token permissions and GitHub availability.']);
        }
    }

    public function createRepository(Request $request)
    {
        $data = $request->validate([
            'hosting_id' => ['required', 'integer'],
            'repository_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.-]+$/'],
            'github_username' => ['required', 'string', 'max:39', 'regex:/^[A-Za-z0-9-]+$/'],
            'branch' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'deploy_path' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'ci_cd_enabled' => ['nullable', 'boolean'],
            'run_migrations' => ['nullable', 'boolean'],
        ]);

        if (preg_match('/(^|\/)\.\.?($|\/)/', $data['deploy_path']) || str_contains($data['deploy_path'], '\\')) {
            throw ValidationException::withMessages([
                'deploy_path' => 'Choose a relative directory without dot segments or backslashes.',
            ]);
        }

        $hosting = Hosting::query()->findOrFail($data['hosting_id']);
        abort_unless((string) $hosting->user_id === (string) Auth::id(), 404);
        abort_unless(
            strtolower((string) $hosting->status) === 'active'
            && filled($hosting->username)
            && filled($hosting->server_hostname),
            403,
            'Choose an active hosting account with a configured cPanel username and server.'
        );

        $owner = trim((string) config('services.github_deployment.owner'));
        $token = trim((string) config('services.github_deployment.token'));

        if ($owner === '' || $token === '') {
            return back()->withInput()->withErrors([
                'deployment' => 'Vesselhost GitHub repository creation is not configured yet. Please connect an existing repository or contact support.',
            ]);
        }

        $api = Http::acceptJson()->withToken($token)->timeout(30);
        $repositoryName = $data['repository_name'];
        $creationPrompt = [
            'repository_name' => $repositoryName,
            'hosting_id' => $hosting->id,
            'branch' => $data['branch'] ?? '',
            'deploy_path' => $data['deploy_path'],
            'ci_cd_enabled' => (bool) ($data['ci_cd_enabled'] ?? false),
            'run_migrations' => (bool) ($data['run_migrations'] ?? false),
        ];

        try {
            // Verify the supplied GitHub handle before creating anything.
            $customerGithubUser = $api->get("https://api.github.com/users/{$data['github_username']}");
            if ($customerGithubUser->status() === 404) {
                return back()->withInput()->with('repo_creation_prompt', $creationPrompt)
                    ->withErrors(['github_username' => 'That GitHub username could not be found. Check the spelling; no repository was created.']);
            }
            $customerGithubUser->throw();

            $ownerResponse = $api->get("https://api.github.com/users/{$owner}");
            $ownerResponse->throw();
            $ownerType = (string) $ownerResponse->json('type');

            if ($ownerType === 'Organization') {
                $createResponse = $api->post("https://api.github.com/orgs/{$owner}/repos", [
                    'name' => $repositoryName,
                    'private' => true,
                    'auto_init' => true,
                    'description' => 'Private application repository provisioned by Vesselhost.',
                ]);
            } else {
                $authenticatedUser = $api->get('https://api.github.com/user');
                $authenticatedUser->throw();

                if (strcasecmp((string) $authenticatedUser->json('login'), $owner) !== 0) {
                    throw new RuntimeException('The configured GitHub token does not belong to the configured Vesselhost repository owner.');
                }

                $createResponse = $api->post('https://api.github.com/user/repos', [
                    'name' => $repositoryName,
                    'private' => true,
                    'auto_init' => true,
                    'description' => 'Private application repository provisioned by Vesselhost.',
                ]);
            }

            if ($createResponse->status() === 422) {
                return back()->withInput()->with('repo_creation_prompt', $creationPrompt)
                    ->withErrors(['repository_name' => 'That repository name is already in use under the Vesselhost GitHub account. Connect the existing repository instead or choose another name.']);
            }

            $createResponse->throw();
            $repositoryData = $createResponse->json();
            $repositoryOwner = (string) data_get($repositoryData, 'owner.login', $owner);
            $fullName = $repositoryOwner . '/' . $repositoryName;

            // Invite the customer's GitHub account with push access. The customer
            // must accept GitHub's invitation before they can push to this repo.
            $inviteResponse = $api->put(
                "https://api.github.com/repos/{$repositoryOwner}/{$repositoryName}/collaborators/{$data['github_username']}",
                ['permission' => 'push']
            );

            if (!in_array($inviteResponse->status(), [201, 204], true)) {
                report(new RuntimeException('GitHub repository was created, but collaborator invitation failed: ' . $inviteResponse->body()));

                return back()->withInput()->with('repo_creation_prompt', $creationPrompt)->withErrors([
                    'deployment' => 'The private repository was created, but GitHub could not invite that username. The repository has not been connected to your hosting yet. Check the username and Vesselhost token collaborator permissions, then retry or contact support.',
                ]);
            }

            $rootFilesResponse = $api->get("https://api.github.com/repos/{$fullName}/contents");
            $rootFilesResponse->throw();
            $rootFiles = collect($rootFilesResponse->json())
                ->pluck('name')
                ->filter()
                ->map(fn ($name) => strtolower($name))
                ->all();

            $branch = trim((string) ($data['branch'] ?? '')) ?: (string) data_get($repositoryData, 'default_branch', 'main');
            $projectType = $this->detectProjectType($api, $repositoryOwner, $repositoryName, $rootFiles);

            DeploymentProject::create([
                'user_id' => Auth::id(),
                'hosting_id' => $hosting->id,
                'repository_url' => "https://github.com/{$repositoryOwner}/{$repositoryName}.git",
                'repository_owner' => $repositoryOwner,
                'repository_name' => $repositoryName,
                'branch' => $branch,
                'project_type' => $projectType,
                'deploy_path' => trim($data['deploy_path'], '/'),
                'ci_cd_enabled' => (bool) ($data['ci_cd_enabled'] ?? false),
                'run_migrations' => (bool) ($data['run_migrations'] ?? false),
                'github_token' => $token,
                'status' => 'connected',
            ]);

            return redirect()->route('dashboard.deployment')->with(
                'status',
                "Private repository {$fullName} was created. A push-access invitation was sent to @{$data['github_username']}. They must accept it on GitHub before pushing code."
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('repo_creation_prompt', $creationPrompt)->withErrors([
                'deployment' => 'Vesselhost could not complete repository creation. Check the configured GitHub owner, token permissions and repository availability.',
            ]);
        }
    }

    public function prepareSsh(Request $request, DeploymentProject $project, DeploymentSshKeyService $sshKeys)
    {
        abort_unless((string) $project->user_id === (string) Auth::id(), 404);

        try {
            $sshKeys->provision($project);

            return redirect()->route('dashboard.deployment')
                ->with('status', 'A dedicated SSH key was generated and authorized for this cPanel account. The deployment executor is the next step.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('dashboard.deployment')
                ->withErrors(['deployment' => 'SSH key setup failed: ' . $exception->getMessage()]);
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
