<?php

namespace App\Engineering;

use Generator;

final class MasterCsv
{
    public const BYTE_LIMIT = 1048576;

    public const ROW_LIMIT = 1000;

    public static function read(string $csv, array $columns): Generator
    {
        abort_if(strlen($csv) > self::BYTE_LIMIT, 422, 'Ukuran CSV melebihi 1 MiB.');
        abort_unless(mb_check_encoding($csv, 'UTF-8') && ! str_contains($csv, "\0"), 422, 'Gunakan berkas CSV berformat UTF-8.');
        $csv = str_starts_with($csv, "\xEF\xBB\xBF") ? substr($csv, 3) : $csv;
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);
        $trim = fn (?string $cell) => trim($cell ?? '');
        $first = explode("\n", $csv, 2)[0];
        $delimiter = array_map($trim, str_getcsv($first, ',', '"', '')) === $columns ? ',' : ';';
        $input = fopen('php://memory', 'w+b');
        try {
            fwrite($input, $csv);
            rewind($input);
            $header = fgetcsv($input, separator: $delimiter, escape: '');
            abort_unless($header && array_map($trim, $header) === $columns, 422, 'Kolom CSV tidak sesuai. Gunakan template atau ekspor untuk master yang dipilih.');
            $line = 2;
            $count = 0;
            $offset = ftell($input);
            $separator = preg_quote($delimiter, '~');
            $cell = '(?:"(?:[^"]++|"")*"|[^"\n'.$separator.']*+)';
            $pattern = '~\A'.$cell.'(?:'.$separator.$cell.')*\n?\z~';
            while (($cells = fgetcsv($input, separator: $delimiter, escape: '')) !== false) {
                $next = ftell($input);
                $record = substr($csv, $offset, $next - $offset);
                $row = $line;
                $line += substr_count($record, "\n");
                $offset = $next;
                if (trim($record) === '') {
                    continue;
                }
                abort_if(++$count > self::ROW_LIMIT, 422, 'CSV memuat lebih dari 1.000 baris data. Bagi berkas untuk meninjau hasil.');
                yield $row => count($cells) === count($columns) && preg_match($pattern, $record) === 1
                    ? array_combine($columns, array_map(self::readCell(...), $cells))
                    : null;
            }
            abort_if($count === 0, 422, 'Berkas CSV belum memuat baris data.');
        } finally {
            fclose($input);
        }
    }

    public static function write($stream, array $columns, iterable $rows): void
    {
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $columns, escape: '');
        foreach ($rows as $row) {
            $cells = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? '';
                $text = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
                $cells[] = self::needsEscape($text) || str_starts_with($text, "'") ? "'".$text : $text;
            }
            fputcsv($stream, $cells, escape: '');
        }
    }

    public static function spreadsheetText(string $text): string
    {
        return preg_match('/^[\p{Z}\p{C}\s]*[=+\-@＝＋－＠]|^[\p{C}]/u', $text) ? "'".$text : $text;
    }

    private static function readCell(?string $cell): string
    {
        $text = trim((string) $cell);
        $rest = substr($text, 1);

        return str_starts_with($text, "'") && (str_starts_with($rest, "'") || self::needsEscape($rest)) ? $rest : $text;
    }

    private static function needsEscape(string $text): bool
    {
        return preg_match('/^(?:[\t\r\n]|[\s\p{Cf}]*[=+\-@＝＋－＠])/u', $text) === 1;
    }
}
