<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deployment extends Model
{
    protected $fillable = [
        'deployment_project_id', 'status', 'commit_sha', 'commit_message',
        'started_at', 'finished_at', 'log', 'trigger',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(DeploymentProject::class, 'deployment_project_id');
    }
}
