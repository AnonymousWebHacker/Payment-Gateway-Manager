<?php

namespace Modules\PaymentGatewayManager;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Receivables\Application\PaymentService;
use App\Domains\Sales\Models\Invoice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class CulqiPayments
{
    public function enabled(): bool
    {
        return app()->environment('local', 'testing', 'staging')
            && (int) config('pgm-culqi.company_id') > 0
            && str_starts_with((string) config('pgm-culqi.public_key'), 'pk_test_')
            && str_starts_with((string) config('pgm-culqi.secret_key'), 'sk_test_');
    }

    public function eligible(Invoice $invoice): bool
    {
        return $this->enabled()
            && (int) $invoice->company_id === (int) config('pgm-culqi.company_id')
            && ! $invoice->isCreditNote()
            && in_array($invoice->status, [Invoice::STATUS_SENT, Invoice::STATUS_VIEWED], true)
            && $invoice->currency?->code === 'PEN'
            && (int) $invoice->currency_id === (int) $invoice->customer?->currency_id
            && (int) $invoice->currency_id === (int) CompanySetting::getSetting('currency', $invoice->company_id)
            && (int) $invoice->due_amount >= 600
            && (int) $invoice->due_amount <= 50000;
    }

    public function prepare(Invoice $invoice, array $client): CulqiOrder
    {
        $expired = CulqiOrder::query()->where('invoice_id', $invoice->id)
            ->where('company_id', $invoice->company_id)->where('status', 'pending')
            ->where('expires_at', '<=', time())->pluck('provider_id');

        foreach ($expired as $id) {
            $this->reconcile($id);
        }

        [$order, $created] = DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_unless($this->eligible($invoice), 409);

            $existing = CulqiOrder::query()
                ->where('invoice_id', $invoice->id)
                ->where('company_id', $invoice->company_id)
                ->whereIn('status', ['creating', 'review', 'pending'])
                ->first();

            if ($existing) {
                abort_unless($existing->status === 'pending'
                    && (int) $existing->expires_at > time()
                    && (int) $existing->customer_id === (int) $invoice->customer_id
                    && (int) $existing->amount === (int) $invoice->due_amount, 409, 'An existing order requires review.');

                return [$existing, false];
            }

            return [CulqiOrder::query()->create([
                'id' => (string) Str::uuid(),
                'invoice_id' => $invoice->id,
                'company_id' => $invoice->company_id,
                'customer_id' => $invoice->customer_id,
                'amount' => $invoice->due_amount,
                'expires_at' => now()->addMinutes(30)->timestamp,
                'status' => 'creating',
            ]), true];
        });

        if (! $created) {
            return $order;
        }

        try {
            $response = $this->api()->post('orders', [
                'amount' => (int) $order->amount,
                'currency_code' => 'PEN',
                'description' => 'Invoice '.mb_substr($invoice->invoice_number, 0, 55),
                'order_number' => 'PGM-'.str_replace('-', '', $order->id),
                'client_details' => $client,
                'expiration_date' => (int) $order->expires_at,
                'confirm' => true,
            ]);
        } catch (ConnectionException) {
            abort(503, 'Culqi order creation requires review.');
        }

        $id = $response->json('id');
        if (! $response->successful()
            || ! self::isTestOrder($id)
            || $response->json('currency_code') !== 'PEN'
            || $response->json('amount') !== (int) $order->amount) {
            abort(503, 'Culqi order creation requires review.');
        }

        $order->update(['provider_id' => $id, 'status' => 'pending']);

        return $order;
    }

    public function reconcile(string $id): void
    {
        if (! $this->enabled() || ! self::isTestOrder($id)) {
            return;
        }

        $order = CulqiOrder::query()->where('provider_id', $id)
            ->where('company_id', config('pgm-culqi.company_id'))->first();

        if (! $order || $order->status !== 'pending') {
            return;
        }

        try {
            $response = $this->api()->get('orders/'.$id);
        } catch (ConnectionException) {
            abort(503, 'Culqi verification unavailable.');
        }

        abort_unless($response->successful(), 503, 'Culqi verification unavailable.');

        if ($response->json('id') === $id && $response->json('state') === 'expired') {
            CulqiOrder::query()->whereKey($order->id)->where('status', 'pending')->update(['status' => 'expired']);

            return;
        }

        if ($response->json('state') !== 'paid') {
            return;
        }

        DB::transaction(function () use ($order, $response, $id) {
            $invoice = Invoice::query()->lockForUpdate()->find($order->invoice_id);
            $order = CulqiOrder::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'pending') {
                return;
            }

            if ($response->json('id') !== $id
                || $response->json('currency_code') !== 'PEN'
                || $response->json('amount') !== (int) $order->amount
                || ! $invoice || ! $this->eligible($invoice)
                || (int) $invoice->company_id !== (int) $order->company_id
                || (int) $invoice->customer_id !== (int) $order->customer_id
                || (int) $invoice->due_amount !== (int) $order->amount) {
                $order->update(['status' => 'review']);

                return;
            }

            $payment = app(PaymentService::class)->create([
                'company_id' => $order->company_id,
                'customer_id' => $order->customer_id,
                'currency_id' => $invoice->currency_id,
                'amount' => $order->amount,
                'base_amount' => $order->amount,
                'exchange_rate' => 1,
                'payment_number' => 'CULQI-'.$id,
                'payment_date' => today()->toDateString(),
                'notes' => 'Culqi sandbox order '.$id,
            ], [['invoice_id' => (int) $invoice->id, 'amount' => (int) $order->amount]]);

            $order->update(['status' => 'recorded', 'payment_id' => $payment->id]);
        }, 3);
    }

    private static function isTestOrder(mixed $id): bool
    {
        return is_string($id) && preg_match('/^ord_test_[A-Za-z0-9]{1,64}$/D', $id) === 1;
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl('https://api.culqi.com/v2/')
            ->withToken(config('pgm-culqi.secret_key'))
            ->acceptJson()
            ->withoutRedirecting()
            ->connectTimeout(4)
            ->timeout(10);
    }
}
