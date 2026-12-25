<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deployment_projects', function (Blueprint $table) {
            $table->string('ssh_key_name')->nullable()->after('github_token');
            $table->longText('ssh_private_key')->nullable()->after('ssh_key_name');
            $table->longText('ssh_public_key')->nullable()->after('ssh_private_key');
            $table->timestamp('ssh_authorized_at')->nullable()->after('ssh_public_key');
        });
    }

    public function down(): void
    {
        Schema::table('deployment_projects', function (Blueprint $table) {
            $table->dropColumn([
                'ssh_key_name',
                'ssh_private_key',
                'ssh_public_key',
                'ssh_authorized_at',
            ]);
        });
    }
};
