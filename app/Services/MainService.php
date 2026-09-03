<?php

namespace App\Services;

use App\Traits\CurlTrait;
use App\Traits\GetCapaTrait;
use App\Traits\GuzzleTrait;
use App\Traits\LogsTrait;
use App\Traits\NotificationTrait;
use App\Traits\ParseUserAgentTrait;
use App\Traits\PostBackTrait;
use App\Traits\RandomizerTrait;
use App\Traits\SendGoodBySms;
use App\Traits\SendSubmitMessageTrait;
use App\Traits\ShortLinkTrait;
use App\Traits\TelegramTrait;

class MainService
{
    use ShortLinkTrait,
        LogsTrait,
        CurlTrait,
        SendGoodBySms,
        RandomizerTrait,
        GuzzleTrait,
        TelegramTrait,
        GetCapaTrait,
        PostBackTrait,
        NotificationTrait,
        SendSubmitMessageTrait,
        GetCapaTrait,
        ParseUserAgentTrait;
}
