<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Foundation\Http\FormRequest;

final class YapeTestNoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $token = config('pgm-yape.pilot_token');

        abort_unless(is_string($token) && strlen($token) >= 32, 404);
        abort_unless(hash_equals($token, $this->bearerToken() ?? ''), 401);

        return true;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:simulation'],
            'event_id' => ['required', 'uuid'],
            'occurred_at' => ['required', 'date'],
            'amount_minor' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'currency' => ['required', 'in:PEN'],
            'payment_code' => ['required', 'string', 'regex:/^[0-9]{3}$/D'],
        ];
    }
}
