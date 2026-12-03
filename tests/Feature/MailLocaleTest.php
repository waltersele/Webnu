<?php

namespace Tests\Feature;

use App\Mail\Lifecycle\TrialEndingSoonMail;
use App\Mail\Lifecycle\WelcomeMail as LifecycleWelcomeMail;
use App\Mail\Subscription\TrialEndingMail;
use App\Mail\WelcomeMail;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Traits\Localizable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Los emails a clientes salen en el idioma guardado del usuario (users.locale).
 */
class MailLocaleTest extends TestCase
{
    use Localizable;
    use RefreshDatabase;

    private const LOCALES = ['es', 'en', 'fr', 'de', 'it', 'ca'];

    /** Texto esperado por idioma: [WelcomeMail cuerpo, Lifecycle welcome cuerpo, TrialEndingMail cuerpo, CTA lifecycle]. */
    private const EXPECTED = [
        'es' => ['bienvenido a Webnu', 'Tu cuenta en Webnu ya está lista', 'tu prueba gratis termina pronto', 'Completar mi carta'],
        'en' => ['welcome to Webnu', 'Your Webnu account is ready', 'your free trial ends soon', 'Complete my menu'],
        'fr' => ['bienvenue sur Webnu', 'Votre compte Webnu est prêt', 'votre essai gratuit se termine bientôt', 'Compléter ma carte'],
        'de' => ['willkommen bei Webnu', 'Dein Webnu-Konto ist startklar', 'deine kostenlose Testphase endet bald', 'Meine Speisekarte fertigstellen'],
        'it' => ['benvenuto su Webnu', 'Il tuo account Webnu è pronto', 'la tua prova gratuita termina presto', 'Completa il mio menu'],
        'ca' => ['benvingut a Webnu', 'El teu compte a Webnu ja està a punt', 'la teva prova gratuïta acaba aviat', 'Completar la meva carta'],
    ];

    public static function locales(): array
    {
        return array_combine(self::LOCALES, array_map(fn ($l) => [$l], self::LOCALES));
    }

    #[DataProvider('locales')]
    public function test_los_emails_salen_en_el_idioma_del_cliente(string $locale): void
    {
        [$welcomeText, $lifecycleText, $trialText, $ctaText] = self::EXPECTED[$locale];

        $user = User::factory()->create([
            'name' => 'Ana',
            'locale' => $locale,
            'trial_ends_at' => now()->addDays(3)->setTime(12, 0),
        ]);

        // Como en producción: el cron corre en español, el email debe salir en el idioma del cliente.
        app()->setLocale('es');

        $welcome = new WelcomeMail($user);
        $this->assertSame($locale, $welcome->locale);
        $html = $welcome->render();
        $this->assertStringContainsString(e($welcomeText), $html);
        $this->assertStringContainsString('lang="'.$locale.'"', $html);
        $welcome->assertHasSubject(trans('mail.subjects.welcome', ['days' => (int) config('plans.trial_days', 30)], $locale));

        $lifecycle = new LifecycleWelcomeMail($user, [
            'cta_url' => url('/admin/onboarding'),
            'cta_label_key' => 'mail.cta.complete_menu',
        ]);
        $this->assertSame($locale, $lifecycle->locale);
        $html = $lifecycle->render();
        $this->assertStringContainsString(e($lifecycleText), $html);
        $this->assertStringContainsString(e($ctaText), $html);
        $lifecycle->assertHasSubject(trans('mail.subjects.lifecycle_welcome', [], $locale));

        $trialSoon = new TrialEndingSoonMail($user, ['days_left' => 7, 'cta_label_key' => 'mail.cta.activate_pro']);
        $trialSoon->assertHasSubject(trans('mail.subjects.trial_ending_days', ['days' => 7], $locale));
        $this->assertStringContainsString(e(trans('mail.cta.activate_pro', [], $locale)), $trialSoon->render());

        $trial = new TrialEndingMail($user);
        $this->assertSame($locale, $trial->locale);
        $this->assertStringContainsString(e($trialText), $trial->render());
        $trial->assertHasSubject(trans('mail.subjects.trial_ending', [], $locale));

        // El idioma de la petición/cron no cambia.
        $this->assertSame('es', app()->getLocale());
    }

