<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManagedServer extends Model
{
    protected $fillable = [
        'name', 'hostname', 'ip_address', 'role', 'provider',
        'status', 'notes', 'last_seen_at', 'latest_metrics',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'latest_metrics' => 'array',
    ];
}