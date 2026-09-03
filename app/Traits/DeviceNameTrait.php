<?php

namespace App\Traits;

use App\Library\BinomClickApi;

trait DeviceNameTrait
{
    /**
     * Get device OS name from binom or prepared
     * @param string $binomClickId
     * @param string|null $os - prepared OS name
     * @return string
     */
    public function getDeviceName(string $binomClickId, ?string $os = null): string
    {
        //check optional param OS name
        if (!empty($os)) {
            return $os;
        }
        //get data from binom
        $result = BinomClickApi::getClickInfoByClickId($binomClickId);

        if (!empty($result) && is_array($result) && array_key_exists(0, $result) && array_key_exists('os_name', $result[0])) {
            $os_name = $result[0]['os_name'];
        } else {
            $os_name = 'unknown';
        }

        return $os_name;
    }
}
