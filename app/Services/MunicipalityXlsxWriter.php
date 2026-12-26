<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use ZipArchive;

/** Writes the inline-string workbook used by Municipality Data. */
final class MunicipalityXlsxWriter
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    private const XML = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    private ZipArchive $zip;
    private array $names = [];
    private string $sheet = '';
    private int $row = 0;

    public function __construct(string $path)
    {
        $this->zip = new ZipArchive();
        if ($this->zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the municipality workbook.');
        }
    }

    public function startSheet(string $name, array $widths, array $hidden = []): void
    {
        $this->finishSheet();
        $this->names[] = $name;
        $this->row = 0;
        $this->sheet = self::XML . '<worksheet xmlns="' . self::MAIN . '"><cols>';
        foreach (array_values($widths) as $index => $width) {
            $column = $index + 1;
            $this->sheet .= '<col min="' . $column . '" max="' . $column . '" width="' . $width
                . '" customWidth="1"' . (in_array($column, $hidden, true) ? ' hidden="1"' : '') . '/>';
        }
        $this->sheet .= '</cols><sheetData>';
    }

    public function addRow(array $values, int $height = 0, bool $heading = false): void
    {
        $row = ++$this->row;
        $this->sheet .= '<row r="' . $row . '"' . ($height ? ' ht="' . $height . '" customHeight="1"' : '') . '>';
        foreach (array_values($values) as $index => $value) {
            // The municipal workbook uses columns A?N. Preserve source data as text,
            // including leading zeros, depth ranges and strings starting with "=".
            $cell = chr(65 + $index) . $row;
            $style = $heading ? ' s="1"' : '';
            $this->sheet .= is_int($value)
                ? '<c r="' . $cell . '"' . $style . '><v>' . $value . '</v></c>'
                : '<c r="' . $cell . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">'
                    . self::escape((string) $value) . '</t></is></c>';
        }
        $this->sheet .= '</row>';
    }

    public function close(): void
    {
        $this->finishSheet();
        $sheets = $relationships = $types = '';
        foreach ($this->names as $index => $name) {
            $id = $index + 1;
            $sheets .= '<sheet name="' . self::escape($name) . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
            $relationships .= self::relationship('rId' . $id, 'worksheet', "worksheets/sheet$id.xml");
            $types .= self::part("/xl/worksheets/sheet$id.xml", 'worksheet+xml');
        }
        $this->put('xl/workbook.xml', '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::REL
            . '"><sheets>' . $sheets . '</sheets></workbook>');
        $this->put('xl/_rels/workbook.xml.rels', self::relationships(
            $relationships . self::relationship('styles', 'styles', 'styles.xml')));
        $this->put('_rels/.rels', self::relationships(self::relationship('rId1', 'officeDocument', 'xl/workbook.xml')));
        $this->put('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . self::part('/xl/workbook.xml', 'sheet.main+xml') . self::part('/xl/styles.xml', 'styles+xml') . $types . '</Types>');
        $this->put('xl/styles.xml', '<styleSheet xmlns="' . self::MAIN . '">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF244A36"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        if (!$this->zip->close()) throw new RuntimeException('Unable to save the municipality workbook.');
    }

    private function finishSheet(): void
    {
        if ($this->sheet === '') return;
        $this->put('xl/worksheets/sheet' . count($this->names) . '.xml', $this->sheet . '</sheetData></worksheet>');
        $this->sheet = '';
    }

    private function put(string $path, string $xml): void
    {
        if (!$this->zip->addFromString($path, $xml)) throw new RuntimeException("Unable to write $path.");
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }

    private static function part(string $path, string $type): string
    {
        return '<Override PartName="' . $path . '" ContentType="' . self::TYPE . $type . '"/>';
    }

    private static function relationship(string $id, string $type, string $target): string
    {
        return '<Relationship Id="' . $id . '" Type="' . self::REL . '/' . $type . '" Target="' . $target . '"/>';
    }

    private static function relationships(string $entries): string
    {
        return '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $entries . '</Relationships>';
    }
}
