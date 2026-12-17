<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_web_page_includes_csp_header(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_404_response_includes_csp_header(): void
    {
        $response = $this->get('/halaman-yang-tidak-ada-404');

        $response->assertNotFound();
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_health_endpoint_includes_csp_header(): void
    {
        $response = $this->get('/up');

        $response->assertOk();
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_api_endpoint_includes_csp_header(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertUnauthorized();
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('X-Frame-Options', 'DENY');
    }
}
