<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Models\BasketLine;
use BlueprintManager\Services\BasketService;
use BlueprintManager\Services\BuildList;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class BasketController extends Controller
{
    use ActsForCorporations;

    public function __construct(private BasketService $baskets)
    {
    }

    public function show(int $corporationId)
    {
        $this->allow('visible', $corporationId);

        return $this->basket($corporationId);
    }

    public function take(Request $request, int $corporationId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate([
            'type_id' => 'required|integer',
            'me' => 'required|integer|min:0|max:10',
            'te' => 'required|integer|min:0|max:20',
            'runs' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1|max:1000',
        ]);

        $this->baskets->take(auth()->id(), $corporationId, (int) $asked['type_id'], (int) $asked['me'], (int) $asked['te'], (int) $asked['runs'], (int) $asked['quantity']);

        return $this->basket($corporationId);
    }

    public function order(Request $request, int $corporationId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate([
            'type_id' => 'required|integer',
            'runs' => 'required|integer|min:1|max:1000000',
            'quantity' => 'required|integer|min:1|max:1000',
        ]);

        $this->baskets->order(auth()->id(), $corporationId, (int) $asked['type_id'], (int) $asked['quantity'], (int) $asked['runs']);

        return $this->basket($corporationId);
    }

    /**
     * Everything it takes to build something, as it stands now. Nothing is held yet.
     */
    public function plan(Request $request, BuildList $builds, int $corporationId, int $typeId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate([
            'units' => 'required|integer|min:1|max:10000',
            'me' => 'nullable|integer|min:0|max:10',
            'parts_me' => 'required|integer|min:0|max:10',
            'skip' => 'array|max:200',
            'skip.*' => 'integer',
        ]);

        return response()->json(['success' => true] + $builds->plan(
            $corporationId,
            $typeId,
            (int) $asked['units'],
            isset($asked['me']) ? (int) $asked['me'] : null,
            (int) $asked['parts_me'],
            array_map('intval', $asked['skip'] ?? [])
        ));
    }

    /**
     * Put the list in the basket the way the member saw it.
     */
    public function addAll(Request $request, int $corporationId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate([
            'copies' => 'required|array|min:1|max:200',
            'copies.*.type_id' => 'required|integer',
            'copies.*.source' => ['required', Rule::in([BasketLine::STOCK, BasketLine::ORDER])],
            'copies.*.me' => 'required|integer|min:0|max:10',
            'copies.*.te' => 'required|integer|min:0|max:20',
            'copies.*.runs' => 'required|integer|min:1|max:1000000',
            'copies.*.quantity' => 'required|integer|min:1|max:1000',
        ]);

        $this->baskets->addAll(auth()->id(), $corporationId, array_map(
            fn ($copy) => ['source' => $copy['source']] + array_map('intval', $copy),
            $asked['copies']
        ));

        return $this->basket($corporationId);
    }

    public function update(Request $request, int $corporationId, int $lineId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate(['quantity' => 'required|integer|min:0|max:1000']);

        $this->baskets->setQuantity(auth()->id(), $corporationId, $lineId, (int) $asked['quantity']);

        return $this->basket($corporationId);
    }

    public function clear(int $corporationId)
    {
        $this->allow('visible', $corporationId);
        $this->baskets->clear(auth()->id(), $corporationId);

        return $this->basket($corporationId);
    }

    public function send(Request $request, int $corporationId)
    {
        $this->allow('visible', $corporationId);
        $asked = $request->validate([
            'destination_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Requests always come from the main, so they carry the name people know.
        if (!auth()->user()->main_character_id) {
            throw Refused::because('no_main');
        }

        $order = $this->baskets->send(
            auth()->id(),
            $corporationId,
            (int) auth()->user()->main_character_id,
            isset($asked['destination_id']) ? (int) $asked['destination_id'] : null,
            $asked['notes'] ?? null
        );

        return response()->json(['success' => true, 'key' => $order->order_key]);
    }

    private function basket(int $corporationId)
    {
        return response()->json(['success' => true] + $this->baskets->present(auth()->id(), $corporationId));
    }
}
