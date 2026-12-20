<?php

namespace Plugin\AdminInsights\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use XMLWriter;
use ZipArchive;

final class ExportService
{
    public const XLSX_MAX_DATA_ROWS = 1048575;

    private const COLUMNS = [
        'series' => ['start', 'end', 'label', 'online_avg', 'online_peak', 'node_u', 'node_d', 'user_u', 'user_d', 'paid_amount', 'paid_orders', 'paid_users'],
        'nodes' => ['node_id', 'name', 'protocol', 'u', 'd', 'total', 'share'],
        'users' => ['user_id', 'email', 'u', 'd', 'total'],
        'plans' => ['plan_id', 'name', 'paid_amount', 'paid_orders', 'share'],
        'registrations' => ['user_id', 'email', 'created_at', 'registration_type', 'invite_user_id'],
        'registrations_summary' => ['start', 'end', 'label', 'registrations', 'invited_registrations', 'direct_registrations'],
        'commissions' => ['status', 'source_id', 'created_at', 'trade_no', 'user_id', 'invite_user_id', 'order_type', 'order_type_name', 'payment_id', 'settled_amount', 'pending_confirmation_order_accrual'],
    ];

    public function __construct(private readonly int $maxRows)
    {
    }

    public function download(iterable $rows, string $dataset, string $format): ?BinaryFileResponse
    {
        $path = $this->tempFile();
        $completed = false;
        try {
            $columns = self::COLUMNS[$dataset];
            $written = $format === 'csv' ? $this->csv($path, $rows, $columns) : $this->xlsx($path, $rows, $columns, $dataset);
            if (!$written) {
                return null;
            }
            clearstatcache(true, $path);
            $response = response()->download($path, "admin-insights-{$dataset}.{$format}", [
                'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-store, private',
            ])->setContentDisposition('attachment', "运营洞察-{$dataset}.{$format}", "admin-insights-{$dataset}.{$format}")
                ->deleteFileAfterSend(true);
            $response->setPrivate();
            $completed = true;
            return $response;
        } finally {
            if (!$completed) {
                unlink($path);
            }
        }
    }

    private function csv(string $path, iterable $rows, array $columns): bool
    {
        $file = fopen($path, 'wb');
        if ($file === false) {
            throw new RuntimeException('无法打开 CSV 临时文件。');
        }
        try {
            if (fwrite($file, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException('无法写入 CSV。');
            }
            $this->csvRow($file, $columns);
            $count = 0;
            foreach ($rows as $row) {
                if (++$count > $this->maxRows) {
                    return false;
                }
                $this->csvRow($file, array_map(fn ($key) => $this->safeCsv($row[$key]), $columns));
            }
            return true;
        } finally {
            fclose($file);
        }
    }

    private function csvRow($file, array $values): void
    {
        if (fputcsv($file, $values, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('无法写入 CSV。');
        }
    }

    private function safeCsv(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/\A(?:[\t\r]|[\x00-\x20]*[=+\-@])/', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    private function xlsx(string $path, iterable $rows, array $columns, string $dataset): bool
    {
        $sheet = $this->tempFile();
        try {
            $xml = new XMLWriter();
            if (!$xml->openUri($sheet)) {
                throw new RuntimeException('无法打开 XLSX 工作表。');
            }
            $xml->startDocument('1.0', 'UTF-8');
            $xml->startElementNs(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $xml->startElement('sheetData');
            $this->xlsxRow($xml, $columns);
            $count = 0;
            foreach ($rows as $row) {
                if (++$count > $this->maxRows) {
                    return false;
                }
                $this->xlsxRow($xml, array_map(fn ($key) => $row[$key], $columns));
            }
            $xml->endElement();
            $xml->endElement();
            if (!$xml->endDocument()) {
                throw new RuntimeException('无法完成 XLSX 工作表。');
            }
            unset($xml);
            $this->package($path, $sheet, $dataset);
            return true;
        } finally {
            unset($xml);
            unlink($sheet);
        }
    }

    private function xlsxRow(XMLWriter $xml, array $values): void
    {
        $xml->startElement('row');
        foreach ($values as $value) {
            $xml->startElement('c');
            if (is_int($value) || is_float($value)) {
                $xml->writeAttribute('t', 'n');
                $xml->writeElement('v', (string) $value);
            } elseif ($value !== null) {
                $xml->writeAttribute('t', 'inlineStr');
                $xml->startElement('is');
                $xml->startElement('t');
                $xml->writeAttribute('xml:space', 'preserve');
                $text = preg_replace_callback('/_x[0-9a-f]{4}_|[\x00-\x08\x0B-\x1F]/i', static fn ($match) => strlen($match[0]) === 1
                    ? sprintf('_x%04X_', ord($match[0])) : '_x005F_' . substr($match[0], 1), (string) $value);
                $xml->text(str_replace(["\u{FFFE}", "\u{FFFF}"], ["_xFFFE_", "_xFFFF_"], $text));
                $xml->endElement();
                $xml->endElement();
            }
            $xml->endElement();
        }
        if (!$xml->endElement()) {
            throw new RuntimeException('无法写入 XLSX 工作表。');
        }
    }

    private function package(string $path, string $sheet, string $dataset): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('无法创建 XLSX 文件。');
        }
        $header = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $parts = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $dataset . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        ];
        try {
            foreach ($parts as $name => $xml) {
                if (!$zip->addFromString($name, $header . $xml)) {
                    throw new RuntimeException('无法写入 XLSX 文件。');
                }
            }
            if (!$zip->addFile($sheet, 'xl/worksheets/sheet1.xml')) {
                throw new RuntimeException('无法添加 XLSX 工作表。');
            }
        } catch (\Throwable $exception) {
            $zip->unchangeAll();
            $zip->close();
            throw $exception;
        }
        if (!$zip->close()) {
            throw new RuntimeException('无法完成 XLSX 文件。');
        }
    }

    private function tempFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'admin-insights-');
        if ($file === false) {
            throw new RuntimeException('无法创建导出临时文件。');
        }
        return $file;
    }
}
