<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\BlueprintRequest;
use Illuminate\Support\Facades\Log;

/**
 * Tells other plugins about a request through Manager Core, when it is there.
 *
 * One event per blueprint, also when several were asked for together: that is
 * what subscribers count. order_id says which belong together, and is null for
 * a request from before 3.0. character_id is always the requester; whoever
 * acted is actor_character_id.
 */
class RequestEvents
{
    public function publish(string $what, BlueprintRequest $line, ?int $actorCharacterId = null): void
    {
        if (!class_exists(\ManagerCore\Topics::class)) {
            return;
        }

        try {
            \ManagerCore\Topics::publish('blueprint.request.' . $what, [
                'request_id' => (int) $line->id,
                'order_id' => $line->order_id !== null ? (int) $line->order_id : null,
                'corporation_id' => (int) $line->corporation_id,
                'character_id' => (int) $line->character_id,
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
