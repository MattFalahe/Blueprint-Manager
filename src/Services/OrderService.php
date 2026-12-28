<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Moves a sent request along, whether a manager says so or a contract does.
 *
 * Every step takes the row lock and checks the stage again under it, because
 * the scheduled sync and a manager can reach the same request together. Discord
 * and other plugins are told after the change is saved.
 */
class OrderService
{
    // No i, l, o, 0 or 1: the key gets typed from a screenshot now and then.
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public const KEY_PATTERN = '/\bbp-[a-hjkmnp-z2-9]{8}\b/i';

    public function __construct(
        private HoldService $holds,
        private RequestEvents $events,
        private DiscordNotificationService $discord,
        private RequesterMessages $requester,
        private ShopStock $shop
    ) {
    }

    public function newKey(): string
    {
        do {
            $key = 'bp-';
            for ($i = 0; $i < 8; $i++) {
                $key .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Order::where('order_key', $key)->exists());

        return $key;
    }

    public function announceSent(Order $order): void
    {
        foreach ($order->lines()->get() as $line) {
            $this->events->publish('created', $line);
        }

        $this->discord->notifyOrder($order, 'created');
    }

    public function approve(Order $order, ?int $actor, ?string $notes = null): Order
    {
        [$order, $lines] = $this->step($order, [Order::SENT], function (Order $order) use ($actor, $notes) {
            if ($order->from_shop) {
                $this->setAside($order);
            }

            return $this->approveLines($order, $actor, $notes);
        });

        $this->tell('approved', $order, $lines, $actor, $notes);

        return $order;
    }

    /**
     * Hold what an order from the public shop asks for, all of it or nothing.
     * Only what is still for sale counts: the rest of the library was never
     * offered to them.
     */
    public function setAside(Order $order): void
    {
        $short = [];

        foreach ($order->lines()->where('status', 'pending')->with('blueprintType')->get() as $line) {
            $copies = $this->shop->copies($order->programme, $line->blueprint_type_id, $line->me, $line->te, $line->runs);
            $got = $this->holds->reserve($order, $line, $copies);

            if ($got < $line->quantity) {
                $short[] = trans('blueprint-manager::orders.short_line', [
                    'blueprint' => $line->blueprintType->typeName ?? '#' . $line->blueprint_type_id,
                    'free' => $got,
                    'wanted' => $line->quantity,
                ]);
            }
        }

        if ($short !== []) {
            throw Refused::because('shop_copies_gone', ['blueprints' => implode(', ', $short)]);
        }
    }

    public function reject(Order $order, ?int $actor, string $notes): Order
    {
        [$order, $lines] = $this->step($order, [Order::SENT, Order::APPROVED, Order::COPYING, Order::READY], function (Order $order) use ($actor, $notes) {
            $lines = $order->lines()->whereIn('status', ['pending', 'approved'])->get();
            $lines->each->reject((int) $actor, $notes);
            $this->holds->releaseOrder($order);
            DB::table('blueprint_order_jobs')->where('order_id', $order->id)->delete();
            $order->update(['stage' => Order::REJECTED, 'response_notes' => $notes]);

            return $lines;
        });

        $this->tell('rejected', $order, $lines, $actor, $notes);

        return $order;
    }

    /**
     * Turn down one blueprint and carry on with the rest. The last one left
     * takes the request with it.
     */
    public function rejectLine(Order $order, int $lineId, ?int $actor, string $notes): Order
    {
        [$order, $lines] = $this->step($order, [Order::SENT, Order::APPROVED, Order::COPYING, Order::READY], function (Order $order) use ($lineId, $actor, $notes) {
            $line = $order->lines()->whereIn('status', ['pending', 'approved'])->findOrFail($lineId);
            $line->reject((int) $actor, $notes);
            $this->holds->releaseLine(Hold::REQUEST, $line->id);
            DB::table('blueprint_order_jobs')->where('line_id', $line->id)->delete();

            $left = $order->lines()->where('status', '<>', 'rejected')->get();

            if ($left->isEmpty()) {
                $order->update(['stage' => Order::REJECTED, 'response_notes' => $notes]);
            } else {
                $order->total = $left->contains(fn ($line) => $line->price === null)
                    ? null
                    : $left->sum('price') + $order->hauling_fee;
                $order->save();
                $this->settle($order);
            }

            return $line->newCollection([$line]);
        });

        $this->tell('rejected', $order, $lines, $actor, $notes, $lineId);

        return $order;
    }

    /**
     * The requester takes it back. Its lines go, as a withdrawn request has
     * never counted as a rejected one, and the order keeps a note of them.
     */
    public function cancel(Order $order): Order
    {
        [$order] = $this->step($order, [Order::SENT, Order::APPROVED, Order::COPYING, Order::READY], function (Order $order) {
            $lines = $order->lines()->get();
            $order->update([
                'stage' => Order::CANCELLED,
                'cancelled_lines' => $lines->map->only(['blueprint_type_id', 'source', 'quantity', 'runs', 'me', 'te', 'price'])->all(),
            ]);
            $this->holds->releaseOrder($order);
            DB::table('blueprint_order_jobs')->where('order_id', $order->id)->delete();
            $order->lines()->delete();

            return $lines;
        });

        return $order;
    }

    /**
     * A manager says the copies are there, for ones made outside a job the
     * plugin could match.
     */
    public function markReady(Order $order): Order
    {
        [$order] = $this->step($order, Order::MAKING, function (Order $order) {
            $order->update(['stage' => Order::READY, 'ready_at' => now()]);

            return collect();
        });

        $this->tellReady($order);

        return $order;
    }

    public function deliver(Order $order, ?int $actor, ?string $notes = null): Order
    {
        $approved = collect();

        [$order, $lines] = $this->step($order, Order::OPEN, function (Order $order) use ($actor, $notes, &$approved) {
            $approved = $this->approveLines($order, $actor, null);
            $lines = $order->lines()->where('status', 'approved')->get();
            $lines->each->fulfill((int) $actor, $notes);
            $this->holds->releaseOrder($order);
            $order->update(['stage' => Order::DELIVERED, 'delivered_at' => now(), 'response_notes' => $notes ?? $order->response_notes]);

            return $lines;
        });

        $approved->each(fn ($line) => $this->events->publish('approved', $line, $actor));
        $this->tell('fulfilled', $order, $lines, $actor, $notes);

        return $order;
    }

    /**
     * The contract is out. Making it is as good as an approval.
     *
     * @param  bool  $waiting  whether it can still be accepted
     */
    public function contractSent(Order $order, int $contractId, array $flags, ?int $issuer, bool $waiting = true): Order
    {
        $before = $order->flags_json ?? [];

        [$order, $lines] = $this->step($order, Order::OPEN, function (Order $order) use ($contractId, $flags, $issuer) {
            $lines = $this->approveLines($order, $issuer, null);
            $order->update(['stage' => Order::CONTRACT_SENT, 'contract_id' => $contractId, 'flags_json' => $flags ?: null]);

            return $lines;
        });

        $lines->each(fn ($line) => $this->events->publish('approved', $line, $issuer));

        if (array_diff_key($flags, $before) !== []) {
            $this->discord->notifyOrder($order, 'contract_flagged');
        }
        if ($waiting) {
            $this->requester->tell('contract_sent', $order, $this->accepted($order), null, $contractId);
        }

        return $order;
    }

    /**
     * The contract came to nothing: the copies are owed again.
     */
    public function contractFailed(Order $order, int $contractId, string $how): Order
    {
        [$order] = $this->step($order, Order::OPEN, function (Order $order) use ($contractId, $how) {
            $changes = ['contract_id' => null, 'flags_json' => ['contract_failed' => ['contract_id' => $contractId, 'how' => $how]]];

            if ($order->stage === Order::CONTRACT_SENT) {
                $changes += ['stage' => Order::READY];
            }

            $order->update($changes);

            return collect();
        });

        $this->discord->notifyOrder($order, 'contract_flagged');

        return $order;
    }

    /**
     * Work out where an approved request stands from its copies and jobs. Says
     * so on Discord when the last copy job was what it waited for.
     */
    public function refreshMaking(Order $order): Order
    {
        $wasMaking = false;

        [$order] = $this->step($order, Order::MAKING, function (Order $order) use (&$wasMaking) {
            $wasMaking = $this->settle($order);

            return collect();
        });

        if ($wasMaking) {
            $this->tellReady($order);
        }

        return $order;
    }

    private function approveLines(Order $order, ?int $actor, ?string $notes)
    {
        $lines = $order->lines()->where('status', 'pending')->get();
        $lines->each->approve((int) $actor, $notes);

        if ($order->stage === Order::SENT) {
            $order->update(['stage' => Order::APPROVED, 'approved_at' => now(), 'response_notes' => $notes ?? $order->response_notes]);
            $this->settle($order);
        }

        return $lines;
    }

    /**
     * @return bool whether an order for copies became ready just now
     */
    private function settle(Order $order): bool
    {
        if (!in_array($order->stage, Order::MAKING, true)) {
            return false;
        }

        $toMake = $order->lines()->where('status', 'approved')->where('source', BasketLine::ORDER)->get();
        $open = $toMake->filter(fn ($line) => !$this->isMade($line));

        if ($open->isEmpty()) {
            $order->update(['stage' => Order::READY, 'ready_at' => now()]);

            return $toMake->isNotEmpty();
        }

        $started = DB::table('blueprint_order_jobs')->where('order_id', $order->id)->exists();
        $order->update(['stage' => $started ? Order::COPYING : Order::APPROVED]);

        return false;
    }

    private function isMade(BlueprintRequest $line): bool
    {
        return Hold::where('kind', Hold::REQUEST)->where('line_id', $line->id)->count() >= $line->quantity;
    }

    /**
     * @return array{0: Order, 1: \Illuminate\Support\Collection}
     */
    private function step(Order $order, array $from, callable $change): array
    {
        return DB::transaction(function () use ($order, $from, $change) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (!in_array($fresh->stage, $from, true)) {
                throw Refused::because('moved_on', [], 409);
            }

            return [$fresh, $change($fresh)];
        });
    }

    private function accepted(Order $order)
    {
        return $order->lines()->where('status', '<>', 'rejected')->get();
    }

    private function tellReady(Order $order): void
    {
        $this->discord->notifyOrder($order, 'ready');
        $this->requester->tell('ready', $order, $this->accepted($order));
    }

    private function tell(string $what, Order $order, $lines, ?int $actor, ?string $notes, ?int $about = null): void
    {
        foreach ($lines as $line) {
            $this->events->publish($what, $line, $actor);
        }

        if ($lines->isNotEmpty()) {
            $this->discord->notifyOrder($order, $what, ['lines' => $lines, 'actor' => $actor, 'notes' => $notes]);
            $this->requester->tell($what, $order, $lines, $notes, $about);
        }
    }
}
