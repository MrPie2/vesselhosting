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
            if (!Schema::hasColumn('orders', 'provisioning_status')) {
                $table->string('provisioning_status')->default('not_started');
            }

            if (!Schema::hasColumn('orders', 'provisioning_error')) {
                $table->text('provisioning_error')->nullable();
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

            if (Schema::hasColumn('orders', 'provisioning_status')) {
                $columns[] = 'provisioning_status';
            }

            if (Schema::hasColumn('orders', 'provisioning_error')) {
                $columns[] = 'provisioning_error';
            }

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
