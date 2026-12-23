<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'offline_payment_method')) {
                $table->string('offline_payment_method', 40)->nullable();
            }
            if (!Schema::hasColumn('orders', 'offline_payment_reference')) {
                $table->string('offline_payment_reference')->nullable();
            }
            if (!Schema::hasColumn('orders', 'offline_payment_note')) {
                $table->text('offline_payment_note')->nullable();
            }
            if (!Schema::hasColumn('orders', 'offline_payment_recorded_by')) {
                $table->unsignedBigInteger('offline_payment_recorded_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $columns = [];
            foreach (['offline_payment_method', 'offline_payment_reference', 'offline_payment_note', 'offline_payment_recorded_by'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $columns[] = $column;
                }
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
