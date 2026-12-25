<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeploymentProject extends Model
{
    protected $fillable = [
        'user_id', 'hosting_id', 'repository_url', 'repository_owner',
        'repository_name', 'branch', 'project_type', 'deploy_path',
        'ci_cd_enabled', 'run_migrations', 'github_token', 'status',
    ];

    protected $hidden = ['github_token'];

    protected $casts = [
        'github_token' => 'encrypted',
        'ci_cd_enabled' => 'boolean',
        'run_migrations' => 'boolean',
    ];

    public function hosting(): BelongsTo
    {
        return $this->belongsTo(Hosting::class);
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class)->latest();
    }
}
