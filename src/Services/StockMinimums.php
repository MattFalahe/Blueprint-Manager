<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;

/**
 * The fewest free copies a programme wants of each blueprint: the blueprint's
 * own number, else its price class's. A class number only counts for blueprints
 * the corporation can copy, so an invented copy that ran out is not chased.
 */
final class StockMinimums
{
    /** @var array<int, int> */
    private array $byClass = [];

    /** @var array<int, int> */
    private array $byType = [];

    public function __construct(Programme $programme, private PriceList $prices)
    {
        foreach (DB::table('blueprint_stock_thresholds')->where('programme_id', $programme->id)->get() as $row) {
            if ($row->type_id !== null) {
                $this->byType[(int) $row->type_id] = (int) $row->minimum;
            } else {
                $this->byClass[(int) $row->class_id] = (int) $row->minimum;
            }
        }
    }

    /** Zero means the blueprint isn't watched. */
    public function of(int $typeId, bool $hasOriginal): int
    {
        if (isset($this->byType[$typeId])) {
            return $this->byType[$typeId];
        }

        if (!$hasOriginal || $this->byClass === []) {
            return 0;
        }

        return $this->byClass[$this->prices->classOf($typeId)] ?? 0;
    }

    public function isOwn(int $typeId): bool
    {
        return isset($this->byType[$typeId]);
    }

    /** @return int[] */
    public function watchedTypes(): array
    {
        return array_keys($this->byType);
    }
}
