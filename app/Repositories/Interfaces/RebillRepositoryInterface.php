<?php

namespace App\Repositories\Interfaces;

interface RebillRepositoryInterface
{
    /**
     * @param $data
     * @return array
     */
    public function getRebilAdmin($data): array;

    /**
     * @param $dateStart
     * @param $dateEnd
     * @return array
     */
    public function getRebillDate($dateStart, $dateEnd): array;

    /**
     * @param $dateStart
     * @param $dateEnd
     * @return array
     */
    public function getRebillDateService($dateStart, $dateEnd): array;
}
