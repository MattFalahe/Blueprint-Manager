<?php

namespace BlueprintManager\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What each blueprint builds and from what.
 *
 * SeAT has no table for this, but it leaves the files it seeds its static data
 * from in storage/sde, and the blueprints are one of them. The file is SeAT's:
 * it's only read here, and without it there are no build lists.
 */
class Recipes
{
    /** @var array{makes: array<int, array>, by: array<int, int>, reactions: array<int, true>, copying: array<int, array>}|null */
    private ?array $recipes = null;

    /** @var array{assemblies: int[], copying: array<int, array{0: int, 1: int|null}>}|null */
    private ?array $facts = null;

    public function __construct(private ?string $file = null)
    {
        $this->file = $file ?? storage_path('sde/blueprints.jsonl');
    }

    public function available(): bool
    {
        return is_readable($this->file);
    }

    /**
     * @return array{product: int, amount: int, max: int|null, materials: array<int, int>}|null
     */
    public function of(int $blueprintId): ?array
    {
        return $this->all()['makes'][$blueprintId] ?? null;
    }

    /** The blueprint a product is built from. */
    public function blueprintFor(int $productId): ?int
    {
        return $this->all()['by'][$productId] ?? null;
    }

    /** Whether a product comes out of a reaction, whose formulas can't be copied. */
    public function isReacted(int $productId): bool
    {
        return isset($this->all()['reactions'][$productId]);
    }

    /**
     * Blueprints that need something another blueprint builds.
     *
     * @return int[]
     */
    public function assemblies(): array
    {
        return $this->facts()['assemblies'];
    }

    /**
     * Seconds it takes to copy an original, for someone without skills in a
     * place without bonuses. Null when it isn't known.
     */
    public function copyTime(int $blueprintId, int $runs, int $copies = 1): ?int
    {
        $copying = $this->facts()['copying'][$blueprintId] ?? null;

        return $copying === null ? null : $copying[0] * $runs * $copies;
    }

    /** The most runs EVE puts on one copy. */
    public function mostRuns(int $blueprintId): ?int
    {
        return $this->facts()['copying'][$blueprintId][1] ?? null;
    }

    /** What the library asks on every load. It only changes with the file. */
    private function facts(): array
    {
        if (!$this->available()) {
            return ['assemblies' => [], 'copying' => []];
        }

        return $this->facts ??= Cache::remember('blueprint-manager:recipes:' . filemtime($this->file) . ':' . filesize($this->file), now()->addDay(), function () {
            ['makes' => $makes, 'by' => $by, 'copying' => $copying] = $this->all();

            return [
                'assemblies' => array_keys(array_filter($makes, fn ($recipe) => array_intersect_key($recipe['materials'], $by) !== [])),
                'copying' => $copying,
            ];
        });
    }

    private function all(): array
    {
        return $this->recipes ??= $this->read();
    }

    private function read(): array
    {
        $makes = [];
        $builders = [];
        $reactions = [];
        $copying = [];
        $handle = $this->available() ? fopen($this->file, 'rb') : false;

        while ($handle && ($line = fgets($handle)) !== false) {
            $record = json_decode($line, true);
            $activities = $record['activities'] ?? [];

            foreach ($activities['reaction']['products'] ?? [] as $product) {
                $reactions[(int) $product['typeID']] = true;
            }

            $most = isset($record['maxProductionLimit']) ? (int) $record['maxProductionLimit'] : null;

            if (isset($record['_key'], $activities['copying']['time'])) {
                $copying[(int) $record['_key']] = [(int) $activities['copying']['time'], $most];
            }

            $product = $activities['manufacturing']['products'][0] ?? null;

            if ($product === null || !isset($record['_key'])) {
                continue;
            }

            $makes[(int) $record['_key']] = [
                'product' => (int) $product['typeID'],
                'amount' => max(1, (int) $product['quantity']),
                'max' => $most,
                'materials' => array_map('intval', array_column($activities['manufacturing']['materials'] ?? [], 'quantity', 'typeID')),
            ];
            $builders[(int) $product['typeID']][] = (int) $record['_key'];
        }

        if ($handle) {
            fclose($handle);
        }

        return ['makes' => $makes, 'by' => $this->oneEach($builders), 'reactions' => $reactions, 'copying' => $copying];
    }

    /**
     * A few products still have an old, unpublished blueprint beside the one in game.
     *
     * @param  array<int, int[]>  $builders
     * @return array<int, int>
     */
    private function oneEach(array $builders): array
    {
        $contested = array_filter($builders, fn ($blueprints) => count($blueprints) > 1);
        $published = $contested === [] ? [] : DB::table('invTypes')
            ->whereIn('typeID', array_merge(...array_values($contested)))
            ->where('published', true)
            ->pluck('typeID')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_map(fn ($blueprints) => min(array_intersect($blueprints, $published) ?: $blueprints), $builders);
    }
}
