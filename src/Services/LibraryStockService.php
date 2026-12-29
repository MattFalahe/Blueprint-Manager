<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\BlueprintContainerConfig;
use BlueprintManager\Models\BlueprintDetectionSettings;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Programme;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What a corporation's library holds.
 *
 * Copies count when they sit in a container a rule names, or anywhere in a
 * hangar division picked in Settings. A rule gives them their shelf; the rest
 * are unsorted. Originals are the masters: they only show when their container
 * has a rule, so picking a division never puts them on display.
 *
 * A blueprint is an asset with the same item_id, and that asset's location is
 * the container. corporation_blueprints has a location too, but for a blueprint
 * inside a container it can be the office instead.
 */
class LibraryStockService
{
    private const ACTIVITY_TE = 3;
    private const ACTIVITY_ME = 4;
    private const ACTIVITY_COPY = 5;

    /** ESI's statuses for a job that still holds its blueprint. */
    private const RUNNING_JOBS = ['active', 'paused', 'ready'];

    private BlueprintTreeService $treeService;

    /** The library read last, by cache key. One request asks for the same one many times. */
    private array $loaded = [];

    public function __construct(BlueprintTreeService $treeService, private Recipes $recipes)
    {
        $this->treeService = $treeService;
    }

    /**
     * The library as one user sees it: what others hold taken off, what they
     * hold themselves marked, prices and what can be ordered added.
     */
    public function page(int $corporationId, int $userId): array
    {
        $library = $this->library($corporationId);
        $programme = Programme::ofCorporation($corporationId);
        $scope = $programme->order_scope ?? Programme::ORDER_SHOWN;
        $prices = PriceList::forProgramme($programme, $this->treeService->tree());
        $assemblies = array_flip($this->recipes->assemblies());
        $minimums = $programme ? new StockMinimums($programme, $prices) : null;
        $holds = Hold::counting()->where('corporation_id', $corporationId)->get(['item_id', 'kind', 'user_id'])->keyBy('item_id');

        $types = $scope === Programme::ORDER_ALL ? array_merge($library['types'], $library['unseen']) : $library['types'];

        foreach ($types as &$type) {
            $master = $this->master($library, $type['id'], $type['variants'], $scope);
            $rates = $prices->rates($type['id']);
            $free = 0;

            foreach ($type['variants'] as &$variant) {
                if (!$variant['original']) {
                    $variant = $this->countHolds($variant, $holds, $userId);
                    $variant['price'] = $prices->price($type['id'], 1, $variant['runs'], $variant['me'], $variant['te']);
                    $free += $variant['free'];
                }
                unset($variant['items']);
            }
            unset($variant);

            $type['order'] = $master === null ? null : [
                'me' => $master['me'],
                'te' => $master['te'],
                'max' => min(array_filter([$rates['max_runs'] ?? null, $this->recipes->mostRuns($type['id'])]) ?: [null]),
                'copying' => $this->recipes->copyTime($type['id'], 1),
                'per_copy' => $rates['per_copy'] ?? null,
                'per_run' => $rates['per_run'] ?? null,
                'percent' => $rates ? $prices->percent('me', $master['me']) * $prices->percent('te', $master['te']) / 100 : null,
            ];
            $type['parts'] = isset($assemblies[$type['id']]);
            $type['low'] = $minimums !== null && $free < $minimums->of($type['id'], isset($library['masters'][$type['id']]));
        }
        unset($type);

        // The tree needs the branches of everything on the page.
        $branches = $library['branches'];
        if ($scope === Programme::ORDER_ALL) {
            $branches += $library['unseen_branches'];
        }

        return [
            'shelves' => $library['shelves'],
            'branches' => $branches,
            'types' => $types,
            'divisions_picked' => $library['divisions_picked'],
            'free' => $prices->isFree(),
            'programme' => $programme ? ['open' => $programme->enabled, 'step' => $programme->price_step] : null,
        ];
    }

    private function countHolds(array $variant, Collection $holds, int $userId): array
    {
        $held = ['mine' => 0, 'baskets' => 0, 'pending' => 0];

        foreach ($variant['items'] as $itemId) {
            $hold = $holds->get($itemId);

            if ($hold === null) {
                continue;
            }

            $held[$hold->kind === Hold::REQUEST ? 'pending' : ($hold->user_id === $userId ? 'mine' : 'baskets')]++;
        }

        $variant['free'] -= array_sum($held);

        // Nearly all are zero, and a library has thousands of these lines.
        return $variant + array_filter($held);
    }

