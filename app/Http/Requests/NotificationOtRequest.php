<?php

namespace App\Http\Requests;

use App\Traits\LogsTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationOtRequest
{
    use LogsTrait;
    protected Request $request;
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * @return bool
     */
    public function validateNotificationOtGet(): bool
    {
        $this->saveLog('input', 'notificationOt', $this->request->input());
        $validator = Validator::make($this->request->all(), [
//            'messageId' => 'required|string',
//            'msisdn' => 'required|string',
//            'sessionId' => 'required|string',
//            'messageRef' => 'string',
//            'businessNumber' => 'required|string',
//            'messageStatus' => 'required|string',
//            'messageStatusText' => 'required|string',
//            'time' => 'string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'notificationOt', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }
}
