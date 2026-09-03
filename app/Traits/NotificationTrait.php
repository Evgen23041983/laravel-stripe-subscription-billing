<?php

namespace App\Traits;

trait NotificationTrait
{
    public function capaNotification($softCapa, $hardCapa, $leads, $partnerId, $pubId)
    {
        if (!empty($softCapa) && $leads == $softCapa) {
            $mess = "\nCountry: ".env('COUNTRY_NAME', 'CZ').
                "\nAffiliate: ". $partnerId .
                "\naff_pid: ". $pubId .
                "\nMessage: softcap is reached  = " . $softCapa .
                "\nhardcap  = " . $hardCapa;
            TelegramTrait::send($mess, env('TELEGRAM_CHAT_ID_OVERALL_NOTIFICATION', '-778842455'));
            if($partnerId == 3) {
                TelegramTrait::send($mess, env('TELEGRAM_CHAT_ID_OPS_NOTIFICATION',''));
            }
        }

        if (!empty($hardCapa) && ($leads >= $hardCapa)) {
            return true;
        }

        return false;

    }
}
