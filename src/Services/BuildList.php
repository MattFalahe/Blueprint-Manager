<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;

/**
 * Every copy it takes to build something, down to the last component that has a
 * blueprint: what the library has free first, copies to be made for the rest.
 *
 * Structure and rig bonuses are left out, so a list can ask for a little more
 * than a well-rigged structure needs.
 */
class BuildList
{
    public function __construct(
        private Recipes $recipes,
        private LibraryStockService $stock,
        private BlueprintTreeService $tree
    ) {
    }

    /**
     * @param  int  $me  what the finished item's own copy is expected to have
     * @param  int  $partsMe  the same for everything under it
     * @param  int[]  $skip  blueprints the member has or doesn't need, with whatever only they need
     */
    public function plan(int $corporationId, int $typeId, int $units, ?int $me, int $partsMe, array $skip = []): array
    {
        if ($this->recipes->of($typeId) === null) {
            throw Refused::because('no_recipe');
        }

        $programme = Programme::ofCorporation($corporationId);
        $prices = PriceList::forProgramme($programme, $this->tree->tree());
        $order = $this->inBuildOrder($typeId);
        $free = $this->stock->freeCopies($corporationId, $order);
        $me ??= $this->bestLevel($corporationId, $typeId, $free[$typeId] ?? [], $programme);

        $needed = [$this->recipes->of($typeId)['product'] => $units];
        $reacted = [];
        $lines = [];

        foreach ($order as $blueprint) {
            $recipe = $this->recipes->of($blueprint);
            $runs = (int) ceil(($needed[$recipe['product']] ?? 0) / $recipe['amount']);

            // Only something skipped needed it.
            if ($runs === 0) {
                continue;
            }

            $skipped = in_array($blueprint, $skip, true);
            $expected = $blueprint === $typeId ? $me : $partsMe;
            $master = $this->stock->orderable($corporationId, $blueprint, $programme->order_scope ?? Programme::ORDER_SHOWN);
            $most = min(array_filter([$recipe['max'], $prices->rates($blueprint)['max_runs'] ?? null]) ?: [$runs]);

            [$picked, $jobs, $missing] = $skipped ? [[], [], 0] : $this->pick($runs, $expected, $free[$blueprint] ?? [], $master, $most);
            $best = max(array_column($free[$blueprint] ?? [], 'me') ?: [$expected]);

            $lines[] = [
                'type_id' => $blueprint,
                'runs' => $runs,
                'skipped' => $skipped,
                'missing' => $missing,
                // Why nothing was picked although there are copies.
                'best' => $missing > 0 && $best < $expected ? $best : null,
                'copies' => array_map(fn ($copy) => $copy + [
                    'price' => $prices->price($blueprint, $copy['quantity'], $copy['runs'], $copy['me'], $copy['te']),
                    'copying' => $copy['source'] === BasketLine::ORDER ? $this->recipes->copyTime($blueprint, $copy['runs'], $copy['quantity']) : null,
                ], $picked),
            ];

            if ($skipped) {
                continue;
            }

            if ($missing > 0) {
                array_push($jobs, [intdiv($missing, $most), $most, $expected], [1, $missing % $most, $expected]);
            }

            foreach ($this->materials($recipe, $jobs) as $material => $amount) {
                $needed[$material] = ($needed[$material] ?? 0) + $amount;

                if ($this->recipes->blueprintFor($material) === null && $this->recipes->isReacted($material)) {
                    $reacted[$material] = true;
                }
            }
        }

        return $this->described($lines, array_keys($reacted), $typeId, $me);
    }

