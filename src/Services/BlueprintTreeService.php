<?php

namespace BlueprintManager\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Places every blueprint type on EVE's market tree, under "Blueprints & Reactions".
 *
 * Only blueprints sold on the market have a branch of their own. Tech II,
 * faction and most other invented or looted copies have none, and they are a
 * large part of what a corporation holds. What they build is on the market
 * though, so they are filed next to the blueprints of the nearest products:
 * Acolyte II beside Acolyte I.
 */
class BlueprintTreeService
{
    /** "Blueprints & Reactions" in invMarketGroups. */
    public const ROOT = 2;

    /** Branch id of the types nothing could place. */
    public const UNPLACED = 0;

    private const CATEGORY_BLUEPRINT = 9;

    /** @var array<int, int|null> Market group => its parent. */
    private array $parents = [];

    /**
     * `formulas` are the reaction formulas, which EVE doesn't let anyone copy.
     *
     * @return array{branches: array<int, array{name: string, parent: int|null}>, types: array<int, int>, formulas: int[]}
     */
    public function tree(): array
    {
        $key = 'blueprint-manager:tree:2:' . md5((string) $this->sdeVersion());

        $tree = Cache::get($key);

        if (!is_array($tree)) {
            $tree = $this->build();

            // An SDE that isn't loaded yet must not leave an empty tree behind for a day.
            if (!empty($tree['types']) && !empty($tree['branches'])) {
                Cache::put($key, $tree, now()->addDay());
            }
        }

        return $tree;
    }

    private function build(): array
    {
        $groups = DB::table('invMarketGroups')->get(['marketGroupID', 'parentGroupID', 'marketGroupName']);

        $this->parents = [];
        foreach ($groups as $group) {
            $this->parents[(int) $group->marketGroupID] = $group->parentGroupID === null ? null : (int) $group->parentGroupID;
        }

        $branches = [];
        foreach ($groups as $group) {
            $id = (int) $group->marketGroupID;
            $lineage = $this->lineage($id);

            if ($id === self::ROOT || end($lineage) !== self::ROOT) {
                continue;
            }

            $parent = $this->parents[$id];
            $branches[$id] = [
                'name' => (string) $group->marketGroupName,
                'parent' => $parent === self::ROOT ? null : $parent,
            ];
        }

        $blueprints = DB::table('invTypes')
            ->join('invGroups', 'invGroups.groupID', '=', 'invTypes.groupID')
            ->where('invGroups.categoryID', self::CATEGORY_BLUEPRINT)
            ->get(['invTypes.typeID', 'invTypes.groupID', 'invTypes.typeName', 'invTypes.marketGroupID', 'invGroups.groupName']);

        return [
            'branches' => $branches,
            'types' => $this->place($blueprints, $branches),
            'formulas' => $blueprints
                ->filter(fn ($type) => str_contains((string) $type->groupName, 'Reaction Formula'))
                ->map(fn ($type) => (int) $type->typeID)
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<int, int> Blueprint type => branch
     */
    private function place(Collection $blueprints, array $branches): array
    {
        // SeAT's SDE has no industry tables, so a blueprint finds its product by name.
        $productGroups = DB::table('invTypes')
            ->join('invGroups', 'invGroups.groupID', '=', 'invTypes.groupID')
            ->where('invGroups.categoryID', '<>', self::CATEGORY_BLUEPRINT)
            ->whereNotNull('invTypes.marketGroupID')
            ->pluck('invTypes.marketGroupID', 'invTypes.typeName');

        $placed = [];
        $nearProduct = [];
        $inGroup = [];
        $offMarket = [];

        foreach ($blueprints as $blueprint) {
            $branch = (int) $blueprint->marketGroupID;
            $product = $productGroups->get(preg_replace('/ Blueprint$/', '', (string) $blueprint->typeName));

            if (!isset($branches[$branch])) {
                $offMarket[] = [$blueprint, $product];
                continue;
            }

            $placed[(int) $blueprint->typeID] = $branch;
            $inGroup[(int) $blueprint->groupID][$branch] = ($inGroup[(int) $blueprint->groupID][$branch] ?? 0) + 1;

            foreach ($product === null ? [] : $this->lineage((int) $product) as $ancestor) {
                $nearProduct[$ancestor][$branch] = ($nearProduct[$ancestor][$branch] ?? 0) + 1;
            }
        }

        foreach ($offMarket as [$blueprint, $product]) {
            $neighbours = $inGroup[(int) $blueprint->groupID] ?? [];

            foreach ($product === null ? [] : $this->lineage((int) $product) as $ancestor) {
                if (isset($nearProduct[$ancestor])) {
                    $neighbours = $nearProduct[$ancestor];
                    break;
                }
            }

            $placed[(int) $blueprint->typeID] = $this->commonBranch($neighbours);
        }

        return $placed;
    }

    /**
     * The deepest branch that holds more than half of the given blueprints.
     *
     * @param array<int, int> $counts Branch => how many blueprints sit in it
     */
    private function commonBranch(array $counts): int
    {
        $total = array_sum($counts);
        $covered = [];

        foreach ($counts as $branch => $count) {
            foreach ($this->lineage($branch) as $ancestor) {
                $covered[$ancestor] = ($covered[$ancestor] ?? 0) + $count;
            }
        }

        $best = self::UNPLACED;
        $bestDepth = 0;

        foreach ($covered as $branch => $count) {
            $depth = count($this->lineage($branch));

            if ($branch !== self::ROOT && $count * 2 > $total && $depth > $bestDepth) {
                $best = $branch;
                $bestDepth = $depth;
            }
        }

        return $best;
    }

    /**
     * A market group and everything above it, nearest first.
     *
     * @return int[]
     */
    private function lineage(int $group): array
    {
        $lineage = [];

        while (array_key_exists($group, $this->parents) && !in_array($group, $lineage, true)) {
            $lineage[] = $group;

            if ($this->parents[$group] === null) {
                break;
            }

            $group = $this->parents[$group];
        }

        return $lineage;
    }

    private function sdeVersion(): ?string
    {
        try {
            return setting('installed_sde', true);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
