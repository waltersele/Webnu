<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_and_terms_show_the_service_owner(): void
    {
        foreach (['/legal/privacidad', '/legal/terminos'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Walter Pérez González')
                ->assertSee('48564088W')
                ->assertSee('San Vicente del Raspeig');
        }
    }
}