    /**
     * Cover the runs with free copies at the expected ME or better, and have
     * the rest made.
     *
     * @param  array<int, array{me: int, te: int, runs: int, free: int}>  $free
     * @return array{0: array<int, array>, 1: array<int, array{0: int, 1: int, 2: int}>, 2: int}
     *         the copies, the jobs they run as (how many, runs, ME), and the runs nothing covers
     */
    private function pick(int $runs, int $expected, array $free, ?array $master, int $most): array
    {
        $free = array_values(array_filter($free, fn ($copy) => $copy['me'] >= $expected));
        usort($free, fn ($a, $b) => [$a['runs'], -$a['me'], -$a['te']] <=> [$b['runs'], -$b['me'], -$b['te']]);
        $copies = [];
        $jobs = [];

        $use = function (array $copy, string $source, int $quantity, int $runsEach) use (&$copies, &$jobs, $expected) {
            $key = implode(':', [$source, $copy['me'], $copy['te'], $copy['runs']]);
            $copies[$key] ??= ['source' => $source, 'quantity' => 0] + array_intersect_key($copy, ['runs' => 1, 'me' => 1, 'te' => 1]);
            $copies[$key]['quantity'] += $quantity;
            $jobs[] = [$quantity, $runsEach, min($expected, $copy['me'])];
        };

        if ($master !== null) {
            // A copy that is enough on its own, the smallest first so the big
            // ones stay for whoever needs them. A pile of small ones would mean
            // a job each, so a new copy is better than that.
            foreach ([[intdiv($runs, $most), $most], [1, $runs % $most]] as [$count, $each]) {
                foreach ($each === 0 ? [] : array_keys($free) as $at) {
                    $take = $free[$at]['runs'] < $each ? 0 : min($count, $free[$at]['free']);

                    if ($take > 0) {
                        $use($free[$at], BasketLine::STOCK, $take, $each);
                        $free[$at]['free'] -= $take;
                        $count -= $take;
                    }
                }

                if ($count > 0 && $each > 0) {
                    $use($master + ['runs' => $each], BasketLine::ORDER, $count, $each);
                }
            }

            return [array_values($copies), $jobs, 0];
        }

        // Nothing can be made, so whatever is there has to do.
        while ($runs > 0 && $free !== []) {
            $enough = array_key_first(array_filter($free, fn ($copy) => $copy['runs'] >= $runs));
            $at = $enough ?? array_key_last($free);
            $take = $enough !== null ? 1 : min($free[$at]['free'], intdiv($runs, $free[$at]['runs']));
            $each = min($runs, $free[$at]['runs']);

            $use($free[$at], BasketLine::STOCK, $take, $each);
            $runs -= $take * $each;
            unset($free[$at]);
        }

        return [array_values($copies), $jobs, $runs];
    }

    /**
     * What the jobs use up. EVE rounds up per job.
     *
     * @return array<int, int> type => amount
     */
    private function materials(array $recipe, array $jobs): array
    {
        $used = [];

        foreach ($recipe['materials'] as $material => $each) {
            $used[$material] = 0;

            foreach ($jobs as [$count, $runs, $me]) {
                $used[$material] += $runs === 0 ? 0 : $count * max($runs, (int) ceil(round($runs * $each * (100 - $me) / 100, 2)));
            }
        }

        return $used;
    }

    /**
     * The blueprint and all those under it, each one after everything that
     * needs it, so its runs are known by the time its turn comes.
     *
     * @return int[]
     */
    private function inBuildOrder(int $typeId): array
    {
        $done = [];
        $visit = function (int $blueprint) use (&$visit, &$done) {
            if (array_key_exists($blueprint, $done)) {
                return;
            }
            // Marked before going down, so data that loops can't.
            $done[$blueprint] = false;

            foreach (array_keys($this->recipes->of($blueprint)['materials']) as $material) {
                if (($part = $this->recipes->blueprintFor($material)) !== null) {
                    $visit($part);
                }
            }

            unset($done[$blueprint]);
            $done[$blueprint] = true;
        };
        $visit($typeId);

        return array_reverse(array_keys($done));
    }

    /** The best ME among the free copies of the blueprint itself, else what a new copy would have. */
    private function bestLevel(int $corporationId, int $typeId, array $free, ?Programme $programme): int
    {
        $master = $this->stock->orderable($corporationId, $typeId, $programme->order_scope ?? Programme::ORDER_SHOWN);

        return max(array_column($free, 'me') ?: [$master['me'] ?? 0]);
    }

    private function described(array $lines, array $reacted, int $typeId, int $me): array
    {
        $names = DB::table('invTypes')->whereIn('typeID', array_merge(array_column($lines, 'type_id'), $reacted))->pluck('typeName', 'typeID');
        $lines = array_map(fn ($line) => ['name' => $names[$line['type_id']] ?? '#' . $line['type_id']] + $line, $lines);

        usort($lines, fn ($a, $b) => [$b['type_id'] === $typeId] <=> [$a['type_id'] === $typeId] ?: strnatcasecmp($a['name'], $b['name']));

        $copies = array_merge(...array_column($lines, 'copies'));
        $prices = array_column($copies, 'price');

        return [
            'me' => $me,
            'lines' => $lines,
            'copies' => array_sum(array_column($copies, 'quantity')),
            'total' => in_array(null, $prices, true) ? null : (float) array_sum($prices),
            'reacted' => collect($reacted)->map(fn ($id) => $names[$id] ?? '#' . $id)->sort()->values()->all(),
        ];
    }
}
