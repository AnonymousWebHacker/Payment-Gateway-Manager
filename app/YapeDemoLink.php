<?php

namespace Modules\PaymentGatewayManager;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class YapeDemoLink extends Command
{
    protected $signature = 'yape:demo-link {invoice : Internal DEMO invoice ID}';

    protected $description = 'Create a private checkout link for a sent PEN test invoice';

    public function handle(): int
    {
        $invoice = Invoice::query()->findOrFail($this->argument('invoice'));
        $existing = YapeDemoPayment::query()->where('invoice_id', $invoice->id)->first();
        if ($existing?->payment_id || ! YapeDemoPayment::eligible($invoice)) {
            $this->error('Use an unpaid, sent PEN invoice for a customer whose name starts with DEMO ·.');

            return self::FAILURE;
        }

        $checkout = YapeDemoPayment::query()->firstOrCreate(['invoice_id' => $invoice->id], [
            'token' => Str::random(48),
            'amount_minor' => $invoice->due_amount,
            'expires_at' => now()->addDay(),
        ]);
        if ($checkout->expires_at->isPast() || $checkout->amount_minor !== (int) $invoice->due_amount) {
            $this->error('This checkout expired or its balance changed. Use a new demo invoice.');

            return self::FAILURE;
        }

        $this->line(route('pgm.yape.demo.show', ['token' => $checkout->token]));

        return self::SUCCESS;
    }
}
