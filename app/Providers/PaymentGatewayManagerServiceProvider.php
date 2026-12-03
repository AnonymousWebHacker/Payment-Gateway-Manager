<?php

namespace Modules\PaymentGatewayManager\Providers;

use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\PaymentGatewayManager\YapeDemoLink;

final class PaymentGatewayManagerServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'PaymentGatewayManager';

    protected string $nameLower = 'paymentgatewaymanager';

    public function boot(): void
    {
        parent::boot();
        $this->loadViewsFrom(module_path($this->name, 'resources/views'), 'pgm');
        $this->commands([YapeDemoLink::class]);

        $this->loadRoutesFrom(module_path($this->name, 'routes/yape.php'));
        Registry::registerScript('payment-gateway-manager', module_path($this->name, 'dist/init.js'));
    }
}
