<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    protected $fillable = ['feature', 'model', 'input_tokens', 'output_tokens', 'grounded', 'cost_usd', 'ok', 'ip_hash'];

    protected $casts = [
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'grounded' => 'boolean',
        'ok' => 'boolean',
        'cost_usd' => 'float',
    ];
}
