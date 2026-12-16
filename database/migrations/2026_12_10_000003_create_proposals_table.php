<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel proposals.
     * Menyimpan dokumen proposal dan versi revisinya.
     */
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->foreignId('follow_up_id')
                ->nullable()
                ->constrained('follow_ups')
                ->nullOnDelete();

            $table->string('version_label', 30);

            // Path file PDF di storage lokal.
            $table->string('file_url', 500)->nullable();

            $table->text('revision_notes')->nullable();
            $table->decimal('snapshot_total_cost', 15, 2)->default(0);

            // draft, sent, approved, rejected, revision.
            $table->string('status', 20)->default('draft');
            $table->boolean('is_approved')->default(false);

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['project_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('version_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposals');
    }
};
