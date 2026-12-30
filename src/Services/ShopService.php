<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Destination;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Illuminate\Support\Facades\DB;

/**
 * Orders from the public shop. Anyone can send one, so a guest's order sets
 * nothing aside until a manager approves it, and there is only room for so
 * many waiting at once.
 */
class ShopService
{
    public const MOST_LINES = 30;
    public const MOST_COPIES = 100;
    private const MOST_OPEN_EACH = 3;
    private const MOST_WAITING = 50;

    public function __construct(private ShopStock $stock, private OrderService $orders)
    {
    }

    public function find(string $slug): ?Programme
    {
        return Programme::where('shop_slug', strtolower($slug))->first();
    }

    /**
     * @param  array{kind: string, id: int, name: string}  $recipient  who the contract goes to
     * @param  array<int, array{type_id: int, me: int, te: int, runs: int, quantity: int}>  $lines
     * @param  bool  $member  whether they could order the same from the library
     */
    public function send(Programme $programme, array $recipient, int $userId, bool $member, array $lines, ?int $destinationId, ?string $notes): Order
    {
        if (!$programme->shopIsOpen()) {
            throw Refused::because('shop_closed');
        }

        $corporate = $recipient['kind'] === ContractRecipients::CORPORATION;
        $this->makeRoom($programme, $corporate ? 'guest_corporation_id' : 'character_id', $recipient['id'], $userId);

        $page = $this->stock->page($programme);
        $types = array_column($page['types'], null, 'id');
        $places = Destination::ofProgramme($programme->id)->get();
        $destination = $destinationId === null
            ? $places->firstWhere('kind', Destination::PICKUP)
            : ($places->firstWhere('id', $destinationId) ?? throw Refused::because('destination_gone'));
        $wanted = $this->together($lines);

        $order = DB::transaction(function () use ($programme, $recipient, $corporate, $userId, $member, $wanted, $types, $destination, $notes) {
            $total = $hauling = (float) ($destination->fee ?? 0);
            $order = Order::create([
                'programme_id' => $programme->id,
                'corporation_id' => $programme->corporation_id,
                'user_id' => $userId,
                'character_id' => $corporate ? null : $recipient['id'],
                'guest_corporation_id' => $corporate ? $recipient['id'] : null,
                'guest_name' => $userId === Order::GUEST ? $recipient['name'] : null,
                'from_shop' => true,
                'order_key' => $this->orders->newKey(),
                'stage' => Order::SENT,
                'destination_id' => $destination->id ?? null,
                'destination_name' => $destination->name ?? null,
                'destination_kind' => $destination->kind ?? Destination::PICKUP,
                'destination_location_type' => $destination->location_type ?? null,
                'destination_location_id' => $destination->location_id ?? null,
                'hauling_fee' => $hauling,
                'notes' => $notes,
                'sent_at' => now(),
            ]);

            foreach ($wanted as $line) {
                $type = $types[$line['type_id']] ?? null;
                $copy = collect($type['copies'] ?? [])->first(fn ($copy) => [$copy['me'], $copy['te'], $copy['runs']] === [$line['me'], $line['te'], $line['runs']]);

                if ($copy === null || $copy['free'] < $line['quantity']) {
                    throw Refused::because(($copy['free'] ?? 0) === 0 ? 'shop_gone' : 'shop_sold_out', [
                        // Sold out altogether, it's no longer on the page to take the name from.
                        'blueprint' => $type['name'] ?? DB::table('invTypes')->where('typeID', $line['type_id'])->value('typeName') ?? '#' . $line['type_id'],
                        'free' => $copy['free'] ?? 0,
                    ]);
                }

                $price = $copy['price'] === null ? null : $copy['price'] * $line['quantity'];
                $total = $total === null || $price === null ? null : $total + $price;

                BlueprintRequest::create([
                    'order_id' => $order->id,
                    'corporation_id' => $programme->corporation_id,
                    // Can't be empty, and EVE never gives a character and a
                    // corporation the same id.
                    'character_id' => $recipient['id'],
                    'blueprint_type_id' => $line['type_id'],
                    'quantity' => $line['quantity'],
                    'runs' => $line['runs'],
                    'source' => BasketLine::STOCK,
                    'me' => $line['me'],
                    'te' => $line['te'],
                    'price' => $price,
                    'notes' => $notes,
                    'status' => 'pending',
                ]);
            }

            $order->update(['total' => $total]);

            // Someone the library would let hold these copies anyway.
            if ($member) {
                $this->orders->setAside($order);
            }

            return $order;
        });

        $this->orders->announceSent($order);

        return $order;
    }

    /** The same copies on two lines are one line, or they'd be counted twice against what's free. */
    private function together(array $lines): array
    {
        $together = [];

        foreach ($lines as $line) {
            $key = implode(':', [$line['type_id'], $line['me'], $line['te'], $line['runs']]);
            $together[$key] ??= ['quantity' => 0] + $line;
            $together[$key]['quantity'] += $line['quantity'];
        }

        return array_values($together);
    }

    private function makeRoom(Programme $programme, string $column, int $recipientId, int $userId): void
    {
        $open = Order::where('programme_id', $programme->id)->where('from_shop', true)->whereIn('stage', Order::OPEN);

        // By account as well: a guest can type anyone's name, and that must not
        // use up the orders of the member it belongs to.
        if ((clone $open)->where($column, $recipientId)->where('user_id', $userId)->count() >= self::MOST_OPEN_EACH) {
            throw Refused::because('shop_too_many', ['max' => self::MOST_OPEN_EACH]);
        }

        if ($userId === Order::GUEST && $open->where('user_id', Order::GUEST)->where('stage', Order::SENT)->count() >= self::MOST_WAITING) {
            throw Refused::because('shop_busy');
        }
    }
}
