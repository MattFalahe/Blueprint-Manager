<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Destination;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;

/**
 * A member's basket for one library, up to the moment it is sent.
 */
class BasketService
{
    private const MOST_COPIES = 1000;
    private const MOST_LINES = 100;

    public function __construct(
        private LibraryStockService $stock,
        private BlueprintTreeService $tree,
        private HoldService $holds,
        private OrderService $orders,
        private Recipes $recipes
    ) {
    }

    public function find(int $userId, int $corporationId): ?Order
    {
        return Order::where('basket_key', $this->key($userId, $corporationId))->first();
    }

    /**
     * Put free copies in the basket and hold them.
     */
    public function take(int $userId, int $corporationId, int $typeId, int $me, int $te, int $runs, int $quantity): Order
    {
        return $this->change($userId, $corporationId, function (Order $basket) use ($typeId, $me, $te, $runs, $quantity) {
            $this->addTo($basket, ['type_id' => $typeId, 'source' => BasketLine::STOCK, 'runs' => $runs, 'me' => $me, 'te' => $te], $quantity);
        });
    }

    /**
     * Ask for copies to be made. Nothing is held: they don't exist yet.
     */
    public function order(int $userId, int $corporationId, int $typeId, int $quantity, int $runs): Order
    {
        $copy = $this->toMake($corporationId, $typeId, $runs);

        return $this->change($userId, $corporationId, fn (Order $basket) => $this->addTo($basket, $copy, $quantity));
    }

    /**
     * Put a whole build list in, or nothing of it.
     *
     * @param  array<int, array{type_id: int, source: string, runs: int, me: int, te: int, quantity: int}>  $copies
     */
    public function addAll(int $userId, int $corporationId, array $copies): Order
    {
        $lines = array_map(fn ($copy) => [
            $copy['source'] === BasketLine::ORDER
                ? $this->toMake($corporationId, $copy['type_id'], $copy['runs'])
                : array_intersect_key($copy, array_flip(['type_id', 'source', 'runs', 'me', 'te'])),
            $copy['quantity'],
        ], $copies);

        return $this->change($userId, $corporationId, function (Order $basket) use ($lines) {
            foreach ($lines as [$copy, $quantity]) {
                try {
                    $this->addTo($basket, $copy, $quantity);
                } catch (Refused $e) {
                    // In a long list it has to say which one.
                    throw $copy['source'] === BasketLine::STOCK
                        ? Refused::because('copies_taken', ['blueprint' => $this->typeNames([$copy['type_id']])[$copy['type_id']] ?? '#' . $copy['type_id']])
                        : $e;
                }
            }
        });
    }

    /** A copy to be made, at the levels of the original it comes from. */
    private function toMake(int $corporationId, int $typeId, int $runs): array
    {
        $programme = Programme::ofCorporation($corporationId);
        $master = $this->stock->orderable($corporationId, $typeId, $programme->order_scope ?? Programme::ORDER_SHOWN);

        if ($master === null) {
            throw Refused::because('not_orderable');
        }

        $limits = array_filter([$this->prices($programme)->rates($typeId)['max_runs'] ?? null, $this->recipes->mostRuns($typeId)]);

        if ($limits !== [] && $runs > min($limits)) {
            throw Refused::because('too_many_runs', ['max' => min($limits)]);
        }

        return ['type_id' => $typeId, 'source' => BasketLine::ORDER, 'runs' => $runs] + $master;
    }

    public function setQuantity(int $userId, int $corporationId, int $lineId, int $quantity): Order
    {
        return $this->change($userId, $corporationId, function (Order $basket) use ($lineId, $quantity) {
            $line = $basket->basketLines()->findOrFail($lineId);

            if ($quantity < 1) {
                $this->holds->releaseLine(Hold::BASKET, $line->id);
                $line->delete();

                return;
            }

            $line->update(['quantity' => min(self::MOST_COPIES, $quantity)]);
        });
    }

