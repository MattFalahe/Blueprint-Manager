<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Who a name typed on the public shop belongs to. The contract goes to that
 * character, so a name EVE doesn't know is worth catching before it's sent.
 */
class CharacterNames
{
    private const URL = 'https://esi.evetech.net/latest/universe/ids/';
    private const TIMEOUT = 8;

    /**
     * SeAT's own records first: they answer when EVE's servers don't.
     *
     * @return array{id: int, name: string}
     */
    public function find(string $name): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        $known = DB::table('character_infos')->where('name', $name)->first(['character_id as id', 'name'])
            ?? DB::table('universe_names')->where('category', 'character')->where('name', $name)->first(['entity_id as id', 'name']);

        if ($known) {
            return ['id' => (int) $known->id, 'name' => $known->name];
        }

        try {
            $answer = Http::timeout(self::TIMEOUT)
                ->withHeaders(['User-Agent' => 'SeAT-BlueprintManager/' . config('blueprint-manager.version', 'unknown')])
                ->acceptJson()
                ->post(self::URL, [$name]);
        } catch (\Throwable $e) {
            Log::warning('[Blueprint Manager] Could not check a character name with EVE: ' . $e->getMessage());

            throw Refused::because('name_unchecked', [], 503);
        }

        if (!$answer->successful()) {
            Log::warning('[Blueprint Manager] Could not check a character name with EVE: HTTP ' . $answer->status());

            throw Refused::because('name_unchecked', [], 503);
        }

        $found = $answer->json('characters.0');

        return isset($found['id'], $found['name'])
            ? ['id' => (int) $found['id'], 'name' => (string) $found['name']]
            : throw Refused::because('no_such_character', ['name' => $name]);
    }
}
