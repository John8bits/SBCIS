<?php
declare(strict_types=1);

use App\Database\Connection;
use App\Services\AuditLogger;
use App\Services\MunicipalityWorkbook;
use App\Services\WorkbookSbc;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/config/bootstrap.php';

$path = $argv[1] ?? '';
if (!is_file($path) || !in_array($argv[2] ?? '', ['', '--apply'], true)) {
    throw new InvalidArgumentException('Usage: php tools/encode-workbook-sbc.php workbook.xlsx [--apply]');
}
$apply = isset($argv[2]);
$hash = hash_file('sha256', $path);
$parsed = (new MunicipalityWorkbook())->parseFile($path);
foreach ($parsed['rows'] as $row) $source[$row['sheet']][$row['source_row']] = $row;

// Re-read physical row numbers and actual merged ranges. Do not fill down across blank cells.
$options = new Options(SHOULD_PRESERVE_EMPTY_ROWS: true, SHOULD_LOAD_MERGE_CELLS: true);
$reader = new Reader($options);
$reader->open($path);
$cells = $notes = $types = $columns = [];
try {
    foreach ($reader->getSheetIterator() as $sheet) {
        $name = array_search(strtoupper($sheet->getName()), array_map('strtoupper', MunicipalityWorkbook::SHEETS), true);
        if ($name === false) continue;
        $name = MunicipalityWorkbook::SHEETS[$name];
        $offset = null;
        foreach ($sheet->getRowIterator() as $n => $row) {
            if ($n > 6000) throw new DomainException("Out of range: $name!$n");
            $values = array_fill(0, min(128, $row->getNumCells()), '');
            foreach ($row->cells as $index => $cell) {
                if ($index >= 128) break;
                $value = $cell->getValue();
                $values[$index] = $cell instanceof FormulaCell || !is_scalar($value) ? '' : trim((string)$value);
            }
            if (!array_filter($values, 'strlen')) continue;
            if ($offset === null) {
                $header = array_search('BOREHOLE ID', array_map('strtoupper',$values),true);
                $offset = $header !== false ? $header - 3 : (strcasecmp($values[0],$name) === 0 ? 0 : 1);
                if (!in_array($offset,[0,1],true)) throw new DomainException("Unknown column layout in $name");
                $columns[$name] = chr(74 + $offset);
                $types[$name] = $header !== false && strcasecmp($values[$offset+9] ?? '', 'Allowable SBC (kPa)') === 0
                    ? 'Allowable' : 'Unspecified';
            }
            $cells[$name][$n] = [$values[$offset+6] ?? '', $values[$offset+9] ?? '', $values[$offset+10] ?? ''];
        }
        if ($offset === null) continue;
        $letter = chr(75 + $offset);
        foreach ($sheet->getMergeCells() as $range) {
            if (!preg_match('/^'.$letter.'(\d+):'.$letter.'(\d+)$/D', $range, $matches)) continue;
            [, $start, $end] = $matches;
            $note = $cells[$name][$start][2] ?? '';
            if ($note === '') continue;
            if ($end > 6000) throw new DomainException("Invalid note range: $name!$range");
            $identities = [];
            for ($i=(int)$start; $i<=(int)$end; $i++) {
                $record = $source[$name][$i] ?? null;
                if ($record) $identities[json_encode([$record['barangay'],$record['project']])] = true;
            }
            if (count($identities) > 1) {
                echo "Multiple project labels in $name!$range. No merged note assigned.", PHP_EOL;
                continue;
            }
            for ($i=(int)$start; $i<=(int)$end; $i++) {
                if (isset($notes[$name][$i])) throw new DomainException("Overlapping note ranges: $name!$range");
                $notes[$name][$i] = [$range, $note];
            }
        }
    }
} finally {
    $reader->close();
}
if ($hash !== hash_file('sha256',$path)) throw new DomainException('Workbook changed during verification.');