    public function clear(int $userId, int $corporationId): void
    {
        $basket = $this->find($userId, $corporationId);

        if ($basket) {
            DB::transaction(function () use ($basket) {
                $this->holds->releaseOrder($basket);
                $basket->basketLines()->delete();
                $basket->delete();
            });
        }
    }

    /**
     * Send the basket. Every free copy in it has to be held at that moment, so
     * a request never promises one somebody else has.
     */
    public function send(int $userId, int $corporationId, int $characterId, ?int $destinationId, ?string $notes): Order
    {
        $programme = $this->openProgramme($corporationId);
        $destination = $this->destination($programme, $destinationId);

        $order = DB::transaction(function () use ($userId, $corporationId, $characterId, $programme, $destination, $notes) {
            $order = Order::where('basket_key', $this->key($userId, $corporationId))->lockForUpdate()->first();
            $lines = $order ? $order->basketLines()->get() : collect();

            if ($lines->isEmpty()) {
                throw Refused::because('empty_basket');
            }

            $prices = $this->prices($programme);
            $hauling = (float) ($destination->fee ?? 0);
            $total = $hauling;

            foreach ($lines as $line) {
                if ($line->source === BasketLine::STOCK && $this->holds->fill($order, $line, $this->until($programme)) < $line->quantity) {
                    throw Refused::because('copies_gone', ['blueprint' => $this->typeNames([$line->type_id])[$line->type_id] ?? '#' . $line->type_id]);
                }

                $price = $prices->price($line->type_id, $line->quantity, $line->runs, $line->me, $line->te);
                // One line without a price leaves the whole request without a total.
                $total = $total === null || $price === null ? null : $total + $price;

                $request = BlueprintRequest::create([
                    'order_id' => $order->id,
                    'corporation_id' => $corporationId,
                    'character_id' => $characterId,
                    'blueprint_type_id' => $line->type_id,
                    'quantity' => $line->quantity,
                    'runs' => $line->runs,
                    'source' => $line->source,
                    'me' => $line->me,
                    'te' => $line->te,
                    'price' => $price,
                    'notes' => $notes,
                    'status' => 'pending',
                ]);

                $this->holds->hand($line->id, $request->id);
            }

            $order->basketLines()->delete();
            $order->update([
                'programme_id' => $programme->id ?? null,
                'character_id' => $characterId,
                'order_key' => $this->orders->newKey(),
                'stage' => Order::SENT,
                'basket_key' => null,
                'destination_id' => $destination->id ?? null,
                'destination_name' => $destination->name ?? null,
                'destination_kind' => $destination->kind ?? Destination::PICKUP,
                'destination_location_type' => $destination->location_type ?? null,
                'destination_location_id' => $destination->location_id ?? null,
                'hauling_fee' => $hauling,
                'total' => $total,
                'notes' => $notes,
                'sent_at' => now(),
            ]);

            return $order;
        });

        $this->orders->announceSent($order);

        return $order;
    }

    /** Nothing picked means the first pickup place, or just the hangar where there is none. */
    private function destination(?Programme $programme, ?int $destinationId): ?Destination
    {
        if ($programme === null) {
            return null;
        }

        $places = Destination::ofProgramme($programme->id)->get();

        if ($destinationId === null) {
            return $places->firstWhere('kind', Destination::PICKUP);
        }

        return $places->firstWhere('id', $destinationId) ?? throw Refused::because('destination_gone');
    }

