<?php

namespace Modules\PaymentGatewayManager\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Modules\PaymentGatewayManager\YapePilotSettings;

final class YapePilotSettingsController
{
    public function show(): JsonResponse
    {
        $settings = YapePilotSettings::query()->find(YapePilotSettings::ID);

        return response()->json([
            'enabled' => $settings?->enabled ?? false,
            'has_token' => $settings !== null,
            'webhook_url' => route('pgm.yape.test-notices'),
        ]);
    }

    public function update(YapePilotSettingsRequest $request): JsonResponse
    {
        $data = $request->validated();
        $token = $data['token'] ?? null;
        $enabled = $request->boolean('enabled');
        $query = YapePilotSettings::query();

        if ($token !== null) {
            $query->upsert([[
                'id' => YapePilotSettings::ID,
                'enabled' => $enabled,
                'token_hash' => hash('sha256', $token),
            ]], ['id'], ['enabled', 'token_hash']);
        } elseif ($query->whereKey(YapePilotSettings::ID)->exists()) {
            $query->whereKey(YapePilotSettings::ID)->update(['enabled' => $enabled]);
        } elseif ($enabled) {
            throw ValidationException::withMessages(['token' => 'Generate a token before enabling the receiver.']);
        }

        return $this->show();
    }
}
