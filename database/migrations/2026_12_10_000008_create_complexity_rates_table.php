<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master tingkat kompleksitas fitur dan biaya default.
     */
    public function up(): void
    {
        Schema::create('complexity_rates', function (Blueprint $table) {
            $table->id();
            $table->string('level_name', 50)->unique();
            $table->decimal('default_cost', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'level_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complexity_rates');
    }
};