    #[DataProvider('locales')]
    public function test_todos_los_emails_se_renderizan_sin_claves_sin_traducir(string $locale): void
    {
        $user = User::factory()->create([
            'name' => 'Ana <b>',
            'locale' => $locale,
            'trial_ends_at' => now()->addDays(5),
            'manual_plan_until' => now()->addDays(1)->addHour(),
        ]);
        $company = new \App\Company(['name' => 'Casa <Pepe>', 'slug' => 'casa-pepe']);
        app()->setLocale('es');

        $lifecycle = [
            \App\Mail\Lifecycle\CartaInactiveMail::class => [],
            \App\Mail\Lifecycle\CartaPublishedMail::class => ['company_name' => 'Casa <Pepe>'],
            \App\Mail\Lifecycle\FeatureNudgeMail::class => ['subject_key' => 'mail.nudges.ia.subject', 'body_key' => 'mail.nudges.ia.body', 'cta_label_key' => 'mail.cta.import_ai'],
            \App\Mail\Lifecycle\OnboardingReminderMail::class => ['step' => 2],
            \App\Mail\Lifecycle\QrOnTableMail::class => [],
            \App\Mail\Lifecycle\SubscriptionStartedMail::class => ['plan' => 'Pro'],
            TrialEndingSoonMail::class => ['days_left' => 1],
            \App\Mail\Lifecycle\TrialExpiredMail::class => [],
            LifecycleWelcomeMail::class => [],
            \App\Mail\Lifecycle\WinBackMail::class => [],
        ];
        $subscription = [
            \App\Mail\Subscription\ManualPlanExpiringMail::class => [],
            \App\Mail\Subscription\PaymentFailedMail::class => ['amount_formatted' => '19,00 €', 'invoice_url' => 'https://example.test/i'],
            \App\Mail\Subscription\PaymentSucceededMail::class => ['amount_formatted' => '19,00 €', 'period_label' => '2026'],
            \App\Mail\Subscription\SubscriptionCanceledMail::class => ['ends_at' => now()->addMonth()->toIso8601String()],
            TrialEndingMail::class => [],
            WelcomeMail::class => [],
        ];

        $mails = [];
        foreach ($lifecycle + $subscription as $class => $context) {
            $mails[] = new $class($user, $context);
        }
        $mails[] = new \App\Mail\QrCodeMail($company, '%PDF', 'qr.pdf', 4);

        foreach ($mails as $mail) {
            if (! $mail instanceof \App\Mail\QrCodeMail) {
                $this->assertSame($locale, $mail->locale, $mail::class);
            }
            $html = $this->withLocale($locale, fn () => $mail->render());
            $this->assertDoesNotMatchRegularExpression('/mail\.[a-z_]+\./', $html, $mail::class);
            $this->assertStringNotContainsString('<Pepe>', $html, $mail::class);
            $this->assertStringNotContainsString('Ana <b>', $html, $mail::class);
        }

        $reservation = $this->withLocale($locale, fn () => view('emails.table-reservation-message', [
            'date' => '2026-12-24', 'hour' => '21:00', 'name' => 'Luis', 'phone' => '600', 'email' => 'l@example.test',
            'party_size' => 4, 'notes' => 'Terraza',
        ])->render());
        $this->assertStringContainsString(trans('mail.reservation.heading', [], $locale), $reservation);

        // Las notificaciones se construyen y renderizan dentro del locale del usuario (NotificationSender).
        $resetHtml = $this->withLocale($user->preferredLocale(), fn () => (string) (new \App\Notifications\CustomResetPasswordNotification('tok'))->toMail($user)->render());
        $this->assertStringContainsString(e(trans('mail.reset.action', [], $locale)), $resetHtml);
        $this->assertDoesNotMatchRegularExpression('/mail\.[a-z_]+\./', $resetHtml);
    }

    public function test_la_reserva_de_mesa_llega_al_restaurante_en_el_idioma_del_dueno(): void
    {
        $owner = User::factory()->create(['locale' => 'de']);
        $company = \App\Company::create([
            'name' => 'La Brasa',
            'slug' => 'la-brasa-'.$owner->id,
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'reservation' => true,
            'email' => 'reservas@labrasa.test',
            'user_id' => $owner->id,
        ]);

        // El comensal reserva en inglés; el aviso al restaurante va en alemán.
        $this->post(route('table_reservation'), [
            'company_id' => $company->id,
            'name' => 'Pedro Sanz',
            'phone' => '612345678',
            'email' => 'pedro@example.com',
            'date' => now()->addDays(2)->toDateString(),
            'hour' => '21:00',
            'party_size' => 4,
            'locale' => 'en',
        ])->assertSessionHas('table-reservation-ok');

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('Webnu - Tischreservierung', $email->getSubject());
        $this->assertStringContainsString('Tischreservierung über webnu.es erhalten', $email->getHtmlBody());
        $this->assertStringContainsString('Personen', $email->getHtmlBody());
    }

    public function test_sin_idioma_guardado_sale_en_espanol(): void
    {
        $user = User::factory()->create(['locale' => null, 'name' => 'Ana']);
        app()->setLocale('es');

        $mail = new WelcomeMail($user);
        $this->assertStringContainsString('Hola Ana, bienvenido a Webnu', $mail->render());
        $mail->assertHasSubject('Bienvenido a Webnu — '.(int) config('plans.trial_days', 30).' días de Pro gratis');
    }

    public function test_cta_label_literal_sigue_funcionando(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $mail = new LifecycleWelcomeMail($user, ['cta_label' => 'Texto literal']);
        $this->assertStringContainsString('Texto literal', $mail->render());
    }

    public function test_todas_las_claves_de_es_existen_en_los_demas_idiomas(): void
    {
        $base = require lang_path('es/mail.php');
        $baseKeys = array_keys(Arr::dot($base));
        $this->assertNotEmpty($baseKeys);

        foreach (array_diff(self::LOCALES, ['es']) as $locale) {
            $path = lang_path($locale.'/mail.php');
            $this->assertFileExists($path);
            $keys = array_keys(Arr::dot(require $path));

            $this->assertSame([], array_values(array_diff($baseKeys, $keys)), "Faltan claves en {$locale}/mail.php");
            $this->assertSame([], array_values(array_diff($keys, $baseKeys)), "Sobran claves en {$locale}/mail.php");

            // Los marcadores (:name, :days…) deben coincidir con los del español.
            foreach (Arr::dot($base) as $key => $text) {
                preg_match_all('/:([a-zA-Z]+)/', $text, $a);
                preg_match_all('/:([a-zA-Z]+)/', Arr::get(require $path, $key), $b);
                $expected = array_unique($a[1]);
                $actual = array_unique($b[1]);
                sort($expected);
                sort($actual);
                $this->assertSame($expected, $actual, "Marcadores distintos en {$locale}: mail.{$key}");
            }
        }
    }

    public function test_portugues_cae_a_ingles(): void
    {
        $this->assertSame('en', config('app.fallback_locale'));
        $this->assertSame(trans('mail.subjects.trial_ending', [], 'en'), trans('mail.subjects.trial_ending', [], 'pt'));
    }
}
