<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\BasketLine;
use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Hold;
use BlueprintManager\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sets copies aside and lets them go.
 */
class HoldService
{
    private const ATTEMPTS = 3;

    /** ESI can answer an asset sync with a list this old. */
    private const ASSET_CACHE_MINUTES = 60;

    public function __construct(private LibraryStockService $stock)
    {
    }

    /**
     * Bring a basket line's held copies to its quantity, as far as the library
     * has them. Returns how many it holds now.
     */
    public function fill(Order $basket, BasketLine $line, Carbon $until): int
    {
        $copies = $this->stock->copies($basket->corporation_id, $line->type_id, $line->me, $line->te, $line->runs);

        // A copy that was used, moved or lent since is no longer one to hold.
        $this->ofLine(Hold::BASKET, $line->id)->whereNotIn('item_id', $copies)->delete();

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $missing = $line->quantity - $this->ofLine(Hold::BASKET, $line->id)->count();

            if ($missing <= 0) {
                break;
            }

            $own = $this->ofLine(Hold::BASKET, $line->id)->pluck('item_id')->all();
            Hold::expired()->where('corporation_id', $basket->corporation_id)->where('type_id', $line->type_id)->whereNotIn('item_id', $own)->delete();

            $taken = Hold::where('corporation_id', $basket->corporation_id)->where('type_id', $line->type_id)->pluck('item_id')->all();
            $pick = array_slice(array_values(array_diff($copies, $taken)), 0, $missing);

            if ($pick === []) {
                break;
            }

            $this->insert($pick, $basket, $line->type_id, $line->id, Hold::BASKET, $until);
        }

        $extra = $this->ofLine(Hold::BASKET, $line->id)->count() - $line->quantity;
        if ($extra > 0) {
            Hold::whereIn('id', $this->ofLine(Hold::BASKET, $line->id)->orderByDesc('id')->limit($extra)->pluck('id'))->delete();
        }

        $this->ofLine(Hold::BASKET, $line->id)->update(['expires_at' => $until]);

        return $this->ofLine(Hold::BASKET, $line->id)->count();
    }

    /**
     * Set given copies aside for a sent request, unless somebody has them.
     */
    public function keep(array $itemIds, Order $order, int $typeId, int $lineId): void
    {
        $this->insert($itemIds, $order, $typeId, $lineId, Hold::REQUEST, null);
    }

    /**
     * Set copies aside for a line of a sent request that has none yet. Returns
     * how many it has now.
     *
     * @param  int[]  $copies  the ones it may have
     */
    public function reserve(Order $order, BlueprintRequest $line, array $copies): int
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $missing = $line->quantity - $this->ofLine(Hold::REQUEST, $line->id)->count();

            if ($missing <= 0) {
                break;
            }

            Hold::expired()->where('corporation_id', $order->corporation_id)->where('type_id', $line->blueprint_type_id)->delete();
            $taken = Hold::where('corporation_id', $order->corporation_id)->where('type_id', $line->blueprint_type_id)->pluck('item_id')->all();
            $pick = array_slice(array_values(array_diff($copies, $taken)), 0, $missing);

            if ($pick === []) {
                break;
            }

            $this->insert($pick, $order, $line->blueprint_type_id, $line->id, Hold::REQUEST, null);
        }

        return $this->ofLine(Hold::REQUEST, $line->id)->count();
    }

    /**
     * The unique item id settles who gets a copy two people reach for at once:
     * the second insert is ignored.
     */
    private function insert(array $itemIds, Order $order, int $typeId, int $lineId, string $kind, ?Carbon $until): void
    {
        Hold::insertOrIgnore(array_map(fn ($itemId) => [
            'item_id' => $itemId,
            'corporation_id' => $order->corporation_id,
            'type_id' => $typeId,
            'order_id' => $order->id,
            'line_id' => $lineId,
            'user_id' => $order->user_id,
            'kind' => $kind,
            'expires_at' => $until,
            'created_at' => now(),
            'updated_at' => now(),
        ], $itemIds));
    }

    /** The basket's holds become the request's, with no end. */
    public function hand(int $basketLineId, int $requestLineId): void
    {
        $this->ofLine(Hold::BASKET, $basketLineId)->update(['kind' => Hold::REQUEST, 'line_id' => $requestLineId, 'expires_at' => null]);
    }

    public function releaseOrder(Order $order): void
    {
        Hold::where('order_id', $order->id)->delete();
    }

    /**
     * SeAT lists a copy for hours after it left the hangar. Let go of right
     * away, it would be back on the shelf for the next one to order.
     */
    public function handOver(Order $order): void
    {
        Hold::where('order_id', $order->id)->update(['kind' => Hold::GONE, 'expires_at' => null]);
    }

    /**
     * Forget the copies SeAT no longer lists, and the ones a newer asset list
     * still has: those stayed, and another one was handed over.
     */
    public function forgetHandedOver(): void
    {
        foreach (Hold::where('kind', Hold::GONE)->get() as $hold) {
            $listed = DB::table('corporation_blueprints')
                ->where('item_id', $hold->item_id)
                ->where('corporation_id', $hold->corporation_id)
                ->exists();

            $stayed = $listed && DB::table('corporation_assets')
                ->where('item_id', $hold->item_id)
                ->where('corporation_id', $hold->corporation_id)
                ->where('updated_at', '>', $hold->updated_at->copy()->addMinutes(self::ASSET_CACHE_MINUTES))
                ->exists();

            if (!$listed || $stayed) {
                $hold->delete();
            }
        }
    }

    public function releaseLine(string $kind, int $lineId): void
    {
        $this->ofLine($kind, $lineId)->delete();
    }

    private function ofLine(string $kind, int $lineId)
    {
        return Hold::where('kind', $kind)->where('line_id', $lineId);
    }
}
