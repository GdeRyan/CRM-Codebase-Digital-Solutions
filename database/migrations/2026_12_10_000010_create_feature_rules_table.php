<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aturan bisnis per fitur proyek.
     */
    public function up(): void
    {
        Schema::create('feature_rules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('feature_id')
                ->constrained('project_features')
                ->cascadeOnDelete();

            $table->string('rule_title', 255);
            $table->text('rule_detail');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();

            $table->index('is_demo');
            $table->index(['feature_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_rules');
    }
};
