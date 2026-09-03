<?php

namespace App\Repositories;

use App\Repositories\Interfaces\ServiceRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ServiceRepository implements ServiceRepositoryInterface
{
    /**
     * @param $name
     * @return mixed
     */
    public function  getServiceDataByNameLP($name): mixed
    {
        return DB::table('services')
            ->select(DB::raw(
                'registration_links.name as serviceLink,
                 services.name as serviceName,
                 services.id as serviceId,
                 service_codes.name as channel_id,
                 business_numbers.number as businessNumber,
                 keywords.name as keywordName,
                 keywords.stop_name as stopName,
                 service_messages.service_message as message,
                 service_setup_data.username as username,
                 service_setup_data.password as password'))
            ->join('registration_links', 'services.id_registration_link', '=', 'registration_links.id')
            ->join('service_setup_data', 'services.id_service_setup_data', '=', 'service_setup_data.id')
            ->join('service_codes', 'services.id_service_code', '=', 'service_codes.id')
            ->join('business_numbers', 'services.id_business_number', '=', 'business_numbers.id')
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->join('service_messages', 'services.id', '=', 'service_messages.id')
            ->where('services.lp_name', '=', $name)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    public function  getKeywordServiceName($name): mixed
    {
        return DB::table('services')
            ->select(DB::raw(
                '
                    f.name as keyword,
                    services.id as serviceId'))
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->where('services.lp_name', '=', $name)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    /**
     * @param $serviceCode
     * @return mixed
     */
    public function  getServiceDataByServiceCode($serviceCode): mixed
    {
        return DB::table('services')
            ->select(DB::raw(
                'registration_links.name as serviceLink,
                 services.name as serviceName,
                 services.id as serviceId,
                 keywords.name as keyword,
                 business_numbers.number as businessNumber,
                 registration_links.name as url,
                 service_setup_data.username as username,
                 service_setup_data.password as password,
                 service_codes.name as serviceCode,
                 keywords.stop_name as stopName
                 '))
            ->join('service_setup_data', 'services.id', '=', 'service_setup_data.id')
            ->join('service_codes', 'services.id', '=', 'service_codes.id')
            ->join('keywords', 'services.id', '=', 'keywords.id')
            ->join('registration_links', 'services.id', '=', 'registration_links.id')
            ->join('business_numbers', 'services.id', '=', 'business_numbers.id')
            ->where('service_codes.name', '=', $serviceCode)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    /**
     * @return array
     */
    public function  selectServicesData(): array
    {
        return DB::table('services')
            ->select(DB::raw('
            services.name as serviceName,
            business_numbers.number as businessNumber,
            keywords.name as keyword,
            registration_links.name as registrationLink,
            "nth" as aggregator,
            "PSMS" as flowType,
            "ONE TIME" as subscriptionType'))
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->join('business_numbers', 'services.id_business_number', '=', 'business_numbers.id')
            ->join('registration_links', 'services.id_registration_link', '=', 'registration_links.id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->toArray();
    }

    /**
     * @param $keyword
     * @param $businessNumber
     * @return mixed
     */
    public function selectServiceData($keyword, $businessNumber, $type): mixed
    {
        return DB::table('services')
            ->select(DB::raw('
                        services.name as serviceName,
                        services.id as serviceId,
                        business_numbers.number as businessNumber,
                        keywords.name as keyword,
                        keywords.stop_name as contentStop,
                        registration_links.name as registrationLink,
                        service_setup_data.username as username,
                        service_setup_data.password as password,
                        service_messages.service_message as serviceMessage'
            ))
            ->join('registration_links', 'services.id_registration_link', '=', 'registration_links.id')
            ->join('service_setup_data', 'services.id_service_setup_data', '=', 'service_setup_data.id')
            ->join('service_codes', 'services.id_service_code', '=', 'service_codes.id')
            ->join('business_numbers', 'services.id_business_number', '=', 'business_numbers.id')
            ->join('service_messages', 'services.id_service_message', '=', 'service_messages.id_service')
            ->join('keywords', 'services.id', '=', 'keywords.id')
            ->where('keywords.name', '=', $keyword)
            ->where('business_numbers.number', '=', $businessNumber)
            ->where('service_messages.id_message_type', '=', $type)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    public function selectServiceDataUnsub($keyword, $businessNumber, $type): mixed
    {
        return DB::table('services')
            ->select(DB::raw('
                        services.name as serviceName,
                        services.id as serviceId,
                        business_numbers.number as businessNumber,
                        keywords.name as keyword,
                        keywords.stop_name as contentStop,
                        registration_links.name as registrationLink,
                        service_setup_data.username as username,
                        service_setup_data.password as password,
                        service_messages.service_message as serviceMessage'
            ))
            ->join('registration_links', 'services.id_registration_link', '=', 'registration_links.id')
            ->join('service_setup_data', 'services.id_service_setup_data', '=', 'service_setup_data.id')
            ->join('service_codes', 'services.id_service_code', '=', 'service_codes.id')
            ->join('business_numbers', 'services.id_business_number', '=', 'business_numbers.id')
            ->join('service_messages', 'services.id_service_message', '=', 'service_messages.id_service')
            ->join('keywords', 'services.id', '=', 'keywords.id')
            ->where('keywords.name', '=', $keyword)
            ->where('business_numbers.number', '=', $businessNumber)
            ->where('service_messages.id_message_type', '=', $type)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    /**
     * @param $keyword
     * @return string|null
     */
    public function getServiceByKeyword($keyword): string|null
    {
        return DB::table('services')
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->where('keywords.name', '=', $keyword)
            ->value('services.name');
    }

    /**
     * @param $keyword
     * @return string|null
     */
    public function getServiceLpNameByKeyword($keyword): string|null
    {
        return DB::table('services')
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->where('keywords.name', '=', $keyword)
            ->value('services.lp_name');
    }

    /**
     * @param $keyword
     * @return mixed|null
     */
    public function getDaysAccessService($keyword): mixed
    {
        return DB::table('services')
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->join('service_messages', 'services.id', '=', 'service_messages.id_service')
            ->where('keywords.name', '=', $keyword)
            ->value('service_messages.day_access');
    }

    public function getDaysAccessByMsisdn($number): mixed
    {
        return DB::table('services')
            ->join('delivery_charge_smses_sbs', 'services.id', '=', 'delivery_charge_smses_sbs.id_service')
            ->join('service_messages', 'services.id', '=', 'service_messages.id_service')
            ->where('delivery_charge_smses_sbs.msisdn', '=', $number)
            ->value('service_messages.day_access');
    }

    public function getServiceCode($number): mixed
    {
        return DB::table('services')
            ->join('delivery_charge_smses_sbs', 'services.id', '=', 'delivery_charge_smses_sbs.id_service')
            ->join('service_codes', 'services.id_service_code', '=', 'service_codes.id')
            ->where('delivery_charge_smses_sbs.msisdn', '=', $number)
            ->value('service_codes.name');
    }

    public function getKeywordBusinessNumberByServiceName($name): mixed
    {
        return DB::table('services')
            ->select(DB::raw(
                'keywords.name as keyword,
                services.id as serviceId,
                number as businessNumber'
            ))
            ->join('keywords', 'services.id_keyword', '=', 'keywords.id')
            ->join('business_numbers', 'services.id_business_number', '=', 'business_numbers.id')
            ->where('services.lp_name', '=', $name)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    public function getMessageRebill($sessionId): mixed
    {
        return DB::table('delivery_charge_smses_sbs')
            ->join('service_messages', 'delivery_charge_smses_sbs.id_service', '=', 'service_messages.id_service')
            ->where('delivery_charge_smses_sbs.session_id', '=', $sessionId)
            ->where('service_messages.id_message_type', '=', 3)
            ->value('service_messages.service_message');
    }

}
