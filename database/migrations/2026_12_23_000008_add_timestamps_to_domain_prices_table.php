<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('domain_prices')) {
            return;
        }

        Schema::table('domain_prices', function (Blueprint $table) {
            if (!Schema::hasColumn('domain_prices', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (!Schema::hasColumn('domain_prices', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('domain_prices')) {
            return;
        }

        Schema::table('domain_prices', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('domain_prices', 'created_at')) {
                $columns[] = 'created_at';
            }

            if (Schema::hasColumn('domain_prices', 'updated_at')) {
                $columns[] = 'updated_at';
            }

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
