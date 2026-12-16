<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi ini menambah profil pengguna.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Bahasa bawaan aplikasi adalah Indonesia.
            $table->string('locale', 5)->default('id');

            // Tema bawaan aplikasi adalah gelap.
            $table->string('theme', 10)->default('dark');

            // Status akun aktif secara default.
            $table->boolean('is_active')->default(true);

            // Waktu login terakhir dicatat sistem.
            $table->timestamp('last_login_at')->nullable();

            // Soft delete menyimpan akun terarsip.
            $table->softDeletes();
        });
    }

    /**
     * Batalkan migrasi profil pengguna.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hapus kolom soft delete.
            $table->dropSoftDeletes();

            // Hapus semua kolom preferensi.
            $table->dropColumn([
                'last_login_at',
                'is_active',
                'theme',
                'locale',
            ]);
        });
    }
};
