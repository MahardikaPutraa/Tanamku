<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('patokan')->nullable()->after('alamat');
            $table->string('kota', 100)->nullable()->after('patokan');
            $table->decimal('latitude', 10, 7)->nullable()->after('kota');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('kota');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('patokan')->nullable()->after('alamat');
            $table->decimal('latitude', 10, 7)->nullable()->after('patokan');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->decimal('jarak_km', 8, 2)->nullable()->after('ongkir');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['patokan', 'kota', 'latitude', 'longitude']);
        });

        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['patokan', 'latitude', 'longitude', 'jarak_km']);
        });
    }
};
