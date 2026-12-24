<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The managers' view of a library: originals, copies, what runs low and which
 * originals the corporation never bought.
 */
class StockService
{
    public const OK = 'ok';
    public const LOW = 'low';
    public const OUT = 'out';

    private const RANK = [self::OK => 0, self::LOW => 1, self::OUT => 2];

    /** Tech I and Structure Tech I. A type without a meta group is Tech I. */
    private const TECH_ONE = [1, 54];

    private const CATEGORY_BLUEPRINT = 9;

    public function __construct(private LibraryStockService $library, private BlueprintTreeService $tree)
    {
    }

    /**
     * One row per blueprint the corporation has an original of, holds copies of
     * or watches.
     */
    public function rows(int $corporationId, ?Programme $programme): array
    {
        $library = $this->library->library($corporationId);
        $tree = $this->tree->tree();
        $prices = $programme ? PriceList::forProgramme($programme, $tree) : null;
        $minimums = $programme ? new StockMinimums($programme, $prices) : null;

        $originals = DB::table('corporation_blueprints')
            ->where('corporation_id', $corporationId)
            ->where('runs', -1)
            ->groupBy('type_id')
            // A stack of unused originals carries its count, anything else a negative.
            ->selectRaw('type_id, SUM(CASE WHEN quantity > 1 THEN quantity ELSE 1 END) as held')
            ->pluck('held', 'type_id');

        $held = DB::table('blueprint_holds')
            ->where('corporation_id', $corporationId)
            ->where(fn ($hold) => $hold->where('kind', 'request')->orWhere('expires_at', '>', now()))
            ->pluck('item_id')
            ->flip();

        $types = collect($library['types'])->concat($library['unseen'])->keyBy('id');
        $formulas = array_flip($tree['formulas']);
        $watched = array_diff($minimums ? $minimums->watchedTypes() : [], $types->keys()->all());
        $names = DB::table('invTypes')->whereIn('typeID', $watched)->pluck('typeName', 'typeID');

        foreach ($watched as $id) {
            $types->put($id, ['id' => $id, 'name' => $names[$id] ?? '#' . $id, 'branch' => $tree['types'][$id] ?? 0, 'variants' => [], 'jobs' => []]);
        }

        return $types
            ->reject(fn ($type) => isset($formulas[$type['id']]))
            ->map(function ($type) use ($library, $originals, $held, $prices, $minimums) {
                $copies = array_filter($type['variants'], fn ($variant) => !$variant['original']);
                $free = $setAside = $busy = $runs = 0;

                foreach ($copies as $variant) {
                    $taken = count(array_filter($variant['items'], fn ($id) => $held->has($id)));
                    $free += $variant['free'] - $taken;
                    $setAside += $taken;
                    $busy += $variant['busy'];
                    $runs += ($variant['free'] - $taken) * $variant['runs'];
                }

                $master = $library['masters'][$type['id']] ?? null;
                $minimum = $minimums ? $minimums->of($type['id'], $master !== null) : 0;

                return [
                    'id' => $type['id'],
                    'name' => $type['name'],
                    'branch' => $type['branch'],
                    'class' => $prices ? ($prices->rates($type['id'])['class'] ?? null) : null,
                    'originals' => (int) ($originals[$type['id']] ?? 0),
                    'me' => $master['me'] ?? null,
                    'te' => $master['te'] ?? null,
                    'free' => $free,
                    'held' => $setAside,
                    'total' => $free + $setAside + $busy,
                    'runs' => $runs,
                    'copying' => array_sum(array_column(array_filter($type['jobs'], fn ($job) => $job['kind'] === 'copying'), 'copies')),
                    'minimum' => $minimum,
                    'own_minimum' => $minimums !== null && $minimums->isOwn($type['id']),
                    'status' => $minimum < 1 ? null : ($free < 1 ? self::OUT : ($free < $minimum ? self::LOW : self::OK)),
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }

    /**
     * Compare the stock with the last check. Returns what dropped since, which
     * is announced once. A blueprint seen for the first time is only noted, so
     * setting a minimum doesn't post everything that is already below it.
     */
    public function check(Programme $programme): array
    {
        $rows = collect($this->rows($programme->corporation_id, $programme))->whereNotNull('status')->keyBy('id');
        $before = DB::table('blueprint_stock_state')->where('programme_id', $programme->id)->pluck('status', 'type_id');
        $dropped = [];

        foreach ($rows as $id => $row) {
            $was = $before[$id] ?? null;

            if ($was === $row['status']) {
                continue;
            }

            DB::table('blueprint_stock_state')->updateOrInsert(
                ['programme_id' => $programme->id, 'type_id' => $id],
                ['status' => $row['status'], 'changed_at' => now(), 'updated_at' => now()]
            );

            if ($was !== null && self::RANK[$row['status']] > self::RANK[$was]) {
                $dropped[] = $row;
            }
        }

        DB::table('blueprint_stock_state')
            ->where('programme_id', $programme->id)
            ->whereIn('type_id', $before->keys()->diff($rows->keys()))
            ->delete();

        return $dropped;
    }

    public function short(Programme $programme): array
    {
        return array_values(array_filter(
            $this->rows($programme->corporation_id, $programme),
            fn ($row) => in_array($row['status'], [self::LOW, self::OUT], true)
        ));
    }

    /**
     * Market blueprints the corporation has no original of, on the branches its
     * programme picked or every Tech I one.
     *
     * @param  int[]|null  $visible  corporations whose library the reader can see
     */
    public function missing(int $corporationId, ?Programme $programme, ?array $visible): array
    {
        $tree = $this->tree->tree();
        $formulas = array_flip($tree['formulas']);
        $branches = $programme->baseline_groups ?? null;

        $owned = DB::table('corporation_blueprints')->where('corporation_id', $corporationId)->where('runs', -1)->distinct()->pluck('type_id')->flip();

        $missing = DB::table('invTypes')
            ->join('invGroups', 'invGroups.groupID', '=', 'invTypes.groupID')
            ->leftJoin('invMetaTypes', 'invMetaTypes.typeID', '=', 'invTypes.typeID')
            ->where('invGroups.categoryID', self::CATEGORY_BLUEPRINT)
            ->where('invTypes.published', true)
            ->whereNotNull('invTypes.marketGroupID')
            ->where(fn ($meta) => $meta->whereNull('invMetaTypes.metaGroupID')->orWhereIn('invMetaTypes.metaGroupID', self::TECH_ONE))
            ->orderBy('invTypes.typeName')
            ->pluck('invTypes.typeName', 'invTypes.typeID')
            ->reject(fn ($name, $id) => $owned->has($id) || isset($formulas[$id]))
            ->filter(fn ($name, $id) => $branches === null || $this->isUnder($tree, $id, $branches));

        $holders = $this->holders($missing->keys(), $corporationId, $visible);

        return $missing->map(fn ($name, $id) => [
            'id' => $id,
            'name' => $name,
            'branch' => $tree['types'][$id] ?? 0,
            'path' => implode(' > ', $this->path($tree, $id)),
            'held_by' => $holders[$id] ?? [],
        ])->values()->all();
    }

    private function holders(Collection $typeIds, int $corporationId, ?array $visible): array
    {
        return DB::table('corporation_blueprints')
            ->join('corporation_infos', 'corporation_infos.corporation_id', '=', 'corporation_blueprints.corporation_id')
            ->where('corporation_blueprints.runs', -1)
            ->where('corporation_blueprints.corporation_id', '<>', $corporationId)
            ->when($visible !== null, fn ($query) => $query->whereIn('corporation_blueprints.corporation_id', $visible))
            ->whereIn('corporation_blueprints.type_id', $typeIds)
            ->distinct()
            ->get(['corporation_blueprints.type_id', 'corporation_infos.name'])
            ->groupBy('type_id')
            ->map(fn ($rows) => $rows->pluck('name')->sort()->values()->all())
            ->all();
    }

    private function isUnder(array $tree, int $typeId, array $branches): bool
    {
        return array_intersect(array_keys($this->path($tree, $typeId)), $branches) !== [];
    }

    /**
     * @return array<int, string> branch => name, from the top down
     */
    private function path(array $tree, int $typeId): array
    {
        $path = [];

        for ($id = $tree['types'][$typeId] ?? null; $id !== null && isset($tree['branches'][$id]); $id = $tree['branches'][$id]['parent']) {
            $path = [$id => $tree['branches'][$id]['name']] + $path;
        }

        return $path;
    }
}
