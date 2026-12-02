<?php

namespace Modules\PaymentGatewayManager;

use Illuminate\Database\Eloquent\Model;

final class YapeTestNotice extends Model
{
    protected $table = 'pgm_yape_test_notices';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'amount_minor', 'occurred_at', 'code_digest'];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
        ];
    }
}
