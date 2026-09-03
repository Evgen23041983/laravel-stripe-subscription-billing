<?php
namespace App\Traits;

trait TelegramTrait
{
    public function sendTelegramMessage($mess, $chatId): void
    {
        $token = $_ENV['TELEGRAM_TOKEN'];
        $query = [
            'chat_id' => $chatId,
            'parse_mode' => 'HTML',
            'text' => $mess
        ];

        $ch = curl_init('https://api.telegram.org/bot'.$token.'/sendMessage?'.http_build_query($query));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
    }
}
