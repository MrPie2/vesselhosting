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
        'ci_cd_enabled', 'run_migrations', 'github_token', 'ssh_key_name',\n        'ssh_private_key', 'ssh_public_key', 'ssh_authorized_at', 'status',
    ];

    protected $hidden = ['github_token', 'ssh_private_key', 'ssh_public_key'];

    protected $casts = [
        'github_token' => 'encrypted',\n        'ssh_private_key' => 'encrypted',\n        'ssh_authorized_at' => 'datetime',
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
