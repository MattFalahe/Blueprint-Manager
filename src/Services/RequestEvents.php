<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\BlueprintRequest;
use BlueprintManager\Models\Order;
use Illuminate\Support\Facades\Log;

/**
 * Tells other plugins about a request through Manager Core, when it is there.
 *
 * One event per blueprint, also when several were asked for together: that is
 * what subscribers count. order_id says which belong together, and is null for
 * a request from before 3.0. character_id is the requester; whoever acted is
 * actor_character_id. A guest of the public shop only typed a name, so it goes
 * in guest_character_id instead and never ends up on a member's record.
 */
class RequestEvents
{
    public function publish(string $what, BlueprintRequest $line, ?int $actorCharacterId = null): void
    {
        if (!class_exists(\ManagerCore\Topics::class)) {
            return;
        }

        try {
            $guest = $line->order_id !== null && $line->order?->user_id === Order::GUEST;

            \ManagerCore\Topics::publish('blueprint.request.' . $what, [
                'request_id' => (int) $line->id,
                'order_id' => $line->order_id !== null ? (int) $line->order_id : null,
                'corporation_id' => (int) $line->corporation_id,
                'character_id' => $guest ? null : (int) $line->character_id,
                'guest_character_id' => $guest ? (int) $line->character_id : null,
                'blueprint_type_id' => (int) $line->blueprint_type_id,
                'quantity' => (int) $line->quantity,
                'runs' => $line->runs !== null ? (int) $line->runs : null,
                'status' => (string) $line->status,
                'actor_character_id' => $actorCharacterId,
                'response_notes' => $line->response_notes,
                'occurred_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Blueprint Manager] EventBus publish failed: ' . $e->getMessage());
        }
    }
}
