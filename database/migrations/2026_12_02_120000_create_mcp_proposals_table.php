<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Borradores que propone un asistente (Claude, ChatGPT) por el MCP: no tocan la carta
 * hasta que una persona los acepta en el panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_proposals')) {
            return;
        }

        Schema::create('mcp_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->string('title');
            $table->text('reason')->nullable();
            $table->json('payload');
            $table->json('snapshot')->nullable();
            $table->string('status', 16)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('result')->nullable();
            $table->timestamps();

            $table->index(['status', 'company_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_proposals');
    }
};
