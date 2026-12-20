<?php

namespace App\Support;

/**
 * Validates a user-supplied post-login redirect so only local paths are used.
 */
class SafeRedirect
{
    public static function localPath(mixed $value, string $fallback): string
    {
        $value = trim((string) $value);

        if (
            $value === ''
            || ! str_starts_with($value, '/')
            || str_starts_with($value, '//')
            || str_contains($value, '\\')
            || str_contains($value, "\n")
            || str_contains($value, "\r")
        ) {
            return $fallback;
        }

        return $value;
    }
}
