<?php

namespace Tests\Feature;

use App\User;
use Colorful\Saas\Modules\Admin\Support\TwoFactorSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * El área /admin (y /comercial) también exige el código 2FA a un superadmin: antes solo
 * lo exigía /panel, y con la contraseña se podían usar las acciones de /admin/platform.
 */
class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function superAdminWithTwoFactor(): User
    {
        config(['platform.super_admin_emails' => ['root@webnu.test']]);
        $user = User::factory()->create(['email' => 'root@webnu.test', 'slug' => 'root-' . uniqid(), 'email_verified_at' => now()]);
        $user->forceFill([
            'two_factor_secret' => (new Google2FA)->generateSecretKey(),
            'two_factor_recovery_codes' => ['AAAA-BBBB'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }

    public function test_superadmin_without_code_cannot_use_admin_area(): void
    {
        $admin = $this->superAdminWithTwoFactor();

        // Con el núcleo 0.25 redirige directo a /panel/two-factor/challenge; con 0.24.x pasa por
        // /admin/two-factor/challenge, que Webnu redirige a la página del panel.
        $challenge = fn ($response) => $this->assertContains(
            $response->headers->get('Location'),
            [url('/panel/two-factor/challenge'), url('/admin/two-factor/challenge')],
        );

        foreach (['/admin/settings', '/admin/companies', '/admin/platform/settings'] as $url) {
            $challenge($this->actingAs($admin)->get($url)->assertRedirect());
        }

        $challenge($this->actingAs($admin)->put('/admin/platform/settings', [])->assertRedirect());
        $challenge($this->actingAs($admin)->post('/admin/platform/users/' . $admin->id . '/grant-super-admin')->assertRedirect());

        $this->get('/admin/two-factor/challenge')->assertRedirect('/panel/two-factor/challenge');
    }

    public function test_superadmin_with_code_in_session_can_use_admin_area(): void
    {
        $admin = $this->superAdminWithTwoFactor();

        $this->actingAs($admin)
            ->withSession([TwoFactorSession::SESSION_KEY => (string) $admin->id])
            ->get('/admin/settings')
            ->assertOk();
    }

    public function test_regular_users_are_not_affected(): void
    {
        $user = User::factory()->create(['slug' => 'normal-' . uniqid(), 'email_verified_at' => now()]);

        $response = $this->actingAs($user)->get('/admin/settings');

        $this->assertNotEquals(url('/panel/two-factor/challenge'), $response->headers->get('Location'));
    }
}
