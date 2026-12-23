<?php

namespace App\Support;

/**
 * Token-level text diff used to show the exact differences between the live
 * copy of an entry and the copy on this site. Words, punctuation and HTML tags
 * are compared as separate tokens so markup changes show next to the text they
 * affect.
 */
class TextDiff
{
    /**
     * Stop searching for a minimal diff past this edit distance; values that
     * differ this much are rendered as a whole removed block and a whole added
     * block instead.
     */
    private const MAX_EDIT_DISTANCE = 500;

    /**
     * Diff segments in reading order. Each segment has a type of "equal",
     * "added" or "removed" and the text it covers.
     *
     * @return array<int, array{type: string, text: string}>
     */
    public static function segments(?string $old, ?string $new): array
    {
        $old = self::normalize($old);
        $new = self::normalize($new);

        if ($old === $new) {
            return $old === '' ? [] : [['type' => 'equal', 'text' => $old]];
        }

        $oldTokens = self::tokenize($old);
        $newTokens = self::tokenize($new);

        if ($oldTokens === [] || $newTokens === []) {
            return self::replaceAll($oldTokens, $newTokens);
        }

        return self::group(self::operations($oldTokens, $newTokens));
    }

    private static function normalize(?string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", (string) $value);
    }

    /**
     * @return array<int, string>
     */
    private static function tokenize(string $text): array
    {
        preg_match_all('/<[^>]*>|&#?\w+;|\s+|\p{L}[\p{L}\p{N}\'’-]*|[\p{N}]+|./us', $text, $matches);

        return array_values(array_filter($matches[0], static fn (string $token): bool => $token !== ''));
    }

    /**
     * Myers shortest edit script over the two token lists.
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     * @return array<int, array{type: string, text: string}>
     */
    private static function operations(array $a, array $b): array
    {
        $n = count($a);
        $m = count($b);
        $max = min($n + $m, self::MAX_EDIT_DISTANCE);
        $v = [1 => 0];
        $trace = [];

        for ($d = 0; $d <= $max; $d++) {
            $trace[] = $v;

            for ($k = -$d; $k <= $d; $k += 2) {
                if ($k === -$d || ($k !== $d && ($v[$k - 1] ?? 0) < ($v[$k + 1] ?? 0))) {
                    $x = $v[$k + 1] ?? 0;
                } else {
                    $x = ($v[$k - 1] ?? 0) + 1;
                }

                $y = $x - $k;

                while ($x < $n && $y < $m && $a[$x] === $b[$y]) {
                    $x++;
                    $y++;
                }

                $v[$k] = $x;

                if ($x >= $n && $y >= $m) {
                    return self::backtrack($trace, $a, $b, $d);
                }
            }
        }

        return self::replaceAll($a, $b);
    }

    /**
     * @param  array<int, array<int, int>>  $trace
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     * @return array<int, array{type: string, text: string}>
     */
    private static function backtrack(array $trace, array $a, array $b, int $d): array
    {
        $x = count($a);
        $y = count($b);
        $operations = [];

        for ($depth = $d; $depth >= 0; $depth--) {
            $v = $trace[$depth];
            $k = $x - $y;

            if ($k === -$depth || ($k !== $depth && ($v[$k - 1] ?? 0) < ($v[$k + 1] ?? 0))) {
                $previousK = $k + 1;
            } else {
                $previousK = $k - 1;
            }

            $previousX = $v[$previousK] ?? 0;
            $previousY = $previousX - $previousK;

            while ($x > $previousX && $y > $previousY) {
                $operations[] = ['type' => 'equal', 'text' => $a[$x - 1]];
                $x--;
                $y--;
            }

            if ($depth > 0) {
                if ($x === $previousX) {
                    $operations[] = ['type' => 'added', 'text' => $b[$y - 1]];
                    $y--;
                } else {
                    $operations[] = ['type' => 'removed', 'text' => $a[$x - 1]];
                    $x--;
                }
            }
        }

        return array_reverse($operations);
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $operations
     * @return array<int, array{type: string, text: string}>
     */
    private static function group(array $operations): array
    {
        $segments = [];

        foreach ($operations as $operation) {
            $last = count($segments) - 1;

            if ($last >= 0 && $segments[$last]['type'] === $operation['type']) {
                $segments[$last]['text'] .= $operation['text'];

                continue;
            }

            $segments[] = $operation;
        }

        return $segments;
    }

    /**
     * @param  array<int, string>  $old
     * @param  array<int, string>  $new
     * @return array<int, array{type: string, text: string}>
     */
    private static function replaceAll(array $old, array $new): array
    {
        $segments = [];

        if ($old !== []) {
            $segments[] = ['type' => 'removed', 'text' => implode('', $old)];
        }

        if ($new !== []) {
            $segments[] = ['type' => 'added', 'text' => implode('', $new)];
        }

        return $segments;
    }
}
