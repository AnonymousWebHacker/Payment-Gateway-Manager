<?php

namespace Modules\PaymentGatewayManager\Http;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Receivables\Application\PaymentService;
use App\Domains\Receivables\Contracts\PaymentNumberAssigner;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Receivables\Models\PaymentMethod;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Pdf\Rendering\QrCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Modules\PaymentGatewayManager\YapeDemoPayment;
use Modules\PaymentGatewayManager\YapeTestNotice;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class YapeDemoPaymentController
{
    public function logo(): BinaryFileResponse
    {
        return response()->file(module_path('PaymentGatewayManager', 'resources/images/yape-logo.png'), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function show(string $token): Response
    {
        $checkout = $this->checkout($token);
        $invoice = Invoice::query()->findOrFail($checkout->invoice_id);

        $settled = (int) $invoice->due_amount <= 0;
        abort_if(
            ! $checkout->payment_id && ! $settled
                && ($checkout->expires_at->isPast() || (int) $invoice->due_amount !== $checkout->amount_minor),
            410,
            'Usa el enlace del correo más reciente de la factura.',
        );

        $companyQr = CompanySetting::getSetting('module.payment-gateway-manager.yape_qr', $invoice->company_id);
        $hasCompanyQr = is_string($companyQr)
            && preg_match('~\Adata:image/(?:png|jpeg);base64,[A-Za-z0-9+/]+={0,2}\z~', $companyQr) === 1;

        $qr = QrCode::svg('YAPE SIMULATION — '.$invoice->invoice_number, size: 172, margin: 4);
        $qr = str_replace('fill="#000000"', 'fill="#820e94"', $qr);

        return response()->view('pgm::yape-demo', [
            'checkout' => $checkout,
            'settled' => $settled,
            'invoiceNumber' => $invoice->invoice_number,
            'receiptUrl' => $this->receiptUrl($checkout),
            'companyName' => $invoice->company->name,
            'companyLogo' => $invoice->company->logo,
            'amount' => sprintf('%d.%02d', intdiv($checkout->amount_minor, 100), $checkout->amount_minor % 100),
            'qr' => $hasCompanyQr ? $companyQr : 'data:image/svg+xml;base64,'.base64_encode($qr),
            'hasCompanyQr' => $hasCompanyQr,
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function confirm(YapeDemoCodeRequest $request, string $token): JsonResponse
    {
        return DB::transaction(function () use ($request, $token): JsonResponse {
            $checkout = $this->checkout($token, true);

            if ($checkout->payment_id) {
                return response()->json(['status' => 'confirmed', 'receipt_url' => $this->receiptUrl($checkout)]);
            }

            abort_if($checkout->expires_at->isPast(), 410);

            $code = $request->validated('code');
            $digest = $this->digest($token, $code);
            if ($checkout->code_digest === null) {
                $checkout->update(['code_digest' => $digest]);
            }
            abort_unless(hash_equals($checkout->code_digest, $digest), 409);

            $now = now();
            $matches = YapeTestNotice::query()
                ->where('amount_minor', $checkout->amount_minor)
                ->whereBetween('occurred_at', [$now->copy()->subMinutes(10)->toISOString(), $now->copy()->addMinute()->toISOString()])
                ->lockForUpdate()
                ->get()
                ->filter(fn (YapeTestNotice $notice): bool => hash_equals($notice->code_digest, $this->digest($notice->id, $code)));

            if ($matches->count() > 1) {
                return response()->json(['status' => 'review']);
            }
            $notice = $matches->first();
            if (! $notice) {
                return response()->json(['status' => 'pending']);
            }
            if (YapeDemoPayment::query()->where('notice_id', $notice->id)->exists()) {
                return response()->json(['status' => 'review']);
            }

            $invoice = Invoice::query()->lockForUpdate()->findOrFail($checkout->invoice_id);
            if (! YapeDemoPayment::eligible($invoice, $checkout->explicit_demo)
                || (int) $invoice->due_amount !== $checkout->amount_minor
                || (int) CompanySetting::getSetting('currency', $invoice->company_id) !== (int) $invoice->currency_id) {
                return response()->json(['status' => 'review']);
            }

            Company::query()->lockForUpdate()->findOrFail($invoice->company_id);
            $method = PaymentMethod::query()->firstOrCreate([
                'company_id' => $invoice->company_id,
                'name' => 'Yape',
                'type' => PaymentMethod::TYPE_GENERAL,
            ]);
            $numbering = app(PaymentNumberAssigner::class)->next(
                new Payment,
                (int) $invoice->company_id,
                (int) $invoice->customer_id,
                generateNumber: true,
            );

            $payment = app(PaymentService::class)->create([
                'company_id' => $invoice->company_id,
                'customer_id' => $invoice->customer_id,
                'currency_id' => $invoice->currency_id,
                'payment_date' => $now->toDateString(),
                'payment_number' => $numbering->number,
                'payment_method_id' => $method->id,
                'amount' => $checkout->amount_minor,
                'notes' => 'Aviso simulado de Yape. Sin transferencia de dinero.',
            ], [['invoice_id' => $invoice->id, 'amount' => $checkout->amount_minor]]);

            $checkout->update(['notice_id' => $notice->id, 'payment_id' => $payment->id]);

            return response()->json(['status' => 'confirmed', 'receipt_url' => $this->receiptUrl($checkout)]);
        }, 3);
    }

    public function receipt(string $token): Response
    {
        $checkout = $this->checkout($token);
        $payment = Payment::query()->findOrFail($checkout->payment_id);

        return $payment->getGeneratedPDFOrStream('payment')
            ->header('Content-Disposition', 'attachment; filename="recibo-de-pago.pdf"')
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function receiptUrl(YapeDemoPayment $checkout): ?string
    {
        return $checkout->payment_id
            ? URL::temporarySignedRoute('pgm.yape.receipt', now()->addMinutes(15), ['token' => $checkout->token])
            : null;
    }

    private function checkout(string $token, bool $lock = false): YapeDemoPayment
    {
        return YapeDemoPayment::query()->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($token);
    }

    private function digest(string $key, string $code): string
    {
        return hash_hmac('sha256', $key.':'.$code, (string) config('app.key'));
    }
}
