<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV download like the mock's csvOut(): UTF-8 with BOM (opens correctly in Excel), every value quoted,
 * and values that start with = + - @ get a ' in front so Excel does not run them as formulas (CSV injection).
 */
class Csv
{
    public static function download(string $name, array $header, iterable $rows): StreamedResponse
    {
        $q = function ($v): string {
            $t = (string) ($v ?? '');
            if (! preg_match('/^-?\d+(\.\d+)?$/', $t) && preg_match('/^[=+\-@\t\r]/', $t)) {
                $t = "'".$t;
            }

            return '"'.str_replace('"', '""', $t).'"';
        };
        $lines = [implode(',', array_map($q, $header))];
        foreach ($rows as $row) {
            $lines[] = implode(',', array_map($q, $row));
        }

        return response()->streamDownload(fn () => print ("\u{FEFF}".implode("\r\n", $lines)), $name.'-'.today()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
