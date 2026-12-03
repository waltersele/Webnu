<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function testBasicTest(): void
    {
        $response = $this->withHeader('Accept-Language', 'es-ES')->get('/');

        $response->assertOk();
    }
}
