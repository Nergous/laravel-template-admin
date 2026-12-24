<?php

namespace App\Support;

/**
 * Splits the old and new value of an activity log field into unchanged and
 * changed segments: lists by item, long strings by the differing middle.
 */
final class ValueDiff
{
    /** Strings shorter than this read fine side by side without marks. */
    private const MIN_MARKED_LENGTH = 24;

    /**
     * @return array{old: list<array{text: string, changed: bool}>, new: list<array{text: string, changed: bool}>}
     */
    public static function between(mixed $old, mixed $new): array
    {
        if (is_array($old) && is_array($new) && array_is_list($old) && array_is_list($new)) {
            $before = array_map(self::display(...), $old);
            $after = array_map(self::display(...), $new);

            return [
                'old' => array_map(fn (string $text) => ['text' => $text, 'changed' => ! in_array($text, $after, true)], $before),
                'new' => array_map(fn (string $text) => ['text' => $text, 'changed' => ! in_array($text, $before, true)], $after),
            ];
        }

        if (is_string($old) && is_string($new) && max(mb_strlen($old), mb_strlen($new)) >= self::MIN_MARKED_LENGTH) {
            return self::strings($old, $new);
        }

        return [
            'old' => [['text' => self::display($old), 'changed' => false]],
            'new' => [['text' => self::display($new), 'changed' => false]],
        ];
    }

    public static function display(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => '—',
            is_bool($value) => $value ? 'да' : 'нет',
            is_array($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }

    /**
     * @return array{old: list<array{text: string, changed: bool}>, new: list<array{text: string, changed: bool}>}
     */
    private static function strings(string $old, string $new): array
    {
        $a = mb_str_split($old);
        $b = mb_str_split($new);
        $shortest = min(count($a), count($b));

        $start = 0;
        while ($start < $shortest && $a[$start] === $b[$start]) {
            $start++;
        }

        $end = 0;
        while ($end < $shortest - $start && $a[count($a) - 1 - $end] === $b[count($b) - 1 - $end]) {
            $end++;
        }

        $split = function (array $chars) use ($start, $end): array {
            $segments = [
                [array_slice($chars, 0, $start), false],
                [array_slice($chars, $start, count($chars) - $start - $end), true],
                [$end > 0 ? array_slice($chars, -$end) : [], false],
            ];

            return array_values(array_map(
                fn (array $segment) => ['text' => implode('', $segment[0]), 'changed' => $segment[1]],
                array_filter($segments, fn (array $segment) => $segment[0] !== []),
            ));
        };

        return ['old' => $split($a), 'new' => $split($b)];
    }
}
