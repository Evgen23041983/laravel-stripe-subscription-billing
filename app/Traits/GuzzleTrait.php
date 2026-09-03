<?php
namespace App\Traits;

use Illuminate\Support\Facades\Http;

trait GuzzleTrait
{

    public function getGuzzle($url, $param)
    {
        return  Http::get($url, $param);
    }
}
