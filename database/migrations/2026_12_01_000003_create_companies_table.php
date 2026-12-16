<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel companies.
     * Menyimpan profil perusahaan klien dan sumber prospek.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Nama perusahaan sebagai judul data.
            $table->string('name', 255);

            // Nama normal dipakai pengecekan duplikat.
            $table->string('normalized_name', 255);

            // Bidang sektor perusahaan.
            $table->string('sector', 100)->nullable();

            // Alamat perusahaan.
            $table->string('address', 255)->nullable();

            // Website perusahaan bersifat opsional.
            $table->string('website', 255)->nullable();

            // Kontak umum perusahaan.
            $table->string('phone', 30)->nullable();

            // Nomor normal untuk deteksi duplikat.
            $table->string('normalized_phone', 30)->nullable();

            // Email perusahaan.
            $table->string('email', 255)->nullable();

            // Sumber prospek disimpan di perusahaan.
            $table->foreignId('source_id')
                ->nullable()
                ->constrained('sources')
                ->nullOnDelete();

            // Status perusahaan mengikuti siklus klien.
            $table->string('status', 30)->default('baru');

            // Pembuat dan pengubah data.
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('normalized_name');
            $table->index('normalized_phone');
            $table->index('email');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
