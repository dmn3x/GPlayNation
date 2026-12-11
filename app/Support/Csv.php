<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * Neutralize spreadsheet formula injection while keeping negative numbers intact.
     */
    public static function escapeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $first = $str[0];
        if (in_array($first, ['=', '+', '@', "\t", "\r"], true) || ($first === '-' && ! is_numeric($str))) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Stream a UTF-8 BOM CSV download with formula-safe cells.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(self::escapeCell(...), $headers));

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::escapeCell(...), $row));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
