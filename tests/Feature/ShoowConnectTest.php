<?php

namespace Tests\Feature;

use App\Company;
use App\Http\Controllers\Admin\ShoowConnectController;
use App\Services\ShoowBookingClient;
use App\Support\ShoowPartner;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShoowConnectTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-partner-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.shoow.partner_secret' => self::SECRET, 'services.shoow.url' => 'https://shoow.app']);
    }

    private function owner(): User
    {
        return User::create([
            'name' => 'Dueño',
            'email' => 'dueno'.uniqid().'@test.com',
            'password' => Hash::make('password'),
            'onboarding_completed_at' => now(),
            'trial_ends_at' => now()->addDays(10),
        ]);
    }

    private function company(User $user, array $extra = []): Company
    {
        return Company::create([
            'name' => 'Go Kalean Pamplona',
            'slug' => 'go-kalean-'.$user->id,
            'template' => 'catalogo',
            'menu_type' => 1,
            'enabled' => true,
            'reservation' => false,
            'email' => 'hola@gokalean.test',
            'phone' => '948 11 22 33',
            'address' => 'Calle Mayor 1',
            'postal_code' => '31001',
            'city' => 'Pamplona',
            'user_id' => $user->id,
            ...$extra,
        ]);
    }

    /** Devuelve los datos firmados que viajan a SHOOW, comprobando la firma igual que SHOOW. */
    private function verifiedPrefill(string $location): array
    {
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        [$data, $mac] = explode('.', $query['prefill']);
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', $data, self::SECRET, true)), '+/', '-_'), '=');
        $this->assertTrue(hash_equals($expected, $mac), 'La firma del prefill no coincide con la de SHOOW');

        return json_decode(base64_decode(strtr($data, '-_', '+/')), true);
    }

    public function test_start_sends_the_menu_data_signed_to_shoow(): void
    {
        $user = $this->owner();
        $company = $this->company($user);

        $response = $this->actingAs($user)->get(route('admin.shoow.start', ['company' => $company->id]));

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://shoow.app/conectar/webnu?', $location);
        $prefill = $this->verifiedPrefill($location);
        $this->assertSame($company->id, $prefill['company_id']);
        $this->assertSame('Go Kalean Pamplona', $prefill['name']);
        $this->assertSame('hola@gokalean.test', $prefill['email']);
        $this->assertSame('948 11 22 33', $prefill['phone']);
        $this->assertGreaterThan(time(), $prefill['exp']);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame($query['state'], session(ShoowConnectController::SESSION_KEY)['state']);
    }

    public function test_start_without_company_uses_the_users_own_menu(): void
    {
        $user = $this->owner();
        $company = $this->company($user);

        $location = (string) $this->actingAs($user)->get(route('admin.shoow.start'))->headers->get('Location');
        $this->assertSame($company->id, $this->verifiedPrefill($location)['company_id']);
    }

    public function test_cannot_connect_someone_elses_menu(): void
    {
        $other = $this->company($this->owner());

        $this->actingAs($this->owner())->get(route('admin.shoow.start', ['company' => $other->id]))->assertForbidden();
    }

    public function test_callback_stores_the_key_and_turns_on_reservations(): void
    {
        Http::fake(['shoow.app/api/v1/partner/webnu/exchange' => Http::response([
            'api_key' => 'sk_live_abcdefghijklmnop',
            'company_id' => null,
            'business_name' => 'Go Kalean',
            'onboarding_complete' => true,
        ])]);

        $user = $this->owner();
        $company = $this->company($user);
        $company->update(['reservation' => false]);

        $this->actingAs($user)
            ->withSession([ShoowConnectController::SESSION_KEY => ['state' => 'abc', 'company_id' => $company->id]])
            ->get(route('admin.shoow.callback', ['code' => 'one-time-code', 'state' => 'abc']))
            ->assertRedirect(route('admin.companies.edit', ['company' => $company, 'step' => 'publish']))
            ->assertSessionHas('shoow-connected');

        $company->refresh();
        $this->assertSame('sk_live_abcdefghijklmnop', $company->shoow_api_key);
        $this->assertNotNull($company->shoow_connected_at);
        $this->assertTrue($company->reservation);

        Http::assertSent(function (HttpRequest $request) {
            if ($request->url() !== 'https://shoow.app/api/v1/partner/webnu/exchange') {
                return false;
            }
            $timestamp = $request->header('X-Webnu-Timestamp')[0];

            return $request['code'] === 'one-time-code'
                && hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->body(), self::SECRET), $request->header('X-Webnu-Signature')[0]);
        });
    }

    public function test_callback_with_wrong_state_is_rejected(): void
    {
        Http::fake();
        $user = $this->owner();
        $company = $this->company($user);

        $this->actingAs($user)
            ->withSession([ShoowConnectController::SESSION_KEY => ['state' => 'abc', 'company_id' => $company->id]])
            ->get(route('admin.shoow.callback', ['code' => 'x', 'state' => 'otro']))
            ->assertRedirect(route('admin.companies.index'));

        Http::assertNothingSent();
        $this->assertNull($company->fresh()->shoow_api_key);
    }

    public function test_failed_exchange_keeps_the_menu_disconnected(): void
    {
        Http::fake(['shoow.app/*' => Http::response(['error' => 'invalid_code'], 404)]);
        $user = $this->owner();
        $company = $this->company($user);

        $this->actingAs($user)
            ->withSession([ShoowConnectController::SESSION_KEY => ['state' => 'abc', 'company_id' => $company->id]])
            ->get(route('admin.shoow.callback', ['code' => 'usado', 'state' => 'abc']))
            ->assertSessionHas('shoow-error');

        $this->assertNull($company->fresh()->shoow_api_key);
    }

    public function test_status_tells_ready_pending_and_revoked_apart(): void
    {
        $company = $this->company($this->owner());
        $client = app(ShoowBookingClient::class);
        $this->assertSame('disconnected', $client->status($company));

        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        Http::fake(['shoow.app/*' => Http::sequence()
            ->push(['open' => true, 'times' => []], 200)
            ->push(['error' => 'business_not_ready'], 409)
            ->push(['message' => 'Unauthenticated.'], 401)
            ->push([], 500)]);

        $this->assertSame('ready', $client->status($company, fresh: true));
        $this->assertSame('ready', $client->status($company)); // en caché: no vuelve a llamar
        $this->assertSame('pending_onboarding', $client->status($company, fresh: true));
        $this->assertSame('revoked', $client->status($company, fresh: true));
        $this->assertSame('unknown', $client->status($company, fresh: true));
        Http::assertSentCount(4);
    }

    public function test_publish_step_shows_a_connect_button_and_no_key_field(): void
    {
        $user = $this->owner();
        $company = $this->company($user);

        $html = $this->actingAs($user)->get(route('admin.companies.edit', $company))->assertOk()->getContent();
        $this->assertStringContainsString(route('admin.shoow.start', ['company' => $company->id]), $html);
        $this->assertStringNotContainsString('name="shoow_api_key"', $html);
    }

    public function test_pasted_key_is_ignored_and_disconnect_clears_the_connection(): void
    {
        $user = $this->owner();
        $company = $this->company($user);
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->shoow_connected_at = now();
        $company->save();

        $this->assertTrue(ShoowPartner::configured());

        $this->actingAs($user)->put(route('admin.companies.update', $company), [
            'name' => $company->name, 'studio_step' => 'publish', 'shoow_disconnect' => '1',
        ]);

        $company->refresh();
        $this->assertNull($company->shoow_api_key);
        $this->assertNull($company->shoow_connected_at);
    }

    public function test_connect_button_is_hidden_until_the_secret_is_set(): void
    {
        config(['services.shoow.partner_secret' => null]);
        $user = $this->owner();
        $company = $this->company($user);

        $html = $this->actingAs($user)->get(route('admin.companies.edit', $company))->assertOk()->getContent();
        $this->assertStringNotContainsString('data-shoow-connect', $html);
        $this->assertStringContainsString('estará disponible muy pronto', $html);
    }
}
