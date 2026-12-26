<?php

declare(strict_types = 1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * @param  list<string>  $header
     * @param  iterable<list<string|int|null>>  $rows
     */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $out = new SplFileObject('php://output', 'w');
            $out->fwrite("\u{FEFF}");
            $out->fputcsv($header, ';', '"', '', "\r\n");
            // Na mesma transação, todas as partes leem o mesmo retrato dos dados.
            DB::transaction(function () use ($out, $rows): void {
                foreach ($rows as $row) {
                    $out->fputcsv(array_map(self::cell(...), $row), ';', '"', '', "\r\n");
                }
            });
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    private static function cell(string | int | null $value): string
    {
        $value = (string) $value;

        // Texto que começa como fórmula seria executado pela planilha; o apóstrofo impede.
        return preg_match('/^\s*[=+\-@\t\r]/', $value) && !preg_match('/^-\d+(,\d+)?$/', $value) ? "'" . $value : $value;
    }
}
