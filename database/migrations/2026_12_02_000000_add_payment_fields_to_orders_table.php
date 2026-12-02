<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('metode_pembayaran', 30)->default('whatsapp')->after('metode_serah');
            $table->string('payment_status', 30)->default('unpaid')->after('status');
            $table->string('snap_token')->nullable()->after('payment_status');
            $table->string('midtrans_order_id')->nullable()->after('snap_token')->index();
            $table->timestamp('paid_at')->nullable()->after('midtrans_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'metode_pembayaran',
                'payment_status',
                'snap_token',
                'midtrans_order_id',
                'paid_at',
            ]);
        });
    }
};
