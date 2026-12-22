<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

class BasketLine extends Model
{
    /** Copies the library already has. */
    public const STOCK = 'stock';

    /** Copies to be made. */
    public const ORDER = 'order';

    protected $table = 'blueprint_basket_lines';

    protected $fillable = ['order_id', 'type_id', 'source', 'quantity', 'runs', 'me', 'te'];

    protected $casts = [
        'order_id' => 'integer',
        'type_id' => 'integer',
        'quantity' => 'integer',
        'runs' => 'integer',
        'me' => 'integer',
        'te' => 'integer',
    ];
}
