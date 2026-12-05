<?php

namespace Tests\Feature;

use App\Company;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShoowTableReservationTest extends TestCase
{
    use RefreshDatabase;

    private function company(array $extra = []): Company
    {
        $user = User::create(['name' => 'Dueño', 'email' => 'dueno'.uniqid().'@test.com', 'password' => Hash::make('password')]);

        $company = Company::create([
            'name' => 'La Brasa',
            'slug' => 'la-brasa-'.$user->id,
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'reservation' => true,
            'email' => 'reservas@labrasa.test',
            'user_id' => $user->id,
            ...$extra,
        ]);

        return $company;
    }

    /** @return array<string, mixed> */
    private function form(Company $company, array $extra = []): array
    {
        return [
            'company_id' => $company->id,
            'name' => 'Pedro Sanz',
            'phone' => '612345678',
            'email' => 'pedro@example.com',
            'date' => now()->addDays(2)->toDateString(),
            'hour' => '21:00',
            'party_size' => 4,
            ...$extra,
        ];
    }

    public function test_connected_company_sends_the_request_to_shoow(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'pending'], 201)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company, ['locale' => 'en']))
            ->assertSessionHas('table-reservation-ok');

        Http::assertSent(function (HttpRequest $request) {
            return $request->url() === 'https://shoow.app/api/v1/shoow/booking-requests'
                && $request->hasHeader('Authorization', 'Bearer sk_test_1234567890abc')
                && $request['source'] === 'webnu'
                && $request['time'] === '21:00'
                && $request['party_size'] === 4
                && $request['locale'] === 'en'
                && str_starts_with((string) $request['external_id'], 'webnu-');
        });
        Mail::assertNothingSent();
    }

    public function test_marketing_opt_out_is_sent_to_shoow_only_when_ticked(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'pending'], 201)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company, ['marketing_opt_out' => '1', 'form_id' => (string) \Illuminate\Support\Str::uuid()]));
        $this->post(route('table_reservation'), $this->form($company, ['form_id' => (string) \Illuminate\Support\Str::uuid()]));

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]->data())->values();
        $this->assertTrue($sent[0]['marketing_opt_out']);
        $this->assertArrayNotHasKey('marketing_opt_out', $sent[1]);
    }

    public function test_reservation_form_shows_the_marketing_box_in_the_guest_language(): void
    {
        $company = $this->company(['default_locale' => 'fr']);

        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))
            ->assertOk()
            ->assertSee('name="marketing_opt_out"', false)
            ->assertSee('Je ne veux pas recevoir', false);
    }

    public function test_shoow_failure_falls_back_to_the_email(): void
    {
        Http::fake(['shoow.app/*' => Http::response(['error' => 'x'], 500)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company))->assertSessionHas('table-reservation-ok');

        Http::assertSentCount(1);
    }

    public function test_destination_email_comes_from_the_company_not_the_form(): void
    {
        Http::fake();
        $company = $this->company();

        $this->post(route('table_reservation'), $this->form($company, ['company_email' => 'victima@example.com']))
            ->assertSessionHas('table-reservation-ok');

        Http::assertNothingSent();
    }

    public function test_company_without_reservations_is_refused(): void
    {
        $company = $this->company(['reservation' => false]);

        $this->post(route('table_reservation'), $this->form($company))->assertSessionHas('table-reservation-failure');
    }

    public function test_past_date_and_missing_company_are_invalid(): void
    {
        $company = $this->company();

        $this->post(route('table_reservation'), $this->form($company, ['date' => now()->subDay()->toDateString()]))->assertSessionHasErrors('date');
        $this->post(route('table_reservation'), $this->form($company, ['company_id' => null]))->assertSessionHasErrors('company_id');
    }

    public function test_reservation_page_shows_the_form_in_the_guest_language(): void
    {
        $company = $this->company(['default_locale' => 'en']);

        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))
            ->assertOk()
            ->assertSee('Table booking')
            ->assertSee('View the menu')
            ->assertSee('action="'.route('table_reservation').'"', false)
            ->assertSee('name="locale" value="en"', false);
    }

    public function test_every_menu_template_links_to_the_reservation_page_without_a_form(): void
    {
        $company = $this->company();
        $link = route('public.company.reservation', ['companySlug' => $company->slug]);

        foreach (array_keys(config('company_templates.templates', [])) as $template) {
            $company->forceFill(['template' => $template])->save();

            // La carta se lee en la mesa: solo un enlace en el pie, sin formulario ni botón flotante.
            $this->get(route('public.company', ['companySlug' => $company->slug]))
                ->assertOk()
                ->assertSee($link, false)
                ->assertSee('data-wn-res-link', false)
                ->assertDontSee('wn-res-fab', false)
                ->assertDontSee('<dialog', false)
                ->assertDontSee('action="'.route('table_reservation').'"', false);
        }
    }

    public function test_reservations_off_hides_the_link_and_the_page(): void
    {
        $company = $this->company(['reservation' => false]);

        $this->get(route('public.company', ['companySlug' => $company->slug]))
            ->assertOk()
            ->assertDontSee('data-wn-res-link', false);
        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))->assertNotFound();
        $this->get('/no-existe-esta-carta/reservar')->assertNotFound();
    }

    public function test_reservation_qr_is_a_png_of_the_reservation_page(): void
    {
        $company = $this->company();

        $this->actingAs($company->user)
            ->get(route('admin.qrgenerator', ['company' => $company->id, 'target' => 'reservation']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_confirmation_message_uses_the_guest_language(): void
    {
        Mail::fake();
        $company = $this->company();

        $this->post(route('table_reservation'), $this->form($company, ['locale' => 'en']))
            ->assertSessionHas('table-reservation-ok', 'Booking sent. The restaurant will call you to confirm it.');
    }

    public function test_availability_comes_from_shoow_for_connected_companies(): void
    {
        Http::fake(['shoow.app/api/v1/shoow/availability*' => Http::response(['date' => '2030-01-10', 'party_size' => 4, 'open' => true, 'times' => ['13:30', '21:00', 'xx']])]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();
        $date = now()->addDays(2)->toDateString();

        $this->getJson(route('table_reservation.availability', ['company_id' => $company->id, 'date' => $date, 'party_size' => 4]))
            ->assertOk()
            ->assertJsonPath('connected', true)
            ->assertJsonPath('times', ['13:30', '21:00']);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), '/api/v1/shoow/availability')
            && $request['date'] === $date
            && (int) $request['party_size'] === 4
            && $request->hasHeader('Authorization', 'Bearer sk_test_1234567890abc'));

        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))->assertSee('data-wn-res-live', false);
    }

    public function test_availability_falls_back_to_manual_time(): void
    {
        Http::fake(['shoow.app/*' => Http::response([], 500)]);
        $company = $this->company();
        $date = now()->addDays(2)->toDateString();

        // Sin SHOOW: no se llama a nadie y el formulario no muestra horas en vivo.
        $this->getJson(route('table_reservation.availability', ['company_id' => $company->id, 'date' => $date]))
            ->assertExactJson(['connected' => false, 'open' => true, 'times' => []]);
        Http::assertNothingSent();
        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))->assertDontSee('data-wn-res-live', false);

        // SHOOW caído: también hora a mano.
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();
        $this->getJson(route('table_reservation.availability', ['company_id' => $company->id, 'date' => $date]))
            ->assertJsonPath('connected', false);

        $this->getJson(route('table_reservation.availability', ['company_id' => $company->id, 'date' => now()->subDay()->toDateString()]))
            ->assertUnprocessable();
    }

    public function test_request_outside_the_restaurant_rules_is_not_emailed(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['error' => 'party_too_large', 'limits' => ['max_party' => 10, 'min_notice_hours' => 0, 'max_days_ahead' => 365]], 422)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company, ['party_size' => 14, 'locale' => 'en']))
            ->assertSessionHas('table-reservation-failure', 'For groups of more than 10 people, please call the restaurant.');

        Mail::assertNothingSent();
    }

    public function test_availability_passes_the_reason_and_limits(): void
    {
        Http::fake(['shoow.app/*' => Http::response(['open' => true, 'times' => [], 'reason' => 'party_too_large', 'limits' => ['max_party' => 10]])]);
        $company = $this->company(['phone' => '911 22 33 44']);
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->getJson(route('table_reservation.availability', ['company_id' => $company->id, 'date' => now()->addDays(2)->toDateString(), 'party_size' => 14]))
            ->assertJsonPath('reason', 'party_too_large')
            ->assertJsonPath('limits.max_party', 10);

        $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))->assertSee('href="tel:911223344"', false);
    }

    public function test_key_is_stored_encrypted_and_hidden(): void
    {
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $raw = DB::table('companies')->where('id', $company->id)->value('shoow_api_key');
        $this->assertNotSame('sk_test_1234567890abc', $raw);
        $this->assertSame('sk_test_1234567890abc', $company->fresh()->shoow_api_key);
        $this->assertArrayNotHasKey('shoow_api_key', $company->fresh()->toArray());
    }

    private function connected(): Company
    {
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        return $company;
    }

    public function test_automatic_booking_says_it_is_confirmed(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'confirmed'], 201)]);

        $this->post(route('table_reservation'), $this->form($this->connected(), ['locale' => 'en']))
            ->assertSessionHas('table-reservation-ok', 'Booking confirmed. We have sent you the details.')
            ->assertSessionMissing('table-reservation-pay');
        Mail::assertNothingSent();
    }

    public function test_group_deposit_shows_the_payment_link(): void
    {
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'awaiting_payment', 'payment_url' => 'https://shoow.app/pay/abc'], 201)]);

        $this->post(route('table_reservation'), $this->form($this->connected()))
            ->assertSessionHas('table-reservation-ok', 'Hay mesa para ti. Para confirmar la reserva, paga la señal.')
            ->assertSessionHas('table-reservation-pay', 'https://shoow.app/pay/abc');
    }

    public function test_payment_link_must_be_https_or_it_falls_back_to_request_sent(): void
    {
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'awaiting_payment', 'payment_url' => 'javascript:alert(1)'], 201)]);

        $this->post(route('table_reservation'), $this->form($this->connected()))
            ->assertSessionHas('table-reservation-ok', 'Solicitud enviada. El restaurante te confirmará la reserva.')
            ->assertSessionMissing('table-reservation-pay');
    }

    public function test_reservation_page_shows_the_pay_button_after_redirect(): void
    {
        $company = $this->connected();

        $html = $this->withSession(['table-reservation-ok' => 'ok', 'table-reservation-pay' => 'https://shoow.app/pay/abc'])
            ->get('/'.$company->slug.'/reservar')->getContent();

        $this->assertStringContainsString('href="https://shoow.app/pay/abc"', $html);
        $this->assertStringContainsString('Pagar la señal', $html);
    }

    public function test_retrying_the_same_form_sends_the_same_id(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'confirmed'], 201)]);
        $company = $this->connected();
        $formId = (string) \Illuminate\Support\Str::uuid();

        $this->post(route('table_reservation'), $this->form($company, ['form_id' => $formId]));
        $this->post(route('table_reservation'), $this->form($company, ['form_id' => $formId]));

        $ids = Http::recorded()->map(fn ($pair) => $pair[0]['external_id'])->unique()->values()->all();
        $this->assertSame(['webnu-'.$formId], $ids);
    }

    public function test_form_id_must_be_a_uuid_and_party_is_required(): void
    {
        $company = $this->connected();

        $this->post(route('table_reservation'), $this->form($company, ['form_id' => 'otra-cosa']))->assertSessionHasErrors('form_id');
        $this->post(route('table_reservation'), $this->form($company, ['party_size' => '']))->assertSessionHasErrors('party_size');
        $this->post(route('table_reservation'), $this->form($company, ['party_size' => 0]))->assertSessionHasErrors('party_size');
    }

    public function test_booking_form_carries_a_form_id_and_requires_the_party(): void
    {
        $company = $this->company();
        $html = $this->get(route('public.company.reservation', ['companySlug' => $company->slug]))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/name="form_id" value="[0-9a-f-]{36}"/', $html);
        $this->assertMatchesRegularExpression('/name="party_size"[^>]*required/', $html);
    }

    public function test_invalid_phone_is_refused_in_the_guest_language_and_keeps_the_form(): void
    {
        Mail::fake();
        Http::fake();
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        foreach (['6123', '512345678', 'llámame', '+34 612 345 678 901 234'] as $phone) {
            $this->post(route('table_reservation'), $this->form($company, ['phone' => $phone, 'locale' => 'en']))
                ->assertSessionHas('table-reservation-failure', 'Check the phone number: enter the full number, for example +44 7911 123456.')
                ->assertSessionHasInput('name', 'Pedro Sanz');
        }

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_common_phone_formats_are_accepted(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'pending'], 201)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        foreach (['612 345 678', '+34 612-345-678', '0034612345678', '+33 6 12 34 56 78', '(+44) 7911.123456'] as $phone) {
            $this->post(route('table_reservation'), $this->form($company, ['phone' => $phone]))
                ->assertSessionHas('table-reservation-ok');
        }
    }

    public function test_email_is_checked_only_when_given(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['id' => 'x', 'status' => 'pending'], 201)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company, ['email' => 'pedro@', 'locale' => 'es']))
            ->assertSessionHas('table-reservation-failure', 'Revisa el email: no parece una dirección válida.');

        $this->post(route('table_reservation'), $this->form($company, ['email' => null]))
            ->assertSessionHas('table-reservation-ok');
    }

    public function test_shoow_phone_rejection_is_shown_and_not_sent_by_email(): void
    {
        Mail::fake();
        Http::fake(['shoow.app/*' => Http::response(['error' => 'invalid_phone'], 422)]);
        $company = $this->company();
        $company->shoow_api_key = 'sk_test_1234567890abc';
        $company->save();

        $this->post(route('table_reservation'), $this->form($company, ['locale' => 'fr']))
            ->assertSessionHas('table-reservation-failure', 'Vérifiez le téléphone : saisissez le numéro complet, par exemple +33 6 12 34 56 78.');

        Mail::assertNothingSent();
    }
}
