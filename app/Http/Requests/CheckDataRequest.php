<?php

namespace App\Http\Requests;

use App\Traits\LogsTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CheckDataRequest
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
    public function validateMsisdnGet(): bool
    {
        $this->saveLog('input', 'user_flag', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'number' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'user_flag', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }

    /**
     * @return bool
     */
    public function validateEmailGet(): bool
    {
        $this->saveLog('input', 'user_flag', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'email' => 'required|string|email:rfc',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'user_flag', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }

    public function validateNumberGet(): bool
    {
        $this->saveLog('input', 'user_flag', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'msisdn' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'user_flag', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }

    /**
     * @return bool
     */
    public function validateUniqueIdGet(): bool
    {
        $this->saveLog('input', 'user_flag', $this->request->input());
        $validator = Validator::make($this->request->all(), [
//            'uniqueid' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'user_flag', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }

    public function validateUpdateClickButtonRequest(): bool
    {
        $this->saveLog('input', 'user_flag', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'clickId' => 'string',
            'partnerClickId' => 'string'
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'user_flag', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }
}
