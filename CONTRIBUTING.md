# Contributing

Use PHP 8.4+ and Composer in the development checkout.

```bash
composer install
vendor/bin/invoiceshelf-module validate-package .
```

Test the receiver on a compatible InvoiceShelf installation with simulated
notifications. Verify that identical retries acknowledge the original event
and that conflicting retries return HTTP 409.
