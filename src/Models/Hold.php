<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One copy set aside. A basket's hold past its time no longer counts, whether
 * or not the row is still there, so nothing waits for a clean-up to run.
 */
class Hold extends Model
{
    public const BASKET = 'basket';
    public const REQUEST = 'request';

    /** Handed over, but SeAT's blueprint list still has it. */
    public const GONE = 'gone';

    protected $table = 'blueprint_holds';

    protected $guarded = ['id'];

    protected $casts = [
        'item_id' => 'integer',
        'corporation_id' => 'integer',
        'type_id' => 'integer',
        'order_id' => 'integer',
        'line_id' => 'integer',
        'user_id' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function scopeCounting($query)
    {
        return $query->where(fn ($hold) => $hold->whereIn('kind', [self::REQUEST, self::GONE])->orWhere('expires_at', '>', now()));
    }

    public function scopeExpired($query)
    {
        return $query->where('kind', self::BASKET)->where('expires_at', '<=', now());
    }
}
