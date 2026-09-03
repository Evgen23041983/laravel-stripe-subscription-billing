<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CampaignRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CampaignRepository implements CampaignRepositoryInterface
{
    public function createCampaign(array $data): int
    {
        return DB::table('campaigns')->insertGetId([
            'hash' => $data['hash'],
            'api_key' => $data['api_key'],
            'partner_id' => $data['partner_id'],
            'service' => $data['service'] ?? null,
            'aggregator' => $data['aggregator'] ?? null,
            'geo' => $data['geo'] ?? null,
            'billing_model' => $data['billing_model'] ?? null,
            'affiliate_id' => $data['affiliate_id'] ?? null,
            'lp_url' => $data['lp_url'] ?? null,
            'status' => $data['status'] ?? true,
            'is_rotator' => $data['is_rotator'] ?? false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
