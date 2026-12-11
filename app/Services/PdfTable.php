<?php

namespace App\Services;

/**
 * Small dependency-free PDF table writer (A4 landscape, built-in Helvetica fonts).
 * Text is converted to Windows-1252, so characters outside it (such as the peso sign) become "?".
 */
class PdfTable
{
    private const PAGE_WIDTH = 842;
    private const PAGE_HEIGHT = 595;
    private const MARGIN = 28;
    private const FOOTER_SPACE = 22;
    private const FONT_SIZE = 7.5;
    private const LINE_HEIGHT = 9.5;
    private const PADDING_X = 4;
    private const PADDING_Y = 4;
    private const MAX_LINES = 3;

    /** Helvetica glyph widths (per 1000 units) for ASCII 32..126. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /**
     * @param  array<int, array{label: string, weight: int|float, align?: string}>  $columns  align: left | right
     * @param  array<int, array<int, string>>  $rows  already formatted text
     * @param  array<int, string>|null  $totals  one text per column, shown in a highlighted last row
     * @return string the binary contents of the PDF
     */
    public function make(string $title, string $subtitle, array $columns, array $rows, ?array $totals = null, string $footerLabel = ''): string
    {
        $usableWidth = self::PAGE_WIDTH - (2 * self::MARGIN);
        $weightSum = 0;
        foreach ($columns as $column) {
            $weightSum += $column['weight'];
        }

        $positions = [];
        $widths = [];
        $cursor = self::MARGIN;
        foreach ($columns as $index => $column) {
            $widths[$index] = $usableWidth * $column['weight'] / $weightSum;
            $positions[$index] = $cursor;
            $cursor += $widths[$index];
        }

        $pages = [];
        $content = '';
        $top = self::PAGE_HEIGHT - self::MARGIN;

        // Title block (first page only).
        $content .= $this->text(self::MARGIN, $top - 14, $title, true, 15, [0.114, 0.306, 0.847]);
        $content .= $this->text(self::MARGIN, $top - 29, $subtitle, false, 8, [0.35, 0.42, 0.53]);
        $top -= 42;

        $top = $this->drawHeader($content, $columns, $positions, $widths, $top);

        $rowNumber = 0;
        $allRows = $rows;
        if ($totals !== null) {
            $allRows[] = $totals;
        }

        foreach ($allRows as $position => $row) {
            $isTotal = $totals !== null && $position === count($allRows) - 1;

            $cells = [];
            $lineCount = 1;
            foreach ($columns as $index => $column) {
                $lines = $this->wrap((string) ($row[$index] ?? ''), $widths[$index] - (2 * self::PADDING_X), $isTotal);
                $cells[$index] = $lines;
                $lineCount = max($lineCount, count($lines));
            }
            $height = ($lineCount * self::LINE_HEIGHT) + (2 * self::PADDING_Y);

            if ($top - $height < self::MARGIN + self::FOOTER_SPACE) {
                $pages[] = $content;
                $content = '';
                $top = self::PAGE_HEIGHT - self::MARGIN;
                $top = $this->drawHeader($content, $columns, $positions, $widths, $top);
            }

            $bottom = $top - $height;

            if ($isTotal) {
                $content .= $this->rectangle(self::MARGIN, $bottom, $usableWidth, $height, [0.886, 0.925, 1.0]);
            } elseif ($rowNumber % 2 === 1) {
                $content .= $this->rectangle(self::MARGIN, $bottom, $usableWidth, $height, [0.953, 0.965, 0.992]);
            }
            $content .= $this->line(self::MARGIN, $bottom, self::MARGIN + $usableWidth, $bottom, [0.85, 0.89, 0.95]);

            foreach ($columns as $index => $column) {
                $align = $column['align'] ?? 'left';
                foreach ($cells[$index] as $lineIndex => $line) {
                    $baseline = $top - self::PADDING_Y - 6 - ($lineIndex * self::LINE_HEIGHT);
                    $x = $positions[$index] + self::PADDING_X;
                    if ($align === 'right') {
                        $x = $positions[$index] + $widths[$index] - self::PADDING_X - $this->measure($line, $isTotal);
                    }
                    $content .= $this->text($x, $baseline, $line, $isTotal, self::FONT_SIZE, [0.06, 0.12, 0.25]);
                }
            }

            $top = $bottom;
            $rowNumber++;
        }

        $pages[] = $content;

        $count = count($pages);
        foreach ($pages as $index => $pageContent) {
            $label = trim($footerLabel.'   Page '.($index + 1).' of '.$count);
            $pages[$index] = $pageContent.$this->text(self::MARGIN, self::MARGIN - 6, $label, false, 7, [0.35, 0.42, 0.53]);
        }

        return $this->assemble($pages);
    }

