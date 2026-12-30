@extends('layouts.dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center gap-3 mb-4">
<div><h2 class="fw-bold mb-1">{{ $mode==='create'?'Create content':'Edit content' }}</h2><p class="text-secondary mb-0">Write, format and optimize your content for search engines.</p></div>
<a href="{{ route('admin.content.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> All content</a>
</div>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ $mode==='create'?route('admin.content.store'):route('admin.content.update',$post) }}">
@csrf @if($mode==='edit') @method('PUT') @endif
<div class="row g-4">
<div class="col-lg-8">
<div class="table-card p-3 p-md-4">
<label class="form-label fw-semibold">Title</label><input class="form-control form-control-lg mb-3" name="title" value="{{ old('title',$post->title) }}" required maxlength="255" placeholder="Give your article a clear title">
<label class="form-label fw-semibold">URL slug</label><div class="input-group mb-3"><span class="input-group-text">/</span><input class="form-control" name="slug" value="{{ old('slug',$post->slug) }}" placeholder="generated-from-title"></div>
<label class="form-label fw-semibold">Excerpt / summary</label><textarea class="form-control mb-3" name="excerpt" rows="3" maxlength="500" placeholder="A short summary shown on listing pages and search previews">{{ old('excerpt',$post->excerpt) }}</textarea>
<label class="form-label fw-semibold">Article content</label>
<div class="input-group mb-2">
<input class="form-control" type="url" id="content-image-url" placeholder="Paste a public image URL from Resources">
<button class="btn btn-outline-secondary" type="button" id="insert-content-image"><i class="bi bi-image me-1"></i> Insert image</button>
</div>
<textarea id="content-editor" name="body">{{ old('body',$post->body) }}</textarea>
<div class="form-text mt-2">Use the editor to format headings, links, lists, tables, quotations and images. For images, use a public image URL from the Resources library.</div>
</div>
<div class="table-card p-3 p-md-4 mt-4">
<h5 class="fw-bold mb-3">Search engine metadata</h5>
<label class="form-label">SEO title</label><input class="form-control mb-3" name="seo_title" maxlength="255" value="{{ old('seo_title',$post->seo_title) }}" placeholder="Defaults to the article title">
<label class="form-label">Meta description</label><textarea class="form-control mb-3" name="seo_description" rows="2" maxlength="320" placeholder="A concise description for search results">{{ old('seo_description',$post->seo_description) }}</textarea>
<label class="form-label">Canonical URL (optional)</label><input class="form-control" type="url" name="canonical_url" value="{{ old('canonical_url',$post->canonical_url) }}" placeholder="https://vesselhost.net/blog/article-slug">
</div>
</div>
<div class="col-lg-4">
<div class="table-card p-3 p-md-4">
<h5 class="fw-bold mb-3">Publishing</h5>
<label class="form-label">Section</label><select class="form-select mb-3" name="type" required>@foreach(['blog'=>'Blog','news'=>'News','knowledgebase'=>'Knowledgebase'] as $key=>$label)<option value="{{ $key }}" @selected(old('type',$post->type)===$key)>{{ $label }}</option>@endforeach</select>
<label class="form-label">Status</label><select class="form-select mb-3" name="status" id="content-status">@foreach(['draft'=>'Draft','published'=>'Published','archived'=>'Archived'] as $key=>$label)<option value="{{ $key }}" @selected(old('status',$post->status)===$key)>{{ $label }}</option>@endforeach</select>
<label class="form-label">Publish date</label><input class="form-control mb-3" type="datetime-local" name="published_at" value="{{ old('published_at',$post->published_at?->format('Y-m-d\TH:i')) }}">
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="featured" value="1" id="content-featured" @checked(old('featured',$post->featured))><label class="form-check-label" for="content-featured">Feature this content</label></div>
<hr>
<label class="form-label">Featured image URL</label><input class="form-control mb-2" type="url" name="featured_image" value="{{ old('featured_image',$post->featured_image) }}" placeholder="https://...">
@if($post->featured_image)<img src="{{ $post->featured_image }}" alt="" class="img-fluid rounded-3 mt-2">@endif
<div class="form-text">Use an image URL from Admin → Resources.</div>
<button class="btn btn-vh w-100 mt-4"><i class="bi bi-check2-circle me-1"></i> {{ $mode==='create'?'Save content':'Save changes' }}</button>
<a href="{{ route('admin.content.index') }}" class="btn btn-light w-100 mt-2">Cancel</a>
</div>
</div>
</div>
</form>
@endsection
@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/42.0.0/classic/ckeditor.js"></script>
<script>
let contentEditor;
ClassicEditor.create(document.querySelector('#content-editor'), {
    toolbar: ['heading','|','bold','italic','underline','link','bulletedList','numberedList','|','blockQuote','insertTable','undo','redo'],
    table: { contentToolbar: ['tableColumn','tableRow','mergeTableCells'] }
}).then(editor => {
    contentEditor = editor;
}).catch(error => console.error('CKEditor initialization failed:', error));

document.getElementById('insert-content-image')?.addEventListener('click', function () {
    const input = document.getElementById('content-image-url');
    const url = input.value.trim();
    if (!contentEditor) return alert('The editor is still loading. Please try again.');
    if (!/^https?:\/\//i.test(url)) return alert('Enter a valid public image URL.');
    contentEditor.model.change(writer => {
        const image = writer.createElement('imageBlock', { src: url });
        contentEditor.model.insertContent(image);
    });
    input.value = '';
});
</script>
@endpush