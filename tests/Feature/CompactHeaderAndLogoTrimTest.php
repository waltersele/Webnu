<?php

namespace Tests\Feature;

use App\Company;
use App\Services\LogoTrimmer;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompactHeaderAndLogoTrimTest extends TestCase
{
    use RefreshDatabase;

    private function company(array $extra = []): Company
    {
        $user = User::create(['name' => 'Dueño', 'email' => 'dueno'.uniqid().'@test.com', 'password' => Hash::make('password')]);

        return Company::create([
            'name' => 'Go Test',
            'slug' => 'go-test-'.$user->id,
            'template' => 'catalogo',
            'menu_type' => 1,
            'enabled' => true,
            'user_id' => $user->id,
            ...$extra,
        ]);
    }

    public function test_compact_template_shows_background_banner_with_big_logo(): void
    {
        $company = $this->company(['logo' => 'negocios/logo.png', 'background_header' => 'negocios/fondo.jpg']);

        $html = $this->get('/'.$company->slug)->assertOk()->getContent();

        $this->assertStringContainsString('wn-compact-banner', $html);
        $this->assertStringContainsString('img/negocios/fondo.jpg', $html);
        $this->assertStringContainsString('wn-compact-banner__logo', $html);
        // El logo ya no va metido en el chip cuadrado de 44 px.
        $this->assertStringNotContainsString('wn-menu-hero__logo-chip--sm', $html);
    }

    public function test_compact_template_without_background_shows_logo_in_its_proportion(): void
    {
        $company = $this->company(['logo' => 'negocios/logo.png']);

        $html = $this->get('/'.$company->slug)->assertOk()->getContent();

        $this->assertStringNotContainsString('wn-compact-banner', $html);
        $this->assertStringContainsString('wn-modern-header__logo--fit', $html);
    }

    public function test_catalogo_shows_the_name_only_once(): void
    {
        foreach ([['logo' => 'negocios/logo.png', 'background_header' => 'negocios/fondo.jpg'], []] as $extra) {
            $company = $this->company(['name' => 'Go Kalean Unico', ...$extra]);
            $html = $this->get('/'.$company->slug)->assertOk()->getContent();

            $this->assertStringNotContainsString('wn-modern-header__name', $html);
            $this->assertMatchesRegularExpression('/wn-hero-catalogo__title">Go Kalean Unico</', $html);
        }
    }

    public function test_catalogo_with_chef_name_keeps_the_name_in_the_bar(): void
    {
        $company = $this->company(['name' => 'Go Kalean Unico', 'chef_name' => 'Arepas fusión', 'background_header' => 'negocios/fondo.jpg']);
        $html = $this->get('/'.$company->slug)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/wn-modern-header__name">Go Kalean Unico</', $html);
        $this->assertMatchesRegularExpression('/wn-hero-catalogo__title">Arepas fusión</', $html);
    }

    public function test_trimmer_removes_a_solid_border_and_keeps_air(): void
    {
        $path = $this->png(600, 400, function ($im) {
            imagefilledrectangle($im, 0, 0, 599, 399, imagecolorallocate($im, 10, 8, 12));
            imagefilledrectangle($im, 250, 170, 349, 229, imagecolorallocate($im, 230, 30, 30));
        });

        $this->assertTrue((new LogoTrimmer)->trim($path));
        [$w, $h] = getimagesize($path);
        $this->assertLessThan(200, $w);
        $this->assertGreaterThan(100, $w); // deja aire alrededor del dibujo
        $this->assertLessThan(120, $h);
        @unlink($path);
    }

    public function test_trimmer_leaves_a_logo_without_border_untouched(): void
    {
        $path = $this->png(300, 200, function ($im) {
            imagefilledrectangle($im, 0, 0, 299, 199, imagecolorallocate($im, 255, 255, 255));
            imagefilledrectangle($im, 0, 0, 10, 10, imagecolorallocate($im, 0, 0, 0));
        });
        $before = md5_file($path);

        $this->assertFalse((new LogoTrimmer)->trim($path));
        $this->assertSame($before, md5_file($path));
        @unlink($path);
    }

    private function png(int $w, int $h, callable $draw): string
    {
        $im = imagecreatetruecolor($w, $h);
        $draw($im);
        $path = tempnam(sys_get_temp_dir(), 'logo').'.png';
        imagepng($im, $path);
        imagedestroy($im);

        return $path;
    }
}