    /**
     * The basket as its owner sees it. Copies whose time ran out are still
     * listed, with how many of them the library has free right now.
     */
    public function present(int $userId, int $corporationId): array
    {
        $basket = $this->find($userId, $corporationId);
        $programme = Programme::ofCorporation($corporationId);
        $prices = $this->prices($programme);
        $lines = $basket ? $basket->basketLines()->get() : collect();
        $names = $this->typeNames($lines->pluck('type_id')->all());

        $held = $basket ? Hold::counting()->where('order_id', $basket->id)->get(['line_id', 'expires_at']) : collect();
        $total = 0.0;

        $shown = $lines->map(function ($line) use ($basket, $prices, $names, $held, &$total) {
            $price = $prices->price($line->type_id, $line->quantity, $line->runs, $line->me, $line->te);
            $total = $total === null || $price === null ? null : $total + $price;
            $holding = $held->where('line_id', $line->id)->count();

            return $line->only(['id', 'type_id', 'source', 'quantity', 'runs', 'me', 'te']) + [
                'name' => $names[$line->type_id] ?? '#' . $line->type_id,
                'price' => $price,
                'copying' => $line->source === BasketLine::ORDER ? $this->recipes->copyTime($line->type_id, $line->runs, $line->quantity) : null,
                'held' => $line->source === BasketLine::STOCK ? $holding : null,
                'could_hold' => $line->source === BasketLine::STOCK && $holding < $line->quantity
                    ? min($line->quantity, $holding + $this->untaken($basket, $line))
                    : null,
            ];
        });

        return [
            'lines' => $shown->values()->all(),
            'total' => $total,
            'expires' => $held->min('expires_at')?->getTimestamp(),
            'destinations' => $programme
                ? Destination::ofProgramme($programme->id)->get()->map->shown()->all()
                : [],
        ];
    }

    private function untaken(Order $basket, BasketLine $line): int
    {
        $copies = $this->stock->copies($basket->corporation_id, $line->type_id, $line->me, $line->te, $line->runs);
        $taken = Hold::counting()->where('corporation_id', $basket->corporation_id)->where('type_id', $line->type_id)->pluck('item_id')->all();

        return count(array_diff($copies, $taken));
    }

    /**
     * Every change to a basket goes through here: it opens the basket if there
     * is none, and starts the time again for everything in it.
     */
    private function change(int $userId, int $corporationId, callable $change): Order
    {
        $programme = $this->openProgramme($corporationId);

        return DB::transaction(function () use ($userId, $corporationId, $programme, $change) {
            Order::firstOrCreate(
                ['basket_key' => $this->key($userId, $corporationId)],
                ['corporation_id' => $corporationId, 'user_id' => $userId, 'programme_id' => $programme->id ?? null, 'stage' => Order::BASKET]
            );
            $basket = Order::where('basket_key', $this->key($userId, $corporationId))->lockForUpdate()->firstOrFail();

            $change($basket);

            foreach ($basket->basketLines()->where('source', BasketLine::STOCK)->get() as $line) {
                $this->holds->fill($basket, $line, $this->until($programme));
            }

            return $basket;
        });
    }

    private function addTo(Order $basket, array $what, int $quantity): void
    {
        $line = $basket->basketLines()->where($what)->first();

        if (!$line && $basket->basketLines()->count() >= self::MOST_LINES) {
            throw Refused::because('too_many_lines', ['max' => self::MOST_LINES]);
        }

        $line = $line ?? $basket->basketLines()->create($what + ['quantity' => 0]);
        $line->quantity = min(self::MOST_COPIES, $line->quantity + $quantity);
        $line->save();

        if ($what['source'] !== BasketLine::STOCK) {
            return;
        }

        $holding = $this->holds->fill($basket, $line, now()->addMinutes(Programme::DEFAULT_HOLD_MINUTES));

        if ($holding < $line->quantity) {
            throw Refused::because('not_enough_free', ['count' => max(0, $holding - ($line->quantity - $quantity))]);
        }
    }

    private function openProgramme(int $corporationId): ?Programme
    {
        $programme = Programme::ofCorporation($corporationId);

        if ($programme && !$programme->enabled) {
            throw Refused::because('closed');
        }

        return $programme;
    }

    private function prices(?Programme $programme): PriceList
    {
        return PriceList::forProgramme($programme, $this->tree->tree());
    }

    private function until(?Programme $programme)
    {
        return now()->addMinutes($programme->hold_minutes ?? Programme::DEFAULT_HOLD_MINUTES);
    }

    private function key(int $userId, int $corporationId): string
    {
        return $userId . ':' . $corporationId;
    }

    private function typeNames(array $typeIds): array
    {
        return DB::table('invTypes')->whereIn('typeID', $typeIds)->pluck('typeName', 'typeID')->all();
    }
}
