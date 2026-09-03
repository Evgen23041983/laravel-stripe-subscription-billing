<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LumoraApiKeyMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_lumora_routes_reject_requests_without_api_key(): void
    {
        // confirm-email-generation / its alias are NOT in this list: they
        // switched (2026-08-12) from this shared X-Lumora-Api-Key
        // middleware to a per-partner check (partners.api_key via
        // X-Partner-Api-Key) done inside PinSubscribeService::addEmailLumora
        // itself — see AddEmailLumoraPartnerApiKeyTest.
        $routes = [
            '/api/get-lumora-email',
            '/api/checkEmail',
            '/api/close-subscription',
        ];

        foreach ($routes as $route) {
            $response = $this->postJson($route, ['email' => 'test@example.com']);
            $response->assertStatus(401);
        }
    }

    public function test_lumora_routes_reject_requests_with_wrong_api_key(): void
    {
        DB::table('lumora_api_keys')->insert([
            'partner' => 'lumora_app',
            'api_key' => 'the-real-key',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson(
            '/api/checkEmail',
            ['email' => 'test@example.com'],
            ['X-Lumora-Api-Key' => 'wrong-key']
        );

        $response->assertStatus(401);
    }

    public function test_revoked_key_is_rejected(): void
    {
        DB::table('lumora_api_keys')->insert([
            'partner' => 'lumora_app',
            'api_key' => 'revoked-key',
            'is_active' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson(
            '/api/checkEmail',
            ['email' => 'test@example.com'],
            ['X-Lumora-Api-Key' => 'revoked-key']
        );

        $response->assertStatus(401);
    }
}
