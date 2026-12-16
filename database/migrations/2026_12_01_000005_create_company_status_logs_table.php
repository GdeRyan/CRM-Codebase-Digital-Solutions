<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel company_status_logs.
     * Mencatat setiap perubahan status perusahaan.
     */
    public function up(): void
    {
        Schema::create('company_status_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            // Null saat pencatatan awal perusahaan dibuat.
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);

            // initial_create, project_created, manual, payment_verified.
            $table->string('trigger_source', 30);

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('changed_at');

            $table->index(['company_id', 'changed_at']);
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_status_logs');
    }
};
