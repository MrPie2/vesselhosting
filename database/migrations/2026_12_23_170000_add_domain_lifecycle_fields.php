<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('domains')) {
            return;
        }

        Schema::table('domains', function (Blueprint $table) {
            if (!Schema::hasColumn('domains', 'ownership_source')) {
                $table->string('ownership_source', 24)->default('unknown');
            }
            if (!Schema::hasColumn('domains', 'registration_status')) {
                $table->string('registration_status', 32)->default('unknown');
            }
            if (!Schema::hasColumn('domains', 'dns_status')) {
                $table->string('dns_status', 32)->default('not_configured');
            }
            if (!Schema::hasColumn('domains', 'registration_error')) {
                $table->text('registration_error')->nullable();
            }
            if (!Schema::hasColumn('domains', 'registration_attempts')) {
                $table->unsignedInteger('registration_attempts')->default(0);
            }
            if (!Schema::hasColumn('domains', 'last_registration_attempt_at')) {
                $table->timestamp('last_registration_attempt_at')->nullable();
            }
            if (!Schema::hasColumn('domains', 'registration_order_item_id')) {
                $table->unsignedBigInteger('registration_order_item_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        // Keep domain lifecycle history and operational metadata on rollback.
    }
};
