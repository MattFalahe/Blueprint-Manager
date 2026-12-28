<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Programme;

/**
 * What a programme's public shop has for sale: free copies on the shelves and
 * branches picked for it, and nothing else. Strangers read this, so an
 * original, a shelf's name or a container never leaves this class.
 */
class ShopStock
{
    public function __construct(private LibraryStockService $stock, private BlueprintTreeService $tree)
    {
    }

    /**
     * @return array{types: array<int, array>, branches: array<int, array>, free: bool}
     */
    public function page(Programme $programme): array
    {
        $tree = $this->tree->tree();
        $prices = PriceList::forProgramme($programme, $tree);
        $held = $this->held($programme);
        $types = [];
        $branches = [];

        foreach ($this->forSale($programme) as $typeId => $type) {
            $copies = [];

            foreach ($type['copies'] as $copy) {
                $free = count(array_diff($copy['items'], $held));

                if ($free > 0) {
                    $copies[] = [
                        'me' => $copy['me'],
                        'te' => $copy['te'],
                        'runs' => $copy['runs'],
                        'free' => $free,
                        'price' => $prices->price($typeId, 1, $copy['runs'], $copy['me'], $copy['te']),
                    ];
                }
            }

            if ($copies === []) {
                continue;
            }

            $lineage = [];
            for ($id = $type['branch']; $id !== null && isset($tree['branches'][$id]); $id = $tree['branches'][$id]['parent']) {
                array_unshift($lineage, $id);
            }

            $top = $lineage[0] ?? BlueprintTreeService::UNPLACED;
            if ($lineage !== []) {
                $branches[$top] = $tree['branches'][$top]['name'];
            }

            $types[] = [
                'id' => $typeId,
                'name' => $type['name'],
                'branch' => $top,
                'path' => implode(' / ', array_map(fn ($id) => $tree['branches'][$id]['name'], $lineage)),
                'copies' => $copies,
            ];
        }

        natcasesort($branches);

        return [
            'types' => $types,
            'branches' => array_map(fn ($id, $name) => ['id' => $id, 'name' => $name], array_keys($branches), $branches),
            'free' => $prices->isFree(),
        ];
    }

    /**
     * The copies for sale that nobody has, by item id.
     *
     * @return int[]
     */
    public function copies(Programme $programme, int $typeId, int $me, int $te, int $runs): array
    {
        $items = [];

        foreach ($this->forSale($programme, $typeId)[$typeId]['copies'] ?? [] as $copy) {
            if ([$copy['me'], $copy['te'], $copy['runs']] === [$me, $te, $runs]) {
                $items = array_merge($items, $copy['items']);
            }
        }

        return array_values(array_diff($items, $this->held($programme)));
    }

    /** @return array{blueprints: int, copies: int} */
    public function count(Programme $programme): array
    {
        $types = $this->page($programme)['types'];

        return [
            'blueprints' => count($types),
            'copies' => array_sum(array_map(fn ($type) => array_sum(array_column($type['copies'], 'free')), $types)),
        ];
    }

    /** Shelf names a programme can put in its shop. */
    public function shelves(int $corporationId): array
    {
        return $this->stock->library($corporationId)['shelves'];
    }

    /**
     * Copies that are alike are one line, whichever shelf they sit on.
     */
    private function forSale(Programme $programme, ?int $onlyType = null): array
    {
        $shelves = $programme->shop_shelves ?? [];
        $groups = array_flip($programme->shop_groups ?? []);

        if ($shelves === [] && $groups === []) {
            return [];
        }

        $library = $this->stock->library($programme->corporation_id);
        $branches = $this->tree->tree()['branches'];
        $forSale = [];

        foreach ($library['types'] as $type) {
            if ($onlyType !== null && $type['id'] !== $onlyType) {
                continue;
            }

            $whole = false;
            for ($id = $type['branch']; $id !== null && isset($branches[$id]); $id = $branches[$id]['parent']) {
                $whole = $whole || isset($groups[$id]);
            }

            $copies = [];
            foreach ($type['variants'] as $variant) {
                $shelf = $variant['shelf'] === null ? null : $library['shelves'][$variant['shelf']];

                if ($variant['original'] || $variant['items'] === [] || (!$whole && !in_array($shelf, $shelves, true))) {
                    continue;
                }

                $key = $variant['me'] . ':' . $variant['te'] . ':' . $variant['runs'];
                $copies[$key] ??= ['me' => $variant['me'], 'te' => $variant['te'], 'runs' => $variant['runs'], 'items' => []];
                $copies[$key]['items'] = array_merge($copies[$key]['items'], $variant['items']);
            }

            if ($copies !== []) {
                $forSale[$type['id']] = ['name' => $type['name'], 'branch' => $type['branch'], 'copies' => array_values($copies)];
            }
        }

        return $forSale;
    }

    /** @return int[] */
    private function held(Programme $programme): array
    {
        return Hold::counting()->where('corporation_id', $programme->corporation_id)->pluck('item_id')->map(fn ($id) => (int) $id)->all();
    }
}
