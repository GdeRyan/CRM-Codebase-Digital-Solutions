<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel projects.
     * Menyimpan kebutuhan proyek perusahaan.
     * Status pipeline disimpan di companies.status.
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->string('name', 255);
            $table->text('description')->nullable();

            // Tipe layanan mengikuti enum ServiceType.
            $table->string('service_type', 50);

            // Perkiraan tenggat proyek.
            $table->date('deadline');

            // Detail proyek disimpan sebagai teks pada MVP.
            $table->text('problem_solved')->nullable();
            $table->text('required_features')->nullable();
            $table->text('business_rules')->nullable();

            // Keputusan akhir proyek: deal, lost, atau batal.
            $table->string('final_outcome', 30)->nullable();
            $table->text('outcome_reason')->nullable();
            $table->timestamp('decided_at')->nullable();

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

            $table->index(['company_id', 'created_at']);
            $table->index('deadline');
            $table->index('final_outcome');
            $table->index('decided_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
