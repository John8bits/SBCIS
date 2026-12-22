<?php
declare(strict_types=1);

use App\Database\Connection;
use App\Services\MunicipalityWorkbook;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

// Compare measured layers only. Neither a project label nor a coordinate proves report applicability.
function locationKey(string $value): string
{
    $value = str_replace('Ñ', 'N', mb_strtoupper($value));
    $key = trim(preg_replace('/[^A-Z0-9]+/', '-', $value), '-');
    $key = preg_replace('/^CITY-OF-MAASIN-|^MAASIN-CITY-/', 'MAASIN-', $key);
    return preg_replace('/-POB-BH-/', '-BH-', $key);
}

function numberMatches($stored, $source, int $digits): bool
{
    if ($source === null || $source === '') return $stored === null;
    return is_numeric($stored) && is_numeric($source) && (float) $stored === round((float) $source, $digits);
}

function layerMatches(array $layer, array $row, bool $imported): bool
{
    if ($row['depth_from'] === null || $row['depth_to'] === null) return false;
    $spt = $row['spt_raw'];
    if ($imported && !preg_match('/^\d+(?:\.0+)?$/D', $spt)) $spt = null;
    if (!$imported && $spt !== '' && (!is_numeric($spt) || (float) $spt !== floor((float) $spt))) return false;
    return numberMatches($layer['depth_from_m'], $row['depth_from'], 2)
        && numberMatches($layer['depth_to_m'], $row['depth_to'], 2)
        && numberMatches($layer['spt_n_value'], $spt, 0)
        && numberMatches($layer['bearing_capacity_kpa'], $row['sbc_raw'], 2)
        && strcasecmp(trim((string) $layer['soil_classification']), trim($row['soil'])) === 0;
}

// Read vertical merges only for source comparison. Never fill blanks by proximity.
function reviewGroups(string $path, MunicipalityWorkbook $parser, array $municipal): Generator
{
    $options = new Options();
    $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
    $options->SHOULD_LOAD_MERGE_CELLS = true;
    $reader = new Reader($options);
    $reader->open($path);
    try {
        foreach ($reader->getSheetIterator() as $sheet) {
            $name = $sheet->getName();
            $supplement = in_array($name, ['Sheet3', 'DATA CONSOLIDATION'], true);
            $town = array_search(strtoupper($name), array_map('strtoupper', MunicipalityWorkbook::SHEETS), true);
            if (!$supplement && $town === false) continue;
            $sheets = $raw = $merged = $groups = [];
            $offset = null;
            foreach ($sheet->getRowIterator() as $n => $row) {
                $cells = array_map(static fn($v) => is_scalar($v) ? trim((string) $v) : '', $row->toArray());
                if (trim(implode('', $cells)) === '') continue;
                $raw[$n] = $cells;
                $offset ??= in_array(strtoupper($cells[0] ?? ''), ['MUNICIPALITY', strtoupper($name)], true) ? 0 : 1;
                if (!$supplement) continue;
                if (($cells[1] ?? '') !== '') {
                    $town = null;
                    foreach (MunicipalityWorkbook::SHEETS as $candidate) {
                        if (strcasecmp($cells[1], $candidate) === 0 ||
                            ($candidate === 'Maasin' && strcasecmp($cells[1], 'Maasin City') === 0)) $town = $candidate;
                    }
                }
                if ($town) $sheets[$town][$n] = $cells;
            }
            if (!$raw) continue;
            if ($supplement) {
                if (!$sheets) continue;
                $rows = $parser->parseSheets($sheets)['rows'];
            } else {
                $name = MunicipalityWorkbook::SHEETS[$town];
                $rows = $municipal[$name] ?? [];
            }
            $fields = [4 => 'latitude_raw', 5 => 'longitude_raw', 10 => 'foundation'];
            foreach ($sheet->getMergeCells() as $range) {
                if (!preg_match('/^([A-L])(\d+):\1(\d+)$/', $range, $parts)) continue;
                $column = ord($parts[1]) - ord('A');
                $field = $fields[$column - $offset] ?? null;
                $value = $raw[$parts[2]][$column] ?? '';
                if (!$field || $value === '' || (int) $parts[3] > 6000) continue;
                for ($n = (int) $parts[2] + 1; $n <= (int) $parts[3]; ++$n) {
                    $merged[$n][$field] = [$value, $range];
                }
            }
            foreach ($rows as $row) {
                if (empty($row['group_key'])) continue;
                foreach ($merged[$row['source_row']] ?? [] as $field => [$value, $range]) {
                    if ($row[$field] !== '') continue;
                    $row[$field] = $value;
                    $row['ranges'][$field] = $range;
                }
                $groups[$row['group_key']][] = $row;
            }
            foreach ($groups as $group) yield [$name, $group];
        }
    } finally {
        $reader->close();
    }
}

