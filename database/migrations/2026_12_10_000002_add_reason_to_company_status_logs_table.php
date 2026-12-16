<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah alasan perubahan status manual pada log status perusahaan.
     */
    public function up(): void
    {
        Schema::table('company_status_logs', function (Blueprint $table) {
            $table->text('reason')->nullable()->after('trigger_source');
        });
    }

    public function down(): void
    {
        Schema::table('company_status_logs', function (Blueprint $table) {
            $table->dropColumn('reason');
        });
    }
};
