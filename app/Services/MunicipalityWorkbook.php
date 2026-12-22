<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Options;
use Throwable;

/** Parses only the official municipality tabs; source text stays alongside normalized values. */
final class MunicipalityWorkbook
{
    public const SHEETS = [
        'Bontoc', 'Macrohon', 'Malitbog', 'Maasin', 'Padre Burgos', 'Tomas Oppus',
        'Sogod', 'Libagon', 'Saint Bernard', 'San Juan', 'Anahawan', 'Hinunangan',
        'Hinundayan', 'Silago', 'Limasawa', 'San Ricardo', 'Liloan', 'Pintuyan', 'San Francisco',
    ];
    public const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_ROWS = 6000;
    private BoundaryService $province;
    private array $municipalityBoundaries = [];

    public function __construct()
    {
        $this->province = new BoundaryService();
        $path = dirname(__DIR__, 2) . '/src/qgis/southern_leyte_municipalities.geojson';
        $features = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR)['features'];
        foreach ($features as $feature) {
            $name = self::key((string) ($feature['properties']['NAME_2'] ?? ''));
            $this->municipalityBoundaries[$name] = new BoundaryService(['type' => 'FeatureCollection', 'features' => [$feature]]);
        }
    }

    public function parseFile(string $path): array
    {
        if (!is_file($path) || filesize($path) < 1 || filesize($path) > self::MAX_BYTES) {
            throw new DomainException('Upload a non-empty .xlsx workbook up to 10 MB.');
        }
        if (!class_exists(\ZipArchive::class)) {
            throw new DomainException('PHP ZIP is required for workbook uploads.');
        }
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;
        if (!class_exists(Reader::class)) {
            throw new DomainException('Install the existing Composer spreadsheet dependency to import .xlsx files.');
        }
        $reader = new Reader(new Options());
        $sheets = [];
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                $name = self::canonical($sheet->getName());
                if ($name === null) continue; // Consolidation, DP, summary and other tabs are never read.
                if (isset($sheets[$name])) throw new DomainException("Duplicate municipality worksheet: $name.");
                $rows = [];
                $number = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    ++$number;
                    if ($number > self::MAX_ROWS) throw new DomainException("$name exceeds 6,000 rows.");
                    $cells = [];
                    foreach ($row->getCells() as $cell) {
                        $value = $cell->getValue();
                        $cells[] = $cell instanceof FormulaCell || (!is_scalar($value) && $value !== null)
                            ? '' : trim((string) $value);
                    }
                    if (array_filter($cells, static fn($value) => $value !== '')) $rows[$number] = $cells;
                }
                $sheets[$name] = $rows;
            }
        } catch (DomainException $error) {
            throw $error;
        } catch (Throwable $error) {
            error_log('Municipality workbook: ' . $error->getMessage());
            throw new DomainException('The workbook could not be read. Save a fresh .xlsx file.');
        } finally {
            $reader->close();
        }
        return $this->parseSheets($sheets);
    }

    /** Array input also supports deterministic tests without an XLSX extension. */
    public function parseSheets(array $sheets): array
    {
        $selected = [];
        foreach ($sheets as $name => $rows) {
            $canonical = self::canonical((string) $name);
            if ($canonical === null) continue;
            if (isset($selected[$canonical])) throw new DomainException("Duplicate municipality worksheet: $canonical.");
            $selected[$canonical] = $rows;
        }
        $sheets = $selected;
        if (!$sheets) throw new DomainException('The workbook has no recognized Southern Leyte municipality worksheets.');
        $parsed = [];
        $issues = [];
        $counts = [];
        $seenRows = [];
        $groups = [];
        foreach (self::SHEETS as $name) {
            if (!array_key_exists($name, $sheets)) continue;
            $rows = $sheets[$name];
            $counts[$name] = ['source_rows' => 0, 'valid_rows' => 0, 'mapped_boreholes' => 0, 'issues' => 0];
            $layout = null;
            $context = ['municipality' => $name === 'Maasin' ? 'Maasin City' : $name,
                'barangay' => '', 'project' => '', 'borehole' => '', 'latitude' => '', 'longitude' => '', 'group' => '', 'last_depth' => null];
            foreach ($rows as $number => $cells) {
                $cells = array_values($cells);
                if (!array_filter($cells, static fn($value) => trim((string) $value) !== '')) continue;
                if ($layout === null) {
                    $header = array_map(static fn($v) => strtolower(trim((string) $v)), $cells);
                    $headerAt = array_search('borehole id', $header, true);
                    if ($headerAt !== false) {
                        $layout = $headerAt - 3;
                        continue;
                    }
                    $layout = self::key((string) ($cells[0] ?? '')) === self::key($name) ? 0 : 1;
                }
                $get = static fn(int $offset): string => trim((string) ($cells[$layout + $offset] ?? ''));
                $municipality = $get(0);
                $barangay = $get(1);
                $project = $get(2);
                $borehole = $get(3);
                $lat = $get(4);
                $lon = $get(5);
                $depth = $get(6);
                $soil = $get(7);
                $spt = $get(8);
                $sbc = $get(9);
                $foundation = $get(10);
                if ($municipality !== '') {
                    if (self::key($municipality) !== self::key($name)) {
                        $this->issue($issues, $counts[$name], $name, (int) $number, 'municipality', 'Name differs from worksheet.');
                    }
                    if (self::key($municipality) !== self::key($context['municipality'])) {
                        $context['barangay'] = $context['project'] = $context['borehole'] = $context['group'] = '';
                    }
                    $context['municipality'] = $municipality;
                }
                if ($barangay !== '') {
                    if (self::key($barangay) !== self::key($context['barangay'])) $context['project'] = $context['borehole'] = $context['group'] = '';
                    $context['barangay'] = $barangay;
                }
                if ($project !== '') {
                    if (self::key($project) !== self::key($context['project'])) $context['borehole'] = $context['group'] = '';
                    $context['project'] = $project;
                }
                $newBorehole = $borehole !== '' && ($borehole !== $context['borehole'] || $lat !== '' || $lon !== '' || $context['group'] === '');
                if ($newBorehole) {
                    $context['borehole'] = $borehole;
                    $context['latitude'] = $lat;
                    $context['longitude'] = $lon;
                    $context['last_depth'] = null;
                    $context['group'] = hash('sha256', json_encode([$name, self::key($context['barangay']),
                        self::key($context['project']), self::key($borehole), (int) $number], JSON_THROW_ON_ERROR));
                    $groups[$context['group']] = ['sheet' => $name, 'start_row' => (int) $number,
                        'municipality' => $context['municipality'], 'barangay' => $context['barangay'],
                        'project' => $context['project'], 'borehole' => $borehole,
                        'latitude_raw' => $lat, 'longitude_raw' => $lon, 'latitude' => null, 'longitude' => null,
                        'coordinate_status' => 'missing'];
                    $counts[$name]['mapped_boreholes']++;
                } elseif ($borehole !== '' && $context['borehole'] === '') {
                    $context['borehole'] = $borehole;
                }
                $counts[$name]['source_rows']++;
                $rowIssues = [];
                if ($context['group'] === '' || $context['borehole'] === '') $rowIssues[] = 'Missing borehole identity.';
                if ($context['barangay'] === '') $rowIssues[] = 'Missing barangay.';
                $depthPair = self::depth($depth, $context['last_depth']);
                if ($depthPair === null) $rowIssues[] = 'Invalid or missing depth.';
                elseif ($context['last_depth'] !== null && $depthPair[1] < $context['last_depth']) $rowIssues[] = 'Depth sequence restarts without a new borehole.';
                if ($soil === '') $rowIssues[] = 'Missing soil classification.';
                if ($sbc !== '' && (!is_numeric($sbc) || (float) $sbc < 0)) $rowIssues[] = 'Invalid bearing capacity.';
                $identity = [$name, self::key($context['barangay']), self::key($context['project']),
                    self::key($context['borehole']), $context['latitude'], $context['longitude'],
                    $depth, $soil, $spt, $sbc];
                $hash = hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
                if (isset($seenRows[$hash])) $rowIssues[] = 'Duplicate depth record.';
                $seenRows[$hash] = true;
                $warnings = [];
                if ($sbc === '') $warnings[] = 'Bearing capacity is not recorded; this layer cannot contribute to SBC interpolation.';
                foreach (array_merge($rowIssues, $warnings) as $message) {
                    $this->issue($issues, $counts[$name], $name, (int) $number, 'record', $message);
                }
                if ($depthPair !== null && !$rowIssues) $context['last_depth'] = $depthPair[1];
                $eligible = !$rowIssues;
                if ($eligible) $counts[$name]['valid_rows']++;
                $parsed[] = ['sheet' => $name, 'source_row' => (int) $number, 'group_key' => $context['group'],
                    'municipality' => $context['municipality'], 'barangay' => $context['barangay'],
                    'project' => $context['project'], 'borehole' => $context['borehole'],
                    'latitude_raw' => $context['latitude'], 'longitude_raw' => $context['longitude'],
                    'depth_raw' => $depth, 'soil' => $soil, 'spt_raw' => $spt, 'sbc_raw' => $sbc,
                    'foundation' => $foundation, 'depth_from' => $depthPair[0] ?? null,
                    'depth_to' => $depthPair[1] ?? null, 'eligible' => $eligible,
                    'issues' => array_merge($rowIssues, $warnings)];
            }
        }
        foreach ($groups as &$group) {
            $lat = $group['latitude_raw'];
            $lon = $group['longitude_raw'];
            if ($lat === '' || $lon === '') {
                $this->issue($issues, $counts[$group['sheet']], $group['sheet'], $group['start_row'],
                    'coordinates', 'Coordinates are missing; excluded from GIS.');
                continue;
            }
            if (!BoundaryService::validCoordinates($lat, $lon) || !$this->province->contains($lat, $lon)) {
                $group['coordinate_status'] = 'invalid';
            } else {
                $municipalityKey = self::key($group['sheet']);
                $boundary = $this->municipalityBoundaries[$municipalityKey] ?? null;
                $group['coordinate_status'] = $boundary && $boundary->contains($lat, $lon) ? 'verified' : 'suspicious';
                if ($group['coordinate_status'] === 'verified') {
                    $group['latitude'] = (float) $lat;
                    $group['longitude'] = (float) $lon;
                }
            }
            if ($group['coordinate_status'] !== 'verified') {
                $this->issue($issues, $counts[$group['sheet']], $group['sheet'], $group['start_row'],
                    'coordinates', 'Coordinates need administrator verification; excluded from GIS.');
            }
        }
        unset($group);
        // Different shallowest observations at one coordinate cannot support a
        // single interpolation value. Keep the records, but require location
        // review before any member of that coordinate group enters GIS.
        $firstObservations = [];
        foreach ($parsed as $row) {
            if (!$row['eligible'] || $row['sbc_raw'] === '') continue;
            $key = $row['group_key'];
            if (($groups[$key]['coordinate_status'] ?? '') !== 'verified') continue;
            $candidate = [(float) $row['depth_from'], (float) $row['depth_to'], (float) $row['sbc_raw']];
            if (!isset($firstObservations[$key]) ||
                [$candidate[0], $candidate[1]] < [$firstObservations[$key][0], $firstObservations[$key][1]]) {
                $firstObservations[$key] = $candidate;
            }
        }
        $atCoordinate = [];
        foreach ($firstObservations as $key => $observation) {
            $group = $groups[$key];
            $coordinate = sprintf('%.7F,%.7F', $group['latitude'], $group['longitude']);
            $atCoordinate[$coordinate][$key] = $observation;
        }
        foreach ($atCoordinate as $observations) {
            if (count($observations) < 2) continue;
            $reference = reset($observations);
            if (!array_filter($observations, static fn(array $value): bool => $value !== $reference)) continue;
            foreach (array_keys($observations) as $key) {
                $group = &$groups[$key];
                $group['coordinate_status'] = 'suspicious';
                $group['latitude'] = $group['longitude'] = null;
                $this->issue($issues, $counts[$group['sheet']], $group['sheet'], $group['start_row'],
                    'coordinates', 'Boreholes at the same coordinates have conflicting shallowest observations; excluded from GIS.');
                unset($group);
            }
        }
        return ['sheets' => $counts, 'groups' => $groups, 'rows' => $parsed, 'issues' => $issues];
    }

    private static function depth(string $raw, ?float $previous): ?array
    {
        $raw = str_replace(['–', '—'], '-', trim($raw));
        if (preg_match('/^(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?)$/D', $raw, $parts)) {
            $from = (float) $parts[1]; $to = (float) $parts[2];
        } elseif (is_numeric($raw)) {
            $from = $previous ?? 0.0; $to = (float) $raw;
        } else return null;
        return $from >= 0 && $to > $from && $to <= 500 ? [$from, $to] : null;
    }

    private function issue(array &$issues, array &$count, string $sheet, int $row, string $field, string $message): void
    {
        $count['issues']++;
        if (count($issues) < 300) $issues[] = compact('sheet', 'row', 'field', 'message');
    }

    private static function canonical(string $name): ?string
    {
        foreach (self::SHEETS as $allowed) if (self::key($name) === self::key($allowed)) return $allowed;
        return null;
    }

    private static function key(string $name): string
    {
        $name = preg_replace('/[^a-z0-9]+/', '', strtolower($name));
        return $name === 'maasincity' || $name === 'cityofmaasin' ? 'maasin' : $name;
    }
}
