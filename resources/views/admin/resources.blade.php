@extends('layouts.dashboard')
@section('content')
@if($errors->any())<div class="alert alert-danger rounded-3"><div class="fw-semibold mb-1">The upload could not be completed.</div><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div><h2 class="fw-bold mb-1">Resources</h2><p class="text-secondary mb-0">A central library for images, videos, documents and reusable platform media.</p></div>
    <button class="btn btn-vh" data-bs-toggle="modal" data-bs-target="#uploadResourceModal"><i class="bi bi-cloud-arrow-up me-1"></i> Upload resources</button>
</div>
<div class="row g-3 mb-4">
@foreach([['All files','all','bi-collection'],['Images','image','bi-images'],['Videos','video','bi-camera-video'],['Documents','document','bi-file-earmark-text'],['Other','other','bi-file-earmark']] as [$label,$key,$icon])
<div class="col-6 col-md"><a href="{{ route('admin.resources',['category'=>$key]) }}" class="text-decoration-none text-reset"><div class="stat-card h-100 {{ $category === $key ? 'border border-primary' : '' }}"><div class="stat-icon"><i class="bi {{ $icon }}"></i></div><div class="small text-secondary mt-3">{{ $label }}</div><div class="h3 fw-bold mb-0">{{ $counts[$key] }}</div></div></a></div>
@endforeach
</div>
<div class="table-card p-3 p-md-4">
<form method="GET" action="{{ route('admin.resources') }}" class="row g-2 mb-4"><input type="hidden" name="category" value="{{ $category }}"><div class="col"><input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Search resources..."></div><div class="col-auto"><button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Search</button></div></form>
@if($resources->isEmpty())
<div class="text-center py-5"><i class="bi bi-images display-4 text-secondary"></i><h5 class="fw-bold mt-3">No resources found</h5><p class="text-secondary">Upload images, videos or files to build your media library.</p><button class="btn btn-vh" data-bs-toggle="modal" data-bs-target="#uploadResourceModal">Upload your first resource</button></div>
@else
<div class="row g-3">
@foreach($resources as $resource)
<div class="col-6 col-md-4 col-xl-3"><div class="border rounded-4 overflow-hidden h-100 bg-white">
<div class="ratio ratio-4x3 bg-light d-flex align-items-center justify-content-center overflow-hidden">
@if($resource->category === 'image')<img src="{{ $resource->url }}" alt="{{ $resource->alt_text ?: $resource->name }}" class="w-100 h-100 object-fit-cover" loading="lazy">
@elseif($resource->category === 'video')<video src="{{ $resource->url }}" class="w-100 h-100 object-fit-cover" muted preload="metadata" controls></video>
@else<div class="text-center text-secondary"><i class="bi {{ $resource->category === 'document' ? 'bi-file-earmark-text' : 'bi-file-earmark' }} display-4"></i><div class="small mt-2 text-uppercase">{{ $resource->extension ?: 'FILE' }}</div></div>@endif
</div>
<div class="p-3"><div class="fw-semibold text-truncate" title="{{ $resource->name }}">{{ $resource->name }}</div><div class="small text-secondary">{{ strtoupper($resource->extension ?: 'FILE') }} · {{ $resource->formatted_size }}</div>
<div class="d-flex gap-2 mt-3"><button type="button" class="btn btn-sm btn-outline-secondary flex-fill" onclick="copyResourceUrl(@js($resource->url),this)"><i class="bi bi-link-45deg"></i> Copy URL</button><button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editResource{{ $resource->id }}"><i class="bi bi-pencil"></i></button></div>
<form method="POST" action="{{ route('admin.resources.destroy',$resource) }}" class="mt-2" onsubmit="return confirm('Permanently delete this resource? Content using its URL will stop displaying it.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i> Delete</button></form></div></div></div>
<div class="modal fade" id="editResource{{ $resource->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('admin.resources.update',$resource) }}">@csrf @method('PATCH')
<div class="modal-header"><h5 class="modal-title">Edit resource</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><label class="form-label">Display name</label><input class="form-control mb-3" name="name" value="{{ $resource->name }}" required><label class="form-label">Description</label><textarea class="form-control mb-3" name="description" rows="3">{{ $resource->description }}</textarea>@if($resource->category === 'image')<label class="form-label">Alternative text</label><input class="form-control" name="alt_text" value="{{ $resource->alt_text }}">@endif<div class="small text-secondary mt-3 text-break">URL: {{ $resource->url }}</div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-vh">Save changes</button></div>
</form></div></div></div>
@endforeach
</div><div class="mt-4">{{ $resources->links() }}</div>
@endif
</div>
<div class="modal fade" id="uploadResourceModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><form method="POST" action="{{ route('admin.resources.store') }}" enctype="multipart/form-data">@csrf
<div class="modal-header"><h5 class="modal-title fw-bold">Upload resources</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">
<label class="form-label fw-semibold">Choose files</label><input type="file" class="form-control" name="files[]" id="resourceFiles" multiple required accept="image/*,video/mp4,video/quicktime,video/webm,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip">
<div class="form-text mb-3">Up to 20 files per upload. Maximum 100 MB per file. Images, videos, PDFs, office documents and ZIP files are supported.</div><div id="resourceFileNames" class="small text-secondary mb-3">No files selected.</div>
<label class="form-label">Display name <span class="text-secondary fw-normal">(optional; applied to each file)</span></label><input class="form-control mb-3" name="name" maxlength="255" placeholder="e.g. Vesselhost homepage hero">
<label class="form-label">Description (optional)</label><textarea class="form-control mb-3" name="description" rows="2" maxlength="2000"></textarea><label class="form-label">Image alternative text (optional)</label><input class="form-control" name="alt_text" maxlength="500" placeholder="Describe the image for accessibility">
</div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-vh"><i class="bi bi-cloud-arrow-up me-1"></i> Upload files</button></div>
</form></div></div></div>
@endsection
@push('scripts')
<script>
function copyResourceUrl(url,button){navigator.clipboard.writeText(url).then(function(){const old=button.innerHTML;button.innerHTML='<i class="bi bi-check2"></i> Copied';setTimeout(()=>button.innerHTML=old,1600)}).catch(function(){window.prompt('Copy resource URL:',url)})}
document.getElementById('resourceFiles')?.addEventListener('change',function(){const files=Array.from(this.files||[]);document.getElementById('resourceFileNames').textContent=files.length?files.map(file=>file.name).join(' · '):'No files selected.'});
</script>
@endpush
