<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;
use ZipArchive;

final class CompiledDataImport
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_ROWS = 5000;
    private const MAX_ERRORS = 30;
    private const MAX_COLUMNS = 64;
    private const EXTENT = [9.8947, 10.6223, 124.7531, 125.2990];

    public const COLUMNS = [
        'municipality' => 'Municipality',
        'barangay' => 'Barangay',
        'borehole_id' => 'Borehole ID',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'depth_m' => 'Depth (m)',
        'soil_classification' => 'Soil Classification',
        'spt_n_value' => 'SPT N-Value',
        'bearing_capacity_kpa' => 'Soil Bearing Capacity (kPa)',
        'foundation_condition' => 'Foundation Condition / Type',
    ];

    public function worksheets(string $path): array
    {
        $this->checkWorkbook($path);
        return $this->readWorkbook($path, static function (Reader $reader): array {
            $worksheets = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                $worksheets[] = $sheet->getName();
                if (count($worksheets) > 50) throw new DomainException('Use a workbook with up to 50 worksheets.');
            }
            if (!$worksheets) throw new DomainException('The workbook has no worksheets.');
            return $worksheets;
        });
    }

    public function parse(string $path, string $extension, ?string $worksheet = null): array
    {
        if ($extension === 'csv') return $this->validate($this->csvRows($path));
        if ($extension !== 'xlsx' || $worksheet === null) throw new DomainException('Choose a CSV or an Excel worksheet.');
        $this->checkWorkbook($path);
        return $this->readWorkbook($path, function (Reader $reader) use ($worksheet): array {
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() !== $worksheet) continue;
                $rows = (static function () use ($sheet): iterable {
                    $number = 0;
                    foreach ($sheet->getRowIterator() as $row) {
                        ++$number;
                        $cells = $row->getCells();
                        if (count($cells) > self::MAX_COLUMNS) {
                            throw new DomainException("Row $number has more than 64 columns.");
                        }
                        $values = [];
                        foreach ($cells as $cell) {
                            $value = $cell->getValue();
                            $values[] = $cell instanceof FormulaCell || (!is_scalar($value) && $value !== null)
                                ? null : (string) $value;
                        }
                        yield $number => $values;
                    }
                })();
                return $this->validate($rows, true);
            }
            throw new DomainException('This worksheet is no longer available.');
        });
    }

    private function csvRows(string $path): iterable
    {
        $bytes = file_get_contents($path, false, null, 0, self::MAX_BYTES + 1);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES ||
            !mb_check_encoding($bytes, 'UTF-8') || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $bytes)) {
            throw new DomainException('Upload a UTF-8 CSV file up to 5 MB.');
        }
        $bytes = preg_replace('/^\xEF\xBB\xBF/', '', $bytes);
        $offset = 0;
        $length = strlen($bytes);
        $line = 1;
        $rowLine = 1;
        $row = [];
        while ($offset < $length) {
            // Accept RFC-style doubled quotes, quoted line breaks, and CRLF, LF, or CR separators.
            if (!preg_match('/\G(?:"((?:[^"]{1,1024}+|"")*+)"|([^",\r\n]*))([,\r\n]|\z)/',
                $bytes, $parts, PREG_UNMATCHED_AS_NULL, $offset)) {
                throw new DomainException("Row $rowLine contains malformed CSV quoting or a field that is too long.");
            }
            $offset += strlen($parts[0]);
            $line += preg_match_all('/\r\n|\r|\n/', $parts[0]);
            $row[] = $parts[1] !== null ? str_replace('""', '"', $parts[1]) : $parts[2];
            if (count($row) > self::MAX_COLUMNS) throw new DomainException("Row $rowLine has more than 64 columns.");
            if ($parts[3] === ',') {
                if ($offset === $length) {
                    $row[] = '';
                    yield $rowLine => $row;
                }
                continue;
            }
            if ($parts[3] === "\r" && ($bytes[$offset] ?? '') === "\n") ++$offset;
            yield $rowLine => $row;
            $row = [];
            $rowLine = $line;
        }
    }

    private function checkWorkbook(string $path): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new DomainException('PHP ZIP is disabled on this server. Enable it and restart PHP to import Excel files.');
        }
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (is_file($autoload)) require_once $autoload;
        if (!class_exists(Reader::class)) {
            throw new DomainException('The Excel reader is missing. Install the project’s Composer dependencies on this server to import Excel files.');
        }
        $archive = new ZipArchive();
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('The file is not a readable .xlsx workbook.');
        }
        try {
            if ($archive->numFiles > 300 || $archive->locateName('xl/workbook.xml') === false ||
                $archive->locateName('[Content_Types].xml') === false) {
                throw new DomainException('Use a standard .xlsx workbook with up to 300 archive entries.');
            }
            $expanded = 0;
            for ($index = 0; $index < $archive->numFiles; ++$index) {
                $entry = $archive->statIndex($index);
                if (!$entry) throw new DomainException('The workbook contains an unreadable archive entry.');
                $expanded += $entry['size'];
                if ($expanded > 32 * 1024 * 1024) throw new DomainException('The expanded workbook exceeds 32 MB.');
                if (!preg_match('/\.(?:xml|rels)$/i', $entry['name'])) continue;
                $xml = $archive->getFromIndex($index);
                if ($xml === false || str_contains($xml, "\0") || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $xml)) {
                    throw new DomainException('The workbook contains unsupported XML. Save a fresh .xlsx or export to CSV.');
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function readWorkbook(string $path, callable $read): array
    {
        $options = new Options();
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        try {
            $reader->open($path);
            return $read($reader);
        } catch (DomainException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            error_log('Compiled workbook: ' . $exception->getMessage());
            throw new DomainException('The workbook could not be read. Save a fresh .xlsx or export to CSV.');
        } finally {
            $reader->close();
        }
    }

    private function validate(iterable $input, bool $workbook = false): array
    {
        $headers = [];
        foreach (self::COLUMNS as $field => $label) {
            $headers[$this->normalizeHeader($field)] = $field;
            $headers[$this->normalizeHeader($label)] = $field;
        }
        $headers['sbckpa'] = 'bearing_capacity_kpa';
        $headers['foundationconditionfoundationtype'] = 'foundation_condition';

        $errors = [];
        $records = [];
        $coordinates = [];
        $mapping = [];
        $headerWidth = 0;
        $processed = 0;
        $section = 0;
        $location = ['municipality' => '', 'barangay' => ''];
        foreach ($input as $number => $cells) {
            if (++$processed > self::MAX_ROWS + 1) throw new DomainException('Use a file with up to 5,000 data rows.');
            if (!$headerWidth && !array_filter($cells, static fn ($value) => $value === null || trim($value) !== '')) continue;
            if (!$headerWidth) {
                $headerWidth = count($cells);
                foreach ($cells as $index => $cell) {
                    $field = $headers[$this->normalizeHeader((string) $cell)] ?? null;
                    if ($field === null) continue;
                    if (isset($mapping[$field])) throw new DomainException("Row $number has duplicate headers for " . self::COLUMNS[$field] . '.');
                    $mapping[$field] = $index;
                }
                $missing = array_diff_key(self::COLUMNS, $mapping);
                if ($missing) throw new DomainException("Row $number is missing columns: " . implode(', ', $missing) . '.');
                continue;
            }
            if (!array_filter($cells, static fn ($value) => $value === null || trim($value) !== '')) {
                ++$section;
                $location = ['municipality' => '', 'barangay' => ''];
                continue;
            }
            if (!$workbook && count($cells) !== $headerWidth) {
                $this->addError($errors, "Row $number: expected $headerWidth columns; found " . count($cells) . '.');
                continue;
            }
            $values = [];
            foreach (self::COLUMNS as $field => $label) {
                $index = $mapping[$field];
                if (array_key_exists($index, $cells) && $cells[$index] === null) {
                    $this->addError($errors, "Row $number, $label: use a plain text or numeric value instead of a formula or date.");
                    continue 2;
                }
                $values[$field] = trim($cells[$index] ?? '');
            }
            if ($workbook) {
                if ($values['municipality'] !== '' && $values['municipality'] !== $location['municipality']) $location['barangay'] = '';
                foreach ($location as $field => $previous) {
                    $values[$field] = $values[$field] === '' ? $previous : $values[$field];
                    $location[$field] = $values[$field];
                }
            }
            $group = json_encode([$section, ...array_map('mb_strtolower', array_slice($values, 0, 3))], JSON_THROW_ON_ERROR);
            $lat = $values['latitude'];
            $lon = $values['longitude'];
            if ($this->validCoordinates($lat, $lon)) {
                $coordinates[$group][(float) $lat . ',' . (float) $lon] = [$lat, $lon];
            }
            $records[] = [$number, $group, $values];
        }
        if (!$headerWidth) throw new DomainException('The file is empty. Include the header and at least one data row.');

        $rows = [];
        $seen = [];
        $maxLengths = [120, 160, 100, 64, 64, 64, 2000, 120, 64, 2000];
        foreach ($records as [$number, $group, $values]) {
            $matches = $coordinates[$group] ?? [];
            if ($values['latitude'] === '' && $values['longitude'] === '' && count($matches) === 1) {
                [$values['latitude'], $values['longitude']] = reset($matches);
            }
            $valid = true;
            foreach (array_keys($values) as $index => $field) {
                $value = $values[$field];
                $problem = $this->problem($field, $value, $maxLengths[$index]);
                if ($problem !== null) {
                    $this->addError($errors, "Row $number, " . self::COLUMNS[$field] . ": $problem");
                    $valid = false;
                }
            }
            if (!$valid) continue;
            $values = array_values($values);
            $digest = hash('sha256', json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            if (isset($seen[$digest])) {
                $this->addError($errors, "Row $number duplicates row {$seen[$digest]} (all imported values match).");
                continue;
            }
            $seen[$digest] = $number;
            $rows[] = ['number' => $number, 'values' => $values, 'hash' => $digest];
        }
        if (!$rows && !$errors) $this->addError($errors, 'The file contains no data rows.');
        return ['rows' => $rows, 'errors' => $errors];
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($header));
    }

    private function validCoordinates(string $latitude, string $longitude): bool
    {
        [$south, $north, $west, $east] = self::EXTENT;
        return is_numeric($latitude) && is_numeric($longitude) &&
            (float) $latitude >= $south && (float) $latitude <= $north &&
            (float) $longitude >= $west && (float) $longitude <= $east;
    }

    private function problem(string $field, string $value, int $max): ?string
    {
        if (in_array(strtolower($value), ['', 'null', 'n/a', 'na', 'none', '-', '--'], true)) {
            return in_array($field, ['latitude', 'longitude'], true)
                ? 'enter both coordinates, or leave both blank when this site and borehole have one matching coordinate pair.'
                : 'a value is required.';
        }
        if (mb_strlen($value) > $max) return "use up to $max characters.";
        [$south, $north, $west, $east] = self::EXTENT;
        $number = is_numeric($value) ? (float) $value : NAN;
        $valid = match ($field) {
            'latitude' => $number >= $south && $number <= $north,
            'longitude' => $number >= $west && $number <= $east,
            'depth_m' => (is_finite($number) && $number > 0) ||
                (preg_match('/^(\d+(?:\.\d+)?)\s*[-–—]\s*(\d+(?:\.\d+)?)$/uD', $value, $depth) &&
                    (float) $depth[2] > (float) $depth[1]),
            'spt_n_value' => is_finite($number) && $number >= 0,
            'bearing_capacity_kpa' => is_finite($number) && $number > 0,
            default => true,
        };
        if ($valid) return null;
        return match ($field) {
            'latitude', 'longitude' => 'enter a numeric coordinate within the Southern Leyte range.',
            'depth_m' => 'enter a positive depth or an increasing interval, such as 0–1.5.',
            'spt_n_value' => 'enter a non-negative number.',
            default => 'enter a positive number.',
        };
    }

    private function addError(array &$errors, string $message): void
    {
        if (count($errors) < self::MAX_ERRORS) $errors[] = $message;
        elseif (count($errors) === self::MAX_ERRORS) $errors[] = 'More errors were found. Fix the listed rows and preview again.';
    }
}