    /**
     * Every free copy with these levels and runs, on whichever shelf. A held
     * copy is still listed; the caller decides whose holds matter.
     *
     * @return int[] item ids
     */
    public function copies(int $corporationId, int $typeId, int $me, int $te, int $runs): array
    {
        $items = [];

        foreach ($this->library($corporationId)['types'] as $type) {
            if ($type['id'] !== $typeId) {
                continue;
            }

            foreach ($type['variants'] as $variant) {
                if (!$variant['original'] && $variant['me'] === $me && $variant['te'] === $te && $variant['runs'] === $runs) {
                    $items = array_merge($items, $variant['items']);
                }
            }
        }

        return $items;
    }

    /**
     * The copies nobody holds, one entry for each ME, TE and runs.
     *
     * @param  int[]  $typeIds
     * @return array<int, array<int, array{me: int, te: int, runs: int, free: int}>>
     */
    public function freeCopies(int $corporationId, array $typeIds): array
    {
        $held = array_flip(Hold::counting()->where('corporation_id', $corporationId)->whereIn('type_id', $typeIds)->pluck('item_id')->all());
        $free = [];

        foreach ($this->library($corporationId)['types'] as $type) {
            if (!in_array($type['id'], $typeIds, true)) {
                continue;
            }

            foreach ($type['variants'] as $variant) {
                $count = $variant['original'] ? 0 : count(array_diff_key(array_flip($variant['items']), $held));

                if ($count > 0) {
                    $key = $variant['me'] . ':' . $variant['te'] . ':' . $variant['runs'];
                    $free[$type['id']][$key] ??= ['me' => $variant['me'], 'te' => $variant['te'], 'runs' => $variant['runs'], 'free' => 0];
                    $free[$type['id']][$key]['free'] += $count;
                }
            }
        }

        return array_map('array_values', $free);
    }

    /**
     * The original copies would be made from, or null when members can't order
     * this blueprint.
     *
     * @return array{me: int, te: int}|null
     */
    public function orderable(int $corporationId, int $typeId, string $scope): ?array
    {
        $library = $this->library($corporationId);
        $position = array_search($typeId, array_column($library['types'], 'id'), true);

        return $this->master($library, $typeId, $position === false ? [] : $library['types'][$position]['variants'], $scope);
    }

    /**
     * Copies on show don't mean the original is. Unless the programme offers
     * every original, one the library hides must not show here either, nor
     * lend its levels to a worse one that is on show.
     *
     * @return array{me: int, te: int}|null
     */
    private function master(array $library, int $typeId, array $variants, string $scope): ?array
    {
        if ($scope === Programme::ORDER_NONE || !isset($library['masters'][$typeId])) {
            return null;
        }

        if ($scope === Programme::ORDER_ALL) {
            return $library['masters'][$typeId];
        }

        $shown = array_map(
            fn ($variant) => ['me' => $variant['me'], 'te' => $variant['te']],
            array_filter($variants, fn ($variant) => $variant['original'])
        );

        return $shown === [] ? null : max($shown);
    }

    /**
     * The whole library, before anyone's holds.
     *
     * `shelves` are names, and a variant points at one by position (null is
     * unsorted). `branches` are the parts of the blueprint tree the types sit in.
     * `masters` are the best original of every type the corporation owns, shown
     * or not, and `unseen` the types it owns an original of but shows nothing of:
     * neither may reach the browser unless the programme says so.
     */
    public function library(int $corporationId): array
    {
        $rules = BlueprintContainerConfig::inMatchOrder($corporationId);
        $divisions = BlueprintDetectionSettings::pickedDivisions($corporationId);

        if (!config('blueprint-manager.cache.enabled', true)) {
            return $this->build($corporationId, $rules, $divisions);
        }

        $key = $this->cacheKey($corporationId, $rules, $divisions);

        if (!isset($this->loaded[$key])) {
            $this->loaded = [$key => Cache::remember(
                $key,
                max(1, (int) config('blueprint-manager.cache.ttl', 300)),
                fn () => $this->build($corporationId, $rules, $divisions)
            )];
        }

        return $this->loaded[$key];
    }

    /**
     * Changes with the settings, each blueprint sync and each delivery, so none
     * has to wait for the cache to run out. Moves between containers and new jobs do.
     */
    private function cacheKey(int $corporationId, Collection $rules, ?array $divisions): string
    {
        $synced = DB::table('corporation_blueprints')
            ->where('corporation_id', $corporationId)
            ->selectRaw('COUNT(*) as held, MAX(updated_at) as changed')
            ->first();

        $state = [
            $synced->held,
            $synced->changed,
            Hold::where('corporation_id', $corporationId)->where('kind', Hold::GONE)->orderBy('item_id')->pluck('item_id')->all(),
            $divisions,
            $rules->map(fn ($rule) => [
                $rule->container_name,
                $rule->match_type,
                $rule->display_category,
                $rule->enabled,
            ])->all(),
        ];

        return 'blueprint-manager:library:2:' . $corporationId . ':' . md5(json_encode($state));
    }

