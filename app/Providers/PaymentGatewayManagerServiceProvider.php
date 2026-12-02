<?php

namespace Modules\PaymentGatewayManager\Providers;

use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\PaymentGatewayManager\Console\CulqiCheckoutLink;
use Modules\PaymentGatewayManager\Console\CulqiReconcile;

final class PaymentGatewayManagerServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'PaymentGatewayManager';

    protected string $nameLower = 'paymentgatewaymanager';

    protected array $commands = [CulqiCheckoutLink::class, CulqiReconcile::class];

    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(module_path($this->name, 'config/culqi.php'), 'pgm-culqi');
        $this->mergeConfigFrom(module_path($this->name, 'config/yape.php'), 'pgm-yape');
    }

    public function boot(): void
    {
        parent::boot();

        $this->loadViewsFrom(module_path($this->name, 'resources/views'), 'paymentgatewaymanager');
        $this->loadRoutesFrom(module_path($this->name, 'routes/culqi.php'));
        $this->loadRoutesFrom(module_path($this->name, 'routes/yape.php'));

        Registry::registerScript('payment-gateway-manager', module_path($this->name, 'dist/init.js'));
        Registry::registerMenu('payment-gateway-manager', [
            'title' => 'paymentgatewaymanager::menu.title',
            'link' => '/admin/modules/payment-gateway-manager',
            'icon' => 'CreditCardIcon',
        ]);
    }
}
