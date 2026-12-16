<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel contracts (SPK/NDA).
     */
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->string('contract_number', 50)->unique();
            $table->decimal('base_contract_value', 15, 2)->default(0);
            $table->string('contract_file_url', 500)->nullable();
            $table->string('signed_file_url', 500)->nullable();

            // draft, pending, aktif, selesai.
            $table->string('status', 20)->default('draft');
            $table->boolean('is_approved_signed')->default(false);
            $table->string('approved_by_name', 255)->nullable();
            $table->timestamp('signed_at')->nullable();

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['company_id', 'status']);
            $table->index(['project_id', 'status']);
            $table->index('signed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
