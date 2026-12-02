<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada llamada a la IA (Gemini) con sus tokens y su coste estimado: contabilidad del gasto. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_usage_logs')) {
            return;
        }

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('feature', 40);
            $table->string('model', 80)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->boolean('grounded')->default(false);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->boolean('ok')->default(true);
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'feature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
    }
};
