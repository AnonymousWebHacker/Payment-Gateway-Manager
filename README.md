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

## Culqi pilot scope

The first functional release targets recurring invoices paid in PEN through Culqi's mobile-wallet checkout. The customer opens the invoice from the usual InvoiceShelf email, launches the checkout and scans the order-specific QR with Yape or Plin. Each company supplies its own Culqi credentials. The pilot uses Culqi test mode and retains InvoiceShelf's cash and bank transfer workflows.

Culqi documents a S/6–S/500 range for mobile-wallet orders. The full outstanding balance must be in that range. The amount comes from the current invoice balance in minor units. Each invoice is billed by InvoiceShelf as usual, and each QR payment requires customer approval. See [Culqi mobile wallets](https://docs.culqi.com/es/documentacion/pagos-online/ordenes-de-pago/billetera-moviles/).

### Integration design

1. A company owner configures the provider in InvoiceShelf. Store the private key encrypted, scope it to the company and environment, and expose only whether it is configured. Pass only the public key and order identifier to Culqi Checkout.
2. Use the host's payment-link integration point to direct eligible invoices to a module checkout route. Authorize access with the host's customer session or invoice public token. Preserve explicit invoice links and manual payment methods. The current host resolves payment links through `InvoicePaymentLinks` and has no payment-gateway driver entry, so the module needs an explicit host extension point for this step.
3. Create or reuse an unexpired Culqi order for the invoice's current balance, with a local order record binding the provider order ID to the company, invoice and expected amount. Keep the company's payment configuration and order history isolated. Use Culqi Checkout for QR display.
4. Treat `order.status.changed` as a notification. Look up the order by its locally stored provider ID and retrieve it from Culqi using that company's credentials before trusting its state, amount or currency. Ignore unrecognized orders. Keep confirmed payments with changed invoice balances available for manual reconciliation.
5. Record the payment and its allocation via InvoiceShelf's `PaymentService`. Recheck the balance under an invoice lock and commit the allocation and provider-order reconciliation together. A unique provider-order key prevents duplicate recording if notifications are retried or arrive concurrently.

### Pilot acceptance

Verify one test-mode invoice end to end, including repeated notifications without duplicate payments. Also cover an unpaid or expired order, a wrong amount or currency, a changed balance, a paid invoice, and attempted access across companies. Activation for live payments requires a merchant account with Culqi and separate live credentials.
