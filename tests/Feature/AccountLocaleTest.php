<?php

namespace Tests\Feature;

use App\Support\LandingLocale;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pantallas de acceso en el idioma del visitante. */
class AccountLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_idioma_el_acceso_es_en_espanol(): void
    {
        $this->withHeaders(['Accept-Language' => ''])->get('/login')->assertOk()
            ->assertSee('<html lang="es"', false)
            ->assertSee('Iniciar sesión');
    }

    public function test_el_login_sigue_el_idioma_del_navegador(): void
    {
        $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')->get('/login')->assertOk()
            ->assertSee('<html lang="de"', false)
            ->assertSee('Passwort vergessen?')
            ->assertDontSee('Iniciar sesión');
    }

    public function test_el_registro_respeta_lang_y_la_eleccion_de_la_web(): void
    {
        $this->withHeader('Accept-Language', 'ca')->get('/password/request')->assertOk()
            ->assertSee('Recupera la contrasenya');

        $this->withHeader('Accept-Language', 'es-ES')->get('/register?lang=fr')->assertOk()
            ->assertSee('Complétez votre compte')
            ->assertSee('data-url-placeholder="votre-carte"', false);

        $this->withHeader('Accept-Language', 'es-ES')->withCookie(LandingLocale::cookieName(), 'it')
            ->get('/register')->assertOk()->assertSee('Completa il tuo account');
    }

    public function test_el_registro_guarda_el_idioma_del_cliente(): void
    {
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')->post('/register', [
            'name' => 'Marie',
            'email' => 'marie@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'business_name' => 'Bistrot Test',
        ])->assertRedirect(route('admin.onboarding'));

        $user = User::where('email', 'marie@example.com')->firstOrFail();
        $this->assertSame('fr', $user->locale);
        $this->assertSame('fr', $user->preferredLocale());
    }

    public function test_los_errores_del_formulario_salen_en_su_idioma(): void
    {
        $this->withHeader('Accept-Language', 'de-DE')->from('/register')->post('/register', [
            'email' => 'no-es-email',
        ])->assertSessionHasErrors(['email' => 'E-Mail muss eine gültige E-Mail-Adresse sein.']);
    }

    public function test_un_usuario_antiguo_sin_idioma_no_fuerza_ninguno(): void
    {
        $user = User::factory()->create(['locale' => null]);
        $this->assertNull($user->preferredLocale());
    }

    public function test_los_textos_de_acceso_existen_en_todos_los_idiomas(): void
    {
        foreach (['account', 'auth', 'passwords'] as $file) {
            $base = $this->flatten(require lang_path("es/{$file}.php"));
            foreach (['en', 'fr', 'de', 'it', 'ca'] as $locale) {
                $other = $this->flatten(require lang_path("{$locale}/{$file}.php"));
                $missing = array_diff(array_keys($base), array_keys($other));
                $this->assertSame([], array_values($missing), "{$locale}/{$file}.php sin: " . implode(', ', $missing));
            }
        }
    }

    /** @return array<string, mixed> */
    private function flatten(array $items, string $prefix = ''): array
    {
        $out = [];
        foreach ($items as $key => $value) {
            if (is_array($value) && ! array_is_list($value)) {
                $out += $this->flatten($value, $prefix . $key . '.');
            } else {
                $out[$prefix . $key] = $value;
            }
        }

        return $out;
    }
}
