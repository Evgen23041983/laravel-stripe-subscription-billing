<?php

namespace App\Logging;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class TelegramLogHandler extends AbstractProcessingHandler
{
    public function __construct(int|string|Level $level = Level::Error, bool $bubble = true)
    {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        $token  = $_ENV['TELEGRAM_TOKEN'] ?? null;
        $chatId = $_ENV['TELEGRAM_CHAT_ID_ERRORS'] ?? null;

        if (!$token || !$chatId) {
            return;
        }

        $context = $record->context;
        $exception = $context['exception'] ?? null;

        $text = sprintf(
            "<b>Aggregator:</b> %s\n<b>Country:</b> %s\n<b>Message:</b> %s",
            $_ENV['AGGREGATOR_NAME'] ?? 'Unknown',
            $_ENV['COUNTRY_NAME'] ?? 'Unknown',
            $record->message,
        );

        if ($exception instanceof \Throwable) {
            $text .= sprintf(
                "\n<b>Exception:</b> %s\n<b>File:</b> %s:%d",
                get_class($exception),
                $exception->getFile(),
                $exception->getLine(),
            );
        }

        $query = http_build_query([
            'chat_id'    => $chatId,
            'parse_mode' => 'HTML',
            'text'       => mb_substr($text, 0, 4096),
        ]);

        $ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage?' . $query);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_exec($ch);
        curl_close($ch);
    }
}
