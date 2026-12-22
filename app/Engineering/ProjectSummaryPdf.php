<?php

namespace App\Engineering;

/** Writes the fixed summary layout without invoking a subprocess. */
final class ProjectSummaryPdf
{
    public const LAYOUT_VERSION = 1;

    public function render(array $basis, bool $preview = false): string
    {
        $template = $basis['template'];
        $source = $basis['source'];
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R /Lang (id-ID) >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $footer = $this->lines($template['footer'], 88);
        $bottom = $template['footer'] === '' ? 72 : 74 + count($footer) * 12;
        $streams = [];
        $line = 0;
        $write = static function (array $lines, int $height, int $size, bool $bold = false) use (&$streams, &$line, $bottom): void {
            foreach ($lines as $value) {
                if ($line < $bottom) {
                    $streams[] = '';
                    $line = 657;
                }
                $streams[array_key_last($streams)] .= self::text($value, 48, $line, $size, $bold);
                $line -= $height;
            }
        };

        $write($this->lines($source['name'], 59), 20, 14, true);
        $write($this->lines($source['reference_label'].': '.$source['reference'], 77), 16, 10);
        $line -= 12;
        foreach ($basis['rows'] as $row) {
            if ($line < $bottom + 32) {
                $streams[] = '';
                $line = 657;
            }
            $write([$row['label']], 16, 10, true);
            $write($this->lines($row['value'], 77), 15, 10);
            $line -= 10;
        }

        $pageIds = [];
        $pageCount = count($streams);
        foreach ($streams as $index => $body) {
            $pageId = count($objects) + 1;
            $streamId = $pageId + 1;
            $pageIds[] = "$pageId 0 R";
            $content = "0.12 0.22 0.34 rg 0 703 595 139 re f\n1 1 1 rg\n";
            $label = $source['draft'] ? 'DRAF / INTERNAL' : 'INTERNAL';
            $content .= self::text(($preview ? 'PRATINJAU / ' : '').$label, 48, 800, 11, true);
            foreach ($this->lines($template['title'], 45) as $i => $title) {
                $content .= self::text($title, 48, 770 - $i * 22, 18, true);
            }
            $content .= "0.12 0.17 0.24 rg\n".$body;
            $content .= "0.77 0.81 0.85 RG 48 64 m 547 64 l S\n";
            foreach ($footer as $i => $value) {
                if ($template['footer'] !== '') {
                    $content .= self::text($value, 48, 74 + (count($footer) - $i - 1) * 12, 9);
                }
            }
            $content .= self::text('Template v'.$template['version'].' / Project v'.$source['version'], 48, 45, 9);
            $content .= self::text(($index + 1).' / '.$pageCount, 483, 45, 9);
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /Regular 3 0 R /Bold 4 0 R >> >> /Contents $streamId 0 R >>";
            $objects[$streamId] = '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Count '.$pageCount.' /Kids ['.implode(' ', $pageIds).'] >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $xref = "0000000000 65535 f \n";
        foreach ($objects as $id => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        $start = strlen($pdf);

        return $pdf.'xref'."\n0 ".(count($objects) + 1)."\n".$xref.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
    }

    private function lines(string $text, int $width): array
    {
        $text = preg_replace('/(?!\n)[\p{Cf}\p{Cc}]/u', '', str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $text)) ?? $text;
        $lines = [];
        $text = preg_replace("/\n{3,}/", "\n\n", trim($text)) ?? $text;
        foreach (explode("\n", $text) as $paragraph) {
            $paragraph = trim($paragraph);
            while (mb_strlen($paragraph) > $width) {
                $head = mb_substr($paragraph, 0, $width + 1);
                $split = mb_strrpos($head, ' ');
                $cut = $split !== false && $split > 0 ? $split : $width;
                $lines[] = rtrim(mb_substr($paragraph, 0, $cut));
                $paragraph = ltrim(mb_substr($paragraph, $cut));
            }
            $lines[] = $paragraph;
        }

        return $lines;
    }

    private static function text(string $line, int $x, int $y, int $size, bool $bold = false): string
    {
        $font = $bold ? 'Bold' : 'Regular';
        $visible = mb_convert_encoding($line, 'Windows-1252', 'UTF-8');
        $actual = 'FEFF'.bin2hex(mb_convert_encoding($line, 'UTF-16BE', 'UTF-8'));

        $needsFallback = mb_convert_encoding($visible, 'UTF-8', 'Windows-1252') !== $line;
        $paint = $needsFallback ? self::paintUnicode($line, $x, $y, $size) : '';
        $mode = $needsFallback ? '3 Tr' : '0 Tr';

        return $paint."/Span << /ActualText <$actual> >> BDC BT /$font $size Tf $mode 1 0 0 1 $x $y Tm <".bin2hex($visible)."> Tj ET EMC\n";
    }

    private static function paintUnicode(string $line, int $x, int $y, int $size): string
    {
        $font = config('engineering.project_summary_unicode_font');
        abort_unless(is_string($font) && is_readable($font) && function_exists('imagettftext'), 503, 'Fonta Unicode untuk PDF Ringkasan Project belum tersedia.');
        $scale = 3;
        $fontSize = $size * $scale;
        $bounds = imagettfbbox($fontSize, 0, $font, $line);
        abort_unless($bounds !== false, 503, 'Fonta Unicode untuk PDF Ringkasan Project tidak dapat dibaca.');
        $left = min($bounds[0], $bounds[2], $bounds[4], $bounds[6]);
        $right = max($bounds[0], $bounds[2], $bounds[4], $bounds[6]);
        $top = min($bounds[1], $bounds[3], $bounds[5], $bounds[7]);
        $bottom = max($bounds[1], $bounds[3], $bounds[5], $bounds[7]);
        $width = max(1, $right - $left + 2);
        $height = max(1, $bottom - $top + 2);
        $image = imagecreatetruecolor($width, $height);
        abort_unless($image !== false, 503, 'Baris PDF Ringkasan Project tidak dapat dirender.');
        imagefill($image, 0, 0, 0xFFFFFF);
        abort_unless(imagettftext($image, $fontSize, 0, 1 - $left, 1 - $top, 0, $font, $line) !== false, 503, 'Baris Unicode PDF Ringkasan Project tidak dapat dirender.');
        $mask = '';
        for ($row = 0; $row < $height; $row++) {
            for ($column = 0; $column < $width; $column += 8) {
                $byte = 0;
                for ($bit = 0; $bit < 8 && $column + $bit < $width; $bit++) {
                    if ((imagecolorat($image, $column + $bit, $row) & 0xFF) < 128) {
                        $byte |= 128 >> $bit;
                    }
                }
                $mask .= chr($byte);
            }
        }
        // A stencil uses the surrounding text color and fits the same line box.
        $displayWidth = min(480, $width / $scale);
        $displayHeight = min($size + 4, $height / $scale);
        $originY = $y - max(1, ($bottom + 1) / $scale);
        $compressed = gzcompress($mask);
        abort_unless($compressed !== false, 503, 'Baris Unicode PDF Ringkasan Project tidak dapat dikompresi.');
        $pixels = bin2hex($compressed);

        return sprintf("q %.3F 0 0 %.3F %d %.3F cm BI /W %d /H %d /IM true /D [1 0] /F [/AHx /Fl] ID\n%s>\nEI Q\n",
            $displayWidth, $displayHeight, $x, $originY, $width, $height, $pixels);
    }
}
