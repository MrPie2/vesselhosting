@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Application Deployment</h2>
        <p class="text-secondary mb-0">Connect your own GitHub account and deploy repositories that you own.</p>
    </div>
    <span class="badge text-bg-light rounded-pill px-3 py-2"><i class="bi bi-rocket-takeoff me-1"></i> Automated deployments</span>
</div>

@if(session('status'))
    <div class="alert alert-success rounded-3">{{ session('status') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger rounded-3">{{ $errors->first() }}</div>
@endif

@if(session('repo_creation_prompt'))
    @php($repoPrompt = session('repo_creation_prompt'))
    <div class="alert alert-warning rounded-3 mt-3">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-question-circle-fill fs-4"></i>
            <div class="flex-grow-1">
                <h5 class="fw-bold mb-1">Repository not found</h5>
                <p class="small mb-3">Vesselhost could not find or access this repository. If it does not exist, you can create a private repository directly inside your connected GitHub account. You remain its owner. Nothing is created until you confirm.</p>
                <form method="POST" action="{{ route('dashboard.deployment.create-repository') }}" class="bg-white border rounded-3 p-3">
                    @csrf
                    <input type="hidden" name="hosting_id" value="{{ $repoPrompt['hosting_id'] }}">
                    <input type="hidden" name="branch" value="{{ $repoPrompt['branch'] }}">
                    <input type="hidden" name="deploy_path" value="{{ $repoPrompt['deploy_path'] }}">
                    @if($repoPrompt['ci_cd_enabled'])<input type="hidden" name="ci_cd_enabled" value="1">@endif
                    @if($repoPrompt['run_migrations'])<input type="hidden" name="run_migrations" value="1">@endif
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New repository name</label>
                            <input class="form-control" name="repository_name" value="{{ old('repository_name', $repoPrompt['repository_name']) }}" required maxlength="100" pattern="[A-Za-z0-9_.-]+">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">GitHub account</label>
                            <input class="form-control" value="{{ $githubConnection?->github_login ? '@'.$githubConnection->github_login : 'Not connected' }}" disabled>
                        </div>
                    </div>
                    <div class="small text-secondary mt-2">The repository will be private and created in your own GitHub account. Vesselhost will not own it or invite you as a collaborator.</div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="submit" class="btn btn-vh btn-sm"><i class="bi bi-plus-circle me-1"></i> Create private repository</button>
                        <a href="{{ route('dashboard.deployment') }}" class="btn btn-outline-secondary btn-sm">Skip</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-5">
        <div class="table-card p-4 h-100">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="feature-icon"><i class="bi bi-github"></i></span>
                <div><h5 class="fw-bold mb-0">Connect GitHub</h5><div class="small text-secondary">Authorize your account, then choose a repository and destination.</div></div>
            </div>
            <div class="border rounded-3 p-3 mb-3">
                @if($githubConnection)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold"><i class="bi bi-check-circle-fill text-success me-1"></i> GitHub connected</div>
                            <div class="small text-secondary">Signed in as <strong>{{ '@'.$githubConnection->github_login }}</strong>. Repositories remain in your account.</div>
                        </div>
                        <a href="{{ route('dashboard.deployment.github.connect') }}" class="btn btn-outline-secondary btn-sm">Reconnect</a>
                    </div>
                @else
                    <div class="small text-secondary mb-2">Install the Vesselhost GitHub App on your account, then authorize it. Choose only the repositories you want Vesselhost to access. When you create a repository here, Vesselhost requests access to that repository only. We never ask for your GitHub password or a personal access token.</div>
                    <a href="{{ route('dashboard.deployment.github.connect') }}" class="btn btn-dark btn-sm"><i class="bi bi-github me-1"></i> Install & connect GitHub</a>
                @endif
            </div>
            @if($hostings->isEmpty())
                <div class="alert alert-info small mb-0">You need an active cPanel hosting account before configuring a deployment.</div>
            @else
                <form method="POST" action="{{ route('dashboard.deployment.connect') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Destination hosting</label>
                        <select class="form-select" name="hosting_id" required>
                            <option value="">Choose hosting account</option>
                            @foreach($hostings as $hosting)
                                <option value="{{ $hosting->id }}" @selected(old('hosting_id') == $hosting->id)>
                                    {{ $hosting->domain ?: 'Hosting #'.$hosting->id }} · {{ $hosting->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">GitHub repository URL</label>
                        <input class="form-control" type="url" name="repository_url" value="{{ old('repository_url') }}" placeholder="https://github.com/username/project" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Production branch</label>
                            <input class="form-control" name="branch" value="{{ old('branch') }}" placeholder="Auto-detect default">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Deployment directory</label>
                            <input class="form-control" name="deploy_path" value="{{ old('deploy_path', 'public_html') }}" pattern="[A-Za-z0-9._/-]+" required>
                        </div>
                    </div>
                    <div class="border rounded-3 p-3 mt-3">
                        <div class="fw-semibold small mb-2">Deployment options</div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="ci_cd_enabled" value="1" id="ci-cd-enabled" @checked(old('ci_cd_enabled'))>
                            <label class="form-check-label small" for="ci-cd-enabled"><strong>Enable CI/CD</strong><span class="d-block text-secondary">Prepare automatic production deployments when this branch is pushed to GitHub.</span></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="run_migrations" value="1" id="run-migrations" @checked(old('run_migrations'))>
                            <label class="form-check-label small" for="run-migrations"><strong>Allow Laravel migrations during deployment</strong><span class="d-block text-secondary">Off by default. Database changes can affect live data.</span></label>
                        </div>
                    </div>
                    <button class="btn btn-vh w-100 mt-3" type="submit" @disabled(!$githubConnection)><i class="bi bi-git me-1"></i> Connect & inspect project</button>
                </form>
            @endif
        </div>
    </div>

    <div class="col-xl-7">
        <div class="table-card p-4 h-100">
            <h5 class="fw-bold mb-3">Vesselhost detects your application</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <i class="bi bi-braces fs-3 text-vh"></i>
                        <div class="fw-semibold mt-2">Laravel</div>
                        <div class="small text-secondary">Composer dependencies, environment configuration, public directory and Laravel production commands.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <i class="bi bi-boxes fs-3 text-vh"></i>
                        <div class="fw-semibold mt-2">Node.js</div>
                        <div class="small text-secondary">Node dependencies, build process, runtime configuration and application restart.</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded-3 p-3 h-100">
                        <i class="bi bi-filetype-php fs-3 text-vh"></i>
                        <div class="fw-semibold mt-2">PHP</div>
                        <div class="small text-secondary">PHP project files, document-root configuration and supported PHP runtime.</div>
                    </div>
                </div>
            </div>
            <div class="alert alert-info small mt-3 mb-0">
                <strong>Safe deployment:</strong> Each project is linked to one of your own active hosting accounts. WHM master credentials are never sent to GitHub. Automatic deployment will be enabled only after a restricted SSH deployment key and the server-side runtime configuration are verified.
            </div>
        </div>
    </div>
</div>

<div class="table-card p-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-1">Connected projects</h5><p class="small text-secondary mb-0">Repositories inspected and linked to your hosting accounts.</p></div>
        <span class="badge text-bg-light">{{ $projects->count() }} projects</span>
    </div>
    @forelse($projects as $project)
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-bold"><i class="bi bi-github me-1"></i>{{ $project->repository_owner }}/{{ $project->repository_name }}</div>
                    <div class="small text-secondary">{{ $project->hosting?->domain }} · {{ $project->hosting?->username }}</div>
                </div>
                <span class="badge text-bg-{{ $project->status === 'connected' ? 'success' : 'secondary' }}">{{ ucfirst($project->status) }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <span class="badge text-bg-light">{{ strtoupper($project->project_type) }}</span>
                <span class="badge text-bg-light">Branch: {{ $project->branch }}</span>
                <span class="badge text-bg-light">Path: {{ $project->deploy_path }}</span>
                <span class="badge text-bg-light">{{ $project->ci_cd_enabled ? 'CI/CD requested' : 'Manual deployment' }}</span>
                @if($project->run_migrations)<span class="badge text-bg-warning">Migrations allowed</span>@endif
            </div>
            <div class="small text-secondary mt-2">Repository inspection complete. Deployment execution and CI/CD activation will appear here once the SSH target and workflow have been configured.</div>
            @if(!$project->ssh_authorized_at)
                <form method="POST" action="{{ route('dashboard.deployment.prepare-ssh', $project) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-key me-1"></i> Prepare secure SSH access</button>
                    <div class="form-text">Creates a dedicated key inside this hosting account and authorizes it for Vesselhost deployment access.</div>
                </form>
            @else
                <div class="small text-success mt-3"><i class="bi bi-shield-check me-1"></i> Dedicated cPanel SSH key authorized</div>
            @endif
        </div>
    @empty
        <div class="text-center py-5">
            <i class="bi bi-cloud-arrow-up fs-1 text-secondary"></i>
            <div class="fw-semibold mt-2">No projects connected yet</div>
            <div class="small text-secondary">Connect your GitHub account, then link a repository to begin setting up your first deployment.</div>
        </div>
    @endforelse
</div>
@endsection
