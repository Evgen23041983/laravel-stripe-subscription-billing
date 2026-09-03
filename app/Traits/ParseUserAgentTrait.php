<?php

namespace App\Traits;

trait ParseUserAgentTrait
{
    public function parseUserAgent($userAgent): array
    {
        // Ініціалізація масиву для результатів
        $parsedData = [
            'browser' => 'Unknown',
            'os' => 'Unknown',
            'device' => 'Unknown'
        ];

        // Шаблони для браузерів
        $browsers = [
            'Chrome' => '/Chrome/',
            'Firefox' => '/Firefox/',
            'Safari' => '/Safari/',
            'Opera' => '/Opera/',
            'Mobile Safari' => '/Mobile/',
            'Edge' => '/Edge/',
            'Internet Explorer' => '/MSIE/',
        ];

        // Шаблони для операційних систем
        $oses = [
            'Windows' => '/Windows NT/',
            'iOS' => '/iPhone OS/',
            'Mac OS X' => '/Mac OS X/',
            'Android' => '/Android/',
            'Linux' => '/Linux/',
        ];

        // Шаблони для пристроїв
        $devices = [
            'iPhone' => '/iPhone/',
            'iPad' => '/iPad/',
            'Android' => '/Android/',
            'Windows Phone' => '/Windows Phone/',
            'Mac' => '/Macintosh/',
            'PC' => '/Windows NT/',
        ];

        // Визначення браузера
        foreach ($browsers as $browser => $pattern) {
            if (preg_match($pattern, $userAgent, $matches)) {
                $parsedData['browser'] = $browser . (isset($matches[1]) ? ' ' . $matches[1] : '');
                break;
            }
        }

        // Визначення операційної системи
        foreach ($oses as $os => $pattern) {
            if (preg_match($pattern, $userAgent, $matches)) {
                $parsedData['os'] = $os . (isset($matches[1]) ? ' ' . str_replace('_', '.', $matches[1]) : '');
                break;
            }
        }

        // Визначення пристрою
        foreach ($devices as $device => $pattern) {
            if (preg_match($pattern, $userAgent)) {
                $parsedData['device'] = $device;
                break;
            }
        }

        return $parsedData;
    }
}
