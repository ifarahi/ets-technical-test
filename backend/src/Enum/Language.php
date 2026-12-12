<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Languages a test session can be taken in, as ISO 639-1 codes.
 *
 * The API exchanges codes only; clients render localized labels
 * (e.g. with `Intl.DisplayNames` in the browser).
 */
enum Language: string
{
    case Arabic = 'ar';
    case Chinese = 'zh';
    case Dutch = 'nl';
    case English = 'en';
    case French = 'fr';
    case German = 'de';
    case Italian = 'it';
    case Japanese = 'ja';
    case Portuguese = 'pt';
    case Spanish = 'es';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
