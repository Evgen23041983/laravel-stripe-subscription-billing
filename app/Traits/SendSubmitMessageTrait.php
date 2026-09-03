<?php

namespace App\Traits;

trait SendSubmitMessageTrait
{

    public function sendSumbitMessageMT($command, $username, $password, $msisdn, $businessNumber, $content, $price, $label, $sessionId, $operatorCode)
    {
        $json = '';
        $send_data = [
            'command' => $command,
            'username' => $username,
            'password' => $password,
            'msisdn' => $msisdn,
            'businessNumber' => $businessNumber,
            'content' => $content,
            'price' => $price,
            'label' => $label,
            'sessionId' => $sessionId,
            'operatorCode' => $operatorCode,
        ];

        $this->saveLog('send_data submitMessageContent', 'smsAuthorizeOt', $send_data);

        $dataString = "";
        foreach ($send_data as $key => $value) {
            if ($value === end($send_data))
                $dataString .= $key . "=" . $value;
            else
                $dataString .= $key . "=" . $value . "&";
        }


        $result = $this->getCurl(
            'http://premium.mobile-gw.com:9000',
            $send_data,
            'Content-Type: application/x-www-form-urlencoded'
        );

        $xml = simplexml_load_string($result, "SimpleXMLElement", LIBXML_NOCDATA);
        $json = json_encode($xml);
        $json = json_decode($json, true);

//            $json= [
//                'resultCode' => '100',
//                'resultText' => 'OK',
//                'messageId' => '111111111',
//                'sessionId' => '72197SEA1111111111111'
//            ];


        $this->saveLog('output submitMessageContent', 'smsAuthorizeOt', $json);

        return $json;
    }

}
