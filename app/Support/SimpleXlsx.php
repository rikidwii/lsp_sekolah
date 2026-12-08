<?php

namespace App\Support;

/**
 * Generator file Excel (.xlsx) ringan tanpa ekstensi tambahan.
 * Seluruh sel ditulis sebagai teks (inlineStr) dengan lebar kolom otomatis
 * agar angka panjang/nol di depan (seperti NIS/NISN) utuh dan tanggal tidak menjadi ###.
 */
class SimpleXlsx
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public static function build(array $headers, iterable $rows, string $sheetName = 'Data'): string
    {
        $allRows = [$headers];
        foreach ($rows as $row) {
            $allRows[] = array_values($row);
        }

        $colCount = count($headers);
        $widths = array_fill(0, $colCount, 12);

        foreach ($allRows as $row) {
            for ($i = 0; $i < $colCount; $i++) {
                $len = function_exists('mb_strlen') ? mb_strlen((string) ($row[$i] ?? ''), 'UTF-8') : strlen((string) ($row[$i] ?? ''));
                if ($len + 4 > $widths[$i]) {
                    $widths[$i] = min(45, $len + 4);
                }
            }
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $idx = $i + 1;
            $w = max(14, $widths[$i]);
            $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetDataXml = '<sheetData>';
        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $style = $rIdx === 0 ? '1' : '0';
            $heightAttr = $rIdx === 0 ? ' ht="24" customHeight="1"' : ' ht="20" customHeight="1"';
            $sheetDataXml .= '<row r="' . $rowNum . '"' . $heightAttr . '>';

            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $ref = self::colLetter($cIdx) . $rowNum;
                $val = self::xmlSafe((string) ($row[$cIdx] ?? ''));
                $preserve = preg_match('/^\s|\s$/u', $val) ? ' xml:space="preserve"' : '';
                $sheetDataXml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t' . $preserve . '>' . $val . '</t></is></c>';
            }

            $sheetDataXml .= '</row>';
        }
        $sheetDataXml .= '</sheetData>';

        $cleanTitle = preg_replace('/[:\\\\\/\?\*\[\]]/', '', $sheetName) ?: 'Data';
        $sheetTitle = self::xmlSafe(function_exists('mb_substr') ? mb_substr($cleanTitle, 0, 31, 'UTF-8') : substr($cleanTitle, 0, 31));

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . $sheetTitle . '" sheetId="1" r:id="rId1"/></sheets>'
                . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<fonts count="2">'
                . '<font><sz val="11"/><name val="Calibri"/></font>'
                . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                . '</fonts>'
                . '<fills count="3">'
                . '<fill><patternFill patternType="none"/></fill>'
                . '<fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B5A49"/><bgColor indexed="64"/></patternFill></fill>'
                . '</fills>'
                . '<borders count="2">'
                . '<border><left/><right/><top/><bottom/><diagonal/></border>'
                . '<border>'
                . '<left style="thin"><color rgb="FFD1D5DB"/></left>'
                . '<right style="thin"><color rgb="FFD1D5DB"/></right>'
                . '<top style="thin"><color rgb="FFD1D5DB"/></top>'
                . '<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
                . '<diagonal/>'
                . '</border>'
                . '</borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="2">'
                . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
                . '</cellXfs>'
                . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                . $colsXml
                . $sheetDataXml
                . '</worksheet>',
        ];

        return self::packZip($files);
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)) . $letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private static function xmlSafe(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string, string> $files */
    private static function packZip(array $files): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;
        $dosTime = 0x0000;
        $dosDate = 0x5421;

        foreach ($files as $name => $content) {
            $crc = crc32($content) & 0xFFFFFFFF;
            $size = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLen,
                0
            ) . $name;

            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                $dosTime,
                $dosDate,
                $crc,
                $size,
                $size,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $data .= $localHeader . $content;
            $offset = strlen($data);
        }

        $cdSize = strlen($centralDir);
        $count = count($files);

        $endRecord = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $offset,
            0
        );

        return $data . $centralDir . $endRecord;
    }
}
