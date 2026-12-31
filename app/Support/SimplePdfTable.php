<?php

declare(strict_types=1);

namespace App\Support;

final class SimplePdfTable
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public static function render(string $title, string $subtitle, array $headers, array $rows, bool $landscape = true): string
    {
        $pageWidth = $landscape ? 842.0 : 595.0;
        $pageHeight = $landscape ? 595.0 : 842.0;
        $margin = 24.0;
        $tableWidth = $pageWidth - ($margin * 2);
        $columnCount = max(1, count($headers));
        $columnWidth = $tableWidth / $columnCount;
        $fontSize = 6.8;
        $rowHeight = 12.0;
        $firstPageTop = $pageHeight - $margin - 54.0;
        $otherPageTop = $pageHeight - $margin - 28.0;
        $maxRowsFirst = max(1, (int) floor(($firstPageTop - $margin - 28.0) / $rowHeight) - 1);
        $maxRowsOther = max(1, (int) floor(($otherPageTop - $margin - 28.0) / $rowHeight) - 1);

        $pages = [];

        if ($rows === []) {
            $pages[] = ['first' => true, 'rows' => []];
        } else {
            $chunk = array_splice($rows, 0, $maxRowsFirst);
            $pages[] = ['first' => true, 'rows' => $chunk];

            while ($rows !== []) {
                $chunk = array_splice($rows, 0, $maxRowsOther);
                $pages[] = ['first' => false, 'rows' => $chunk];
            }
        }

        $pageCount = count($pages);
        $contents = [];

        foreach ($pages as $index => $page) {
            $ops = [];
            $y = $page['first'] ? $pageHeight - $margin - 18.0 : $pageHeight - $margin - 10.0;

            if ($page['first']) {
                $ops[] = self::text($margin, $y, $title, 13.0, true);
                $y -= 14.0;
                $ops[] = self::text($margin, $y, $subtitle, 7.5, false, [0.35, 0.35, 0.38]);
                $y -= 16.0;
            } else {
                $ops[] = self::text($margin, $y, $title.' (continuação)', 9.0, true);
                $y -= 14.0;
            }

            // Cabeçalho da tabela
            $ops[] = '0.95 0.95 0.96 rg '.self::n($margin).' '.self::n($y - 3).' '.self::n($tableWidth).' '.self::n($rowHeight).' re f 0 0 0 rg';
            $x = $margin;
            foreach ($headers as $header) {
                $ops[] = self::text($x + 2.5, $y + 3.0, self::truncate($header, $columnWidth - 4, 6.5), 6.5, true);
                $x += $columnWidth;
            }
            $y -= $rowHeight;

            foreach ($page['rows'] as $row) {
                $x = $margin;
                for ($column = 0; $column < $columnCount; $column++) {
                    $value = (string) ($row[$column] ?? '');
                    $ops[] = self::text($x + 2.5, $y + 3.0, self::truncate($value, $columnWidth - 4, $fontSize), $fontSize);
                    $x += $columnWidth;
                }

                $ops[] = '0.88 0.88 0.9 RG 0.25 w '.self::n($margin).' '.self::n($y).' m '.self::n($margin + $tableWidth).' '.self::n($y).' l S 0 0 0 RG';
                $y -= $rowHeight;
            }

            $footer = sprintf('Página %d de %d · ACOS-ERP', $index + 1, $pageCount);
            $ops[] = self::text($margin, $margin - 8.0, $footer, 7.0, false, [0.4, 0.4, 0.43]);

            $contents[] = implode("\n", $ops);
        }

        // Objetos: 1 catálogo, 2 páginas, 3 fonte normal, 4 fonte negrito
        $objects = [];
        $pageObjectNumbers = [];
        $nextObject = 5;

        foreach ($contents as $index => $content) {
            $pageObjectNumbers[] = $nextObject;
            $contentObject = $nextObject + 1;
            $objects[$nextObject] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::n($pageWidth),
                self::n($pageHeight),
                $contentObject,
            );
            $objects[$contentObject] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
            $nextObject += 2;
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', array_map(fn (int $n): string => "{$n} 0 R", $pageObjectNumbers)).'] /Count '.count($pageObjectNumbers).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObject = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObject + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($n = 1; $n <= $maxObject; $n++) {
            if (isset($offsets[$n])) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$n]);
            } else {
                $pdf .= "0000000000 65535 f \n";
            }
        }

        $pdf .= "trailer\n<< /Size ".($maxObject + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    /**
     * @param  list<float>|null  $color
     */
    private static function text(float $x, float $y, string $text, float $size, bool $bold = false, ?array $color = null): string
    {
        $rgb = $color !== null
            ? sprintf('%.3F %.3F %.3F rg', $color[0], $color[1], $color[2])
            : '0 0 0 rg';

        return sprintf(
            'BT /%s %.1F Tf %s 1 0 0 1 %s %s Tm (%s) Tj ET',
            $bold ? 'F2' : 'F1',
            $size,
            $rgb,
            self::n($x),
            self::n($y),
            self::escape($text),
        );
    }

    private static function escape(string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        if ($encoded === false) {
            $encoded = $text;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
    }

    private static function truncate(string $text, float $width, float $fontSize): string
    {
        $maxChars = max(1, (int) floor($width / ($fontSize * 0.5)));

        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $maxChars - 2)).'..';
    }

    private static function n(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
