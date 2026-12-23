<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV para o Excel em português: ponto e vírgula entre colunas, vírgula nos valores e BOM para os acentos. */
class Csv
{
    /**
     * @param  list<string>  $header
     * @param  iterable<list<string|int|null>>  $rows  Lidas aos poucos, para períodos grandes não encherem a memória.
     */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, $header, ';', '"', '', "\r\n");
            // Na mesma transação, todas as partes leem o mesmo retrato dos dados, mesmo com reservas entrando.
            DB::transaction(function () use ($out, $rows): void {
                foreach ($rows as $row) {
                    fputcsv($out, array_map(self::cell(...), $row), ';', '"', '', "\r\n");
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    /** Um texto que começa como fórmula seria executado pela planilha; o apóstrofo impede. Números negativos passam. */
    private static function cell(string|int|null $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@\t\r]/', $value) && ! preg_match('/^-\d+(,\d+)?$/', $value) ? "'".$value : $value;
    }
}
