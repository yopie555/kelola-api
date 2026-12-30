<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_renders_public_api_landing_page(): void
    {
        $response = $this->withoutVite()->get('/');

        $response->assertOk()->assertSee('Backend REST API Kelola');
    }
}