$file = $argv[1] ?? '';
if (!is_file($file)) throw new InvalidArgumentException('Usage: php tools/audit-sbc-sources.php workbook.xlsx > audit.csv');
$hash = hash_file('sha256', $file);
$parser = new MunicipalityWorkbook();
$book = $parser->parseFile($file);
$byRow = [];
foreach ($book['rows'] as $row) {
    $byRow[$row['sheet']][$row['source_row']] = $row;
}
$index = iterator_to_array(reviewGroups($file, $parser, $byRow), false);
$mergeRefs = [];
foreach ($index as [$sheet, $rows]) {
    if ($sheet !== $rows[0]['sheet']) continue;
    foreach ($rows as $row) $mergeRefs[$sheet][$row['source_row']] = $row['ranges'] ?? [];
}
if (hash_file('sha256', $file) !== $hash) throw new RuntimeException('Workbook changed during audit.');

$db = Connection::get();
$db->exec('START TRANSACTION READ ONLY');
try {
    $data = $db->query('SELECT b.borehole_id, b.borehole_code, b.latitude, b.longitude, b.source_dataset_id,
        b.source_worksheet, b.source_borehole_id, b.source_project, b.source_barangay, b.coordinate_status,
        l.soil_layer_id, l.soil_description, l.depth_from_m, l.depth_to_m, l.spt_n_value, l.bearing_capacity_kpa, l.soil_classification,
        l.source_row, l.source_depth_text, l.source_spt_text, l.source_foundation,
        r.source_sheet, r.source_row AS linked_row, r.group_key, r.borehole_id AS linked_id, i.source_sha256
        FROM boreholes b LEFT JOIN soil_layers l ON b.borehole_id=l.borehole_id
        LEFT JOIN municipality_dataset_rows r ON l.soil_layer_id=r.soil_layer_id AND r.is_current=1
        LEFT JOIN municipality_dataset_imports i ON r.import_id=i.import_id
        WHERE b.archived_at IS NULL ORDER BY b.borehole_id, l.layer_number')->fetchAll(PDO::FETCH_ASSOC);
} finally {
    $db->rollBack();
}
$holes = $linked = [];
foreach ($data as $item) {
    $holes[$item['borehole_id']][] = $item;
    if ($item['source_sha256'] === $hash && $item['linked_id'] === $item['borehole_id']) {
        $linked[$item['group_key']][$item['linked_row']] = $item['borehole_id'];
    }
}

function distinctNotes(array $rows, string $column): array
{
    $notes = [];
    foreach (array_column($rows, $column) as $value) {
        $text = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $value)));
        if ($text !== '') $notes[$text] = true;
    }
    ksort($notes);
    return array_keys($notes);
}

function csvLine(array $values): void
{
    $safe = array_map(static fn($v) => preg_match('/^\s*[=+@-]/u', (string) $v) ? "'" . $v : $v, $values);
    fputcsv(STDOUT, $safe, ',', '"', '');
}
csvLine(['Borehole ID', 'Code', 'Layers', 'Origin', 'Measurement check', 'Worksheet and rows',
    'Coordinate check', 'Foundation notes', 'Also linked to ID', 'Report scope']);
