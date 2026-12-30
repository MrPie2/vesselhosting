<?php

namespace App\Http\Controllers;

use App\Models\ContentPost;
use Illuminate\Http\Response;

class SitemapController
{
    public function index(): Response
    {
        $sitemaps = [
            route('sitemap.pages'),
            route('sitemap.content'),
        ];

        return response()->view('sitemaps.index', compact('sitemaps'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function pages(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => now()->toAtomString(), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('content.index', 'blog'), 'lastmod' => now()->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('content.index', 'news'), 'lastmod' => now()->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('content.index', 'knowledgebase'), 'lastmod' => now()->toAtomString(), 'changefreq' => 'weekly', 'priority' => '0.8'],
        ];

        return response()->view('sitemaps.urls', compact('urls'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function content(): Response
    {
        $urls = ContentPost::published()->orderByDesc('updated_at')->get()->map(fn (ContentPost $post) => [
            'loc' => $post->public_url,
            'lastmod' => ($post->updated_at ?? $post->published_at)->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => $post->featured ? '0.9' : '0.7',
        ])->all();

        return response()->view('sitemaps.urls', compact('urls'), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nSitemap: " . route('sitemap.index') . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}