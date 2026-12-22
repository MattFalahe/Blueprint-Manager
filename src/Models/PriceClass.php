<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

class PriceClass extends Model
{
    protected $table = 'blueprint_price_classes';

    protected $fillable = ['programme_id', 'name', 'per_copy', 'per_run', 'max_runs', 'is_default'];

    protected $casts = [
        'programme_id' => 'integer',
        'per_copy' => 'float',
        'per_run' => 'float',
        'max_runs' => 'integer',
        'is_default' => 'boolean',
    ];
}
