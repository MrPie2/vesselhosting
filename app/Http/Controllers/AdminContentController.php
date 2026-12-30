<?php

namespace App\Http\Controllers;

use App\Models\ContentPost;
use App\Models\ResourceAsset;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminContentController
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $posts = ContentPost::with('author')
            ->when(in_array($type, ['blog', 'news', 'knowledgebase'], true), fn ($q) => $q->where('type', $type))
            ->when(in_array($status, ['draft', 'published', 'archived'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('title', 'like', '%' . $search . '%')->orWhere('slug', 'like', '%' . $search . '%')))
            ->latest('updated_at')->paginate(25)->withQueryString();

        $counts = [
            'all' => ContentPost::count(),
            'blog' => ContentPost::where('type', 'blog')->count(),
            'news' => ContentPost::where('type', 'news')->count(),
            'knowledgebase' => ContentPost::where('type', 'knowledgebase')->count(),
        ];

        return view('admin.content.index', compact('posts', 'type', 'status', 'search', 'counts'));
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'blog');
        abort_unless(in_array($type, ['blog', 'news', 'knowledgebase'], true), 404);

        $resourceSearch = trim((string) $request->query('resource_search', ''));
        $resourceCategory = $request->query('resource_category', 'all');
        $resources = ResourceAsset::query()
            ->when(in_array($resourceCategory, ['image', 'video', 'document', 'other'], true), fn ($q) => $q->where('category', $resourceCategory))
            ->when($resourceSearch !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', '%' . $resourceSearch . '%')
                ->orWhere('original_name', 'like', '%' . $resourceSearch . '%')
                ->orWhere('description', 'like', '%' . $resourceSearch . '%')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.content.form', [
            'post' => new ContentPost(['type' => $type, 'status' => 'draft']),
            'mode' => 'create',
            'resources' => $resources,
            'resourceSearch' => $resourceSearch,
            'resourceCategory' => $resourceCategory,
        ]);
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validated($request);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title']);
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? now())
            : null;

        $post = ContentPost::create($data);
        $logger->log('content.created', 'content', 'Created ' . $post->type . ' content: ' . $post->title, $post, 'success', ['type' => $post->type, 'slug' => $post->slug]);

        return redirect()->route('admin.content.edit', $post)->with('status', 'Content created. Sitemap URLs update automatically when content is published.');
    }

    public function edit(Request $request, ContentPost $post)
    {
        $resourceSearch = trim((string) $request->query('resource_search', ''));
        $resourceCategory = $request->query('resource_category', 'all');
        $resources = ResourceAsset::query()
            ->when(in_array($resourceCategory, ['image', 'video', 'document', 'other'], true), fn ($q) => $q->where('category', $resourceCategory))
            ->when($resourceSearch !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', '%' . $resourceSearch . '%')
                ->orWhere('original_name', 'like', '%' . $resourceSearch . '%')
                ->orWhere('description', 'like', '%' . $resourceSearch . '%')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.content.form', [
            'post' => $post,
            'mode' => 'edit',
            'resources' => $resources,
            'resourceSearch' => $resourceSearch,
            'resourceCategory' => $resourceCategory,
        ]);
    }

    public function update(Request $request, ContentPost $post, ActivityLogger $logger)
    {
        $data = $this->validated($request, $post);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['title'], $post->id);
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? $post->published_at ?? now())
            : null;

        $post->update($data);
        $logger->log('content.updated', 'content', 'Updated ' . $post->type . ' content: ' . $post->title, $post, 'success', ['type' => $post->type, 'slug' => $post->slug]);

        return back()->with('status', 'Content updated successfully.');
    }

    public function destroy(ContentPost $post, ActivityLogger $logger)
    {
        $title = $post->title;
        $type = $post->type;
        $post->delete();
        $logger->log('content.deleted', 'content', 'Deleted ' . $type . ' content: ' . $title, null, 'warning', ['type' => $type, 'title' => $title]);

        return redirect()->route('admin.content.index')->with('status', 'Content deleted. Sitemap URLs will no longer include this page.');
    }

    private function validated(Request $request, ?ContentPost $post = null): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['blog', 'news', 'knowledgebase'])],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('content_posts', 'slug')->ignore($post?->id)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:20'],
            'featured_image' => ['nullable', 'url', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'featured' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url', 'max:2048'],
            'published_at' => ['nullable', 'date'],
        ]) + ['featured' => $request->boolean('featured')];
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'article';
        $slug = $base;
        $suffix = 2;

        while (ContentPost::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}