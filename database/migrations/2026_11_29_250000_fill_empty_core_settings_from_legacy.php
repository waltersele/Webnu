<?php

use App\PlatformSetting;
use App\Saas\Settings\WebnuSettingKeys;
use Colorful\Saas\Contracts\PlatformSettings;
use Colorful\Saas\Modules\Settings\Models\PlatformSetting as CorePlatformSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La copia anterior (2026_11_29_140000) se saltaba las claves que ya tenían fila en
 * el núcleo aunque estuviera VACÍA (p. ej. tras guardar Ajustes con campos en blanco).
 * Esas claves se leían vacías: sin botón de Google, sin Gemini…
 *
 * Esta migración rellena solo las filas del núcleo sin valor con el valor de la tabla
 * antigua. Nunca pisa un valor existente ni toca la tabla antigua. Idempotente.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_settings') || ! Schema::hasTable('saas_platform_settings')) {
            return;
        }

        $core = app(PlatformSettings::class);

        foreach (DB::table('platform_settings')->pluck('key') as $legacyKey) {
            $coreKey = WebnuSettingKeys::coreKey((string) $legacyKey);
            $row = CorePlatformSetting::query()->where('key', $coreKey)->first();

            if ($row !== null) {
                $payload = $row->getAttribute('value_encrypted');
                if (is_string($payload) && $payload !== '') {
                    continue;
                }
            }

            $value = WebnuSettingKeys::normalize((string) $legacyKey, PlatformSetting::legacyValue((string) $legacyKey));

            if ($value === null || $value === '') {
                continue;
            }

            $core->put($coreKey, $value);
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás: solo rellena huecos; la tabla antigua sigue intacta.
    }
};
