<?php

namespace App\Repositories;

use App\Repositories\Interfaces\PartnerHashRepositoryInterface;
use Illuminate\Support\Facades\DB;

class PartnerHashRepository implements PartnerHashRepositoryInterface
{
    public function findActiveHash(string $hash): ?array
    {
        return DB::table('partner_hashes')
            ->join('companies', 'partner_hashes.company_id', '=', 'companies.id')
            ->where('partner_hashes.hash', '=', $hash)
            ->where('partner_hashes.is_active', '=', 1)
            ->select(
                'partner_hashes.id as id',
                'partner_hashes.id_partner as partnerId',
                'partner_hashes.pub_id as pubId',
                'partner_hashes.company_id as companyId',
                'partner_hashes.service as service',
                'partner_hashes.plan as plan',
                'partner_hashes.lp_url as lpUrl',
                'companies.name as companyName',
            )
            ->get()
            ->map(fn ($item) => json_decode(json_encode($item), true))
            ->first();
    }

    /**
     * click_ids_log/click_ids хранят в своём `partner_id` на самом деле id
     * строки partner_hashes (см. PinSubscribeService::registerClick,
     * которая кладёт туда $hashData['id']), а не partners.id — поэтому
     * лукап именно по этому id, а не по partner_id/company_id.
     */
    public function findById(int $id): ?array
    {
        return DB::table('partner_hashes')
            ->where('partner_hashes.id', '=', $id)
            ->select(
                'partner_hashes.id as id',
                'partner_hashes.id_partner as partnerId',
                'partner_hashes.pub_id as pubId',
                'partner_hashes.company_id as companyId',
                'partner_hashes.service as service',
                'partner_hashes.plan as plan',
                'partner_hashes.lp_url as lpUrl',
            )
            ->get()
            ->map(fn ($item) => json_decode(json_encode($item), true))
            ->first();
    }

    public function createHash(array $data): int
    {
        return DB::table('partner_hashes')->insertGetId([
            'hash' => $data['hash'],
            'id_partner' => $data['partner_id'],
            'pub_id' => $data['pub_id'],
            'company_id' => $data['company_id'],
            'service' => $data['service'] ?? null,
            'plan' => $data['plan'] ?? null,
            'lp_url' => $data['lp_url'] ?? true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function createCompany(string $name = ''): int
    {
        return DB::table('companies')->insertGetId([
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
