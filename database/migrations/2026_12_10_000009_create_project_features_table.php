<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur proyek beserta estimasi biaya berdasarkan kompleksitas.
     */
    public function up(): void
    {
        Schema::create('project_features', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('projects')
                ->restrictOnDelete();

            $table->foreignId('complexity_rate_id')
                ->constrained('complexity_rates')
                ->restrictOnDelete();

            $table->string('name', 255);
            $table->decimal('feature_cost', 15, 2)->default(0);
            $table->text('description')->nullable();

            // mvp, tinggi, sedang, rendah.
            $table->string('priority', 20)->default('sedang');

            // awal, penambahan, revisi.
            $table->string('change_origin', 20)->default('awal');

            // pending, pengerjaan, selesai, revisi.
            $table->string('status', 20)->default('pending');

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_demo');
            $table->index(['project_id', 'status']);
            $table->index('priority');
            $table->index('change_origin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_features');
    }
};
