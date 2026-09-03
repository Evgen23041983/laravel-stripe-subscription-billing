<?php

namespace App\Http\Requests;

use App\Traits\LogsTrait;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseFormRequest extends FormRequest
{
    use LogsTrait;

    protected string $logChannel = 'smsAuthorize';
    protected string $logPrefix  = '';

    public function authorize(): bool
    {
        return true;
    }

    protected function passedValidation(): void
    {
        $this->saveLog($this->logPrefix . __CLASS__, $this->logChannel, $this->all());
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->saveLog('error validate ' . __CLASS__, $this->logChannel, $validator->errors()->toJson());
        parent::failedValidation($validator);
    }
}
