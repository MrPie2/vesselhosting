<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPost extends Model
{
    protected $fillable = [
        'author_id', 'type', 'title', 'slug', 'excerpt', 'body',
        'featured_image', 'status', 'featured', 'seo_title',
        'seo_description', 'canonical_url', 'published_at',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function getPublicUrlAttribute(): string
    {
        return route('content.show', ['type' => $this->type, 'slug' => $this->slug]);
    }
}