<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = $this->resolveUserTable();

        if ($tableName === null) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            if (! Schema::hasColumn($tableName, 'two_factor_secret')) {
                $table->text('two_factor_secret')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'two_factor_confirmed_at')) {
                $table->timestamp('two_factor_confirmed_at')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable();
            }
        });
    }

    public function down(): void
    {
        $tableName = $this->resolveUserTable();

        if ($tableName === null) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            foreach (['two_factor_secret', 'two_factor_confirmed_at', 'two_factor_recovery_codes'] as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function resolveUserTable(): ?string
    {
        $model = config('saas.user_model');

        if (! is_string($model) || $model === '' || ! class_exists($model)) {
            return null;
        }

        $instance = new $model;

        if (! $instance instanceof Model) {
            return null;
        }

        $table = $instance->getTable();

        if (! Schema::hasTable($table)) {
            return null;
        }

        return $table;
    }
};
