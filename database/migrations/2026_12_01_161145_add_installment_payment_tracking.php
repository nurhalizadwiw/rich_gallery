<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('metode_pembayaran')->nullable()->after('status_pembayaran');
            $table->boolean('stok_direservasi')->default(true)->after('metode_pembayaran');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('tahap_pembayaran')->nullable()->after('metode_pembayaran');
            $table->foreignId('id_admin')
                ->nullable()
                ->after('tahap_pembayaran')
                ->constrained('admin', 'id_admin')
                ->nullOnDelete();
            $table->unique(['id_pesanan', 'tahap_pembayaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique(['id_pesanan', 'tahap_pembayaran']);
            $table->dropForeign(['id_admin']);
            $table->dropColumn(['tahap_pembayaran', 'id_admin']);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['metode_pembayaran', 'stok_direservasi']);
        });
    }
};
