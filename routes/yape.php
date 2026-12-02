<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentGatewayManager\Http\YapePilotSettingsController;
use Modules\PaymentGatewayManager\Http\YapeTestNoticeController;

Route::post('api/v1/payment-gateway-manager/yape/test-notices', YapeTestNoticeController::class)
    ->middleware('throttle:60,1')
    ->name('pgm.yape.test-notices');

Route::prefix('api/v1/super-admin/payment-gateway-manager')
    ->middleware(['api', 'auth:sanctum', 'super-admin', 'not-managed'])
    ->controller(YapePilotSettingsController::class)
    ->group(function (): void {
        Route::get('settings', 'show');
        Route::put('settings', 'update');
    });
