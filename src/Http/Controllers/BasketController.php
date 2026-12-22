<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Services\BasketService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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
