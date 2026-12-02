<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('kurir', 30)->nullable()->after('metode_pembayaran');
            $table->string('layanan_kurir', 100)->nullable()->after('kurir');
            $table->decimal('ongkir', 12, 2)->default(0)->after('layanan_kurir');
            $table->string('no_resi', 100)->nullable()->after('ongkir');
            $table->timestamp('dikirim_at')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'kurir',
                'layanan_kurir',
                'ongkir',
                'no_resi',
                'dikirim_at',
            ]);
        });
    }
};
