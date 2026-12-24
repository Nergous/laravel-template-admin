<?php

namespace App\Support;

/**
 * Human-readable file sizes ("1,5 МБ"), the same as formatBytes() in
 * resources/js/admin/lib/format.js. Unlike Number::fileSize() it needs no intl.
 */
final class FileSize
{
    private const UNITS = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];

    public static function format(int|float|null $bytes): string
    {
        if (! $bytes || $bytes < 0) {
            return '0 Б';
        }

        $power = min((int) floor(log($bytes, 1024)), count(self::UNITS) - 1);
        $value = round($bytes / 1024 ** $power, 1);

        return str_replace('.', ',', (string) $value).' '.self::UNITS[$power];
    }
}
