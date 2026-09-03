<?php

namespace App\Repositories\Interfaces;

interface ServiceRepositoryInterface
{
    /**
     * @param $name
     * @return mixed
     */
    public function  getServiceDataByNameLP($name): mixed;

    /**
     * @param $serviceCode
     * @return mixed
     */
    public function  getServiceDataByServiceCode($serviceCode): mixed;

    /**
     * @param $keyword
     * @param $businessNumber
     * @param $type
     * @return mixed
     */
    public function selectServiceData($keyword, $businessNumber, $type): mixed;

    /**
     * @param $keyword
     * @return string|null
     */
    public function getServiceByKeyword($keyword) : string|null;

    /**
     * @param $keyword
     * @return string|null
     */
    public function getServiceLpNameByKeyword($keyword) : string|null;

    /**
     * @param $keyword
     * @return mixed
     */
    public function getDaysAccessService($keyword): mixed;

    /**
     * @param $number
     * @return mixed
     */
    public function getDaysAccessByMsisdn($number): mixed;

    public function getKeywordBusinessNumberByServiceName($name): mixed;
}
