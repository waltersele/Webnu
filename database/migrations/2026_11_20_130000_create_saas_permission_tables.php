<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/*
| Sustituye a la migración homónima del núcleo (Laravel ejecuta la del proyecto cuando
| el nombre coincide). Webnu ya tiene las tablas de spatie/laravel-permission desde 2020
| (`2020_06_08_232620_create_permission_tables`), con sus roles y asignaciones: no se
| vuelven a crear ni se tocan. Si faltaran, se delega en la migración del núcleo.
*/
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names', []);
        $existing = array_filter(
            ['roles', 'permissions', 'model_has_permissions', 'model_has_roles', 'role_has_permissions'],
            fn (string $key) => isset($tables[$key]) && Schema::hasTable($tables[$key])
        );

        if (count($existing) === 5) {
            return;
        }

        (require base_path('vendor/colorful/saas-core/database/migrations/admin/2026_11_20_130000_create_saas_permission_tables.php'))->up();
    }

    public function down(): void
    {
        // Nunca se borran las tablas de permisos de Webnu.
    }
};
