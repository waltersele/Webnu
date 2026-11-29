<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Webnu nació con el esquema de Cashier 10 (subscriptions.name/stripe_plan,
| subscription_items.stripe_plan, users.card_brand/card_last_four). Cashier 15/16 escriben en
| type, stripe_price, stripe_product y pm_type/pm_last_four: sin esas columnas, los webhooks
| de Stripe no pueden guardar suscripciones nuevas.
|
| Solo AÑADE columnas que falten y copia los datos de las antiguas. No borra ni cambia ninguna
| columna existente (las antiguas se siguen rellenando desde App\Subscription y
| App\SubscriptionItem). Idempotente: si la columna ya existe, no la toca.
*/
return new class extends Migration
{
    public function up(): void
    {
        $this->addColumns('subscriptions', [
            'type' => fn (Blueprint $t) => $t->string('type')->nullable()->index(),
            'stripe_price' => fn (Blueprint $t) => $t->string('stripe_price')->nullable(),
        ]);
        $this->copy('subscriptions', 'name', 'type');
        $this->copy('subscriptions', 'stripe_plan', 'stripe_price');

        $this->addColumns('subscription_items', [
            'stripe_product' => fn (Blueprint $t) => $t->string('stripe_product')->nullable(),
            'stripe_price' => fn (Blueprint $t) => $t->string('stripe_price')->nullable(),
            'meter_id' => fn (Blueprint $t) => $t->string('meter_id')->nullable(),
            'meter_event_name' => fn (Blueprint $t) => $t->string('meter_event_name')->nullable(),
        ]);
        $this->copy('subscription_items', 'stripe_plan', 'stripe_price');

        $this->addColumns('users', [
            'pm_type' => fn (Blueprint $t) => $t->string('pm_type')->nullable(),
            'pm_last_four' => fn (Blueprint $t) => $t->string('pm_last_four', 4)->nullable(),
        ]);
        $this->copy('users', 'card_brand', 'pm_type');
        $this->copy('users', 'card_last_four', 'pm_last_four');
    }

    public function down(): void
    {
        // No se borra nada: las columnas pueden tener datos escritos por Cashier.
    }

    /** @param  array<string, callable>  $columns */
    private function addColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $column => $define) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        }
    }

    private function copy(string $table, string $from, string $to): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $from) || ! Schema::hasColumn($table, $to)) {
            return;
        }
        DB::table($table)->whereNull($to)->whereNotNull($from)->update([$to => DB::raw($from)]);
    }
};
