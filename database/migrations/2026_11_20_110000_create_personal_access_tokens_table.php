<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Excepción al prefijo saas_: Sanctum exige el nombre personal_access_tokens.
 * Si el producto ya tiene la tabla (migración publicada de Sanctum), no se toca.
 */
return new class extends Migration
{
    private bool $created = false;

    public function up(): void
    {
        if (Schema::hasTable('personal_access_tokens')) {
            return;
        }

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        $this->created = true;
    }

    public function down(): void
    {
        if (! $this->created) {
            return;
        }

        Schema::dropIfExists('personal_access_tokens');
    }
};
