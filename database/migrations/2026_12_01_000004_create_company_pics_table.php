<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasi tabel company_pics.
     * Menyimpan PIC atau penanggung jawab perusahaan.
     */
    public function up(): void
    {
        Schema::create('company_pics', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->string('name', 255);
            $table->string('position', 100)->nullable();

            // Nomor WhatsApp PIC.
            $table->string('phone', 30)->nullable();
            $table->string('normalized_phone', 30)->nullable();

            $table->string('email', 255)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('normalized_phone');
            $table->index('email');
            $table->index(['company_id', 'is_primary']);
            $table->index(['company_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_pics');
    }
};
