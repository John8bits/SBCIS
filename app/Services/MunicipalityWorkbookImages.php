<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use SimpleXMLElement;
use ZipArchive;

/** Resolves embedded pictures using the worksheet anchor and its coverage of project records. */
final class MunicipalityWorkbookImages
{
    public const REVIEW_SHEET = 'Picture Review';
    public const ADDITIONAL_SHEET = 'Additional Pictures';

    public function read(string $path, array $rows): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) throw new DomainException('Cannot open workbook pictures.');
        $images = $issues = $lookup = $encoded = $correctedImages = [];
        $totalBytes = 0;
        foreach ($rows as $row) $lookup[$row['source_tab']][$row['physical_row']] = $row;
        $reviewed = require dirname(__DIR__, 2) . '/config/municipality_picture_corrections.php';
        $corrections = hash_file('sha256', $path) === $reviewed['workbook_sha256'] ? $reviewed['pictures'] : [];
        try {
            $workbook = MunicipalityXlsxParts::xml($zip, 'xl/workbook.xml');
            $worksheets = MunicipalityXlsxParts::relationships($zip, 'xl/workbook.xml');
            $strings = MunicipalityXlsxParts::sharedStrings($zip);
            foreach ($workbook->sheets->sheet as $sheet) {
                $tab = (string) $sheet['name'];
                if (!isset($lookup[$tab]) && !in_array($tab, [self::REVIEW_SHEET, self::ADDITIONAL_SHEET], true)) continue;
                $sheetRows = $lookup[$tab] ?? [];
                ksort($sheetRows, SORT_NUMERIC);
                $part = $worksheets[(string) $sheet->attributes(MunicipalityXlsxParts::REL)['id']] ?? '';
                if (!str_starts_with($part, 'xl/worksheets/')) continue;
                $worksheet = MunicipalityXlsxParts::xml($zip, $part);
                $heights = $reviewRows = $additionalRows = [];
                $defaultHeight = (float) ($worksheet->sheetFormatPr['defaultRowHeight'] ?? 15);
                foreach ($worksheet->sheetData->row as $line) {
                    $heights[(int) $line['r']] = (int) $line['hidden'] ? 0 :
                        (float) ($line['ht'] ?? $defaultHeight);
                    if ($tab === self::REVIEW_SHEET) {
                        foreach ($line->c as $cell) {
                            if ((string) $cell['r'] === 'A' . (string) $line['r'] &&
                                preg_match('/^[1-9][0-9]*(?:\.0+)?$/D', (string) $cell->v)) {
                                $reviewRows[(int) $line['r']] = (int) (string) $cell->v;
                            }
                        }
                    }
                    if ($tab === self::ADDITIONAL_SHEET) {
                        $number = (int) $line['r'];
                        $town = '';
                        $recordRow = 0;
                        foreach ($line->c as $cell) {
                        if ((string) $cell['r'] === 'A' . $number) $town = MunicipalityXlsxParts::value($cell, $strings);
                            if ((string) $cell['r'] === 'B' . $number &&
                                preg_match('/^[1-9][0-9]*(?:\.0+)?$/D', (string) $cell->v)) {
                                $recordRow = (int) (string) $cell->v;
                            }
                        }
                        if (isset($lookup[$town][$recordRow])) $additionalRows[$number] = $lookup[$town][$recordRow];
                    }
                }
                $drawings = MunicipalityXlsxParts::relationships($zip, $part);
                foreach ($worksheet->drawing as $drawing) {
                    $drawingPart = $drawings[(string) $drawing->attributes(MunicipalityXlsxParts::REL)['id']] ?? '';
                    if (!str_starts_with($drawingPart, 'xl/drawings/')) continue;
                    $anchors = MunicipalityXlsxParts::xml($zip, $drawingPart);
                    $media = MunicipalityXlsxParts::relationships($zip, $drawingPart);
                    foreach ($anchors->xpath('./*[*[local-name()="pic"]]') as $anchor) {
                        $marker = $anchor->xpath('./*[local-name()="from"]/*[local-name()="row"]');
                        $physicalRow = $marker ? (int) (string) $marker[0] + 1 : 0;
                        $blip = $anchor->xpath('./*[local-name()="pic"]/*[local-name()="blipFill"]/*[local-name()="blip"]');
                        $target = $blip ? ($media[(string) $blip[0]->attributes(MunicipalityXlsxParts::REL)['embed']] ?? '') : '';
                        $label = basename($target) ?: 'Embedded picture';
                        $row = $additionalRows[$physicalRow] ?? $sheetRows[$physicalRow] ?? null;
                        $before = $sheetRows[$physicalRow - 1] ?? null;
                        $after = $sheetRows[$physicalRow + 1] ?? null;
                        if (!$row && $before && $after && $before['group_key'] === $after['group_key']) $row = $before;
                        $stat = str_starts_with($target, 'xl/media/') ? $zip->statName($target) : false;
                        $bytes = $stat && $stat['size'] <= 5 * 1024 * 1024 ? $zip->getFromName($target) : false;
                        $info = $bytes === false ? false : @getimagesizefromstring($bytes);
                        if (!$info || !in_array($info['mime'], ['image/png', 'image/jpeg'], true) || $info[0] * $info[1] > 16000000) {
                            $issues[] = "$tab row $physicalRow ($label): unsupported or invalid picture.";
                            continue;
                        }
                        $hash = hash('sha256', $bytes);
                        $originalGroup = $row['group_key'] ?? '';
                        // A report may also be repeated on a blank spacer after a borehole.
                        // Only accept an exact duplicate already linked to the preceding record.
                        if (!$row && isset($sheetRows[$physicalRow - 1]) &&
                            isset($images[$sheetRows[$physicalRow - 1]['group_key'] . ':' . $hash])) {
                            continue;
                        }
                        $originalRow = $row['source_row'] ?? $physicalRow;
                        $originAdjusted = false;
                        if (!in_array($hash, $reviewed['unassigned'] ?? [], true) || !$corrections) {
                            $offset = $anchor->xpath('./*[local-name()="from"]/*[local-name()="rowOff"]');
                            $extent = $anchor->xpath('./*[local-name()="ext"]/@cy');
                            $endRow = $anchor->xpath('./*[local-name()="to"]/*[local-name()="row"]');
                            $points = $offset ? (float) (string) $offset[0] / 12700 : 0;
                            $heightAtAnchor = $heights[$physicalRow] ?? $defaultHeight;
                            $next = $sheetRows[$physicalRow + 1] ?? null;
                            $crossesBoundary = $extent && (float) (string) $extent[0] / 12700 >= $heightAtAnchor ||
                                ($endRow && (int) (string) $endRow[0] > $physicalRow);
                            if ($row && $next && $crossesBoundary && $heightAtAnchor > 0 && $points >= $heightAtAnchor * 0.75 &&
                                self::projectIdentity($row) !== self::projectIdentity($next)) {
                                $row = $next;
                                $physicalRow++;
                                $originAdjusted = true;
                            }
                        }
                        $groupKey = $row['group_key'] ?? '';
                        $related = $groupKey !== '' && $sheetRows ? $this->coveredGroups($anchor, $physicalRow, $row,
                            $sheetRows, $heights, $defaultHeight, $originAdjusted) : [];
                        if (isset($corrections[$hash])) {
                            [$correctedTab, $correctedRows] = $corrections[$hash];
                            $corrected = array_map(static fn(int $number): string =>
                                $lookup[$correctedTab][$number]['group_key'] ?? '', $correctedRows);
                            if (!in_array('', $corrected, true)) {
                                $row = $lookup[$correctedTab][$correctedRows[0]];
                                $groupKey = array_shift($corrected);
                                $related = $corrected;
                                $correctedImages[$groupKey . ':' . $hash] = true;
                            }
                        }
                        $assigned = $groupKey !== '';
                        if (!$assigned) {
                            $issues[] = "$tab row $physicalRow ($label): picture retained for review because its anchor does not identify a borehole.";
                            $groupKey = hash('sha256', "unassigned-picture:$tab:$physicalRow");
                        }
                        if ($originalGroup === '') $originalGroup = $groupKey;
                        $id = $groupKey . ':' . $hash;
                        if (isset($images[$id])) continue;
                        if (!isset($encoded[$hash])) {
                            $totalBytes += strlen($bytes);
                            if ($totalBytes > MunicipalityWorkbook::MAX_BYTES) throw new DomainException('Workbook pictures exceed 64 MB in total.');
                            $encoded[$hash] = base64_encode($bytes);
                        }
                        $images[$id] = ['sheet' => $row['sheet'] ?? null, 'group_key' => $groupKey, 'assigned' => $assigned,
                            'related_groups' => $related,
                            'original_group' => $originalGroup, 'original_row' => $originalRow,
                            'source_row' => $row['source_row'] ?? $reviewRows[$physicalRow] ?? $physicalRow,
                            'mime' => $info['mime'], 'bytes' => $encoded[$hash]];
                    }
                }
            }
        } finally {
            $zip->close();
        }
        $direct = array_fill_keys(array_column(array_filter($images, static fn(array $image): bool => $image['assigned']), 'group_key'), true);
        foreach ($images as $id => &$image) {
            if (isset($correctedImages[$id])) continue;
            $image['related_groups'] = array_values(array_filter($image['related_groups'],
                static fn(string $key): bool => !isset($direct[$key])));
        }
        unset($image);
        return ['images' => array_values($images), 'issues' => $issues];
    }

    private function coveredGroups(SimpleXMLElement $anchor, int $first, array $owner, array $rows,
        array $heights, float $defaultHeight, bool $originAdjusted): array
    {
        if ($owner['project'] === '' || $owner['barangay'] === '') return [];
        $height = $anchor->xpath('./*[local-name()="ext"]/@cy');
        $offset = $anchor->xpath('./*[local-name()="from"]/*[local-name()="rowOff"]');
        $endpoint = $anchor->xpath('./*[local-name()="to"]/*[local-name()="row"]');
        $last = $endpoint ? (int) (string) $endpoint[0] + 1 : $first;
        if ($height) {
            $remaining = ((float) (string) $height[0] + (!$originAdjusted && $offset ? (float) (string) $offset[0] : 0)) / 12700;
            $endOfSheet = max(array_keys($rows));
            while ($last < $endOfSheet && $remaining > ($heights[$last] ?? $defaultHeight)) {
                $remaining -= $heights[$last] ?? $defaultHeight;
                $last++;
            }
        }
        $covered = [];
        $project = self::projectIdentity($owner);
        foreach ($rows as $physicalRow => $row) {
            if ($physicalRow < $first || $physicalRow > $last) continue;
            if (self::projectIdentity($row) !== $project) break;
            if ($row['group_key'] !== '' && $row['group_key'] !== $owner['group_key']) {
                $covered[$row['group_key']] = ($covered[$row['group_key']] ?? 0) + 1;
            }
        }
        // Count the entire candidate block, including any continuation beyond the drawing.
        $totals = array_count_values(array_column($rows, 'group_key'));
        return array_keys(array_filter($covered, static fn(int $count, string $key): bool =>
            $count >= max(2, (int) ceil($totals[$key] / 2)), ARRAY_FILTER_USE_BOTH));
    }

    private static function projectIdentity(array $row): array
    {
        $normalize = static fn(string $value): string => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value)));
        return [$row['sheet'], $normalize($row['barangay']), $normalize($row['project'])];
    }

}
