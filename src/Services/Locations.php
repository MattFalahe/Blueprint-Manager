<?php

namespace BlueprintManager\Services;

use Illuminate\Support\Facades\DB;

/**
 * Stations, structures and systems, from what SeAT already knows.
 */
class Locations
{
    public const STATION = 'station';
    public const STRUCTURE = 'structure';
    public const SYSTEM = 'system';

    public const TYPES = [self::STATION, self::STRUCTURE, self::SYSTEM];

    private const EACH = 10;
    private const STATIONS = 15;

    /** @return array<int, array{type: string, id: int, name: string}> */
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $like = '%' . addcslashes($term, '\\%_') . '%';
        $found = [];

        foreach ([self::STRUCTURE, self::STATION, self::SYSTEM] as $type) {
            [$places, $id, $name] = $this->places($type);

            $rows = $places->where($name, 'like', $like)->orderBy($name)->limit(self::EACH)->get([$id . ' as id', $name . ' as name']);

            foreach ($rows as $row) {
                $found[] = ['type' => $type, 'id' => (int) $row->id, 'name' => $row->name];
            }
        }

        return $found;
    }

    public function name(string $type, int $id): ?string
    {
        [$places, $key, $name] = $this->places($type);

        return $places->where($key, $id)->value($name);
    }

    /** The name of a station or structure, whichever it is. */
    public function nameOf(int $id): ?string
    {
        return $this->name(self::STATION, $id) ?? $this->name(self::STRUCTURE, $id);
    }

    /**
     * Whether something at one place is where it should be. Null when SeAT
     * doesn't know the place well enough to say.
     */
    public function isAt(int $id, string $type, int $wanted): ?bool
    {
        if ($type !== self::SYSTEM) {
            return $id === $wanted;
        }

        $system = DB::table('mapDenormalize')->where('itemID', $id)->value('solarSystemID')
            ?? DB::table('universe_structures')->where('structure_id', $id)->value('solar_system_id');

        return $system === null ? null : (int) $system === $wanted;
    }

    /**
     * Stations come from the static data: SeAT's own table only has the ones
     * something of a character's turned up in.
     *
     * @return array{0: \Illuminate\Database\Query\Builder, 1: string, 2: string}
     */
    private function places(string $type): array
    {
        return match ($type) {
            self::STATION => [DB::table('mapDenormalize')->where('groupID', self::STATIONS), 'itemID', 'itemName'],
            self::STRUCTURE => [DB::table('universe_structures'), 'structure_id', 'name'],
            self::SYSTEM => [DB::table('solar_systems'), 'system_id', 'name'],
        };
    }
}
