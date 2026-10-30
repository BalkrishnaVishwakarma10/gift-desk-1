<?php

declare(strict_types=1);

namespace App\Support;

final class CsvSanitizer
{
    /**
     * Sanitize a cell value to prevent CSV Formula Injection (CWE-1236).
     */
    public static function sanitize(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '' || $str === '-' || is_numeric($str)) {
            return $str;
        }

        // Allow intentional Excel text wrapper =""
        if (str_starts_with($str, '="') && str_ends_with($str, '"')) {
            return $str;
        }

        // Prepend single quote if first character triggers formula execution in spreadsheet applications
        if (in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }

        return $str;
    }
}

