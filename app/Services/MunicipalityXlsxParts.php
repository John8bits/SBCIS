<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use SimpleXMLElement;
use ZipArchive;

/** Restricted reader for the data and drawings in municipality XLSX workbooks. */
final class MunicipalityXlsxParts
{
    public const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function xml(ZipArchive $zip, string $part): SimpleXMLElement
    {
        $stat = $zip->statName($part);
        $data = $stat && $stat['size'] <= 8 * 1024 * 1024 ? $zip->getFromName($part) : false;
        $xml = $data === false ? false : simplexml_load_string($data, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($xml === false) throw new DomainException("Cannot read workbook part $part.");
        return $xml;
    }

    public static function relationships(ZipArchive $zip, string $part): array
    {
        $directory = dirname($part);
        $rel = "$directory/_rels/" . basename($part) . '.rels';
        if ($zip->locateName($rel) === false) return [];
        $result = [];
        foreach (self::xml($zip, $rel)->Relationship as $relationship) {
            if ((string) $relationship['TargetMode'] === 'External') continue;
            $target = (string) $relationship['Target'];
            $components = [];
            foreach (explode('/', str_starts_with($target, '/') ? ltrim($target, '/') : "$directory/$target") as $component) {
                if ($component === '..') array_pop($components);
                elseif ($component !== '.' && $component !== '') $components[] = $component;
            }
            $result[(string) $relationship['Id']] = implode('/', $components);
        }
        return $result;
    }

    public static function sharedStrings(ZipArchive $zip): array
    {
        if ($zip->locateName('xl/sharedStrings.xml') === false) return [];
        $values = [];
        foreach (self::xml($zip, 'xl/sharedStrings.xml')->si as $value) $values[] = self::text($value);
        return $values;
    }

    public static function value(SimpleXMLElement $cell, array $strings): string
    {
        if (isset($cell->f)) return '';
        $value = (string) $cell->v;
        return trim(match ((string) $cell['t']) {
            's' => ctype_digit($value) ? ($strings[(int) $value] ?? '') : '',
            'inlineStr' => isset($cell->is) ? self::text($cell->is) : '',
            'e' => '',
            default => $value,
        });
    }

    private static function text(SimpleXMLElement $node): string
    {
        $text = (string) $node->t;
        foreach ($node->r as $run) $text .= (string) $run->t;
        return $text;
    }

    // Trim formatting zeros only. Never quantize two nearby sites into the same import key.
    public static function decimalKey(string $value): string
    {
        $value = trim($value);
        if (!preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]*))?$/D', $value, $parts)) return $value;
        $whole = ltrim($parts[2], '0') ?: '0';
        $fraction = rtrim($parts[3] ?? '', '0');
        $sign = $parts[1] === '-' && ($whole !== '0' || $fraction !== '') ? '-' : '';
        return $sign . $whole . ($fraction === '' ? '' : '.' . $fraction);
    }

    private static function applySiteMerges(array &$rows, SimpleXMLElement $sheet, int $limit): void
    {
        $ranges = [];
        foreach ($sheet->mergeCells->mergeCell ?? [] as $merge) {
            if (!preg_match('/^([A-Z]{1,2})([1-9]\d*):\1([1-9]\d*)$/D', (string) $merge['ref'], $m)) continue;
            $start = (int) $m[2];
            $end = (int) $m[3];
            if ($end <= $start || $end > $limit) continue;
            $column = 0;
            foreach (str_split($m[1]) as $letter) $column = $column * 26 + ord($letter) - 64;
            $ranges[$start][] = [$column - 1, $end];
        }
        $layout = null;
        $active = [];
        foreach ($rows as $number => &$cells) {
            if (isset($cells[0]) || count($cells) >= 10) {
                $header = MunicipalityWorkbook::headerMap($cells);
                if ($header !== null) {
                    $layout = $header;
                    $active = [];
                    continue;
                }
            }
            if (!$layout) continue;
            foreach ($ranges[$number] ?? [] as [$column, $end]) {
                $value = $cells[$column] ?? '';
                if ($value !== '' && in_array($column, $layout, true)) {
                    $active[$column] = [$end, $value];
                }
            }
            // A merge can supply multiple boreholes. Do not turn continuation rows into new sites.
            foreach ($active as $column => [$end, $value]) {
                if ($number > $end) {
                    unset($active[$column]);
                    continue;
                }
                if (($cells[$column] ?? '') !== '') continue;
                $field = array_search($column, $layout, true);
                if ($field === 4 || $field === 0) continue;
                if (in_array($field, [1,2,3,5,6,7], true) && ($cells[$layout[4]] ?? '') === '') continue;
                $cells[$column] = $value;
            }
        }
        unset($cells);
    }

    public static function worksheets(string $path, int $maxRows): iterable
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) throw new DomainException('Cannot open the workbook.');
        try {
            $workbook = self::xml($zip, 'xl/workbook.xml');
            $relationships = self::relationships($zip, 'xl/workbook.xml');
            $strings = self::sharedStrings($zip);
            foreach ($workbook->sheets->sheet as $sheet) {
                $part = $relationships[(string) $sheet->attributes(self::REL)['id']] ?? '';
                if (!str_starts_with($part, 'xl/worksheets/')) continue;
                $name = (string) $sheet['name'];
                $rows = [];
                $worksheet = self::xml($zip, $part);
                foreach ($worksheet->sheetData->row as $row) {
                    $number = (int) $row['r'];
                    if ($number > $maxRows) throw new DomainException("$name exceeds 6,000 rows.");
                    if ($number < 1) continue;
                    $cells = [];
                    foreach ($row->c as $cell) {
                        if (!preg_match('/^([A-Z]{1,3})[1-9][0-9]*$/D', (string) $cell['r'], $match)) continue;
                        $column = 0;
                        foreach (str_split($match[1]) as $letter) $column = $column * 26 + ord($letter) - 64;
                        if ($column <= 128) $cells[$column - 1] = self::value($cell, $strings);
                    }
                    if (array_filter($cells, static fn(string $value): bool => $value !== '')) {
                        $rows[$number] = array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells);
                    }
                }
                self::applySiteMerges($rows, $worksheet, $maxRows);
                unset($worksheet);
                yield [$name, $rows];
            }
        } finally {
            $zip->close();
        }
    }
}
