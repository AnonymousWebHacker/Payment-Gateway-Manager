<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentGatewayManager\Http\YapeDemoPaymentController;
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

Route::get('yape/assets/logo-v1.png', [YapeDemoPaymentController::class, 'logo'])->name('pgm.yape.logo');

Route::prefix('yape/demo/{token}')
    ->where(['token' => '[A-Za-z0-9]{48}'])
    ->middleware('web')
    ->controller(YapeDemoPaymentController::class)
    ->group(function (): void {
        Route::get('/', 'show')->middleware('throttle:30,1')->name('pgm.yape.demo.show');
        Route::get('/recibo', 'receipt')->middleware(['signed', 'throttle:15,1'])->name('pgm.yape.receipt');
        Route::post('/', 'confirm')->middleware('throttle:6,1')->name('pgm.yape.demo.confirm');
    });
