<?php

namespace Tests\Unit\Repositories;

use App\Repositories\LumoraApiKeyRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LumoraApiKeyRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_active_keys_excludes_inactive_and_other_partners(): void
    {
        DB::table('lumora_api_keys')->insert([
            ['partner' => 'affnet', 'api_key' => 'a1', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['partner' => 'affnet', 'api_key' => 'a2-revoked', 'is_active' => false, 'created_at' => now(), 'updated_at' => now()],
            ['partner' => 'lumora_app', 'api_key' => 'm1', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $repository = new LumoraApiKeyRepository;

        $this->assertSame(['a1'], $repository->getActiveKeys('affnet'));
    }

    public function test_get_active_keys_returns_multiple_rows_during_rotation_overlap(): void
    {
        DB::table('lumora_api_keys')->insert([
            ['partner' => 'affnet', 'api_key' => 'old', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['partner' => 'affnet', 'api_key' => 'new', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $repository = new LumoraApiKeyRepository;

        $this->assertEqualsCanonicalizing(['old', 'new'], $repository->getActiveKeys('affnet'));
    }

    public function test_get_active_keys_returns_empty_array_for_unknown_partner(): void
    {
        $repository = new LumoraApiKeyRepository;

        $this->assertSame([], $repository->getActiveKeys('nonexistent'));
    }

    public function test_touch_last_used_sets_timestamp_on_the_matching_row(): void
    {
        DB::table('lumora_api_keys')->insert([
            'partner' => 'affnet',
            'api_key' => 'a1',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $repository = new LumoraApiKeyRepository;
        $repository->touchLastUsed('affnet', 'a1');

        $row = DB::table('lumora_api_keys')->where('api_key', 'a1')->first();
        $this->assertNotNull($row->last_used_at);
    }

    public function test_touch_last_used_does_not_affect_other_partners_matching_key(): void
    {
        DB::table('lumora_api_keys')->insert([
            ['partner' => 'affnet', 'api_key' => 'shared-value', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $repository = new LumoraApiKeyRepository;
        $repository->touchLastUsed('lumora_app', 'shared-value');

        $row = DB::table('lumora_api_keys')->where('api_key', 'shared-value')->first();
        $this->assertNull($row->last_used_at);
    }
}
