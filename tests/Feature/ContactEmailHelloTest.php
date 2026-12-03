<?php

namespace Tests\Feature;

use App\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El email de contacto es hello@webnu.es; hola@webnu.es no existe. */
class ContactEmailHelloTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_landing_no_muestra_hola_y_franquicias_usa_el_email_del_panel(): void
    {
        $html = $this->withHeader('Accept-Language', 'es-ES')->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('hola@webnu.es', $html);

        PlatformSetting::setValue('contact_public_email', 'franquicias@webnu.es');
        $this->assertStringContainsString('franquicias@webnu.es', $this->withHeader('Accept-Language', 'es-ES')->get('/')->getContent());
    }
}
