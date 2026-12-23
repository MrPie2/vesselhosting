<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('order_items', 'meta')) {
            // Older production databases may have this column as VARCHAR,
            // while registrant details and nameservers require more space.
            DB::statement("ALTER TABLE \`order_items\` MODIFY \`meta\` LONGTEXT NULL");
        }
    }

    public function down(): void
    {
        // Intentionally keep LONGTEXT: shrinking this column could truncate
        // existing order metadata and make paid orders unrecoverable.
    }
};
