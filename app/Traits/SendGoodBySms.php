<?php
namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait SendGoodBySms
{
    public function sendGoodBy($serviceName, $sender, $msisdn, $text) {

        header("x-esteria-stop: 1");
        Log::channel('unsubNotification')->info(print_r("https://api.esteria.eu/send?api-key=brenodeder003&sender=".$sender."&number=" . $msisdn . "&text=" . $text, true));

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://api.esteria.eu/send?api-key=brenodeder003&sender=".$sender."&number=" . $msisdn . "&text=" . $text);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        curl_close($ch);

        Log::channel('unsubNotification')->info(print_r($output, true));
    }

    public function sendGoodByWithToken($apiKey, $token, $text, $number) {

        header("x-esteria-stop: 1");
        $send_data = [
            'api-key' => $apiKey,
            'token' => $token,
        ];

        Log::channel('unsubNotification')->info(print_r('send token' . ' - ' . "https://api.esteria.eu/pinflow/pin/stop?" . http_build_query($send_data), true));
        $output = $this->getCurl("https://api.esteria.eu/pinflow/pin/stop?" . http_build_query($send_data));

        Log::channel('unsubNotification')->info(print_r('output send token' . ' - ' . $output, true));

        $unsub_send_data = [
            'api-key' => $apiKey,
            'token' => $token,
            'phone' => $number,
            'price' => '0.00',
            'text' => $text,
            'ud' => 'unsub',
        ];
        Log::channel('unsubNotification')->info(print_r('send unsub message' . ' - ' . "https://api.esteria.eu/pinflow/bill?" . http_build_query($unsub_send_data), true));

        $send_unsub_sms = $this->getCurl("https://api.esteria.eu/pinflow/bill?" . http_build_query($unsub_send_data));
        Log::channel('unsubNotification')->info(print_r('output send_unsub_sms' . ' - ' . $send_unsub_sms, true));
    }
}
