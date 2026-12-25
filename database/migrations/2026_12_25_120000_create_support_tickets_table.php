<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('support_tickets')) {
            return;
        }

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->index();
            $table->foreignId('hosting_id')->constrained('hostings')->cascadeOnDelete();
            $table->string('type', 30)->default('support');
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 30)->default('open');
            $table->timestamps();

            $table->index(['hosting_id', 'created_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
