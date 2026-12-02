<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Foundation\Http\FormRequest;

final class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:50'],
            'last_name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100'],
            'phone_number' => ['required', 'regex:/^[0-9]{9}$/D'],
        ];
    }
}
