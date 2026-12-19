<?php

namespace App\Support;

/**
 * Small display formatting helpers that do not rely on the intl extension.
 */
class Format
{
    public static function fileSize(?int $bytes): string
    {
        if ($bytes === null || $bytes <= 0) {
            return '0 KB';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return rtrim(rtrim(number_format($bytes / (1024 ** $power), $power > 0 ? 1 : 0, '.', ''), '0'), '.')
            .' '.$units[$power];
    }
}
