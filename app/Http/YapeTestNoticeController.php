<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Http\JsonResponse;
use Modules\PaymentGatewayManager\YapeTestNotice;

final class YapeTestNoticeController
{
    public function __invoke(YapeTestNoticeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $eventId = strtolower($data['event_id']);
        $occurredAt = $request->date('occurred_at')->toISOString();
        $codeDigest = hash_hmac('sha256', $eventId.':'.$data['payment_code'], (string) config('app.key'));
        $notice = YapeTestNotice::query()->firstOrCreate(
            ['id' => $eventId],
            [
                'amount_minor' => $data['amount_minor'],
                'occurred_at' => $occurredAt,
                'code_digest' => $codeDigest,
            ],
        );

        abort_unless(
            $notice->amount_minor === (int) $data['amount_minor']
                && $notice->occurred_at === $occurredAt
                && hash_equals($notice->code_digest, $codeDigest),
            409,
        );

        return response()->json(['status' => 'accepted', 'event_id' => $data['event_id']]);
    }
}
