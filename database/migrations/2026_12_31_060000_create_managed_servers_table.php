<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('managed_servers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('hostname', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('role', 40)->default('web');
            $table->string('provider', 120)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('latest_metrics')->nullable();
            $table->timestamps();
            $table->index(['status', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('managed_servers');
    }
};