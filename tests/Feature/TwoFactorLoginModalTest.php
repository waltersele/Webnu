<?php

namespace Tests\Feature;

use App\User;
use Colorful\Saas\Modules\Admin\Support\TwoFactorAuthentication;
use Colorful\Saas\Modules\Admin\Support\TwoFactorSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Login de Webnu con el 2FA del núcleo: la contraseña sola no inicia sesión; un modal pide el código.
 */
class TwoFactorLoginModalTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = '';

    /** @var list<string> */
    private array $recoveryCodes = [];

    private function user(string $email = 'dueno@webnu.test', bool $twoFactor = true): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'password' => Hash::make('Secreto-1234!'),
            'slug' => 'u-' . uniqid(),
            'email_verified_at' => now(),
            'onboarding_completed_at' => now(),
        ]);

        if ($twoFactor) {
            $service = app(TwoFactorAuthentication::class);
            $setup = $service->beginSetup($user);
            $this->secret = $setup['secret'];
            $result = $service->confirm($user, app(Google2FA::class)->getCurrentOtp($this->secret));
            $this->recoveryCodes = array_values(array_filter($result, 'is_string'));
            $user->refresh();
        }

        return $user;
    }

    private function code(): string
    {
        return app(Google2FA::class)->getCurrentOtp($this->secret);
    }

    public function test_password_alone_does_not_log_in_and_the_login_shows_the_code_modal(): void
    {
        $this->user();

        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/login')
            ->assertOk()
            ->assertSee('Verificación en dos pasos')
            ->assertSee(url('two-factor/login'), false);
    }

    public function test_wrong_code_keeps_the_user_out(): void
    {
        $this->user();
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        $this->post('/two-factor/login', ['code' => '000000'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('two_factor_code');

        $this->assertGuest();
        $this->get('/login')->assertSee('El código no es válido.');
    }

    public function test_right_code_logs_in_and_marks_the_session_as_verified(): void
    {
        $user = $this->user();
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        $this->post('/two-factor/login', ['code' => $this->code()])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertSame((string) $user->id, session(TwoFactorSession::SESSION_KEY));
        $this->get('/login')->assertRedirect();
    }

    public function test_a_recovery_code_also_works(): void
    {
        $user = $this->user();
        $this->assertNotEmpty($this->recoveryCodes);
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        $this->post('/two-factor/login', ['code' => $this->recoveryCodes[0]])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_superadmin_who_gave_the_code_at_login_is_not_asked_again(): void
    {
        config(['platform.super_admin_emails' => ['root@webnu.test']]);
        $this->user('root@webnu.test');
        $this->post('/login', ['email' => 'root@webnu.test', 'password' => 'Secreto-1234!']);
        $this->post('/two-factor/login', ['code' => $this->code()]);

        $this->get('/admin/settings')->assertOk();
    }

    public function test_users_without_two_factor_log_in_as_before(): void
    {
        $user = $this->user(twoFactor: false);

        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->get('/login')->assertRedirect();
    }

    public function test_too_many_wrong_codes_are_blocked_with_a_message_not_an_error_page(): void
    {
        $this->user();
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor/login', ['code' => '000000'])->assertRedirect(route('login'));
        }

        $this->post('/two-factor/login', ['code' => $this->code()])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('two_factor_code');
        $this->assertGuest();
        $this->get('/login')->assertSee('Demasiados intentos');
    }

    public function test_the_pending_login_expires_and_can_be_cancelled(): void
    {
        $this->user();
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        $this->post('/two-factor/login/cancel')->assertRedirect(route('login'));
        $this->get('/login')->assertDontSee('Verificación en dos pasos');

        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);
        $this->travel(6)->minutes();

        $this->post('/two-factor/login', ['code' => $this->code()])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_code_step_selects_the_active_company(): void
    {
        $user = $this->user();
        $company = \App\Company::create([
            'name' => 'Bar 2FA',
            'slug' => '2fa-' . uniqid(),
            'template' => 'pasion',
            'menu_type' => 1,
            'enabled' => true,
            'user_id' => $user->id,
            'default_locale' => 'es',
        ]);
        $this->post('/login', ['email' => 'dueno@webnu.test', 'password' => 'Secreto-1234!']);

        $this->post('/two-factor/login', ['code' => $this->code()])
            ->assertCookie('selected_company', (string) $company->id);
    }
}