    private function build(int $corporationId, Collection $rules, ?array $divisions): array
    {
        $containers = $this->namedContainers($corporationId, $rules);
        $jobs = $this->runningJobs($corporationId);
        $jobByBlueprint = $jobs->keyBy('blueprint_id');

        $held = [];
        $levels = [];
        $masters = [];
        $formulas = array_flip($this->treeService->tree()['formulas']);

        foreach ($this->blueprints($corporationId) as $blueprint) {
            $job = $jobByBlueprint->get($blueprint->item_id);

            if ($job) {
                $levels[$blueprint->item_id] = [(int) $blueprint->material_efficiency, (int) $blueprint->time_efficiency];
            }

            if ((int) $blueprint->runs === -1 && !isset($formulas[$blueprint->type_id])) {
                $master = ['me' => (int) $blueprint->material_efficiency, 'te' => (int) $blueprint->time_efficiency];
                $best = $masters[(int) $blueprint->type_id] ?? null;

                if ($best === null || [$master['me'], $master['te']] > [$best['me'], $best['te']]) {
                    $masters[(int) $blueprint->type_id] = $master;
                }
            }

            // A blueprint in a job has no asset; the job knows where it came from.
            $location = $blueprint->container_id ?? ($job->blueprint_location_id ?? null);

            if ($location === null) {
                continue;
            }

            $container = $containers[$location] ?? null;
            $shelf = $container['shelf'] ?? null;
            $original = (int) $blueprint->runs === -1;

            if ($container && $container['hidden']) {
                continue;
            }

            if ($shelf === null && ($original || !in_array($blueprint->location_flag, $divisions ?? [], true))) {
                continue;
            }

            $this->add($held, $blueprint, $original, $shelf, $container['name'] ?? null, $job !== null);
        }

        $unseen = $this->present(array_fill_keys(array_keys(array_diff_key($masters, $held)), []), $jobs, $levels);

        return $this->present($held, $jobs, $levels) + [
            'divisions_picked' => $divisions !== null,
            'masters' => $masters,
            'unseen' => $unseen['types'],
            'unseen_branches' => $unseen['branches'],
        ];
    }

    /**
     * Copies that are alike share one line: same shelf, ME, TE and runs.
     */
    private function add(array &$held, object $blueprint, bool $original, ?string $shelf, ?string $container, bool $inJob): void
    {
        $me = (int) $blueprint->material_efficiency;
        $te = (int) $blueprint->time_efficiency;
        $runs = $original ? null : (int) $blueprint->runs;
        $key = json_encode([$shelf, $original, $me, $te, $runs]);

        $variant = $held[(int) $blueprint->type_id][$key] ?? [
            'shelf' => $shelf,
            'original' => $original,
            'me' => $me,
            'te' => $te,
            'runs' => $runs,
            'free' => 0,
            'busy' => 0,
            'containers' => [],
            'items' => [],
        ];

        // Unused originals stack, and only then is the quantity a count. ESI
        // sends -1 for a single original and -2 for a copy.
        $variant[$inJob ? 'busy' : 'free'] += max(1, (int) $blueprint->quantity);

        if (!$inJob && !$original) {
            $variant['items'][] = (int) $blueprint->item_id;
        }

        if ($container !== null) {
            $variant['containers'][$container] = true;
        }

        $held[(int) $blueprint->type_id][$key] = $variant;
    }

