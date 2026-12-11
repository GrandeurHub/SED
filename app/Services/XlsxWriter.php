<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Small dependency-free .xlsx writer (no ZipArchive or Composer package needed).
 * Builds one worksheet with a title, a subtitle, a header row, data rows and an optional totals row.
 */
class XlsxWriter
{
    private const CONTENT_TYPES = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';

    private const ROOT_RELS = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

    private const WORKBOOK_RELS = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';

    private const STYLES = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;₱&quot;#,##0.00"/><numFmt numFmtId="165" formatCode="mmm\ dd\,\ yyyy"/></numFmts><fonts count="5"><font><sz val="10"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="10"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="14"/><color rgb="FF1D4ED8"/><name val="Calibri"/><family val="2"/></font><font><i/><sz val="9"/><color rgb="FF5A6B88"/><name val="Calibri"/><family val="2"/></font></fonts><fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE2ECFF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD9E3F3"/></left><right style="thin"><color rgb="FFD9E3F3"/></right><top style="thin"><color rgb="FFD9E3F3"/></top><bottom style="thin"><color rgb="FFD9E3F3"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="11"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/><xf numFmtId="3" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/><xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

    private const SHEET_NAME = 'Inventory';

    private const STYLE_BY_TYPE = ['text' => 2, 'integer' => 3, 'money' => 4, 'date' => 5];

    /**
     * @param  array<int, array{label: string, width: int|float, type: string}>  $columns  type: text | integer | money | date
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, int|float>|null  $totals  column index => total value (first column holds the "TOTAL" label)
     * @return string the binary contents of the .xlsx file
     */
    public function make(string $title, string $subtitle, array $columns, array $rows, ?array $totals = null): string
    {
        $headerRow = 4;
        $firstDataRow = $headerRow + 1;
        $lastDataRow = max($headerRow, $headerRow + count($rows));
        $lastColumn = self::letter(count($columns));

        $sheetRows = [];
        $sheetRows[] = '<row r="1" ht="26" customHeight="1">'.$this->textCell('A1', $title, 6).'</row>';
        $sheetRows[] = '<row r="2" ht="18" customHeight="1">'.$this->textCell('A2', $subtitle, 7).'</row>';

        $headerCells = '';
        foreach ($columns as $index => $column) {
            $headerCells .= $this->textCell(self::letter($index + 1).$headerRow, $column['label'], 1);
        }
        $sheetRows[] = '<row r="'.$headerRow.'" ht="30" customHeight="1">'.$headerCells.'</row>';

        foreach ($rows as $offset => $row) {
            $number = $firstDataRow + $offset;
            $cells = '';
            foreach ($columns as $index => $column) {
                $reference = self::letter($index + 1).$number;
                $cells .= $this->valueCell($reference, $row[$index] ?? null, $column['type']);
            }
            $sheetRows[] = '<row r="'.$number.'">'.$cells.'</row>';
        }

        if ($totals !== null) {
            $number = $lastDataRow + 1;
            $cells = '';
            foreach ($columns as $index => $column) {
                $reference = self::letter($index + 1).$number;
                if ($index === 0) {
                    $cells .= $this->textCell($reference, 'TOTAL', 8);
                } elseif (array_key_exists($index, $totals)) {
                    $style = $column['type'] === 'money' ? 10 : 9;
                    $cells .= '<c r="'.$reference.'" s="'.$style.'"><v>'.$this->number($totals[$index], $column['type'] === 'money').'</v></c>';
                } else {
                    $cells .= '<c r="'.$reference.'" s="8"/>';
                }
            }
            $sheetRows[] = '<row r="'.$number.'">'.$cells.'</row>';
        }

        $columnWidths = '';
        foreach ($columns as $index => $column) {
            $position = $index + 1;
            $columnWidths .= '<col min="'.$position.'" max="'.$position.'" width="'.$column['width'].'" customWidth="1"/>';
        }

        $lastRow = $totals !== null ? $lastDataRow + 1 : $lastDataRow;
        $filterRange = 'A'.$headerRow.':'.$lastColumn.$lastDataRow;

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<dimension ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.$firstDataRow.'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A'.$firstDataRow.'" sqref="A'.$firstDataRow.'"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$columnWidths.'</cols>'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'<autoFilter ref="'.$filterRange.'"/>'
            .'<mergeCells count="2"><mergeCell ref="A1:'.$lastColumn.'1"/><mergeCell ref="A2:'.$lastColumn.'2"/></mergeCells>'
            .'<pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets><sheet name="'.self::SHEET_NAME.'" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'.self::SHEET_NAME.'!$A$'.$headerRow.':$'.$lastColumn.'$'.$lastDataRow.'</definedName></definedNames>'
            .'</workbook>';

        return $this->zip([
            '[Content_Types].xml' => self::CONTENT_TYPES,
            '_rels/.rels' => self::ROOT_RELS,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => self::WORKBOOK_RELS,
            'xl/styles.xml' => self::STYLES,
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    private function valueCell(string $reference, mixed $value, string $type): string
    {
        $style = self::STYLE_BY_TYPE[$type] ?? 2;

        if ($value === null || $value === '') {
            return '<c r="'.$reference.'" s="'.$style.'"/>';
        }

        if ($type === 'integer' || $type === 'money') {
            return '<c r="'.$reference.'" s="'.$style.'"><v>'.$this->number($value, $type === 'money').'</v></c>';
        }

        if ($type === 'date') {
            $serial = $this->dateSerial($value);

            return $serial === null
                ? '<c r="'.$reference.'" s="'.$style.'"/>'
                : '<c r="'.$reference.'" s="'.$style.'"><v>'.$serial.'</v></c>';
        }

        return $this->textCell($reference, (string) $value, $style);
    }

    private function textCell(string $reference, string $text, int $style): string
    {
        return '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->escape($text).'</t></is></c>';
    }

    private function number(mixed $value, bool $decimals): string
    {
        return $decimals
            ? number_format((float) $value, 2, '.', '')
            : (string) (int) round((float) $value);
    }

    /** Excel stores dates as the number of days since 1899-12-30. */
    private function dateSerial(mixed $value): ?int
    {
        try {
            $date = $value instanceof CarbonInterface ? $value : Carbon::parse((string) $value);
        } catch (\Throwable $exception) {
            return null;
        }

        $midnight = Carbon::create($date->year, $date->month, $date->day, 0, 0, 0, 'UTC');

        return intdiv($midnight->getTimestamp(), 86400) + 25569;
    }

    private function escape(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** 1 => A, 26 => Z, 27 => AA */
    private static function letter(int $position): string
    {
        $letters = '';
        while ($position > 0) {
            $remainder = ($position - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $position = intdiv($position - 1, 26);
        }

        return $letters;
    }

    /**
     * Writes an uncompressed ("stored") ZIP archive in memory.
     *
     * @param  array<string, string>  $files  path => contents
     */
    private function zip(array $files): string
    {
        $dosTime = 0;
        $dosDate = 33; // 1980-01-01
        $archive = '';
        $directory = '';
        $count = 0;

        foreach ($files as $name => $contents) {
            $crc = crc32($contents);
            $size = strlen($contents);
            $offset = strlen($archive);

            $archive .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0).$name.$contents;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset).$name;
            $count++;
        }

        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($directory), strlen($archive), 0);

        return $archive.$directory.$end;
    }
}
