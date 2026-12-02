<?php

namespace Modules\PaymentGatewayManager;

use Illuminate\Database\Eloquent\Model;

final class YapePilotSettings extends Model
{
    public const ID = 1;

    protected $table = 'pgm_yape_pilot_settings';

    public $incrementing = false;

    public $timestamps = false;

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
