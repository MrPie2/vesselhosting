<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offline_payments', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 64)->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('method', 40);
            $table->string('reference')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('received_at');
            $table->unsignedBigInteger('recorded_by')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offline_payments');
    }
};
