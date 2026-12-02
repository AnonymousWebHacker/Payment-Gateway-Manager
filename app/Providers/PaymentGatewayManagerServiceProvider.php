<?php

namespace Modules\PaymentGatewayManager\Providers;

use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;

final class PaymentGatewayManagerServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'PaymentGatewayManager';

    protected string $nameLower = 'paymentgatewaymanager';

    public function boot(): void
    {
        parent::boot();

        Registry::registerScript('payment-gateway-manager', module_path($this->name, 'dist/init.js'));
        Registry::registerMenu('payment-gateway-manager', [
            'title' => 'paymentgatewaymanager::menu.title',
            'link' => '/admin/modules/payment-gateway-manager',
            'icon' => 'CreditCardIcon',
        ]);
    }
}
