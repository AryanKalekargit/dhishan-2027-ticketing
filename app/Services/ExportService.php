<?php
namespace App\Services;

use ZipArchive;

class ExportService {
    private static function safeCell($val): string {
        $str = (string)$val;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    private static function formatExportRows(array $rows): array {
        $headers = [
            'Booking Reference',
            'Ticket Reference',
            'Attendee Name',
            'Roll Number',
            'Normalized Roll',
            'Department',
            'Academic Year',
            'Attendee Email',
            'Country Code',
            'Mobile Number',
            'Normalized Mobile',
            'Verification Status',
            'Booking Status',
            'Ticket Status',
            'Checked In At',
            'Submitter Google Account',
            'Registered At',
        ];
        $out = [$headers];
        foreach ($rows as $r) {
            $out[] = [
                self::safeCell($r['booking_reference'] ?? ''),
                self::safeCell($r['ticket_reference'] ?? ''),
                self::safeCell($r['full_name'] ?? ''),
                self::safeCell($r['roll_number'] ?? ''),
                self::safeCell($r['normalized_roll_number'] ?? ''),
                self::safeCell($r['department'] ?? ''),
                self::safeCell($r['academic_year'] ?? ''),
                self::safeCell($r['email'] ?? ''),
                self::safeCell($r['country_code'] ?? ''),
                self::safeCell($r['mobile_number'] ?? ''),
                self::safeCell($r['normalized_mobile_number'] ?? ''),
                self::safeCell($r['verification_status'] ?? ''),
                self::safeCell($r['booking_status'] ?? ''),
                self::safeCell($r['ticket_status'] ?? ''),
                self::safeCell($r['checked_in_at'] ?? ''),
                self::safeCell($r['submitter_google_email'] ?? ''),
                self::safeCell($r['created_at'] ?? ''),
            ];
        }
        return $out;
    }

    public static function streamCsv(array $rows, string $filename): void {
        $data = self::formatExportRows($rows);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($data as $line) {
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    /**
     * Generates a genuine OOXML .xlsx workbook using PHP ZipArchive (no Composer dependencies).
     */
    public static function buildXlsxBinary(array $rows): string {
        $data = self::formatExportRows($rows);
        $tmpFile = tempnam(sys_get_temp_dir(), 'dhishan_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="DHISHAN Registrations" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF171D29"/></patternFill></fill>
  </fills>
  <borders count="1"><border/></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>');

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($data as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = $rIdx === 0 ? ' s="1"' : '';
            $sheetXml .= "<row r=\"{$rowNum}\">";
            foreach ($row as $cIdx => $val) {
                $colLetter = self::colIndexToLetter($cIdx);
                $escaped = htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetXml .= "<c r=\"{$colLetter}{$rowNum}\" t=\"inlineStr\"{$styleAttr}><is><t>{$escaped}</t></is></c>";
            }
            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile) ?: '';
        @unlink($tmpFile);
        return $binary;
    }

    public static function streamXlsx(array $rows, string $filename): void {
        $binary = self::buildXlsxBinary($rows);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, no-store');
        echo $binary;
        exit;
    }

    private static function colIndexToLetter(int $idx): string {
        $letter = '';
        $idx++;
        while ($idx > 0) {
            $rem = ($idx - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $idx = intdiv($idx - 1, 26);
        }
        return $letter;
    }
}
