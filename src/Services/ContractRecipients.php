<?php

namespace BlueprintManager\Services;

use BlueprintManager\Exceptions\Refused;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Who a name typed on the public shop belongs to. The contract goes to them, so
 * only a character or corporation that exists can order.
 *
 * SeAT's own records come first, then EVE's servers, then zKillboard when
 * EVE's don't answer. EveWho only looks up ids, and DOTLAN has no characters.
 */
class ContractRecipients
{
    public const CHARACTER = 'character';
    public const CORPORATION = 'corporation';

    private const EVE_URL = 'https://esi.evetech.net/latest/universe/ids/';
    private const ZKILLBOARD_URL = 'https://zkillboard.com/autocomplete/%s/';

    private const TIMEOUT = 8;

    /** For the rest of an answer SeAT already gave part of. */
    private const SHORT_TIMEOUT = 3;

    private const FOUND_MINUTES = 10;
    private const PARTIAL_MINUTES = 1;

    /**
     * Everyone with exactly this name: a character, a corporation, or one of
     * each. Empty when there's nobody.
     *
     * @return array<int, array{kind: string, id: int, name: string}>
     */
    public function find(string $name): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $key = 'blueprint-manager:recipient:' . md5(mb_strtolower($name));
        $found = Cache::get($key);

        if (is_array($found)) {
            return $found;
        }

        $known = $this->only($name, $this->fromSeat($name));

        // Asked even when SeAT knows one: a character and a corporation can
        // share a name, and SeAT may have met only the other one.
        $asked = $this->fromEve($name, $known === [] ? self::TIMEOUT : self::SHORT_TIMEOUT);
        $answered = $asked !== null;

        if (!$answered && $known === []) {
            $asked = $this->fromZkillboard($name);
        }

        $found = array_values($known + $this->only($name, $asked ?? []));

        // zKillboard not having someone doesn't mean there's nobody.
        if ($found === [] && !$answered) {
            throw Refused::because('name_unchecked', [], 503);
        }

        Cache::put($key, $found, now()->addMinutes($answered && $found !== [] ? self::FOUND_MINUTES : self::PARTIAL_MINUTES));

        return $found;
    }

    /**
     * The one an order is for.
     *
     * @return array{kind: string, id: int, name: string}
     */
    public function pick(string $name, ?string $kind): array
    {
        $found = collect($this->find($name))->when($kind !== null, fn ($all) => $all->where('kind', $kind))->values();

        return match ($found->count()) {
            0 => throw Refused::because('nobody_called_that', ['name' => $name]),
            1 => $found[0],
            default => throw Refused::because('name_twice', ['name' => $name]),
        };
    }

    private function fromSeat(string $name): array
    {
        $found = [];

        foreach ([self::CHARACTER => ['character_infos', 'character_id'], self::CORPORATION => ['corporation_infos', 'corporation_id']] as $kind => [$table, $id]) {
            $rows = DB::table($table)->where('name', $name)->get([$id . ' as id', 'name'])
                ->concat(DB::table('universe_names')->where('category', $kind)->where('name', $name)->get(['entity_id as id', 'name']));

            foreach ($rows as $row) {
                $found[] = ['kind' => $kind, 'id' => $row->id, 'name' => $row->name];
            }
        }

        return $found;
    }

    /** Null when EVE didn't answer. */
    private function fromEve(string $name, int $timeout): ?array
    {
        $answer = $this->ask('EVE', $timeout, fn (PendingRequest $http) => $http->post(self::EVE_URL, [$name]));

        if ($answer === null) {
            return null;
        }

        $found = [];

        foreach (['characters' => self::CHARACTER, 'corporations' => self::CORPORATION] as $list => $kind) {
            foreach ((array) $answer->json($list) as $row) {
                $found[] = ['kind' => $kind] + (array) $row;
            }
        }

        return $found;
    }

    /** Null when it didn't answer. */
    private function fromZkillboard(string $name): ?array
    {
        $answer = $this->ask('zKillboard', self::TIMEOUT, fn (PendingRequest $http) => $http->get(sprintf(self::ZKILLBOARD_URL, rawurlencode($name))));

        return $answer === null ? null : array_map(fn ($row) => ['kind' => $row['type'] ?? null] + (array) $row, (array) $answer->json());
    }

    private function ask(string $who, int $timeout, callable $request): ?Response
    {
        try {
            $answer = $request(Http::timeout($timeout)
                ->withHeaders(['User-Agent' => 'SeAT-BlueprintManager/' . config('blueprint-manager.version', 'unknown')])
                ->acceptJson());

            if ($answer->successful()) {
                return $answer;
            }

            $problem = 'HTTP ' . $answer->status();
        } catch (\Throwable $e) {
            $problem = $e->getMessage();
        }

        Log::warning('[Blueprint Manager] ' . $who . ' could not check a name typed in the public shop: ' . $problem);

        return null;
    }

    /**
     * One of each kind at most, by kind. A database can take two spellings for
     * the same name, and zKillboard lists everything that starts with it.
     */
    private function only(string $name, array $rows): array
    {
        $found = [];

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $called = (string) ($row['name'] ?? '');

            if (in_array($row['kind'], [self::CHARACTER, self::CORPORATION], true)
                && $id > 0
                && !$this->isNpc($id)
                && mb_strtolower($called) === mb_strtolower($name)) {
                $found[$row['kind']] ??= ['kind' => $row['kind'], 'id' => $id, 'name' => $called];
            }
        }

        return $found;
    }

    /** Agents and their corporations have names too, but take no contracts. */
    private function isNpc(int $id): bool
    {
        return ($id >= 1000000 && $id < 2000000) || ($id >= 3000000 && $id < 4000000);
    }
}
