<?php
namespace App\Enums;

enum StatusEnum: int
{
    case SUCCESS = 200;
    case SUCCESS_PIN = 201;
    case ERROR = 400;
    case UNAUTHORIZED = 1001;
    case SUBSCRIPTION_NOT_EXIST = 1002;
    case OTHER = 1003;
    case SERVICE_NOT_FOUND = 1004;
    case ALREADY_EXIST = 420;
    case UNKNOWN = 1008;

    public function text(): string
    {
        return match($this) {
            self::ERROR => 'Error',
            self::SERVICE_NOT_FOUND => 'service not found',
            self::SUCCESS => 'OK',
            self::SUCCESS_PIN => 'OK',
            self::UNAUTHORIZED => 'API Unauthorized',
            self::ALREADY_EXIST => 'User is already subscribed'
        };
    }

}
