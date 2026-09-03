<?php

namespace App\Traits;

trait PostBackTrait
{

    public function postBackAffiseApi($offer, $pub_id, $status, $ip, $rate, $operator)
    {
        $dataAff = [
            'offer' => $offer,
            'pid' => $pub_id,
            'status' => $status,
            'ip' => $ip,
            'sum' => $rate,
            'custom_field_1' => $operator
        ];

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL =>"https://api-affnet.affise.com/3.0/admin/conversion/import",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $dataAff,
            CURLOPT_HTTPHEADER => array(
                "API-Key: 3c615f5760c587e181763d0b836b0a075210ebb7",
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);
        return json_decode($response, true);
    }

    /**
     * @param $binomClickId
     * @param $rate
     * @param int $disable_postback
     * @param int $event30
     * @return mixed
     */
    public function postBackBinomApi($binomClickId, $rate = 0, int $disable_postback = 0, int $event30 = 0): mixed
    {
        $postBackLink = str_replace(['{cnv_id}', '{payout}', '{disable_postback}', '{event30}'], [$binomClickId, $rate, $disable_postback, $event30], 'https://svc-b.example/c2bpl8k.php?cnv_id={cnv_id}&payout={payout}&disable_postback={disable_postback}&event30={event30}');
        $this->saveLog('Rate postback'. __CLASS__ . ', method: ' . __FUNCTION__, 'post_back_ot', $postBackLink);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $postBackLink);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }

    public function postBackBinomApiV2($binomClickId, $rate = 0, int $disable_postback = 0, int $event30 = 0): void
    {
        $postBackLink = str_replace(['{cnv_id}', '{payout}', '{disable_postback}', '{event30}'], [$binomClickId, $rate, $disable_postback, $event30], 'http://23.106.236.85/click?cnv_id={cnv_id}&payout={payout}&disable_postback={disable_postback}&event30={event30}');
        $this->saveLog('Rate postback'. __CLASS__ . ', method: ' . __FUNCTION__, 'post_back_ot', $postBackLink);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $postBackLink);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_exec($ch);
        curl_close($ch);
    }

    /**
     * @param $binomClickId
     * @param $rate
     * @param int $disable_postback
     * @param int $event30
     * @param $operatorName
     * @return mixed
     */
    public function postBackBinom($binomClickId, $rate, int $disable_postback = 0, int $event30 = 0, $operatorName = '')
    {
        $postBackUrl= 'https://svc-w.example/click?cnv_id={network_token}&payout={payout}&disable_postback={disable_postback}&event30={event30}&cnv_status2={operatorName}';

        $postBackLink = str_replace(['{network_token}', '{payout}', '{disable_postback}', '{event30}', '{operatorName}'], [$binomClickId, $rate, $disable_postback, $event30, $operatorName], $postBackUrl);


        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $postBackLink);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }

    /**
     * Fire-and-forget conversion postback for the lumora.example Stripe
     * flow, fired when a paid subscription lands in delivery_charge_smses_sbs.
     *
     * @param $clickId
     * @param $payout
     * @return void
     */
    public function postBackLumoraLands($clickId, $payout): void
    {
        $postBackLink = str_replace(
            ['{clickid}', '{payout}'],
            [urlencode((string) $clickId), urlencode((string) $payout)],
            'https://api.my-lumoralands.com/api/conversion?clickid={clickid}&payout={payout}'
        );

        $this->saveLog('Lumora postback '.__CLASS__.', method: '.__FUNCTION__, 'post_back', $postBackLink);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $postBackLink);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);

        if ($response === false) {
            $this->saveLog('Lumora postback curl error '.__CLASS__.', method: '.__FUNCTION__, 'post_back', curl_error($ch));
        }

        curl_close($ch);
    }

}
