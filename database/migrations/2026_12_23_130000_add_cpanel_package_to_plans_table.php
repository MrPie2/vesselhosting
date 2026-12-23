<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('plans', 'cpanel_package')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->string('cpanel_package')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('plans', 'cpanel_package')) {
            Schema::table('plans', function (Blueprint $table) {
                $table->dropColumn('cpanel_package');
            });
        }
    }
};
