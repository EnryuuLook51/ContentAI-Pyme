<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_assets_use_https_behind_a_tls_terminating_proxy(): void
    {
        $response = $this->get('/login', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'contentai.example.com',
            'X-Forwarded-Port' => '443',
        ]);

        $response->assertOk();
        $response->assertSee('https://contentai.example.com/css/app.css', false);
        $response->assertDontSee('http://contentai.example.com/css/app.css', false);
    }
}
