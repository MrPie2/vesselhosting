<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders') || !Schema::hasColumn('orders', 'currency')) {
            return;
        }

        // Orders that have not been paid yet should follow the currently
        // configured NGN checkout currency. Preserve paid/completed history.
        DB::table('orders')
            ->whereIn('status', ['pending', 'payment_failed'])
            ->update(['currency' => 'NGN']);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('NGN')->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('orders') || !Schema::hasColumn('orders', 'currency')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('currency', 3)->default('USD')->change();
        });
    }
};
