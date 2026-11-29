<?php

namespace Tests\Feature;

use App\User;
use Colorful\Saas\Filament\Pages\TwoFactorSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TwoFactorQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_configuracion_de_2fa_muestra_un_qr(): void
    {
        config(['platform.super_admin_emails' => ['super@test.com']]);
        $admin = User::create(['name' => 'Super', 'email' => 'super@test.com', 'password' => Hash::make('password'), 'onboarding_completed_at' => now()]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('saas'));

        Livewire::test(TwoFactorSettings::class)
            ->call('startSetup')
            ->assertSeeHtml('data-testid="two-factor-qr"')
            ->assertSeeHtml('data:image/svg+xml;base64,')
            ->assertDontSee('otpauth://');
    }
}
