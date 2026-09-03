<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PartnerHashCreateApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedPartner(string $partnerId = '1', int $pubId = 0, string $apiKey = 'old-partner-key'): int
    {
        return DB::table('partners')->insertGetId([
            'partner_id' => $partnerId,
            'api_key' => $apiKey,
            'pub_id' => $pubId,
            'is_active' => true,
        ]);
    }

    public function test_rejects_request_without_partner_id(): void
    {
        $response = $this->postJson('/api/create_api', ['affiliate_id' => 123]);

        $response->assertStatus(401);
    }

    public function test_creates_new_partner_when_partner_id_unknown(): void
    {
        $response = $this->postJson('/api/create_api', [
            'partner_id' => '2',
            'affiliate_id' => 123,
            'service_short_name' => 'lumora',
        ]);

        $response->assertStatus(200);

        $apiKey = $response->json('api_key');
        $this->assertNotEmpty($apiKey);

        $partnerRow = DB::table('partners')->where('partner_id', '2')->where('pub_id', 123)->first();
        $this->assertNotNull($partnerRow);
        $this->assertSame($apiKey, $partnerRow->api_key);

        $hash = $response->json('hash');
        $hashRow = DB::table('partner_hashes')->where('hash', $hash)->first();
        $this->assertSame($partnerRow->id, $hashRow->id_partner);
    }

    public function test_creates_hash_and_issues_fresh_api_key_for_existing_partner_pub_id_pair(): void
    {
        $internalId = $this->seedPartner('1', 555, 'old-partner-key');

        $response = $this->postJson('/api/create_api', [
            'partner_id' => '1',
            'affiliate_id' => 555,
            'service_short_name' => 'lumora',
            'lp_url' => '1',
        ]);

        $response->assertStatus(200);

        $newApiKey = $response->json('api_key');
        $this->assertNotSame('old-partner-key', $newApiKey);
        $this->assertNotEmpty($newApiKey);

        $hash = $response->json('hash');
        $row = DB::table('partner_hashes')->where('hash', $hash)->first();

        $this->assertNotNull($row);
        $this->assertSame($internalId, $row->id_partner);

        $this->assertSame(1, DB::table('partners')->where('partner_id', '1')->count());
        $partnerRow = DB::table('partners')->where('id', $internalId)->first();
        $this->assertSame($newApiKey, $partnerRow->api_key);
    }

    public function test_new_api_key_overwrites_previous_one_for_same_pub_id(): void
    {
        $internalId = $this->seedPartner('1', 0, 'first-key');

        $first = $this->postJson('/api/create_api', [
            'partner_id' => '1',
            'affiliate_id' => 0,
            'service_short_name' => 'lumora',
        ]);
        $firstKey = $first->json('api_key');

        $second = $this->postJson('/api/create_api', [
            'partner_id' => '1',
            'affiliate_id' => 0,
            'service_short_name' => 'lumora',
        ]);
        $secondKey = $second->json('api_key');

        $this->assertNotSame($firstKey, $secondKey);

        $partnerRow = DB::table('partners')->where('id', $internalId)->first();
        $this->assertSame($secondKey, $partnerRow->api_key);
    }

    public function test_rotating_key_reactivates_a_previously_disabled_key(): void
    {
        $internalId = $this->seedPartner('1', 0, 'disabled-key');
        DB::table('partners')->where('id', $internalId)->update(['api_key_active' => false]);

        $response = $this->postJson('/api/create_api', [
            'partner_id' => '1',
            'affiliate_id' => 0,
            'service_short_name' => 'lumora',
        ]);

        $response->assertStatus(200);

        $partnerRow = DB::table('partners')->where('id', $internalId)->first();
        $this->assertEquals(1, $partnerRow->api_key_active);
    }

    public function test_different_pub_id_for_same_partner_id_creates_new_partner_row(): void
    {
        $existingId = $this->seedPartner('1', 111, 'existing-key');

        $response = $this->postJson('/api/create_api', [
            'partner_id' => '1',
            'affiliate_id' => 222,
            'service_short_name' => 'lumora',
        ]);

        $response->assertStatus(200);

        $this->assertSame(2, DB::table('partners')->where('partner_id', '1')->count());

        $newRow = DB::table('partners')->where('partner_id', '1')->where('pub_id', 222)->first();
        $this->assertNotNull($newRow);
        $this->assertNotSame($existingId, $newRow->id);
        $this->assertSame($response->json('api_key'), $newRow->api_key);

        $oldRow = DB::table('partners')->where('id', $existingId)->first();
        $this->assertSame('existing-key', $oldRow->api_key);
    }
}
