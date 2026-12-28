<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;
use Seat\Eveapi\Models\Corporation\CorporationInfo;

/**
 * How one corporation runs its library. A corporation without one still takes
 * requests, for free and without contract checks.
 */
class Programme extends Model
{
    public const ISSUER_CORPORATION = 'corporation';
    public const ISSUER_CHARACTER = 'character';

    public const ORDER_NONE = 'none';
    public const ORDER_SHOWN = 'shown';
    public const ORDER_ALL = 'all';

    public const DEFAULT_HOLD_MINUTES = 30;

    /** Steps a requester can be told about in private. */
    public const DM_EVENTS = ['approved', 'rejected', 'ready', 'contract_sent', 'fulfilled'];

    protected $table = 'blueprint_programmes';

    protected $fillable = [
        'corporation_id',
        'enabled',
        'charges',
        'contract_issuer',
        'issuer_character_id',
        'order_scope',
        'hold_minutes',
        'price_step',
        'cheapest_percent',
        'baseline_groups',
        'dm_events',
        'shop_enabled',
        'shop_slug',
        'shop_title',
        'shop_text',
        'shop_shelves',
        'shop_groups',
    ];

    protected $attributes = [
        'enabled' => true,
        'charges' => false,
        'contract_issuer' => self::ISSUER_CORPORATION,
        'order_scope' => self::ORDER_SHOWN,
        'hold_minutes' => self::DEFAULT_HOLD_MINUTES,
        'price_step' => 1000,
        'cheapest_percent' => 50,
        'shop_enabled' => false,
    ];

    protected $casts = [
        'corporation_id' => 'integer',
        'enabled' => 'boolean',
        'charges' => 'boolean',
        'issuer_character_id' => 'integer',
        'hold_minutes' => 'integer',
        'price_step' => 'integer',
        'cheapest_percent' => 'float',
        'baseline_groups' => 'array',
        'dm_events' => 'array',
        'shop_enabled' => 'boolean',
        'shop_shelves' => 'array',
        'shop_groups' => 'array',
    ];

    public static function ofCorporation(int $corporationId): ?self
    {
        return static::where('corporation_id', $corporationId)->first();
    }

    /** A stopped programme takes no orders, so its shop is closed too. */
    public function shopIsOpen(): bool
    {
        return $this->enabled && $this->shop_enabled && $this->shop_slug !== null;
    }

    public function corporation()
    {
        return $this->belongsTo(CorporationInfo::class, 'corporation_id', 'corporation_id');
    }

    public function classes()
    {
        return $this->hasMany(PriceClass::class, 'programme_id')->orderBy('name');
    }
}
