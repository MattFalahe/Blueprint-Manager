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
    /** @var array{makes: array<int, array>, by: array<int, int>, reactions: array<int, true>}|null */
    private ?array $recipes = null;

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
        if (!$this->available()) {
            return [];
        }

        // The library asks on every load, and the answer only changes with the file.
        return Cache::remember('blueprint-manager:assemblies:' . filemtime($this->file) . ':' . filesize($this->file), now()->addDay(), function () {
            ['makes' => $makes, 'by' => $by] = $this->all();

            return array_keys(array_filter($makes, fn ($recipe) => array_intersect_key($recipe['materials'], $by) !== []));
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
        $handle = $this->available() ? fopen($this->file, 'rb') : false;

        while ($handle && ($line = fgets($handle)) !== false) {
            $record = json_decode($line, true);
            $activities = $record['activities'] ?? [];

            foreach ($activities['reaction']['products'] ?? [] as $product) {
                $reactions[(int) $product['typeID']] = true;
            }

            $product = $activities['manufacturing']['products'][0] ?? null;

            if ($product === null || !isset($record['_key'])) {
                continue;
            }

            $makes[(int) $record['_key']] = [
                'product' => (int) $product['typeID'],
                'amount' => max(1, (int) $product['quantity']),
                'max' => isset($record['maxProductionLimit']) ? (int) $record['maxProductionLimit'] : null,
                'materials' => array_map('intval', array_column($activities['manufacturing']['materials'] ?? [], 'quantity', 'typeID')),
            ];
            $builders[(int) $product['typeID']][] = (int) $record['_key'];
        }

        if ($handle) {
            fclose($handle);
        }

        return ['makes' => $makes, 'by' => $this->oneEach($builders), 'reactions' => $reactions];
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
