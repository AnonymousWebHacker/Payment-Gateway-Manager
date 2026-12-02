<?php

namespace Modules\PaymentGatewayManager\Http;

use App\Domains\Sales\Models\Invoice;
use Illuminate\Http\Request;
use Modules\PaymentGatewayManager\CulqiPayments;
use Symfony\Component\HttpFoundation\Response;

final class CheckoutController
{
    public function show(Request $request, Invoice $invoice, CulqiPayments $payments): Response
    {
        abort_unless($payments->eligible($invoice), 404);

        return $this->page($invoice, $request);
    }

    public function create(CheckoutRequest $request, Invoice $invoice, CulqiPayments $payments): Response
    {
        abort_unless($payments->eligible($invoice), 404);

        $order = $payments->prepare($invoice, $request->validated());

        return $this->page($invoice, $request, [
            'key' => config('pgm-culqi.public_key'),
            'settings' => [
                'title' => 'Invoice '.(string) $invoice->invoice_number,
                'currency' => 'PEN',
                'amount' => (int) $order->amount,
                'order' => $order->provider_id,
            ],
            'client' => ['email' => $request->validated('email')],
        ]);
    }

    public function webhook(Request $request, CulqiPayments $payments): Response
    {
        abort_unless($payments->enabled(), 404);

        if ($request->input('type') === 'order.status.changed') {
            $data = $request->input('data');
            if (is_string($data)) {
                $data = json_decode($data, true);
            }
            $id = data_get($data, 'id');
            if (is_string($id)) {
                $payments->reconcile($id);
            }
        }

        return response()->noContent();
    }

    private function page(Invoice $invoice, Request $request, ?array $checkout = null): Response
    {
        return response()->view('paymentgatewaymanager::checkout', [
            'invoice' => $invoice,
            'action' => $request->fullUrl(),
            'checkout' => $checkout,
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
    }
}
