# Payment Gateway Manager

An InvoiceShelf 3 module for receiving simulated Yape notifications forwarded
by n8n. Requires PHP 8.4+ and InvoiceShelf 3.0.0-alpha.17 or a compatible later
3.x version with Module API 1.4+.

## Install on an Nginx host

Download the module package `PaymentGatewayManager-v1.0.0.zip` from
[GitHub Releases](https://github.com/AnonymousWebHacker/Payment-Gateway-Manager/releases).
The package contains the `PaymentGatewayManager/` directory and requires no
frontend build or dependency installation on the server.

Run from the InvoiceShelf root, assuming the ZIP is in `/tmp` and the
application runs as `www-data`:

```bash
sudo -u www-data -- mkdir -p Modules
sudo -u www-data -- unzip -n /tmp/PaymentGatewayManager-v1.0.0.zip -d Modules
sudo -u www-data -- php artisan install:module PaymentGatewayManager 1.0.0
```

To replace an earlier installation, back up the database and move the old
module directory outside `Modules/` before extracting the ZIP. This preserves
any existing Culqi records and prevents old files from mixing with the new
installation. Module registration is available under Administration → Modules.

## Configure n8n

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
