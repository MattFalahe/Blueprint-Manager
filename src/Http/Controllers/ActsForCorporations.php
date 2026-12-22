<?php

namespace BlueprintManager\Http\Controllers;

use BlueprintManager\Exceptions\Refused;
use BlueprintManager\Services\BlueprintAccessService;
use Illuminate\Support\Facades\DB;

trait ActsForCorporations
{
    /**
     * @param  string  $set  one of BlueprintAccessService's sets: visible, manageable, watchable, stock, configurable
     */
    private function allow(string $set, int $corporationId): void
    {
        $corporationIds = app(BlueprintAccessService::class)->{$set . 'CorporationIds'}();

        if (!BlueprintAccessService::covers($corporationIds, $corporationId)) {
            throw Refused::because('no_access', [], 403);
        }
    }

    /**
     * Who acts: the main character, so Discord and the history show the name
     * people know. The newest linked one only when no main is set.
     */
    private function actingCharacterId(): int
    {
        $user = auth()->user();
        $characterId = $user->main_character_id ?: DB::table('refresh_tokens')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->value('character_id');

        if (!$characterId) {
            throw Refused::because('no_character');
        }

        return (int) $characterId;
    }
}
