<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hostings') || !Schema::hasTable('plans') ||
            !Schema::hasColumn('hostings', 'plan_id') ||
            !Schema::hasColumn('plans', 'cpanel_planid')) {
            return;
        }

        $plans = DB::table('plans')->get(['id', 'cpanel_planid', 'cpanel_package']);

        foreach ($plans as $plan) {
            $package = trim((string) ($plan->cpanel_planid ?: $plan->cpanel_package));
            if ($package === '') {
                continue;
            }

            // Convert existing hosting rows that still contain the numeric
            // plans.id value. Already-converted package names are untouched.
            DB::table('hostings')
                ->where('plan_id', (string) $plan->id)
                ->update(['plan_id' => $package]);
        }
    }

    public function down(): void
    {
        // Do not revert package identifiers to numeric IDs; that would lose
        // the package snapshot if a plan has since been renamed or removed.
    }
};
