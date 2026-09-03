<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the full chain of rows PartnerHashService::addEmailByHash needs to reach
 * PinSubscribeService::addNumber for POST /api/partner/confirm-email-generation:
 * partners (api-key) -> partner_hashes (hash) -> companies, and the services
 * lookup chain (registration_links, service_setup_data, service_codes,
 * business_numbers, keywords, service_messages) that
 * ServiceRepository::getServiceDataByNameLP joins on.
 *
 * Matches this exact request payload:
 * api-key: oJnUn3izs40qSKIP
 * hash:    kYfKdyVKaxnFekXcVxosnonz
 */
class PartnerConfirmEmailGenerationSeeder extends Seeder
{
    public function run(): void
    {
        $lpName = 'lumora';

        $companyId = $this->firstOrCreateId('companies', ['name' => 'Lumora']);

        $partnerId = $this->firstOrCreateId('partners', ['api_key' => 'oJnUn3izs40qSKIP'], [
            'partner_id' => '1',
            'pub_id' => 0,
            'is_active' => true,
        ]);

        $registrationLinkId = $this->firstOrCreateId('registration_links', ['name' => 'https://lumora.com']);
        $serviceSetupDataId = $this->firstOrCreateId('service_setup_data', ['username' => 'lumora'], ['password' => 'lumora']);
        $serviceCodeId = $this->firstOrCreateId('service_codes', ['name' => 'LUMORA']);
        $businessNumberId = $this->firstOrCreateId('business_numbers', ['number' => '00000000']);
        $keywordId = $this->firstOrCreateId('keywords', ['name' => 'LUMORA'], ['stop_name' => 'STOP']);

        $serviceId = $this->firstOrCreateId('services', ['lp_name' => $lpName], [
            'name' => 'Lumora',
            'id_registration_link' => $registrationLinkId,
            'id_service_setup_data' => $serviceSetupDataId,
            'id_service_code' => $serviceCodeId,
            'id_business_number' => $businessNumberId,
            'id_keyword' => $keywordId,
        ]);

        DB::table('service_messages')->updateOrInsert(
            ['id_service' => $serviceId, 'id_message_type' => 1],
            ['service_message' => 'Welcome to Lumora', 'day_access' => 30]
        );

        DB::table('partner_hashes')->updateOrInsert(
            ['hash' => 'kYfKdyVKaxnFekXcVxosnonz'],
            [
                'id_partner' => $partnerId,
                'company_id' => $companyId,
                'service' => $lpName,
                'is_active' => true,
            ]
        );
    }

    private function firstOrCreateId(string $table, array $match, array $values = []): int
    {
        DB::table($table)->updateOrInsert($match, $values);

        return DB::table($table)->where($match)->value('id');
    }
}
