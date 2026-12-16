<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel payments.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('contract_id')
                ->constrained('contracts')
                ->restrictOnDelete();

            $table->foreignId('milestone_id')
                ->nullable()
                ->constrained('milestones')
                ->nullOnDelete();

            // dp, termin, pelunasan.
            $table->string('payment_type', 20);
            $table->decimal('amount', 15, 2);
            $table->string('proof_file_url', 500)->nullable();

            // pending, terverifikasi, ditolak.
            $table->string('verification_status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['contract_id', 'verification_status']);
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
