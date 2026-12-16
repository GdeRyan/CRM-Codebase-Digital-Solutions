<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi ini membuat tabel sources.
     * Tabel ini menyimpan sumber klien.
     * Sumber dipakai oleh peluang penjualan.
     * Setiap sumber memiliki nama unik.
     * Sumber dapat dinonaktifkan tanpa dihapus.
     */
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            // Primary key tabel sumber klien.
            $table->id();

            // Nama sumber wajib dan unik.
            $table->string('name', 100)->unique();

            // Ikon membantu tampilan daftar sumber.
            $table->string('icon', 50)->nullable();

            // Warna dipakai untuk badge sumber.
            $table->string('color', 20)->nullable();

            // Status aktif mengatur pilihan sumber.
            $table->boolean('is_active')->default(true);

            // Urutan mengatur posisi daftar sumber.
            $table->integer('sort_order')->default(0);

            // Waktu dibuat dan diubah.
            $table->timestamps();

            // Index mempercepat daftar sumber aktif.
            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Batalkan migrasi tabel sources.
     * Tabel sumber klien dihapus.
     * Relasi sumber harus sudah bersih.
     * Migrasi ini dapat dijalankan ulang.
     */
    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
