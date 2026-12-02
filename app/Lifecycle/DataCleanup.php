<?php

namespace Modules\PaymentGatewayManager\Lifecycle;

use InvoiceShelf\Modules\Contracts\DataCleanup as DataCleanupContract;

final class DataCleanup implements DataCleanupContract
{
    public function cleanup(): void
    {
        // The migration removes the order table. Recorded payments belong to InvoiceShelf.
    }
}
