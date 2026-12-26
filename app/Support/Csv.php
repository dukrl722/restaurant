<?php

declare(strict_types = 1);

namespace App\Support;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
            $out = Utils::tryFopen('php://output', 'w');
            fwrite($out, "\u{FEFF}");
            fputcsv($out, $header, ';', '"', '', "\r\n");
            // Keeps every chunk of the lazy query on the same database snapshot.
            DB::transaction(function () use ($out, $rows): void {
                foreach ($rows as $row) {
                    fputcsv($out, array_map(self::escapeFormula(...), $row), ';', '"', '', "\r\n");
                }
            });
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    /** @return list<list<string>> */
    public static function read(string $path): array
    {
        $text = (string) file_get_contents($path);
        $text = str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
        $text = mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        $line = strtok($text, "\r\n") ?: '';

        $separators = [';' => substr_count($line, ';'), ',' => substr_count($line, ','), "\t" => substr_count($line, "\t")];
        arsort($separators);
        $separator = array_key_first($separators);

        $rows   = [];
        $stream = Utils::streamFor((string) preg_replace('/\r\n?/', "\n", $text))->detach();

        while ($stream && ($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            $rows[] = array_map(fn(?string $cell): string => Str::trim((string) $cell), $row);
        }

        return $rows;
    }

    private static function escapeFormula(string | int | null $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@\t\r]/', $value) && !preg_match('/^-\d+(,\d+)?$/', $value) ? "'" . $value : $value;
    }
}
