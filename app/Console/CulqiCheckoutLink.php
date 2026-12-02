<?php

namespace Modules\PaymentGatewayManager\Console;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;
use Modules\PaymentGatewayManager\CulqiPayments;

final class CulqiCheckoutLink extends Command
{
    protected $signature = 'culqi:test-link {invoice : InvoiceShelf invoice ID}';

    protected $description = 'Generate a 24-hour test checkout link for an eligible invoice';

    public function handle(CulqiPayments $payments): int
    {
        $invoice = Invoice::query()->find($this->argument('invoice'));
        if (! $invoice || ! $payments->eligible($invoice)) {
            $this->error('The invoice is not eligible for the configured Culqi test account.');

            return self::FAILURE;
        }

        $this->line(URL::temporarySignedRoute('pgm.culqi.checkout', now()->addDay(), ['invoice' => $invoice->id]));

        return self::SUCCESS;
    }
}
