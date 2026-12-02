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
            $table->string('nama_pelanggan_snapshot')->nullable();
            $table->string('email_pelanggan_snapshot')->nullable();
            $table->string('no_hp_pelanggan_snapshot', 30)->nullable();
            $table->text('alamat_pelanggan_snapshot')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn([
                'nama_pelanggan_snapshot',
                'email_pelanggan_snapshot',
                'no_hp_pelanggan_snapshot',
                'alamat_pelanggan_snapshot',
            ]);
        });
    }
};
