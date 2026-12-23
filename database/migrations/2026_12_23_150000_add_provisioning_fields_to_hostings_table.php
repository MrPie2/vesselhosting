<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hostings')) {
            return;
        }

        Schema::table('hostings', function (Blueprint $table) {
            if (!Schema::hasColumn('hostings', 'provisioning_status')) {
                $table->string('provisioning_status')->default('pending');
            }

            if (!Schema::hasColumn('hostings', 'provisioning_error')) {
                $table->text('provisioning_error')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep operational history and avoid destructive rollback on production data.
    }
};
