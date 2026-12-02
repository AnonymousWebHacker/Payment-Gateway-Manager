# Payment Gateway Manager

An InvoiceShelf 3 module for testing invoice payments in PEN with Culqi Checkout. The test checkout enables the mobile-wallet QR option for Yape and Plin.

## Install the release

Download `PaymentGatewayManager-v1.0.0.zip` from [GitHub Releases](https://github.com/AnonymousWebHacker/Payment-Gateway-Manager/releases/tag/v1.0.0). Extract it into the InvoiceShelf `Modules/` directory. The archive already contains the `PaymentGatewayManager/` folder and compiled assets. Node.js, pnpm, and Composer are only needed for development.

For a fresh install on an Nginx host, run the following from the InvoiceShelf root. The example assumes the application runs as `www-data` and the ZIP has already been downloaded to `/tmp`.

```bash
sudo -u www-data -- mkdir -p Modules
sudo -u www-data -- unzip -n /tmp/PaymentGatewayManager-v1.0.0.zip -d Modules
sudo -u www-data -- php artisan install:module PaymentGatewayManager 1.0.0
```

For an existing module installation, back up the current module directory and database before replacing the files. Keep the backup outside `Modules/` so InvoiceShelf discovers only one copy. Run the install command again with `1.0.0` to apply any pending migrations and update the displayed version.

Find **Payment Gateway Manager** under **Administration → Modules**. The manual installation runs one Artisan command to register the module, activate it, and apply its database migration.

## Install from source

Place the module at `Modules/PaymentGatewayManager` in a compatible InvoiceShelf checkout. The bundled admin frontend is in `dist/`.

From the InvoiceShelf root, register and enable the module:

```bash
php artisan install:module PaymentGatewayManager 1.0.0
```

The module requires InvoiceShelf 3.0.0-alpha.17 or a compatible later 3.x release, Module API 1.4+, and PHP 8.4+. Use an isolated InvoiceShelf database for testing because a verified test order creates a payment and updates the invoice balance.

## Try the Culqi sandbox

1. Add these settings to the **test instance's** InvoiceShelf `.env`. Use a company ID from that installation and a test key pair from the same Culqi merchant. The private key stays on the server. Keep the environment file and any generated configuration cache private.

   ```dotenv
   APP_ENV=local
   APP_URL=http://127.0.0.1:8765
   CULQI_TEST_COMPANY_ID=1
   CULQI_TEST_PUBLIC_KEY=pk_test_...
   CULQI_TEST_SECRET_KEY=sk_test_...
   ```

   The module accepts `local`, `testing`, and `staging` environments and test keys. If InvoiceShelf cached its configuration, run `php artisan config:clear` after editing the file.
2. Use a sent or viewed invoice from the configured company. The company, invoice, and customer must use PEN. The outstanding balance must be between S/6 and S/500. Generate a signed checkout link for the invoice:

   ```bash
   php artisan culqi:test-link 123
   ```

   Open the URL on the host specified by `APP_URL`. It grants access to that invoice's checkout for 24 hours. Enter test customer details and choose **Billeteras móviles** in Culqi Checkout. The module requests a 30-minute order.
3. On a publicly reachable HTTPS **test** instance, configure Culqi's `order.status.changed` webhook with the app host and path `/api/v1/payment-gateway-manager/culqi/webhook`. For a local instance without an incoming webhook, verify a test order manually using its ID from CulqiPanel:

   ```bash
   php artisan culqi:test-reconcile ord_test_...
   ```

4. Check the invoice balance and its linked payment in InvoiceShelf. Re-running reconciliation should leave one payment for the verified order.

The webhook triggers a server-side request to Culqi under the configured merchant's test credentials. The module verifies the order ID, paid state, currency and amount, then checks the current invoice and records the payment and allocation in a single transaction. An invoice whose balance or ownership has changed falls into `review` in `pgm_culqi_orders`. If order creation failed before the provider ID was stored, the order remains in `creating`. Look up its `PGM-` reference (the local UUID without hyphens, prefixed by `PGM-`) in CulqiPanel before investigating a replacement.

See [Culqi mobile wallets](https://docs.culqi.com/es/documentacion/pagos-online/ordenes-de-pago/billetera-moviles/) and [Culqi webhooks](https://docs.culqi.com/es/documentacion/pagos-online/webhooks).

## Pilot scope

This first implementation configures one test merchant from the server environment. Checkout links are generated per invoice. Company settings, automatic links in recurring-invoice emails, and live payments require further work.

See [CONTRIBUTING.md](CONTRIBUTING.md). The module was adapted from the [InvoiceShelf Hello World reference module](https://github.com/InvoiceShelf/module-helloworld) and retains its AGPL-3.0 license.

## Yape notification pilot

The module can receive simulated notices from an n8n workflow. The pilot stores
notices for testing and does not record payments or update invoices.

Run the module migrations and set `PGM_YAPE_PILOT_TOKEN` in the InvoiceShelf
environment to a secret with at least 32 characters. Load the updated
configuration if the host caches it. Store the same secret as a Bearer
credential in n8n, dedicated to this endpoint.

Send a JSON POST to `/api/v1/payment-gateway-manager/yape/test-notices`:

```json
{
  "mode": "simulation",
  "event_id": "8c9bebf7-1d80-49ada-9319-c6d7328d51be",
  "occurred_at": "2026-12-02T22:00:00Z",
  "amount_minor": 1572,
  "currency": "PEN",
  "payment_code": "047"
}
```

Send the original event ID and timestamp on retries. A successful response
contains `status: accepted` and the original `event_id`. An identical retry
returns the same acknowledgement and a conflicting retry returns HTTP 409.
Use synthetic notifications only. Keep the code as a string to preserve
leading zeroes and avoid saving n8n execution payloads containing codes.
