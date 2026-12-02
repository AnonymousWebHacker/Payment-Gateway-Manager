<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentGatewayManager\Http\CheckoutController;

Route::middleware(['web', 'signed', 'throttle:20,1'])
    ->prefix('customer/invoices/culqi')
    ->group(function () {
        Route::get('{invoice}', [CheckoutController::class, 'show'])->name('pgm.culqi.checkout');
        Route::post('{invoice}', [CheckoutController::class, 'create']);
    });

Route::post('api/v1/payment-gateway-manager/culqi/webhook', [CheckoutController::class, 'webhook'])
    ->middleware('throttle:60,1');
