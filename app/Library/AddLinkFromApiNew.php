<?php

namespace App\Library;

class AddLinkFromApiNew
{
    public static function addLink(string $link)
    {
        $sendData = [
            'link' => $link,
            'domain' => '4re.me',
            'type' => 'str',
            'length' => 8
        ];

        $jsonData = json_encode($sendData);
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, 'https://wooh.xyz/addLinkFromApiNew');
        curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
        curl_setopt($curl,CURLOPT_HTTPHEADER,[
            'X-Parse-REST-API-Key: 75Jm97xMT27VEg3yi7mPAL8kjs',
            'Content-Type: application/json'
        ]);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $jsonData);
        $out = curl_exec($curl);
        curl_close($curl);
        return json_decode($out, true);
    }
}
