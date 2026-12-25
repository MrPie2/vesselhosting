<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deployment_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hosting_id')->constrained('hostings')->cascadeOnDelete();
            $table->string('repository_url', 2048);
            $table->string('repository_owner');
            $table->string('repository_name');
            $table->string('branch')->default('main');
            $table->string('project_type')->default('unknown');
            $table->string('deploy_path', 255)->default('public_html');
            $table->boolean('ci_cd_enabled')->default(false);
            $table->boolean('run_migrations')->default(false);
            $table->text('github_token')->nullable();
            $table->string('status')->default('connected');
            $table->timestamps();
            $table->index(['user_id', 'hosting_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deployment_projects');
    }
};
