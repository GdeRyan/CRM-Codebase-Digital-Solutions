<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat perubahan fitur dan biaya proyek.
     */
    public function up(): void
    {
        Schema::create('project_feature_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('feature_id')
                ->constrained('project_features')
                ->cascadeOnDelete();

            $table->foreignId('follow_up_id')
                ->nullable()
                ->constrained('follow_ups')
                ->nullOnDelete();

            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->decimal('old_cost', 15, 2)->nullable();
            $table->decimal('new_cost', 15, 2)->nullable();

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('changed_at');
            $table->boolean('is_demo')->default(false);

            $table->index('is_demo');
            $table->index(['feature_id', 'changed_at']);
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_feature_logs');
    }
};
