<?php

namespace Modules\PaymentGatewayManager\Providers;

use InvoiceShelf\Modules\Support\ModuleServiceProvider;

final class PaymentGatewayManagerServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'PaymentGatewayManager';

    protected string $nameLower = 'paymentgatewaymanager';

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(module_path($this->name, 'config/yape.php'), 'pgm-yape');
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom(module_path($this->name, 'routes/yape.php'));
    }
}
