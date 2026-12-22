<?php

namespace Tests\Feature;

use Tests\TestCase;

class TunnelHttpsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Force request-based URL generation, independently of the trial .env.
        config(['app.url' => 'http://localhost:8000', 'app.asset_url' => null]);
    }

    public function test_loopback_tunnel_renders_https_assets_and_ignores_forwarded_host(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'untrusted.example.test',
        ])->get('http://project.engiboard.web.id/login');

        $response->assertOk();
        $response->assertSee('https://project.engiboard.web.id/build/', false);
        $response->assertDontSee('http://project.engiboard.web.id/', false);
        $response->assertDontSee('untrusted.example.test', false);
    }

    public function test_loopback_tunnel_redirects_guests_to_https_login(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '::1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('http://project.engiboard.web.id/dashboard')
            ->assertRedirect('https://project.engiboard.web.id/login');
    }

    public function test_untrusted_remote_cannot_spoof_https(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('http://project.engiboard.web.id/dashboard')
            ->assertRedirect('http://project.engiboard.web.id/login');
    }

    public function test_local_http_without_proxy_stays_available(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('http://localhost:8000/dashboard')
            ->assertRedirect('http://localhost:8000/login');
    }
}
