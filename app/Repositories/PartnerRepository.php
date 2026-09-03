<?php

namespace App\Repositories;

use App\Repositories\Interfaces\PartnerRepositoryInterface;
use Illuminate\Support\Facades\DB;

class PartnerRepository implements PartnerRepositoryInterface
{
    public function findByApiKey(string $apiKey): ?array
    {
        return DB::table('partners')
            ->where('api_key', '=', $apiKey)
            ->where('is_active', '=', 1)
            ->where('api_key_active', '=', 1)
            ->select('id', 'partner_id', 'api_key', 'pub_id as pubId')
            ->get()
            ->map(fn ($item) => json_decode(json_encode($item), true))
            ->first();
    }

    public function findById(int $id): ?array
    {
        return DB::table('partners')
            ->where('id', '=', $id)
            ->where('is_active', '=', 1)
            ->select('id', 'partner_id', 'api_key', 'pub_id as pubId')
            ->get()
            ->map(fn ($item) => json_decode(json_encode($item), true))
            ->first();
    }

    public function findByPartnerId(string $partnerId, int $pubId): ?array
    {
        return DB::table('partners')
            ->where('partner_id', '=', $partnerId)
            ->where('pub_id', '=', $pubId)
            ->select('id', 'partner_id', 'api_key', 'pub_id as pubId', 'is_active')
            ->get()
            ->map(fn ($item) => json_decode(json_encode($item), true))
            ->first();
    }

    public function create(array $data): int
    {
        return DB::table('partners')->insertGetId($data);
    }

    public function updateApiKey(int $id, string $apiKey): void
    {
        DB::table('partners')
            ->where('id', '=', $id)
            ->update(['api_key' => $apiKey, 'api_key_active' => true]);
    }
}
