<?php

namespace App\Support;

class Csv
{
    /**
     * Write one row, neutralising values a spreadsheet would run as a formula.
     * Reports are submitted by the public, so their text cannot be trusted.
     *
     * @param  resource  $handle
     */
    public static function writeRow($handle, array $row): void
    {
        fputcsv($handle, array_map(self::safeValue(...), $row), ',', '"', '');
    }

    private static function safeValue(mixed $value): string
    {
        $value = (string) $value;

        if (! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
