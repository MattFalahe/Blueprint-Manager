<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;
use Seat\Eveapi\Models\Character\CharacterInfo;
use Seat\Eveapi\Models\Corporation\CorporationInfo;

/**
 * A member's basket, and the request it becomes once sent.
 */
class Order extends Model
{
    public const BASKET = 'basket';
    public const SENT = 'sent';
    public const APPROVED = 'approved';
    public const COPYING = 'copying';
    public const READY = 'ready';
    public const CONTRACT_SENT = 'contract_sent';
    public const DELIVERED = 'delivered';
    public const REJECTED = 'rejected';
    public const CANCELLED = 'cancelled';

    /** The user id of an order from someone without a SeAT account. */
    public const GUEST = 0;

    /** Sent and not over yet. */
    public const OPEN = [self::SENT, self::APPROVED, self::COPYING, self::READY, self::CONTRACT_SENT];

    /** What an ordered copy still has to be made in. */
    public const MAKING = [self::APPROVED, self::COPYING];

    protected $table = 'blueprint_orders';

    protected $guarded = ['id'];

    protected $casts = [
        'programme_id' => 'integer',
        'corporation_id' => 'integer',
        'user_id' => 'integer',
        'character_id' => 'integer',
        'guest_corporation_id' => 'integer',
        'destination_id' => 'integer',
        'destination_location_id' => 'integer',
        'hauling_fee' => 'float',
        'total' => 'float',
        'contract_id' => 'integer',
        'flags_json' => 'array',
        'cancelled_lines' => 'array',
        'from_shop' => 'boolean',
        'sent_at' => 'datetime',
        'approved_at' => 'datetime',
        'ready_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function programme()
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }

    public function corporation()
    {
        return $this->belongsTo(CorporationInfo::class, 'corporation_id', 'corporation_id');
    }

    public function character()
    {
        return $this->belongsTo(CharacterInfo::class, 'character_id', 'character_id');
    }

    public function isGuest(): bool
    {
        return $this->user_id === self::GUEST;
    }

    /** SeAT may never have heard of who a guest orders for. */
    public function requester(): string
    {
        return $this->guest_name ?? $this->character->name ?? 'Unknown';
    }

    /** The lines of a sent request. */
    public function lines()
    {
        return $this->hasMany(BlueprintRequest::class, 'order_id')->orderBy('id');
    }

    /** The lines of a basket. */
    public function basketLines()
    {
        return $this->hasMany(BasketLine::class, 'order_id')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return in_array($this->stage, self::OPEN, true);
    }
}
