<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\PriceClass;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;

/**
 * What a programme asks for a copy:
 *
 *   copies x (per copy + runs x per run) x ME percent x TE percent
 *
 * A blueprint's own prices come first, then the class on the closest branch
 * above it in the blueprint tree, then the default class. With none of them it
 * has no price, which reads as "price on request" and never as free.
 *
 * Copies are free while the programme doesn't charge, and without a programme.
 */
final class PriceList
{
    public const TOP_ME = 10;
    public const TOP_TE = 20;

    /**
     * @param  array<int, array>  $classes   class id => name, per_copy, per_run, max_runs, is_default
     * @param  array<int, int>    $branches  market group => class id
     * @param  array<int, array>  $own       type id => per_copy, per_run, max_runs
     * @param  array<string, array<int, float>>  $levels  me|te => level => percent
     * @param  array  $tree  BlueprintTreeService::tree()
     */
    public function __construct(
        private array $classes,
        private array $branches,
        private array $own,
        private array $levels,
        private float $cheapest,
        private int $step,
        private array $tree,
        private bool $free = false
    ) {
    }

    public static function forProgramme(?Programme $programme, array $tree): self
    {
        if ($programme === null) {
            return new self([], [], [], [], 0, 1, $tree, true);
        }

        $classes = PriceClass::where('programme_id', $programme->id)->get()
            ->mapWithKeys(fn ($class) => [(int) $class->id => $class->only(['name', 'per_copy', 'per_run', 'max_runs', 'is_default'])])
            ->all();

        $branches = DB::table('blueprint_price_class_groups')
            ->where('programme_id', $programme->id)
            ->pluck('class_id', 'market_group_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $own = DB::table('blueprint_price_overrides')->where('programme_id', $programme->id)->get()
            ->mapWithKeys(fn ($row) => [(int) $row->type_id => [
                'per_copy' => (float) $row->per_copy,
                'per_run' => (float) $row->per_run,
                'max_runs' => $row->max_runs === null ? null : (int) $row->max_runs,
            ]])
            ->all();

        $levels = ['me' => [], 'te' => []];
        foreach (DB::table('blueprint_level_multipliers')->where('programme_id', $programme->id)->get() as $row) {
            $levels[$row->kind][(int) $row->level] = (float) $row->percent;
        }

        return new self($classes, $branches, $own, $levels, $programme->cheapest_percent, $programme->price_step, $tree, !$programme->charges);
    }

    public function isFree(): bool
    {
        return $this->free;
    }

    /**
     * @return array{per_copy: float, per_run: float, max_runs: int|null, class_id: int|null, class: string|null, own: bool}|null
     */
    public function rates(int $typeId): ?array
    {
        $classId = $this->classOf($typeId);
        $class = $classId === null ? null : $this->classes[$classId];
        $own = $this->own[$typeId] ?? null;
        $prices = $own ?? $class;

        if ($prices === null) {
            return null;
        }

        return [
            'per_copy' => (float) $prices['per_copy'],
            'per_run' => (float) $prices['per_run'],
            'max_runs' => $prices['max_runs'] ?? null,
            'class_id' => $classId,
            'class' => $class['name'] ?? null,
            'own' => $own !== null,
        ];
    }

    public function classOf(int $typeId): ?int
    {
        $branch = $this->tree['types'][$typeId] ?? null;

        while ($branch !== null && isset($this->tree['branches'][$branch])) {
            $classId = $this->branches[$branch] ?? null;

            if ($classId !== null && isset($this->classes[$classId])) {
                return $classId;
            }

            $branch = $this->tree['branches'][$branch]['parent'];
        }

        foreach ($this->classes as $id => $class) {
            if ($class['is_default']) {
                return $id;
            }
        }

        return null;
    }

    /**
     * Percent of the full price at a level.
     */
    public function percent(string $kind, int $level): float
    {
        $top = $kind === 'me' ? self::TOP_ME : self::TOP_TE;
        $level = max(0, min($top, $level));

        // TE moves in twos.
        if ($kind === 'te') {
            $level -= $level % 2;
        }

        return $this->levels[$kind][$level] ?? self::onLine($this->cheapest, $level, $top);
    }

    public static function onLine(float $cheapest, int $level, int $top): float
    {
        return round($cheapest + (100 - $cheapest) * $level / $top, 2);
    }

    public function price(int $typeId, int $copies, int $runs, int $me, int $te): ?float
    {
        if ($this->free) {
            return 0.0;
        }

        $rates = $this->rates($typeId);

        if ($rates === null) {
            return null;
        }

        $full = $rates['per_copy'] + $runs * $rates['per_run'];

        // One copy is rounded, not the sum, so two copies cost twice what one shows.
        return $copies * $this->round($full * $this->percent('me', $me) / 100 * $this->percent('te', $te) / 100);
    }

    private function round(float $price): float
    {
        if ($this->step <= 1 || $price <= 0) {
            return round($price, 2);
        }

        // Something with a price never rounds down to free.
        return max(1, round($price / $this->step)) * $this->step;
    }
}
