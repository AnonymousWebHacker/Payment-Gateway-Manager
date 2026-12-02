# Payment Gateway Manager

An InvoiceShelf 3 module for managing payment gateway integrations. The initial scaffold registers the module and its dashboard. Provider connections, credential settings, and payment processing are outside this initial scaffold.

## Local installation

Place the module folder at `Modules/PaymentGatewayManager` in a compatible InvoiceShelf installation. The compiled frontend is included in `dist/`.

From the InvoiceShelf root, register and enable the module:

```bash
php artisan install:module PaymentGatewayManager 0.1.0
```

Open **Payment Gateway Manager** from the app menu or visit `/admin/modules/payment-gateway-manager/dashboard`.

The module targets InvoiceShelf 3.0.0-alpha.12 or later in the 3.x series, Module API 1.4 or later in the 1.x series, and PHP 8.4 or later in the 8.x series.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md). This module was adapted from the [InvoiceShelf Hello World reference module](https://github.com/InvoiceShelf/module-helloworld) and retains its AGPL-3.0 license.
