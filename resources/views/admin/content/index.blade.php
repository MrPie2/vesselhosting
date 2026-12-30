@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><h2 class="fw-bold mb-1">Blog, News & Knowledgebase</h2><p class="text-secondary mb-0">Create and publish content across the Vesselhost website.</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.content.create',['type'=>'blog']) }}"><i class="bi bi-journal-text me-1"></i> New blog</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.content.create',['type'=>'news']) }}"><i class="bi bi-newspaper me-1"></i> News update</a>
        <a class="btn btn-vh" href="{{ route('admin.content.create',['type'=>'knowledgebase']) }}"><i class="bi bi-book me-1"></i> Knowledgebase article</a>
    </div>
</div>
<div class="row g-3 mb-4">
@foreach([['All content','all','bi-collection'],['Blog','blog','bi-journal-text'],['News','news','bi-newspaper'],['Knowledgebase','knowledgebase','bi-book']] as [$label,$key,$icon])
<div class="col-6 col-lg-3"><a href="{{ route('admin.content.index',['type'=>$key]) }}" class="text-decoration-none text-reset"><div class="stat-card h-100"><div class="stat-icon"><i class="bi {{ $icon }}"></i></div><div class="small text-secondary mt-3">{{ $label }}</div><div class="h3 fw-bold mb-0">{{ $counts[$key] }}</div></div></a></div>
@endforeach
</div>
<div class="table-card p-3 p-md-4">
<form method="GET" class="row g-2 mb-3">
<div class="col-12 col-md-5"><input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search title or slug"></div>
<div class="col-6 col-md-3"><select class="form-select" name="type"><option value="">All sections</option>@foreach(['blog'=>'Blog','news'=>'News','knowledgebase'=>'Knowledgebase'] as $key=>$label)<option value="{{ $key }}" @selected($type===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="col-6 col-md-2"><select class="form-select" name="status"><option value="">All statuses</option>@foreach(['draft','published','archived'] as $value)<option value="{{ $value }}" @selected($status===$value)>{{ ucfirst($value) }}</option>@endforeach</select></div>
<div class="col-12 col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Content</th><th>Section</th><th>Status</th><th>Updated</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($posts as $post)
<tr>
<td><div class="fw-semibold">{{ $post->title }}</div><div class="small text-secondary">/{{ $post->slug }}</div></td>
<td><span class="badge text-bg-light">{{ ucfirst($post->type) }}</span></td>
<td><span class="badge {{ $post->status==='published'?'text-bg-success':($post->status==='draft'?'text-bg-secondary':'text-bg-warning') }}">{{ ucfirst($post->status) }}</span></td>
<td class="small text-secondary">{{ $post->updated_at->format('M d, Y') }}</td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.content.edit',$post) }}"><i class="bi bi-pencil"></i> Edit</a>
@if($post->status==='published')<a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ $post->public_url }}"><i class="bi bi-box-arrow-up-right"></i></a>@endif
<form class="d-inline" method="POST" action="{{ route('admin.content.destroy',$post) }}" onsubmit="return confirm('Permanently delete this content?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
</tr>
@empty<tr><td colspan="5" class="text-center py-5 text-secondary">No content yet. Create your first blog post, news update or knowledgebase article.</td></tr>@endforelse
</tbody></table></div>
<div>{{ $posts->links() }}</div>
</div>
@endsection