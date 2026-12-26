<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Options;
use Throwable;

/** Parses municipality workbooks and source tabs with the municipal data headers. */
final class MunicipalityWorkbook
{
    public const SHEETS = [
        'Bontoc', 'Macrohon', 'Malitbog', 'Maasin', 'Padre Burgos', 'Tomas Oppus',
        'Sogod', 'Libagon', 'Saint Bernard', 'San Juan', 'Anahawan', 'Hinunangan',
        'Hinundayan', 'Silago', 'Limasawa', 'San Ricardo', 'Liloan', 'Pintuyan', 'San Francisco',
    ];
    public const MAX_BYTES = 40 * 1024 * 1024;
    public const HEADERS = ['No.', 'Municipality', 'Barangay', 'Projects', 'Borehole ID', 'Latitude',
        'Longitude', 'Depth (m)', 'Soil Classification', 'SPT N-Value', 'Allowable SBC (kPa)', 'Foundation Condition'];
    public const BLOCK_COLUMN = 'SBCIS Borehole Block';
    private const MAX_ROWS = 6000;
    private BoundaryService $province;
    private array $municipalityBoundaries = [];

    public function __construct()
    {
        $this->province = new BoundaryService();
        $features = json_decode(BoundaryData::read('municipalities'), true, 512, JSON_THROW_ON_ERROR)['features'];
        foreach ($features as $feature) {
            $name = self::key((string) ($feature['properties']['NAME_2'] ?? ''));
            $this->municipalityBoundaries[$name] = new BoundaryService(['type' => 'FeatureCollection', 'features' => [$feature]]);
        }
    }

    public function parseFile(string $path, bool $portable = false): array
    {
        if (!is_file($path) || filesize($path) < 1 || filesize($path) > self::MAX_BYTES) {
            throw new DomainException('Upload a non-empty .xlsx workbook up to 40 MB.');
        }
        if (!class_exists(\ZipArchive::class) || !class_exists(\SimpleXMLElement::class)) {
            throw new DomainException('PHP ZIP and SimpleXML are required for workbook uploads.');
        }
        $sheets = $contributorSheets = $sheetTabs = $blockRows = [];
        $structured = false;
        try {
            foreach ($this->readRows($path, $portable) as [$tab, $rows]) {
                $name = self::canonical($tab);
                if ($name !== null && isset($sheets[$name])) throw new DomainException("Duplicate municipality worksheet: $name.");
                if ($name === null) $contributorSheets[$tab] = $rows;
                else {
                    $layout = null;
                    $blockColumn = false;
                    foreach ($rows as $number => $cells) {
                        $header = self::headerMap($cells);
                        if ($header !== null) {
                            $layout = $header;
                            $blockColumn = array_search(self::BLOCK_COLUMN, $cells, true);
                            $structured = true;
                            $rows = [$number => self::HEADERS] + array_filter($rows,
                                static fn(int $row): bool => $row > $number, ARRAY_FILTER_USE_KEY);
                            break;
                        }
                    }
                    if ($layout !== null) {
                        foreach ($rows as $row => &$cells) {
                            if ($row <= $number) continue;
                            if ($blockColumn !== false) $blockRows[$name][$row] = $cells[$blockColumn] ?? '';
                            $cells = self::orderedColumns($cells, $layout);
                        }
                        unset($cells);
                    }
                    $sheets[$name] = $rows;
                    $sheetTabs[$name] = $tab;
                }
            }
        } catch (DomainException $error) {
            throw $error;
        } catch (Throwable $error) {
            error_log('Municipality workbook: ' . $error->getMessage());
            throw new DomainException('The workbook could not be read. Save a fresh .xlsx file.');
        }
        $locations = $sourceIssues = [];
        if (!$sheets) {
            // Use a workbook-wide row key while retaining the original sheet and cell for review and images.
            $next = 0;
            foreach ($contributorSheets as $tab => $rows) {
                $layout = null;
                $municipality = null;
                foreach ($rows as $row => $cells) {
                    $header = self::headerMap($cells);
                    if ($header !== null) {
                        $layout = $header;
                        $municipality = null;
                        continue;
                    }
                    if ($layout === null) continue;
                    $cells = self::orderedColumns($cells, $layout);
                    if (!array_filter($cells, static fn($v) => $v !== '')) continue;
                    if (($cells[1] ?? '') !== '') {
                        $municipality = self::canonical($cells[1]);
                        if ($municipality === null && preg_match('/^(.+?)\s+(project\s+\d+)$/iD', $cells[1], $parts)) {
                            $municipality = self::canonical($parts[1]);
                            if ($municipality !== null) {
                                if (($cells[3] ?? '') === '') $cells[3] = $cells[1];
                                $cells[1] = $parts[1];
                            }
                        }
                    }
                    if ($municipality === null) {
                        $sourceIssues[] = "$tab row $row has no recognized municipality.";
                        continue;
                    }
                    $sheets[$municipality][++$next] = $cells;
                    $locations[$next] = ['tab' => $tab, 'row' => $row];
                }
            }
        }
        $parsed = $this->parseSheets($sheets, $locations, $blockRows);
        foreach ($parsed['rows'] as &$row) {
            if (isset($sheetTabs[$row['sheet']])) $row['source_tab'] = $sheetTabs[$row['sheet']];
        }
        unset($row);
        $images = (new MunicipalityWorkbookImages())->read($path, $parsed['rows']);
        return $parsed + ['images' => $images['images'], 'source_issues' => [...$sourceIssues, ...$images['issues']],
            'retain_source_rows' => $structured || (bool) $locations];
    }

