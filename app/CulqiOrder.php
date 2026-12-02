<?php

namespace Modules\PaymentGatewayManager;

use Illuminate\Database\Eloquent\Model;

final class CulqiOrder extends Model
{
    protected $table = 'pgm_culqi_orders';

    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;
}
