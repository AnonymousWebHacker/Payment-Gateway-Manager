# Payment Gateway Manager

An InvoiceShelf 3 module for testing Yape payment reconciliation using simulated
notifications forwarded by n8n. Requires PHP 8.4+ and InvoiceShelf 3.0.0-alpha.17 or a compatible later
3.x version with Module API 1.4+.

## Install on an Nginx host

Download the module package `PaymentGatewayManager.zip` from
[GitHub Releases](https://github.com/AnonymousWebHacker/module-n8n-yape/releases).
The package contains the `PaymentGatewayManager/` directory and requires no
frontend build or dependency installation on the server.

Run from the InvoiceShelf root, assuming the ZIP is in `/tmp` and the
application runs as `www-data`:

```bash
sudo -u www-data -- mkdir -p Modules
sudo -u www-data -- unzip -n /tmp/PaymentGatewayManager.zip -d Modules
sudo -u www-data -- php artisan install:module PaymentGatewayManager 1.1.6
```

To replace an earlier installation, back up the database and move the old
module directory outside `Modules/` before extracting the ZIP. Keep the module enabled through the upgrade to retain the receiver settings
and saved notices. The install command applies the pending module migrations. Module registration is available under Administration → Modules.

## Update from InvoiceShelf

Open **Administration → Modules → Payment Gateway Manager**. On hosts with
GitHub updates enabled for this module, **Update to** appears when GitHub has a
newer stable release. Select it to download and install the update on the
server, including any pending migrations. Hosts without the updater can use
the manual installation steps above.

Attach the installable ZIP as `PaymentGatewayManager.zip` to each stable
GitHub release. Its version in `module.json` must match the release tag.

## Company payment QR

With the matching InvoiceShelf host update, company owners can upload or remove
their own Yape QR under **Settings → Company Info**. The linked invoice's company
determines the displayed image. An unconfigured company uses the illustrative
QR. The reconciliation flow still accepts synthetic notifications only. After
confirmation the receipt is available as an optional PDF download.

## Configure n8n

The n8n receiver stores simulated notices. The demo checkout can reconcile
a saved notice and record a payment against its linked test invoice.

1. Open **Administration → Settings → Payment Gateway Manager**. The module
   details also offer **Configure n8n**, which opens the same settings. On
   older hosts without Global Settings extensions, use that module link.
2. Generate a token, copy it into the n8n Bearer credential, then enable and
   save the receiver. The saved token is stored as a hash and cannot be read
   back. Generate and save a replacement to rotate it.
3. Copy the webhook URL from the module and use it as the destination of the
   HTTP Request node in n8n.

The editable **n8n webhook URL** stores the HTTPS address of your n8n
connection-test webhook. Change or clear it and save without rotating the
receiver token. **Test connection** checks the URL currently in the form,
even before saving it. Configure a dedicated POST webhook in n8n to allow
requests from your InvoiceShelf origin (including CORS preflight) and return
HTTP 200 with `{"status":"connection_ok"}` for `{"mode":"connection_test"}`.
The browser sends only this test payload, without cookies or the receiver
token. This check covers InvoiceShelf → n8n. Verify n8n → InvoiceShelf by
posting a synthetic notice through the configured HTTP Request node.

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

## Send a test invoice by email

With the host email integration installed, configure
`YAPE_EMAIL_PILOT_COMPANY_ID` on the host for the company running the pilot.
Enable the simulation receiver and clear the host configuration cache.
Existing and newly created customers are eligible automatically. Create a new PEN invoice and use
**Send invoice** with the customer's saved address and no copies. The email
includes the company branding, one Yape payment button and the attached PDF with the checkout link. No Artisan link command
is needed. The link is private and valid for 24 hours for a pending invoice.
With a compatible InvoiceShelf host, the send and resend preview shows this
layout without issuing or exposing a payment link.

Each email normally goes to the selected customer’s saved address. Set
`YAPE_EMAIL_PILOT_TEST_RECIPIENT` to allow an alternate inbox you control across
that company. CC and BCC must be empty for the private checkout link to appear.
Other companies, credit notes, invoices without a balance, and invoices using
another payment link follow the regular InvoiceShelf email flow.

Send a test Telegram notice for the exact unpaid balance and enter the same
three-digit code on the responsive branded checkout page. The page shows
separate checking, review, and confirmed states. The confirmation links to the InvoiceShelf payment receipt through a short-lived signed URL. The purple QR on the checkout page is illustrative. InvoiceShelf
will record a simulated payment using the company's configured numbering and the Yape payment method.

## Demo checkout

Run the following from InvoiceShelf to generate a private checkout URL, replacing
`123` with the internal ID of the demo invoice.

```bash
sudo -u www-data -- php artisan yape:demo-link 123
```
Use a dedicated unpaid, sent or viewed PEN invoice in a company with PEN as its
base currency. The command above works for a customer whose name starts with
`DEMO ·`. To explicitly enable the simulation for a test invoice belonging to
an existing customer, run:

```bash
sudo -u www-data -- php artisan yape:demo-link 123 --simulate
```

This enables simulation for that invoice and can create an internal simulated
payment record. Use a newly created test invoice and keep the private URL for
the test operator. The link expires after 24 hours.

Send an existing simulated n8n notice for the exact outstanding amount and enter the same test code on the checkout page. The page checks for a recent matching notice for up to two minutes and works if the notice arrives before or shortly after the code. Ambiguous or previously claimed notices require review. A confirmed demo payment is recorded in InvoiceShelf and consumes the notice once. The QR is illustrative. Never send real funds or use real payment codes in this pilot.

The checkout heading changes to **Pagado con Yape** when it records a Yape payment. A previously settled invoice is labeled **Factura pagada**.

When you resend an eligible invoice after changing its outstanding balance, the email includes the PDF and a fresh Yape checkout link for that balance. The previous link can no longer be used, and a code entered before the change is cleared.
