<?php
namespace App\Traits;

use Exception;

trait GetCapaTrait
{
    public function getCapa($operatorCode, $businessNumber, $service, $companyId, $partnerId, $pubId)
    {
        $payload = [
            env('AGGREGATOR_NAME'),
            env('COUNTRY_NAME'),
            $operatorCode,
            $businessNumber,
            $service,
            $companyId,
            $partnerId,
            $pubId,
        ];

        $payload = implode("|", $payload);
        $conversion_event = array(
            'key' => env('GET_CAPA_API_KEY'),
            'payload' => $payload,
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://capa.novacore.example/api/pb/rate_before_mt');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($conversion_event));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $output = curl_exec($ch);
        curl_close($ch);

        $result = (json_decode($output, true));

        if (!empty($result['hard_cap']) && ($result['leads'] >= $result['hard_cap'])) {
            $mess = "<b>" . "HARD CAPA" . "</b>" .
                "\nPayload = " . $payload .
                "\nLeads = " . "<b>" . $result['leads'] . "</b>" . " // " . $result['entity'] . " cap" .
                "\nsoftcap  = " . "<b>" . $result['soft_cap'] . "</b>" .
                "\nhardcap  = " . "<b>" . $result['hard_cap'] . "</b>" .
                "\nMO";
            TelegramTrait::send($mess, env('TELEGRAM_CHAT_ID_ERRORS'));
        }

        if(!empty($result['hard_cap']) && $result['hard_cap'] == 99999999999 && $result['soft_cap'] == 99999999999) {
            $mess = "<b>" . "EMPTY CAPA" . "</b>" .
                "\nPayload = " . $payload .
                "\nLeads = " . "<b>" . $result['leads'] . "</b>" . " // " . $result['entity'] . " cap" .
                "\nsoftcapa  = " . "<b>" . $result['soft_cap'] . "</b>" .
                "\nhardcap  = " . "<b>" . $result['hard_cap'] . "</b>";

            TelegramTrait::send($mess, env('TELEGRAM_CHAT_ID_ERRORS'));
        }

        return $result;
    }

    public function getRate($operatorCode, $businessNumber, $service, $companyId, $partnerId, $pubId)
    {
        $payload = [
            env('AGGREGATOR_NAME', 'NTH'),
            env('COUNTRY_NAME', 'CZ'),
            $operatorCode,
            $businessNumber,
            $service,
            $companyId,
            $partnerId,
            $pubId
        ];

        $payload = implode("|", $payload);
        $conversion_event = array(
            'key' => env('GET_CAPA_API_KEY', config('capa.key')),
            'payload' => $payload,
        );

        $this->saveLog('payload', 'rate_ot', $payload);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://capa.novacore.example/api/pb/rate');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($conversion_event));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $output = curl_exec($ch);
        curl_close($ch);

        $result = (json_decode($output, true));
        return $result;

    }

}
