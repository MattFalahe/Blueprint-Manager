<?php

namespace BlueprintManager\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A place a programme hands copies over: where they are picked up, or where
 * it hauls them for a fee.
 */
class Destination extends Model
{
    public const PICKUP = 'pickup';
    public const DELIVERY = 'delivery';

    protected $table = 'blueprint_destinations';

    protected $fillable = ['programme_id', 'name', 'kind', 'fee', 'location_type', 'location_id'];

    protected $attributes = ['kind' => self::DELIVERY, 'fee' => 0];

    protected $casts = [
        'programme_id' => 'integer',
        'fee' => 'float',
        'location_id' => 'integer',
    ];

    /** Pickups first, as they cost nothing. */
    public function scopeOfProgramme($query, int $programmeId)
    {
        return $query->where('programme_id', $programmeId)->orderByRaw("kind = 'pickup' DESC")->orderBy('name');
    }

    public function shown(): array
    {
        return $this->only(['id', 'name', 'kind', 'fee', 'location_type']);
    }
}
