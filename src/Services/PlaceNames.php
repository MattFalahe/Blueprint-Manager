<?php

namespace BlueprintManager\Services;

/**
 * The two ways a planet is numbered in the name of a station.
 *
 * EVE writes "Jita IV - Moon 4 - Caldari Navy Assembly Plant", and so did
 * SeAT's static data until the end of 2026. Since then it has "Jita 4 - Moon 4
 * - ...". Which one an install has depends on when SeAT was last updated, and
 * a name copied from the game is always the first, so a search has to ask for
 * both.
 */
final class PlaceNames
{
    private const HIGHEST = 39;

    /**
     * The text as typed, and the same text with its planet numbered the other
     * way when it names one.
     *
     * @return array<int, string>
     */
    public static function spellings(string $text): array
    {
        $text = trim($text);

        if (!preg_match('/^(\S.*?\s+)??([ivx]+|\d{1,2})(\s+[-(].*)?$/iu', $text, $parts)) {
            return [$text];
        }

        $before = $parts[1] ?? '';
        $after = $parts[3] ?? '';

        // A number on its own could be anything, and would match half of EVE.
        if ($before === '' && $after === '') {
            return [$text];
        }

        if (ctype_digit($parts[2])) {
            $other = self::roman((int) $parts[2]);
        } else {
            $other = self::number($parts[2]);
            // "Amarr VIII (Oris) - Moon 1" is "Amarr 8 - Moon 1" in the new
            // data. Only the planet itself, and a station with no moon in its
            // name, still have both the numeral and the planet's own name.
            $after = preg_replace('/^\s+\([^)]*\)?/u', '', $after);
        }

        return $other === null ? [$text] : [$text, $before . $other . $after];
    }

    private static function roman(int $number): ?string
    {
        if ($number < 1 || $number > self::HIGHEST) {
            return null;
        }

        return str_repeat('X', intdiv($number, 10))
            . ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX'][$number % 10];
    }

    private static function number(string $roman): ?string
    {
        for ($number = 1; $number <= self::HIGHEST; $number++) {
            if (self::roman($number) === strtoupper($roman)) {
                return (string) $number;
            }
        }

        return null;
    }
}
