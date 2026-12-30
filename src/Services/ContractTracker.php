<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the contracts that carry a request's key and moves the request on.
 *
 * What looks wrong is flagged for a manager and never stops anything. SeAT's
 * contract items don't say whether a blueprint is a copy, nor its runs, ME or
 * TE, so those can't be checked here.
 */
class ContractTracker
{
    private const FINISHED = ['finished', 'finished_issuer', 'finished_contractor'];
    private const LIVE = ['outstanding', 'in_progress'];

    /** How long a delivered request is still watched for its key coming back. */
    private const WATCH_DAYS = 14;

    /** ESI can answer an asset sync with a list this old. */
    private const ASSET_CACHE_MINUTES = 60;

    public function __construct(private OrderService $orders, private DiscordNotificationService $discord, private Locations $locations)
    {
    }

    public function track(Programme $programme): void
    {
        $orders = Order::where('programme_id', $programme->id)
            ->where(fn ($query) => $query->whereIn('stage', Order::OPEN)
                ->orWhere(fn ($done) => $done->where('stage', Order::DELIVERED)->where('delivered_at', '>', now()->subDays(self::WATCH_DAYS))))
            ->get();

        if ($orders->isEmpty()) {
            return;
        }

        $byKey = $this->contracts($programme, $orders->min('sent_at'))
            ->flatMap(function ($contract) {
                preg_match_all(OrderService::KEY_PATTERN, (string) $contract->title, $keys);

                return array_map(fn ($key) => ['key' => strtolower($key), 'contract' => $contract], array_unique($keys[0]));
            })
            ->groupBy('key')
            ->map(fn ($found) => $found->pluck('contract'));

        foreach ($orders as $order) {
            $contracts = $byKey->get($order->order_key);

            if ($contracts) {
                try {
                    $this->follow($order, $contracts);
                } catch (Refused $e) {
                    // A manager moved it on while this ran.
                }
            }
        }
    }

    /**
     * Contracts the programme's issuer made with something like a key in the
     * description.
     */
    public function contracts(Programme $programme, $since): Collection
    {
        $byCharacter = $programme->contract_issuer === Programme::ISSUER_CHARACTER;
        $issuer = $byCharacter ? $programme->issuer_character_id : $programme->corporation_id;

        return DB::table('contract_details')
            ->whereIn('contract_id', DB::table($byCharacter ? 'character_contracts' : 'corporation_contracts')
                ->select('contract_id')
                ->where($byCharacter ? 'character_id' : 'corporation_id', $issuer))
            ->where($byCharacter ? 'issuer_id' : 'issuer_corporation_id', $issuer)
            ->when(!$byCharacter, fn ($query) => $query->where('for_corporation', true))
            ->where('type', 'item_exchange')
            ->where('title', 'like', '%bp-%')
            ->where('date_issued', '>=', $since)
            ->orderByDesc('date_issued')
            ->get(['contract_id', 'issuer_id', 'assignee_id', 'status', 'title', 'price', 'date_issued', 'date_expired', 'start_location_id']);
    }

    private function follow(Order $order, Collection $contracts): void
    {
        $finished = $contracts->first(fn ($contract) => in_array($contract->status, self::FINISHED, true));
        $live = $contracts->first(fn ($contract) => $this->isLive($contract));
        $standing = $contracts->filter(fn ($contract) => $this->isLive($contract) || in_array($contract->status, self::FINISHED, true));

        if ($order->stage === Order::DELIVERED) {
            $this->watchDelivered($order, $standing);

            return;
        }

        $contract = $finished ?? $live;

        if ($contract) {
            $flags = $this->flags($order, $contract, $standing);

            if ($order->stage !== Order::CONTRACT_SENT || $order->contract_id !== (int) $contract->contract_id || $flags != ($order->flags_json ?? [])) {
                $order = $this->orders->contractSent($order, (int) $contract->contract_id, $flags, (int) $contract->issuer_id, $finished === null);
            }

            if ($finished) {
                $this->orders->deliver($order, (int) $contract->issuer_id);
            }

            return;
        }

        $failed = $contracts->first();
        $known = $order->flags_json['contract_failed']['contract_id'] ?? null;

        if ($order->stage === Order::CONTRACT_SENT || $known !== (int) $failed->contract_id) {
            $this->orders->contractFailed($order, (int) $failed->contract_id, in_array($failed->status, self::LIVE, true) ? 'expired' : $failed->status);
        }
    }

