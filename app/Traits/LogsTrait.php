<?php
namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait LogsTrait
{
    public function saveLog($name, $channel, $data)
    {
        Log::channel($channel)->debug($name . PHP_EOL .  print_r($data, true));
    }

    public function saveLogError($name, $channel, $data)
    {
        Log::channel($channel)->debug($name . PHP_EOL .  $data);
    }
}
