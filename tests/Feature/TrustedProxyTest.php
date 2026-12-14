<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_application_resolves_the_client_from_a_configured_proxy(): void
    {
        config(['proxy.trusted_ips' => ['192.0.2.0/24']]);
        Route::get('/test/client-ip', fn (Request $request) => ['ip' => $request->ip()]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->getJson('/test/client-ip', ['X-Forwarded-For' => '198.51.100.20'])
            ->assertExactJson(['ip' => '198.51.100.20']);
    }

    public function test_application_uses_peer_ip_when_no_proxy_is_configured(): void
    {
        config(['proxy.trusted_ips' => []]);
        Route::get('/test/client-ip', fn (Request $request) => ['ip' => $request->ip()]);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->getJson('/test/client-ip', ['X-Forwarded-For' => '198.51.100.20'])
            ->assertExactJson(['ip' => '192.0.2.10']);
    }
}
