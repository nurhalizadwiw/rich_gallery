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
        Schema::table('komposisi_buket', function (Blueprint $table) {
            $table->foreignId('id_produk')
                ->nullable()
                ->after('id_pesanan')
                ->constrained('produk', 'id_produk')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('komposisi_buket', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_produk');
        });
    }
};