    /**
     * @param  array<int, array{label: string, weight: int|float, align?: string}>  $columns
     * @param  array<int, float>  $positions
     * @param  array<int, float>  $widths
     */
    private function drawHeader(string &$content, array $columns, array $positions, array $widths, float $top): float
    {
        $lineCount = 1;
        $cells = [];
        foreach ($columns as $index => $column) {
            $cells[$index] = $this->wrap($column['label'], $widths[$index] - (2 * self::PADDING_X), true, 2);
            $lineCount = max($lineCount, count($cells[$index]));
        }
        $height = ($lineCount * self::LINE_HEIGHT) + (2 * self::PADDING_Y);
        $bottom = $top - $height;

        $content .= $this->rectangle(self::MARGIN, $bottom, self::PAGE_WIDTH - (2 * self::MARGIN), $height, [0.145, 0.388, 0.922]);

        foreach ($columns as $index => $column) {
            $align = $column['align'] ?? 'left';
            foreach ($cells[$index] as $lineIndex => $line) {
                $baseline = $top - self::PADDING_Y - 6 - ($lineIndex * self::LINE_HEIGHT);
                $x = $positions[$index] + self::PADDING_X;
                if ($align === 'right') {
                    $x = $positions[$index] + $widths[$index] - self::PADDING_X - $this->measure($line, true);
                }
                $content .= $this->text($x, $baseline, $line, true, self::FONT_SIZE, [1, 1, 1]);
            }
        }

        return $bottom;
    }

    /** @return array<int, string> lines of Windows-1252 text */
    private function wrap(string $text, float $width, bool $bold, int $maxLines = self::MAX_LINES): array
    {
        $encoded = $this->encode($text);
        if ($encoded === '') {
            return [''];
        }

        $lines = [];
        $current = '';

        foreach (preg_split('/\s+/', $encoded) ?: [] as $word) {
            if ($word === '') {
                continue;
            }

            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->measure($candidate, $bold) <= $width) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
                $current = '';
            }

            // A single word that is wider than the cell is cut into pieces.
            while ($this->measure($word, $bold) > $width && strlen($word) > 1) {
                $piece = $word;
                while (strlen($piece) > 1 && $this->measure($piece, $bold) > $width) {
                    $piece = substr($piece, 0, -1);
                }
                $lines[] = $piece;
                $word = substr($word, strlen($piece));
            }
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = $lines[$maxLines - 1];
            while (strlen($last) > 1 && $this->measure($last.'...', $bold) > $width) {
                $last = substr($last, 0, -1);
            }
            $lines[$maxLines - 1] = $last.'...';
        }

        return $lines === [] ? [''] : $lines;
    }

    private function encode(string $text): string
    {
        $converted = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return preg_replace('/[\x00-\x1F]/', ' ', $converted) ?? '';
    }

    private function measure(string $encoded, bool $bold): float
    {
        $total = 0;
        $length = strlen($encoded);
        for ($i = 0; $i < $length; $i++) {
            $code = ord($encoded[$i]);
            $total += ($code >= 32 && $code <= 126) ? self::WIDTHS[$code - 32] : 556;
        }

        return $total / 1000 * self::FONT_SIZE * ($bold ? 1.07 : 1.0);
    }

    /** @param  array<int, float|int>  $color */
    private function text(float $x, float $y, string $text, bool $bold, float $size, array $color): string
    {
        $encoded = $this->encode($text);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);

        return sprintf(
            "BT %s rg /%s %s Tf %s %s Td (%s) Tj ET\n",
            $this->color($color),
            $bold ? 'F2' : 'F1',
            $this->num($size),
            $this->num($x),
            $this->num($y),
            $escaped
        );
    }

    /** @param  array<int, float|int>  $color */
    private function rectangle(float $x, float $y, float $width, float $height, array $color): string
    {
        return sprintf("%s rg %s %s %s %s re f\n", $this->color($color), $this->num($x), $this->num($y), $this->num($width), $this->num($height));
    }

    /** @param  array<int, float|int>  $color */
    private function line(float $x1, float $y1, float $x2, float $y2, array $color): string
    {
        return sprintf("%s RG 0.5 w %s %s m %s %s l S\n", $this->color($color), $this->num($x1), $this->num($y1), $this->num($x2), $this->num($y2));
    }

    /** @param  array<int, float|int>  $color */
    private function color(array $color): string
    {
        return $this->num($color[0]).' '.$this->num($color[1]).' '.$this->num($color[2]);
    }

    private function num(float|int $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.') ?: '0';
    }

    /** @param  array<int, string>  $pageContents */
    private function assemble(array $pageContents): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        foreach ($pageContents as $index => $pageContent) {
            $pageId = 5 + ($index * 2);
            $contentId = $pageId + 1;
            $kids[] = $pageId.' 0 R';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($pageContent)." >>\nstream\n".$pageContent."endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $output = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($output);
            $output .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $size = max(array_keys($objects)) + 1;
        $xrefOffset = strlen($output);
        $output .= "xref\n0 ".$size."\n";
        $output .= "0000000000 65535 f \n";
        for ($id = 1; $id < $size; $id++) {
            $output .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $output .= "trailer\n<< /Size ".$size." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";

        return $output;
    }
}
