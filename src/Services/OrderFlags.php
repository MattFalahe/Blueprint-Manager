<?php

namespace BlueprintManager\Services;

/**
 * Puts a request's contract flags into words, for the page and for Discord.
 */
class OrderFlags
{
    /** @return string[] */
    public static function describe(array $flags): array
    {
        $say = fn (string $key, array $values = []) => trans('blueprint-manager::orders.flags.' . $key, $values);
        $lines = [];

        foreach ($flags as $flag => $about) {
            switch ($flag) {
                case 'wrong_recipient':
                    $lines[] = $say(isset($about['wanted']) ? 'wrong_guest' : $flag, ['name' => $about['name'] ?? '#' . $about['id'], 'wanted' => $about['wanted'] ?? '']);
                    break;
                case 'items_differ':
                    foreach ($about as $item) {
                        $lines[] = $say($flag, $item);
                    }
                    break;
                case 'price_above':
                    $lines[] = $say($flag, array_map('number_format', $about));
                    break;
                case 'key_reused':
                    $lines[] = $say($flag, ['contracts' => implode(', ', $about['contracts'])]);
                    break;
                case 'contract_failed':
                    $lines[] = $say($flag . '_' . (in_array($about['how'], ['expired', 'rejected', 'cancelled'], true) ? $about['how'] : 'other'));
                    break;
                case 'wrong_place':
                case 'still_in_hangar':
                    $lines[] = $say($flag, $about);
                    break;
            }
        }

        return $lines;
    }
}