    private function watchDelivered(Order $order, Collection $standing): void
    {
        $others = $standing->pluck('contract_id')->map(fn ($id) => (int) $id)->reject(fn ($id) => $id === $order->contract_id)->values()->all();
        $flags = $order->flags_json ?? [];

        if ($others === [] || isset($flags['key_reused'])) {
            return;
        }

        $order->update(['flags_json' => $flags + ['key_reused' => ['contracts' => $others]]]);
        $this->discord->notifyOrder($order, 'contract_flagged');
    }

    private function isLive(object $contract): bool
    {
        return in_array($contract->status, self::LIVE, true) && Carbon::parse($contract->date_expired, 'UTC')->isFuture();
    }

    private function flags(Order $order, object $contract, Collection $standing): array
    {
        $flags = [];

        $wanted = $order->guest_corporation_id ? [$order->guest_corporation_id] : $this->charactersOf($order);
        if (!in_array((int) $contract->assignee_id, $wanted, true)) {
            $flags['wrong_recipient'] = [
                'id' => (int) $contract->assignee_id,
                'name' => DB::table('universe_names')->where('entity_id', $contract->assignee_id)->value('name'),
            ] + ($order->isGuest() ? ['wanted' => $order->guest_name] : []);
        }

        $items = $this->itemDifferences($order, (int) $contract->contract_id);
        if ($items !== []) {
            $flags['items_differ'] = $items;
        }

        $inHangar = $this->stillInHangar($order, $contract);
        if ($inHangar > 0) {
            $flags['still_in_hangar'] = ['count' => $inHangar];
        }

        if ($order->total !== null && (float) $contract->price > $order->total) {
            $flags['price_above'] = ['asked' => (int) round($contract->price), 'quoted' => (int) round($order->total)];
        }

        $madeAt = (int) $contract->start_location_id;
        if ($order->destination_location_id && $madeAt && $this->locations->isAt($madeAt, $order->destination_location_type, $order->destination_location_id) === false) {
            $flags['wrong_place'] = ['made' => $this->locations->nameOf($madeAt) ?? '#' . $madeAt, 'wanted' => $order->destination_name];
        }

        $others = $standing->pluck('contract_id')->map(fn ($id) => (int) $id)->reject(fn ($id) => $id === (int) $contract->contract_id)->values()->all();
        if ($others !== []) {
            $flags['key_reused'] = ['contracts' => $others];
        }

        return $flags;
    }

    /** @return int[] */
    private function charactersOf(Order $order): array
    {
        return DB::table('refresh_tokens')
            ->where('user_id', $order->user_id)
            ->whereNull('deleted_at')
            ->pluck('character_id')
            ->push($order->character_id)
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array<int, array{type_id: int, name: string, asked: int, given: int}>
     */
    private function itemDifferences(Order $order, int $contractId): array
    {
        $given = DB::table('contract_items')
            ->where('contract_id', $contractId)
            ->where('is_included', true)
            ->groupBy('type_id')
            ->selectRaw('type_id, SUM(quantity) as count')
            ->pluck('count', 'type_id');

        // SeAT reads a contract's items after the contract itself.
        if ($given->isEmpty()) {
            return [];
        }

        $asked = $order->lines()->where('status', '<>', 'rejected')->get()->groupBy('blueprint_type_id')->map->sum('quantity');
        $typeIds = $asked->keys()->merge($given->keys())->unique()->sort()->values();
        $names = DB::table('invTypes')->whereIn('typeID', $typeIds)->pluck('typeName', 'typeID');

        return $typeIds
            ->filter(fn ($id) => (int) ($asked[$id] ?? 0) !== (int) ($given[$id] ?? 0))
            ->map(fn ($id) => [
                'type_id' => (int) $id,
                'name' => $names[$id] ?? '#' . $id,
                'asked' => (int) ($asked[$id] ?? 0),
                'given' => (int) ($given[$id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Held copies an asset list from after the contract still shows. They leave
     * the hangar the moment the contract is made.
     */
    private function stillInHangar(Order $order, object $contract): int
    {
        $synced = DB::table('corporation_assets')->where('corporation_id', $order->corporation_id)->max('updated_at');

        if (!$synced || Carbon::parse($synced, 'UTC')->subMinutes(self::ASSET_CACHE_MINUTES)->lte(Carbon::parse($contract->date_issued, 'UTC'))) {
            return 0;
        }

        return DB::table('corporation_assets')
            ->where('corporation_id', $order->corporation_id)
            ->whereIn('item_id', Hold::where('order_id', $order->id)->select('item_id'))
            ->count();
    }
}
