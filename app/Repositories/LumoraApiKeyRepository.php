<?php

namespace App\Repositories;

use App\Repositories\Interfaces\LumoraApiKeyRepositoryInterface;
use Illuminate\Support\Facades\DB;

class LumoraApiKeyRepository implements LumoraApiKeyRepositoryInterface
{
    public function getActiveKeys(string $partner): array
    {
        return DB::table('lumora_api_keys')
            ->where('partner', $partner)
            ->where('is_active', true)
            ->pluck('api_key')
            ->all();
    }

    public function touchLastUsed(string $partner, string $apiKey): void
    {
        DB::table('lumora_api_keys')
            ->where('partner', $partner)
            ->where('api_key', $apiKey)
            ->update(['last_used_at' => now()]);
    }
}
