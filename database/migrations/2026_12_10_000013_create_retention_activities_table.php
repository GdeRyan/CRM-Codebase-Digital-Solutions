<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel retention_activities.
     * Menyimpan aktivitas pasca-proyek pada tahap retensi klien.
     */
    public function up(): void
    {
        Schema::create('retention_activities', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('project_id')
                ->nullable()
                ->constrained('projects')
                ->nullOnDelete();

            $table->foreignId('handled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // maintenance, check_in, bug_fix, monitoring, other.
            $table->string('activity_type', 30);
            $table->string('title', 150);
            $table->text('notes')->nullable();
            $table->date('activity_date');

            // selesai, tindak_lanjut.
            $table->string('status', 20)->default('selesai');
            $table->date('next_follow_up_at')->nullable();

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['company_id', 'activity_date']);
            $table->index(['project_id', 'activity_date']);
            $table->index(['status', 'next_follow_up_at']);
            $table->index('activity_type');
            $table->index('activity_date');
            $table->index('next_follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retention_activities');
    }
};
