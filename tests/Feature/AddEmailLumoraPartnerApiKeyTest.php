<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AddEmailLumoraPartnerApiKeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // The lead-recovery job talks to Stripe; keep it out of HTTP-level tests.
        Queue::fake();
    }

    private function seedPartner(string $partnerId, int $pubId, string $apiKey): int
    {
        return DB::table('partners')->insertGetId([
            'partner_id' => $partnerId,
            'api_key' => $apiKey,
            'pub_id' => $pubId,
            'is_active' => true,
        ]);
    }

    private function seedHashFor(int $internalPartnerId, string $hash, string $lpUrl = 'https://lumora.com'): void
    {
        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Test Company',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('partner_hashes')->insert([
            'hash' => $hash,
            'id_partner' => $internalPartnerId,
            'pub_id' => 0,
            'company_id' => $companyId,
            'service' => 'lumora',
            'plan' => 'trial',
            'lp_url' => $lpUrl,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_rejects_request_without_partner_api_key(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'real-key');
        $this->seedHashFor($partnerId, 'hash-no-key-test');

        $response = $this->postJson('/api/confirm-email-generation', [
            'hash' => 'hash-no-key-test',
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['code' => 401, 'error' => 'Unauthorized']);
    }

    public function test_rejects_request_with_another_partners_api_key(): void
    {
        $ownerPartnerId = $this->seedPartner('1', 0, 'owner-key');
        $otherPartnerId = $this->seedPartner('2', 0, 'other-key');
        $this->seedHashFor($ownerPartnerId, 'hash-mismatch-test');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-mismatch-test', 'email' => 'test@example.com'],
            ['X-Partner-Api-Key' => 'other-key']
        );

        $response->assertStatus(401);
        $response->assertJson(['code' => 401, 'error' => 'Unauthorized']);

        $this->assertNotEquals($ownerPartnerId, $otherPartnerId);
    }

    public function test_rejects_disabled_api_key(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'disabled-key');
        DB::table('partners')->where('id', $partnerId)->update(['api_key_active' => false]);
        $this->seedHashFor($partnerId, 'hash-disabled-key-test');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-disabled-key-test', 'email' => 'test@example.com'],
            ['X-Partner-Api-Key' => 'disabled-key']
        );

        $response->assertStatus(401);
        $response->assertJson(['code' => 401, 'error' => 'Unauthorized']);
    }

    public function test_global_toggle_off_lets_request_through_without_any_key(): void
    {
        config(['services.partner_api_key.enabled' => false]);

        $partnerId = $this->seedPartner('1', 0, 'irrelevant-key');
        $this->seedHashFor($partnerId, 'hash-toggle-off-test');

        $response = $this->postJson('/api/confirm-email-generation', [
            'hash' => 'hash-toggle-off-test',
            'email' => 'test@example.com',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('status', 200);
    }

    public function test_accepts_request_with_matching_partner_api_key(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'matching-key');
        $this->seedHashFor($partnerId, 'hash-match-test');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-match-test', 'email' => 'test@example.com'],
            ['X-Partner-Api-Key' => 'matching-key']
        );

        $response->assertStatus(200);
        $response->assertJsonPath('status', 200);

        $this->assertSame(
            1,
            DB::table('click_ids_log')->where('partner_id', function ($query) {
                $query->select('id')->from('partner_hashes')->where('hash', 'hash-match-test');
            })->count()
        );
    }

    public function test_redirect_url_extracts_theme_from_sub3_personal_light(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'theme-key');
        $this->seedHashFor($partnerId, 'hash-theme-test', 'https://lumora.example/payment-page/d1_nsyrkc/dark');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-theme-test', 'email' => 'theme-test@example.com', 'sub3' => 'personal_light'],
            ['X-Partner-Api-Key' => 'theme-key']
        );

        $response->assertStatus(200);
        $redirectUrl = $response->json('redirectUrl');
        $this->assertStringStartsWith('https://lumora.example/payment-page/d1_nsyrkc/light/?email=', $redirectUrl);
    }

    public function test_redirect_url_extracts_theme_from_sub3_compab_dark(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'compab-theme-key');
        $this->seedHashFor($partnerId, 'hash-compab-theme-test', 'https://lumora.example/payment-page/d1_nsyrkc/dark');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-compab-theme-test', 'email' => 'compab-theme-test@example.com', 'sub3' => 'compab_dark'],
            ['X-Partner-Api-Key' => 'compab-theme-key']
        );

        $response->assertStatus(200);
        $redirectUrl = $response->json('redirectUrl');
        $this->assertStringStartsWith('https://lumora.example/payment-page/d1_nsyrkc/dark/?email=', $redirectUrl);
    }

    public function test_redirect_url_defaults_to_dark_when_sub3_not_provided(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'no-theme-key');
        $this->seedHashFor($partnerId, 'hash-no-theme-test', 'https://lumora.example/payment-page/d1_nsyrkc/dark');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-no-theme-test', 'email' => 'no-theme-test@example.com'],
            ['X-Partner-Api-Key' => 'no-theme-key']
        );

        $response->assertStatus(200);
        $redirectUrl = $response->json('redirectUrl');
        $this->assertStringStartsWith('https://lumora.example/payment-page/d1_nsyrkc/dark/?email=', $redirectUrl);
    }

    public function test_redirect_url_falls_back_to_dark_for_unrecognized_sub3_format(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'unknown-theme-key');
        $this->seedHashFor($partnerId, 'hash-unknown-theme-test', 'https://lumora.example/payment-page/d1_nsyrkc/dark');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-unknown-theme-test', 'email' => 'unknown-theme-test@example.com', 'sub3' => 'personal_purple'],
            ['X-Partner-Api-Key' => 'unknown-theme-key']
        );

        $response->assertStatus(200);
        $redirectUrl = $response->json('redirectUrl');
        $this->assertStringStartsWith('https://lumora.example/payment-page/d1_nsyrkc/dark/?email=', $redirectUrl);
    }

    public function test_redirect_url_avoids_double_slash_when_lp_url_already_has_trailing_slash(): void
    {
        $partnerId = $this->seedPartner('1', 0, 'trailing-slash-key');
        $this->seedHashFor($partnerId, 'hash-trailing-slash-test', 'https://lumora.example/payment-page/d1_nsyrkc/dark/');

        $response = $this->postJson(
            '/api/confirm-email-generation',
            ['hash' => 'hash-trailing-slash-test', 'email' => 'trailing-slash-test@example.com', 'sub3' => 'personal_light'],
            ['X-Partner-Api-Key' => 'trailing-slash-key']
        );

        $response->assertStatus(200);
        $redirectUrl = $response->json('redirectUrl');
        $this->assertStringStartsWith('https://lumora.example/payment-page/d1_nsyrkc/light/?email=', $redirectUrl);
    }
}
