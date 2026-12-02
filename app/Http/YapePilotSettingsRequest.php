<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Foundation\Http\FormRequest;

final class YapePilotSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'token' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._~-]{32,128}$/D'],
        ];
    }
}
