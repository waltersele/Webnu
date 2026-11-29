<?php

use App\PlatformSetting;
use App\Saas\Settings\WebnuSettingKeys;
use Colorful\Saas\Contracts\PlatformSettings;
use Colorful\Saas\Modules\Settings\Models\PlatformSetting as CorePlatformSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copia las claves y configuraciones de Webnu (platform_settings) al almacén del
 * núcleo (saas_platform_settings, cifrado), que es donde se editan: /panel/ajustes.
 *
 * - Solo COPIA: la tabla antigua no se toca ni se borra (vuelta atrás segura).
 * - No pisa: si la clave ya tiene valor en el núcleo, se deja como está.
 * - Idempotente: se puede ejecutar varias veces.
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

            if (CorePlatformSetting::query()->where('key', $coreKey)->exists()) {
                continue;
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
        // Sin vuelta atrás: la tabla antigua sigue intacta y Webnu la lee si falta una clave.
    }
};
