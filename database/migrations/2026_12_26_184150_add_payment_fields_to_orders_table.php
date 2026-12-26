<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('mercado_pago_order_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['mercado_pago_order_id']);
            $table->dropColumn(['mercado_pago_order_id', 'checkout_url']);
        });
    }
};
