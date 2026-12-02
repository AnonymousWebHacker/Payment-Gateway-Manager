<?php

namespace Modules\PaymentGatewayManager\Console;

use Illuminate\Console\Command;
use Modules\PaymentGatewayManager\CulqiOrder;
use Modules\PaymentGatewayManager\CulqiPayments;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CulqiReconcile extends Command
{
    protected $signature = 'culqi:test-reconcile {order : Culqi test order ID}';

    protected $description = 'Verify a test order with Culqi and report its reconciliation status';

    public function handle(CulqiPayments $payments): int
    {
        try {
            $payments->reconcile($this->argument('order'));
        } catch (HttpException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $status = $payments->enabled()
            ? CulqiOrder::query()->where('provider_id', $this->argument('order'))
                ->where('company_id', config('pgm-culqi.company_id'))->value('status')
            : null;
        $this->line($status ?? 'Test order unavailable.');

        return $status === 'recorded' ? self::SUCCESS : self::FAILURE;
    }
}