    private function present(array $held, Collection $jobs, array $levels): array
    {
        $tree = $this->treeService->tree();
        $names = $this->typeNames(array_keys($held));
        $jobsByType = $jobs->groupBy('blueprint_type_id');

        $shelves = collect($held)
            ->flatMap(fn ($variants) => array_column($variants, 'shelf'))
            ->filter(fn ($shelf) => $shelf !== null)
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
        $position = array_flip($shelves);

        $types = [];
        $branches = [];

        foreach ($held as $typeId => $variants) {
            $branch = $tree['types'][$typeId] ?? BlueprintTreeService::UNPLACED;

            for ($id = $branch; $id !== null && isset($tree['branches'][$id]); $id = $tree['branches'][$id]['parent']) {
                $branches[$id] = $tree['branches'][$id];
            }

            $types[] = [
                'id' => $typeId,
                'name' => $names[$typeId] ?? ('Type ' . $typeId),
                'branch' => $branch,
                'variants' => array_map(fn ($variant) => [
                    'shelf' => $variant['shelf'] === null ? null : $position[$variant['shelf']],
                    'containers' => array_map('strval', array_keys($variant['containers'])),
                ] + $variant, $this->bestFirst($variants)),
                'jobs' => $this->describeJobs($jobsByType->get($typeId), $levels),
            ];
        }

        usort($types, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return [
            'shelves' => $shelves,
            'branches' => $branches,
            'types' => $types,
        ];
    }

    private function bestFirst(array $variants): array
    {
        usort($variants, fn ($a, $b) => [$b['original'], $b['me'], $b['te'], $b['runs']]
            <=> [$a['original'], $a['me'], $a['te'], $a['runs']]);

        return $variants;
    }

    /**
     * Research and copy jobs of one type, the first to finish first.
     */
    private function describeJobs(?Collection $jobs, array $levels): array
    {
        return collect($jobs)
            ->whereIn('activity_id', [self::ACTIVITY_TE, self::ACTIVITY_ME, self::ACTIVITY_COPY])
            ->map(function ($job) use ($levels) {
                [$me, $te] = $levels[$job->blueprint_id] ?? [null, null];
                $runs = (int) $job->runs;

                $detail = match ((int) $job->activity_id) {
                    self::ACTIVITY_COPY => ['kind' => 'copying', 'copies' => $runs, 'runs' => (int) $job->licensed_runs],
                    self::ACTIVITY_ME => ['kind' => 'me', 'from' => $me, 'to' => $me === null ? null : min(10, $me + $runs)],
                    default => ['kind' => 'te', 'from' => $te, 'to' => $te === null ? null : min(20, $te + 2 * $runs)],
                };

                return $detail + [
                    'start' => Carbon::parse($job->start_date, 'UTC')->getTimestamp(),
                    'end' => Carbon::parse($job->end_date, 'UTC')->getTimestamp(),
                ];
            })
            ->sortBy('end')
            ->values()
            ->all();
    }

    /**
     * Every named container, with the shelf its rule gives it. One that only a
     * switched-off rule matches is hidden, even inside a picked division.
     *
     * @return array<int, array{name: string, shelf: string|null, hidden: bool}>
     */
    private function namedContainers(int $corporationId, Collection $rules): array
    {
        return DB::table('corporation_assets')
            ->where('corporation_id', $corporationId)
            ->whereNotNull('name')
            ->where('name', '<>', '')
            ->pluck('name', 'item_id')
            ->map(function ($name) use ($rules) {
                $matching = $rules->filter(fn ($rule) => $rule->coversName($name));
                $rule = $matching->firstWhere('enabled', true);

                return [
                    'name' => $name,
                    'shelf' => $rule ? $rule->display_category : null,
                    'hidden' => !$rule && $matching->isNotEmpty(),
                ];
            })
            ->all();
    }

    private function blueprints(int $corporationId): Collection
    {
        return DB::table('corporation_blueprints')
            ->leftJoin('corporation_assets', function ($join) {
                $join->on('corporation_assets.item_id', '=', 'corporation_blueprints.item_id')
                    ->on('corporation_assets.corporation_id', '=', 'corporation_blueprints.corporation_id');
            })
            ->where('corporation_blueprints.corporation_id', $corporationId)
            ->whereNotIn('corporation_blueprints.item_id', Hold::where('corporation_id', $corporationId)->where('kind', Hold::GONE)->select('item_id'))
            ->get([
                'corporation_blueprints.item_id',
                'corporation_blueprints.type_id',
                'corporation_blueprints.location_flag',
                'corporation_blueprints.quantity',
                'corporation_blueprints.material_efficiency',
                'corporation_blueprints.time_efficiency',
                'corporation_blueprints.runs',
                'corporation_assets.location_id as container_id',
            ]);
    }

    private function runningJobs(int $corporationId): Collection
    {
        return DB::table('corporation_industry_jobs')
            ->where('corporation_id', $corporationId)
            ->whereIn('status', self::RUNNING_JOBS)
            ->get([
                'activity_id',
                'blueprint_id',
                'blueprint_type_id',
                'blueprint_location_id',
                'runs',
                'licensed_runs',
                'start_date',
                'end_date',
            ]);
    }

    private function typeNames(array $typeIds): array
    {
        return DB::table('invTypes')->whereIn('typeID', $typeIds)->pluck('typeName', 'typeID')->all();
    }
}
