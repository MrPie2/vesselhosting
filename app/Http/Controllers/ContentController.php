<?php

namespace App\Http\Controllers;

use App\Models\ContentPost;
use Illuminate\Http\Request;

class ContentController
{
    public function index(Request $request, string $type)
    {
        abort_unless(in_array($type, ['blog', 'news', 'knowledgebase'], true), 404);

        $posts = ContentPost::published()->where('type', $type)
            ->with('author')->latest('published_at')->paginate(12);

        return view('content.index', compact('posts', 'type'));
    }

    public function show(string $type, string $slug)
    {
        abort_unless(in_array($type, ['blog', 'news', 'knowledgebase'], true), 404);

        $post = ContentPost::published()->where('type', $type)->where('slug', $slug)->with('author')->firstOrFail();
        $related = ContentPost::published()->where('type', $type)->where('id', '!=', $post->id)->latest('published_at')->take(3)->get();

        return view('content.show', compact('post', 'related'));
    }
}