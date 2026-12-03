<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Foundation\Http\FormRequest;

final class YapeDemoCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'regex:/^[0-9]{3}$/D']];
    }
}
