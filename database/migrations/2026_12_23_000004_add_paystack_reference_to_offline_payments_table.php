<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('offline_payments') || Schema::hasColumn('offline_payments', 'paystack_reference')) {
            return;
        }

        Schema::table('offline_payments', function (Blueprint $table) {
            $table->string('paystack_reference')->nullable()->unique()->after('reference');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('offline_payments') || !Schema::hasColumn('offline_payments', 'paystack_reference')) {
            return;
        }

        Schema::table('offline_payments', function (Blueprint $table) {
            $table->dropUnique(['paystack_reference']);
            $table->dropColumn('paystack_reference');
        });
    }
};