foreach ($holes as $id => $layers) {
    $b = $layers[0];
    $imported = $b['source_dataset_id'] !== null;
    $refs = $duplicates = $coordinates = [];
    $count = $b['soil_layer_id'] === null ? 0 : count($layers);
    $notes = [];
    if ($imported) {
        $ok = $count > 0;
        foreach ($layers as $layer) {
            $n = $layer['linked_row'];
            $sheet = $layer['source_sheet'];
            $row = $byRow[$sheet][$n] ?? null;
            $group = $book['groups'][$row['group_key'] ?? ''] ?? null;
            if (!$row || !$group || $layer['source_sha256'] !== $hash || $layer['linked_id'] !== $id ||
                $layer['group_key'] !== $row['group_key'] || $layer['source_row'] !== $n ||
                $b['source_worksheet'] !== $sheet || $b['source_borehole_id'] !== $row['borehole'] ||
                $b['source_barangay'] !== $row['barangay'] || $b['source_project'] !== $row['project'] ||
                (string) $layer['source_depth_text'] !== $row['depth_raw'] ||
                (string) $layer['source_spt_text'] !== $row['spt_raw'] ||
                (string) $layer['source_foundation'] !== $row['foundation'] || !layerMatches($layer, $row, true)) {
                $ok = false;
            }
            $ranges = $mergeRefs[$sheet][$n] ?? [];
            $notes[] = $row && (string) $layer['source_foundation'] === $row['foundation']
                ? (isset($ranges['foundation']) ? 'raw match (merged)' : 'raw match') : 'review';
            $refs[] = "$sheet!$n" . ($ranges ? ' [' . implode(',', $ranges) . ']' : '');
            $coordinates[] = $group && $b['coordinate_status'] === $group['coordinate_status']
                && numberMatches($b['latitude'], $group['latitude'], 7)
                && numberMatches($b['longitude'], $group['longitude'], 7) ? $group['coordinate_status'] : 'review';
        }
        $check = $ok ? 'Linked rows match' : 'Review source links or values';
    } else {
        $code = locationKey(preg_replace('/-[A-F0-9]{8}$/', '', $b['borehole_code']));
        foreach ($index as [$sheet, $rows]) {
            $first = $rows[0];
            if (!$count || count($rows) !== $count ||
                locationKey($first['sheet'].'-'.$first['barangay'].'-'.$first['borehole']) !== $code) continue;
            foreach ($rows as $i => $row) if (!layerMatches($layers[$i], $row, false)) continue 2;
            // Legacy imports sometimes repeated a single foundation note on each layer.
            $saved = distinctNotes($layers, 'soil_description');
            $source = distinctNotes($rows, 'foundation');
            $notes[] = $saved === $source ? ($saved ? 'same text' : 'blank') : 'review';
            $numbers = array_column($rows, 'source_row');
            $ranges = array_unique(array_merge(...array_map('array_values', array_column($rows, 'ranges'))));
            $refs[] = $sheet . '!' . implode(',', $numbers) . ($ranges ? ' [' . implode(',', $ranges) . ']' : '');
            $coordinates[] = $first['latitude_raw'] === '' || $first['longitude_raw'] === '' ? 'missing' :
                (numberMatches($b['latitude'], $first['latitude_raw'], 7) &&
                 numberMatches($b['longitude'], $first['longitude_raw'], 7) ? 'match' : 'different');
            if ($sheet !== $first['sheet']) continue;
            $links = $linked[$first['group_key']] ?? [];
            if (count($links) === $count && !array_diff($numbers, array_keys($links)) && count(array_unique($links)) === 1) {
                $duplicates[] = reset($links);
            }
        }
        $check = $refs ? 'Matching layer sequence' : 'Review measurements';
    }
    csvLine([$id, $b['borehole_code'], $count, $imported ? 'Import' : 'Legacy', $check,
        implode(' | ', $refs), implode(' | ', $imported ? array_unique($coordinates) : $coordinates),
        implode(' | ', $imported ? array_unique($notes) : $notes), implode(' | ', array_unique($duplicates)), 'Not established by workbook']);
}
