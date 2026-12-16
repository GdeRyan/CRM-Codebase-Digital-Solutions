<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan URL foto profil pengguna.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Avatar disimpan sebagai URL lokal atau path storage.
            $table->string('avatar_url', 2048)->nullable()->after('email');
        });
    }

    /**
     * Batalkan kolom avatar.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_url');
        });
    }
};
