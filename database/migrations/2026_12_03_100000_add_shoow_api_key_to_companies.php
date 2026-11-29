<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clave de SHOOW por negocio (cifrada): las peticiones de mesa de la carta
 * llegan al panel de reservas de SHOOW. Columna nueva y vacía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->text('shoow_api_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('shoow_api_key');
        });
    }
};