$db = Connection::get();
if ($apply) $db->exec(file_get_contents(dirname(__DIR__).'/database/sbc_workbook_entries.sql'));
$db->beginTransaction();
try {
    $query = $db->prepare('SELECT r.*, l.bearing_capacity_kpa, l.source_depth_text, l.source_foundation,
        b.source_worksheet, b.source_borehole_id, b.source_project, b.source_barangay
        FROM municipality_dataset_rows r JOIN municipality_dataset_imports i USING(import_id)
        JOIN boreholes b ON r.borehole_id=b.borehole_id
        JOIN soil_layers l ON r.soil_layer_id=l.soil_layer_id AND l.borehole_id=b.borehole_id
        WHERE i.source_sha256=? AND r.is_current=1 AND r.active_eligible=1 AND b.archived_at IS NULL
        ORDER BY r.row_id'.($apply ? ' FOR UPDATE' : ''));
    $query->execute([$hash]);
    $rows = $query->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) throw new DomainException('No current rows match this workbook fingerprint.');
    $summary = ['matched'=>0,'blank'=>0,'values'=>0,'notes'=>0,'merged'=>0,'depths'=>0,'widths'=>0,'limits'=>0,'inserted'=>0];
    $holes = [];
    if ($apply) {
        $insert = $db->prepare('INSERT INTO sbc_workbook_entries
            (row_id,source_sha256,sbc_cell,capacity,capacity_type,note_range,source_note,foundation_depth_m,footing_width_m,width_limit)
            VALUES (?,?,?,?,?,?,?,?,?,?)');
        $existing = $db->prepare('SELECT row_id,source_sha256,sbc_cell,capacity,capacity_type,note_range,source_note,
            foundation_depth_m,footing_width_m,width_limit FROM sbc_workbook_entries WHERE row_id=? FOR UPDATE');
    }
    foreach ($rows as $item) {
        $sheet = $item['source_sheet'];
        $n = $item['source_row'];
        $row = $source[$sheet][$n] ?? null;
        $value = $item['bearing_capacity_raw'];
        if (!$row || !$row['eligible'] || $row['group_key'] !== $item['group_key'] ||
            $row['project'] !== $item['source_project'] || $row['barangay'] !== $item['source_barangay'] ||
            $sheet !== $item['source_worksheet'] || $row['borehole'] !== $item['source_borehole_id'] ||
            $row['depth_raw'] !== $item['source_depth_text'] || $row['depth_raw'] !== $item['depth_raw'] ||
            $row['sbc_raw'] !== $value || $row['foundation'] !== $item['source_foundation'] ||
            ($cells[$sheet][$n] ?? null) !== [$item['depth_raw'], $value, $item['foundation_condition']] ||
            ($value === '' ? $item['bearing_capacity_kpa'] !== null :
                (!preg_match('/^\d{1,11}(?:\.\d{1,9})?$/D',$value) || (float)$value <= 0 ||
                (float)$value !== (float)$item['bearing_capacity_kpa']))) {
            throw new DomainException("Source mismatch: $sheet!$n. No entries saved.");
        }
        $summary['matched']++;
        if ($value === '') { $summary['blank']++; continue; }
        $letter = $columns[$sheet];
        $raw = $row['foundation'];
        [$range, $note] = $notes[$sheet][$n] ?? [$raw !== '' ? chr(ord($letter)+1).$n : null, $raw];
        [$depth,$width,$limit] = WorkbookSbc::dimensions($note);
        $summary['values']++;
        $holes[$item['borehole_id']] = true;
        $summary['notes'] += $note !== '';
        $summary['merged'] += $range && str_contains($range,':');
        $summary['depths'] += $depth !== null;
        $summary['widths'] += $width !== null;
        $summary['limits'] += $limit;
        if (!$apply) continue;
        $entry = [$item['row_id'],$hash,$letter.$n,$value,$types[$sheet],$range,$note,$depth,$width,$limit];
        $existing->execute([$item['row_id']]);
        if ($previous = $existing->fetch(PDO::FETCH_NUM)) {
            $previous[3] = (float)$previous[3];
            $entry[3] = (float)$entry[3];
            if ($previous !== $entry) throw new DomainException("Existing evidence differs: $sheet!$n");
            continue;
        }
        $insert->execute($entry);
        $summary['inserted']++;
    }
    $summary['boreholes'] = count($holes);
    if ($summary['inserted']) AuditLogger::record($db,'workbook_sbc_checked','workbook',$hash,$summary);
    $db->commit();
    echo ($apply ? 'Applied ' : 'Preview '),json_encode($summary),PHP_EOL;
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
