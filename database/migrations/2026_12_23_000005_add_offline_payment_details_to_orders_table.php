<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('offline_payment_method', 40)->nullable();
            $table->string('offline_payment_reference')->nullable();
            $table->text('offline_payment_note')->nullable();
            $table->unsignedBigInteger('offline_payment_recorded_by')->nullable();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'offline_payment_method',
                'offline_payment_reference',
                'offline_payment_note',
                'offline_payment_recorded_by',
            ]);
        });
    }
};