    private function readRows(string $path, bool $portable): iterable
    {
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        // Hosted uploads use the ZIP/XML reader so a missing or incompatible
        // Composer installation cannot prevent an administrator from importing.
        if ($portable || PHP_SAPI !== 'cli' || PHP_VERSION_ID < 80400 || !is_file($autoload)) {
            yield from MunicipalityXlsxParts::worksheets($path, self::MAX_ROWS);
            return;
        }
        require_once $autoload;
        if (!class_exists(Reader::class) || !(new \ReflectionClass(Options::class))->isReadOnly()) {
            yield from MunicipalityXlsxParts::worksheets($path, self::MAX_ROWS);
            return;
        }
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                $number = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    if (++$number > self::MAX_ROWS) throw new DomainException($sheet->getName() . ' exceeds 6,000 rows.');
                    $cells = array_fill(0, min(128, $row->getNumCells()), '');
                    foreach ($row->cells as $index => $cell) {
                        if ($index >= 128) break;
                        $value = $cell->getValue();
                        $cells[$index] = $cell instanceof FormulaCell || (!is_scalar($value) && $value !== null)
                            ? '' : (is_float($value) ? json_encode($value, JSON_THROW_ON_ERROR) : trim((string) $value));
                    }
                    if (array_filter($cells, static fn($value) => $value !== '')) $rows[$number] = $cells;
                }
                yield [$sheet->getName(), $rows];
            }
        } finally {
            $reader->close();
        }
    }

    /** Array input also supports deterministic tests without an XLSX extension. */
    public function parseSheets(array $sheets, array $locations = [], array $blockRows = []): array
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
            $layout = $locations ? 1 : null;
            $initialContext = ['municipality' => $name === 'Maasin' ? 'Maasin City' : $name,
                'barangay' => '', 'project' => '', 'borehole' => '', 'latitude' => '', 'longitude' => '', 'group' => '', 'last_depth' => null];
            $context = $initialContext;
            $last = null;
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
                    if (in_array('soil data', $header, true) && in_array('coordinates', $header, true)) continue;
                    $layout = self::key((string) ($cells[0] ?? '')) === self::key($name) ? 0 : 1;
                }
                $source = $locations[$number] ?? ['tab' => $name, 'row' => (int) $number];
                $block = $blockRows[$name][$number] ?? '';
                if ($block === 'Start' ||
                    ($locations && ($last === null || $last['tab'] !== $source['tab'] || $last['key'] !== $number - 1))) {
                    $context = $initialContext;
                }
                $last = $source + ['key' => $number];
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
                $newBorehole = $borehole !== '' && $block !== 'Continuation' &&
                    ($borehole !== $context['borehole'] || $lat !== '' || $lon !== '' || $context['group'] === '');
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
                if ($context['group'] === '') {
                    $context['latitude'] = $lat;
                    $context['longitude'] = $lon;
                    $context['last_depth'] = null;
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
                    'source_tab' => $source['tab'], 'physical_row' => $source['row'],
                    'source_no' => $layout === 1 ? (string) ($cells[0] ?? '') : '',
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
            $cleanCoordinate = static fn(string $value): string => preg_replace('/^(-?\d+\.\d+)\.$/D', '$1', $value);
            $lat = $cleanCoordinate($group['latitude_raw']);
            $lon = $cleanCoordinate($group['longitude_raw']);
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
        if (str_contains($raw, '-')) $raw = preg_replace('/(?<=\d):(?=\d{2}\b)/', '.', $raw);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?)$/D', $raw, $parts)) {
            $from = (float) $parts[1]; $to = (float) $parts[2];
        } elseif (is_numeric($raw)) {
            $from = $previous ?? 0.0; $to = (float) $raw;
        } else return null;
        return $from >= 0 && $to > $from && $to <= 500 ? [$from, $to] : null;
    }

    private static function headerMap(array $cells): ?array
    {
        $key = static fn(string $value): string => preg_replace('/[^a-z0-9]+/', '', strtolower($value));
        $actual = array_map($key, $cells);
        $positions = [];
        foreach (array_map($key, self::HEADERS) as $index => $label) {
            $aliases = match ($label) {
                'projects' => ['projects', 'project', 'projectname'],
                'depthm' => ['depthm', 'depth'],
                'allowablesbckpa' => ['allowablesbckpa', 'sbckpa'],
                default => [$label],
            };
            $matches = array_keys(array_filter($actual, static fn(string $value): bool => in_array($value, $aliases, true)));
            if (count($matches) !== 1 && $index !== 0) return null;
            $positions[] = $matches[0] ?? null;
        }
        return $positions;
    }

    private static function orderedColumns(array $cells, array $layout): array
    {
        return array_map(static fn(?int $index): string => $index === null ? '' : ($cells[$index] ?? ''), $layout);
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
        return match ($name) {
            'maasincity', 'cityofmaasin' => 'maasin',
            'stbernard' => 'saintbernard',
            default => $name,
        };
    }
}
