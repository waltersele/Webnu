<?php

namespace App\Saas\Settings;

use App\Services\Platform\PlatformSettingsFormHandler;
use Colorful\Saas\Contracts\ConnectionTester;
use Colorful\Saas\Modules\Addons\Testing\ConnectionTestResult;

/** Botón «Probar conexión» de Stripe (cobros de Webnu) en /panel/ajustes. */
final class WebnuStripeConnectionTester implements ConnectionTester
{
    public function test(array $values): ConnectionTestResult
    {
        $result = app(PlatformSettingsFormHandler::class)->testStripe(null, null);

        return $result['ok'] ? ConnectionTestResult::ok($result['message']) : ConnectionTestResult::failed($result['message']);
    }
}
