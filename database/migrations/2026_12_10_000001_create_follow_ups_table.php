<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel follow_ups.
     * Menyimpan aktivitas follow-up, meeting, kualifikasi, dan negosiasi klien.
     */
    public function up(): void
    {
        Schema::create('follow_ups', function (Blueprint $table) {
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

            $table->foreignId('pic_id')
                ->nullable()
                ->constrained('company_pics')
                ->nullOnDelete();

            // Nomor urut follow-up otomatis per proyek/perusahaan.
            $table->unsignedInteger('stage_no')->default(1);

            $table->string('trigger_mode', 20);
            $table->string('topic_type', 30);
            $table->timestamp('scheduled_at');
            $table->string('status', 20)->default('pending');
            $table->text('summary_notes')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->boolean('is_project_updated')->default(false);

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['company_id', 'scheduled_at']);
            $table->index(['project_id', 'scheduled_at']);
            $table->index(['status', 'scheduled_at']);
            $table->index('scheduled_at');
            $table->index('next_follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
