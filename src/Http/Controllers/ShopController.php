<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Models\Destination;
use BlueprintManager\Models\Order;
use BlueprintManager\Models\Programme;
use BlueprintManager\Services\BlueprintAccessService;
use BlueprintManager\Services\CharacterNames;
use BlueprintManager\Services\ShopService;
use BlueprintManager\Services\ShopStock;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * The public shop. No login: everything here can be opened by anyone who has
 * the address.
 */
class ShopController extends Controller
{
    public function __construct(private ShopService $shop)
    {
    }

    public function show(string $slug, ShopStock $stock)
    {
        $programme = $this->programme($slug);

        if (!$programme->shopIsOpen()) {
            return response()->view('blueprint-manager::shop.closed', ['programme' => $programme] + $this->look($programme));
        }

        [$character, , $member] = $this->visitor($programme);
        $page = $stock->page($programme);
        $places = Destination::ofProgramme($programme->id)->get()->map->only(['id', 'name', 'kind', 'fee'])->all();

        return view('blueprint-manager::shop.show', $this->look($programme) + [
            'programme' => $programme,
            'stock' => $page,
            'places' => $places,
            'character' => $character,
            'member' => $member,
            'script' => [
                'slug' => $programme->shop_slug,
                'send' => route('blueprint-manager.shop.send', ['slug' => $programme->shop_slug], false),
                'types' => $page['types'],
                'places' => $places,
                'known' => $character !== null,
                'most' => ['lines' => ShopService::MOST_LINES, 'copies' => ShopService::MOST_COPIES],
                'basket' => trans('blueprint-manager::shop.basket'),
                'text' => trans('blueprint-manager::shop.js'),
            ],
        ]);
    }

    public function send(Request $request, string $slug, CharacterNames $names)
    {
        $programme = $this->programme($slug);
        [$character, $userId, $member] = $this->visitor($programme);

        $asked = $request->validate([
            'name' => [$character === null ? 'required' : 'nullable', 'string', 'min:3', 'max:37'],
            'destination_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
            'lines' => 'required|array|min:1|max:' . ShopService::MOST_LINES,
            'lines.*.type_id' => 'required|integer|min:1',
            'lines.*.me' => 'required|integer|min:0|max:10',
            'lines.*.te' => 'required|integer|min:0|max:20',
            'lines.*.runs' => 'required|integer|min:1',
            'lines.*.quantity' => 'required|integer|min:1|max:' . ShopService::MOST_COPIES,
        ]);

        $character ??= $names->find($asked['name']);

        $order = $this->shop->send(
            $programme,
            $character,
            $userId,
            $member,
            array_map(fn ($line) => array_map('intval', $line), $asked['lines']),
            isset($asked['destination_id']) ? (int) $asked['destination_id'] : null,
            $asked['notes'] ?? null
        );

        // Said once, right after ordering. The page itself never names anyone:
        // its address travels in a contract others can read.
        $request->session()->flash('blueprint-shop-name', $character['name']);

        return response()->json([
            'success' => true,
            'url' => route('blueprint-manager.shop.order', ['slug' => $programme->shop_slug, 'key' => $order->order_key], false),
        ]);
    }

    public function order(string $slug, string $key)
    {
        $programme = $this->programme($slug);
        $order = Order::where('order_key', strtolower($key))->where('programme_id', $programme->id)->where('from_shop', true)->firstOrFail();

        return view('blueprint-manager::shop.order', $this->look($programme) + [
            'programme' => $programme,
            'order' => $order,
            'lines' => $order->lines()->with('blueprintType')->get(),
            'steps' => $this->steps($order),
            'name' => session('blueprint-shop-name'),
        ]);
    }

    /** @return array<int, array{text: string, done: bool}> */
    private function steps(Order $order): array
    {
        $at = array_search($order->stage, [Order::SENT, Order::APPROVED, Order::READY, Order::CONTRACT_SENT, Order::DELIVERED], true);

        if ($order->stage === Order::COPYING) {
            $at = 1;
        }

        return array_map(fn ($step, $text) => ['text' => $text, 'done' => $at !== false && $at >= $step],
            [0, 1, 3, 4],
            array_map(fn ($name) => trans('blueprint-manager::shop.steps.' . $name), ['sent', 'approved', 'contract', 'delivered'])
        );
    }

    private function programme(string $slug): Programme
    {
        return $this->shop->find($slug) ?? abort(404);
    }

    private function look(Programme $programme): array
    {
        $corporation = $programme->corporation->name ?? 'Corporation';

        return [
            'corporation' => $corporation,
            'title' => $programme->shop_title ?: trans('blueprint-manager::shop.title', ['corporation' => $corporation]),
        ];
    }

    /**
     * Whoever is signed in to SeAT is known already. One who may request from
     * this library anyway has their copies set aside straight away, like there.
     *
     * @return array{0: array{id: int, name: string}|null, 1: int, 2: bool}
     */
    private function visitor(Programme $programme): array
    {
        $user = auth()->user();
        $name = $user?->main_character_id ? DB::table('character_infos')->where('character_id', $user->main_character_id)->value('name') : null;

        if ($name === null) {
            return [null, Order::GUEST, false];
        }

        return [
            ['id' => (int) $user->main_character_id, 'name' => $name],
            (int) $user->id,
            $user->can('blueprint-manager.request')
                && BlueprintAccessService::covers(app(BlueprintAccessService::class)->visibleCorporationIds(), $programme->corporation_id),
        ];
    }
}
