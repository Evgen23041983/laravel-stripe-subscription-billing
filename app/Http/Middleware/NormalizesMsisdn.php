<?php

namespace App\Http\Middleware;

use App\Services\TelegramAlert;
use Illuminate\Http\Request;

trait NormalizesMsisdn
{
    protected function normalizeMsisdn(Request $request): void
    {
        $msisdn = $request->input('number') ?? $request->input('msisdn');
        $alert = new TelegramAlert();


        $message = "Aggregator: ".$_ENV['AGGREGATOR_NAME'].
            "\nCountry: ".$_ENV['COUNTRY_NAME']
            . "\nFile: " . $e->getFile() . ":" . $e->getLine() . "\n"
            . "Time: " . date('Y-m-d H:i:s');
        $alert->send($message);

        $request->merge([
            'msisdn' => $msisdn ? ltrim($msisdn, '0') : null,
        ]);
    }
}
