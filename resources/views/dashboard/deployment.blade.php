@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h2 class="fw-bold mb-1">Deployment</h2><p class="text-secondary mb-0">Connect GitHub or GitLab repositories and deploy to your cPanel hosting.</p></div>
    <span class="badge text-bg-light rounded-pill px-3 py-2"><i class="bi bi-git me-1"></i> Git deployment</span>
</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-4">
    <div class="col-xl-4"><div class="table-card p-4 h-100">
        <h5 class="fw-bold mb-3"><i class="bi bi-hdd-network text-vh me-2"></i>Choose hosting</h5>
        @if($hostings->isEmpty())<div class="alert alert-info small mb-0">You need an active cPanel hosting account before configuring deployment.</div>
        @else
        <form method="GET" action="{{ route('dashboard.deployment') }}"><label class="form-label small fw-semibold">Hosting account</label>
            <select class="form-select" name="hosting" onchange="this.form.submit()" required><option value="">Choose hosting</option>
            @foreach($hostings as $hosting)<option value="{{ $hosting->id }}" @selected($selectedHosting?->id === $hosting->id)>{{ $hosting->domain ?: 'Hosting #'.$hosting->id }} · {{ $hosting->username }}</option>@endforeach
            </select>
        </form>
        @if($selectedHosting)<div class="border rounded-3 p-3 mt-3"><div class="small text-secondary">Selected destination</div><div class="fw-bold">{{ $selectedHosting->domain }}</div><div class="small text-secondary">{{ $selectedHosting->server_hostname }} · {{ $selectedHosting->username }}</div></div>@endif
        @endif
    </div></div>
    <div class="col-xl-8"><div class="table-card p-4">
        <h5 class="fw-bold mb-3"><i class="bi bi-git text-vh me-2"></i>Connect a repository</h5>
        @if(!$selectedHosting)<p class="small text-secondary mb-0">Select an active hosting account first.</p>
        @else
        <form method="POST" action="{{ route('dashboard.deployment.repositories.store') }}">@csrf
            <input type="hidden" name="hosting_id" value="{{ $selectedHosting->id }}">
            <div class="mb-3"><label class="form-label small fw-semibold">Repository name</label><input class="form-control" name="name" placeholder="my-website" pattern="[A-Za-z0-9._-]+" maxlength="64" required></div>
            <div class="mb-3"><label class="form-label small fw-semibold">HTTPS clone URL</label><input class="form-control" type="url" name="repository_url" placeholder="https://github.com/username/project.git" required><div class="form-text">Works with GitHub and GitLab. Private repositories require SSH access configured in cPanel.</div></div>
            <div class="mb-3"><label class="form-label small fw-semibold">Repository folder name</label><input class="form-control" name="directory" value="my-website" pattern="[A-Za-z0-9._-]+" maxlength="64" required><div class="form-text">Created inside your cPanel account's repositories directory.</div></div>
            <button class="btn btn-vh" type="submit"><i class="bi bi-link-45deg me-1"></i> Connect repository</button>
        </form>
        @endif
    </div></div>
</div>
<div class="table-card p-4 mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h5 class="fw-bold mb-1">Your repositories</h5><p class="small text-secondary mb-0">Repositories registered in cPanel Git Version Control.</p></div></div>
    @if(!$selectedHosting)<p class="small text-secondary">Choose a hosting account to view repositories.</p>
    @elseif($repositoryError)<div class="alert alert-warning small mb-0">{{ $repositoryError }}</div>
    @elseif(empty($repositories))<div class="text-center py-4"><i class="bi bi-git fs-1 text-secondary"></i><div class="fw-semibold mt-2">No repositories found</div><div class="small text-secondary">Connect one using the form above.</div></div>
    @else
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Repository</th><th>Path</th><th class="text-end">Action</th></tr></thead><tbody>
    @foreach($repositories as $repository)
        @php
            $repoName = is_array($repository) ? ($repository['name'] ?? $repository['repository_name'] ?? 'Git repository') : 'Git repository';
            $repoPath = is_array($repository) ? ($repository['repository_root'] ?? $repository['path'] ?? '') : '';
            $prefix = '/home/'.strtolower((string) $selectedHosting->username).'/repositories/';
            $relative = is_string($repoPath) && str_starts_with($repoPath, $prefix) ? substr($repoPath, strlen($prefix)) : '';
            $canDeploy = $relative !== '' && preg_match('/^[A-Za-z0-9._\/-]+$/', $relative) && !str_contains($relative, '..');
        @endphp
        <tr><td class="fw-semibold">{{ $repoName }}</td><td class="small"><code>{{ $repoPath ?: 'Path unavailable' }}</code></td><td class="text-end">
        @if($canDeploy)<form method="POST" action="{{ route('dashboard.deployment.deploy') }}" onsubmit="return confirm('Start deployment for this repository?');">@csrf<input type="hidden" name="hosting_id" value="{{ $selectedHosting->id }}"><input type="hidden" name="repository_root" value="{{ $repoPath }}"><button class="btn btn-sm btn-vh" type="submit"><i class="bi bi-rocket-takeoff me-1"></i> Deploy</button></form>
        @else<span class="small text-secondary">Unavailable</span>@endif
        </td></tr>
    @endforeach
    </tbody></table></div>
    @endif
</div>
<div class="alert alert-info mt-4 small"><strong>Before deploying:</strong> Your repository must contain a valid <code>.cpanel.yml</code> file in its root. It defines which files are copied to your live website. cPanel requires a branch and a clean working tree. <a href="https://docs.cpanel.net/knowledge-base/web-services/guide-to-git-deployment/" target="_blank" rel="noopener">Read the cPanel deployment guide</a>.</div>
@endsection
