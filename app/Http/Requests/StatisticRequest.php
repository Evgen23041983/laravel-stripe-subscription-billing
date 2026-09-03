<?php

namespace App\Http\Requests;

use App\Traits\LogsTrait;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StatisticRequest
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
    public function validateGetRawDataAPI(): bool
    {
        $this->saveLog('input', 'adminka', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'date_start' => 'required|string',
            'date_end' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'subscribeDeliveryOt', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }

    public function getReportDailyData(): bool
    {
        $this->saveLog('input', 'adminka', $this->request->input());
        $validator = Validator::make($this->request->all(), [
            'start' => 'required|string',
            'end' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->saveLog('error validate', 'adminka', $validator->errors()->toJson());
            return false;
        } else {
            return true;
        }
    }
}
