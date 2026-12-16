<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel milestones proyek.
     */
    public function up(): void
    {
        Schema::create('milestones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->foreignId('contract_id')
                ->nullable()
                ->constrained('contracts')
                ->nullOnDelete();

            $table->unsignedInteger('sequence_no')->default(1);
            $table->string('title', 255);
            $table->date('due_date')->nullable();

            // belum_mulai, dikerjakan, selesai.
            $table->string('work_status', 20)->default('belum_mulai');

            $table->decimal('termin_amount', 15, 2)->default(0);

            // pending, ditagih, lunas.
            $table->string('payment_status', 20)->default('pending');

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['project_id', 'sequence_no']);
            $table->index(['contract_id', 'sequence_no']);
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestones');
    }
};
