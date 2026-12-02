<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentGatewayManager\Http\YapeTestNoticeController;

Route::post('api/v1/payment-gateway-manager/yape/test-notices', YapeTestNoticeController::class)
    ->middleware('throttle:60,1');
