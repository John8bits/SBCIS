<?php

declare(strict_types=1);

namespace Config;

use InvalidArgumentException;

final class InterpolationConfig
{
    // Release only after the numeric SBC sources and footing conditions are reviewed.
    public const SBC_PAUSED = true;
    public const SBC_NOTICE = 'SBC estimates are paused while report values and footing conditions are verified.';
    public const PUBLICATION_POLICY_VERSION = 7;
    // Non-field records remain detectable so they can never enter a published
    // engineering-reference surface, even if legacy data is imported.
    public const NON_FIELD_CODE_PREFIXES = ['SYNTH-DEMO-'];

    public const VARIABLES = [
        'bearing_capacity_kpa' => ['label' => 'Bearing capacity', 'unit' => 'kPa'],
        'spt_n_value' => ['label' => 'SPT N-value', 'unit' => 'N-value'],
    ];

    public const BEARING_CAPACITY_CLASSES = [
        ['key'=>'very_low', 'label'=>'Very Low', 'range'=>'< 100', 'min'=>null, 'max'=>100.0, 'color'=>'#E53935'],
        ['key'=>'low', 'label'=>'Low', 'range'=>'100–150', 'min'=>100.0, 'max'=>150.0, 'color'=>'#FF7043'],
        ['key'=>'moderate', 'label'=>'Moderate', 'range'=>'> 150–200', 'min'=>150.0, 'max'=>200.0, 'color'=>'#FFE082'],
        ['key'=>'high', 'label'=>'High', 'range'=>'> 200–250', 'min'=>200.0, 'max'=>250.0, 'color'=>'#8BCF64'],
        ['key'=>'very_high', 'label'=>'Very High', 'range'=>'> 250', 'min'=>250.0, 'max'=>null, 'color'=>'#1B985A'],
    ];

    public const UNKNOWN_BEARING_CAPACITY = ['key'=>'unknown', 'label'=>'Unknown', 'range'=>'No Data', 'color'=>'#9CA3AF'];

    // Bearing capacity is the first reviewed publication variable. SPT remains
    // visible in record details but is not mixed into this surface.
    public const PUBLIC_VARIABLES = ['bearing_capacity_kpa'];
    public const TECHNICAL_MINIMUM_POINTS = 5;
    // Joined layer rows, not selected boreholes. The 128 MB production-profile
    // benchmark completed at 10,000 rows and exhausted memory at 50,000, so the
    // worker rejects larger snapshots instead of risking a process crash.
    public const MAX_OBSERVATIONS = 10000;
    public const APPROVED_VARIABLE = 'bearing_capacity_kpa';
    public const INTERPOLATION_METHOD = 'idw';
    public const IDW_POWER = 2.0;
    public const MAX_SUPPORT_DISTANCE_KM = 35.0;
    public const MAX_VALIDATION_POINTS = 500;
    public const SYNCHRONOUS_REGENERATION_MAX_POINTS = 100;
    public static function cacheDirectory(): string
    {
        $configured = getenv('SBCIS_INTERPOLATION_CACHE_DIR');
        $suffix = self::qaPublicationEnabled() ? '/qa' : '';
        if (ProductionConfig::environment() === 'production' && is_string($configured) && trim($configured) !== '') {
            $resolved = realpath($configured);
            $project = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
            $normalized = str_replace('\\', '/', (string) $resolved);
            if ($resolved === false || !is_dir($resolved) || !is_writable($resolved) ||
                strtolower($normalized) === strtolower($project) ||
                str_starts_with(strtolower($normalized), strtolower($project) . '/')) {
                throw new \RuntimeException('Production interpolation storage must be an existing writable directory outside the web root.');
            }
        }
        if (is_string($configured) && trim($configured) !== '') return rtrim($configured, '/\\') . $suffix;
        if (ProductionConfig::environment() === 'production') {
            throw new \RuntimeException('Persistent interpolation storage is required in production.');
        }
        return sys_get_temp_dir() . '/sbcis-interpolation-' . substr(hash('sha256', dirname(__DIR__)), 0, 16) . $suffix;
    }

    public static function qaPublicationEnabled(): bool
    {
        return ProductionConfig::environment() === 'test' && getenv('SBCIS_QA_INTERPOLATION') === '1' &&
            (PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true));
    }

    /** Coordinates for records reviewed for exclusion, keyed by their exact borehole codes. */
    public static function reviewedOutsideCoordinates(): array
    {
        $path = __DIR__ . '/interpolation-exclusions.local.json';
        if (!is_file($path)) return [];
        $json = file_get_contents($path);
        if ($json === false) throw new \RuntimeException('Cannot read interpolation exclusions.');
        $settings = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        if (!$settings instanceof \stdClass) throw new \RuntimeException('Invalid interpolation exclusions.');
        $coordinates = (array) $settings;
        foreach ($coordinates as $code => $point) {
            if (!is_string($code) || trim($code) !== $code || $code === '' || !is_string($point) ||
                !preg_match('/^-?\d{1,2}\.\d{7},-?\d{1,3}\.\d{7}$/D', $point)) {
                throw new \RuntimeException('Invalid reviewed interpolation exclusion.');
            }
        }
        ksort($coordinates, SORT_STRING);
        return $coordinates;
    }

    /** Cheap enough for cached reads; changes revoke incompatible publications. */
    public static function publicationFingerprint(): string
    {
        $settings = [self::PUBLICATION_POLICY_VERSION, self::qaPublicationEnabled(), self::BEARING_CAPACITY_CLASSES,
            self::PUBLIC_VARIABLES, self::MAX_OBSERVATIONS, self::NON_FIELD_CODE_PREFIXES, self::INTERPOLATION_METHOD,
            self::IDW_POWER, self::MAX_SUPPORT_DISTANCE_KM, self::TECHNICAL_MINIMUM_POINTS,
            self::MAX_VALIDATION_POINTS, self::APPROVED_VARIABLE, self::allowSyntheticTestData(),
            self::reviewedOutsideCoordinates()];
        foreach (['boundary', 'municipalities', 'barangays'] as $name) {
            $settings[$name] = hash('sha256', \App\Services\BoundaryData::read($name));
        }
        return hash('sha256', json_encode($settings, JSON_THROW_ON_ERROR));
    }

    public function systemQuery(): array
    {
        $query = ['scope' => 'province'];
        if (self::APPROVED_VARIABLE !== null) $query['variable'] = self::APPROVED_VARIABLE;
        $this->selection($query);
        return $query;
    }

    private array $publicVariables;
    private int $minimumPoints;

    public function __construct(array $publicVariables = self::PUBLIC_VARIABLES, int $minimumPoints = self::TECHNICAL_MINIMUM_POINTS)
    {
        foreach ($publicVariables as $variable) {
            if (!is_string($variable) || !isset(self::VARIABLES[$variable])) {
                throw new InvalidArgumentException('Unsupported configured variable.');
            }
        }
        if ($minimumPoints < 1) {
            throw new InvalidArgumentException('The technical safeguard must be positive.');
        }
        $this->publicVariables = array_values(array_unique($publicVariables));
        $this->minimumPoints = $minimumPoints;
    }

    public function publicVariables(): array
    {
        $variables = [];
        foreach ($this->publicVariables as $key) {
            $variables[] = ['key' => $key] + self::VARIABLES[$key];
        }
        return $variables;
    }

    public function minimumPoints(): int
    {
        return $this->minimumPoints;
    }

    public static function isNonFieldRecordCode($code): bool
    {
        if (!is_string($code)) return false;
        foreach (self::NON_FIELD_CODE_PREFIXES as $prefix) {
            if (str_starts_with(strtoupper(trim($code)), $prefix)) return true;
        }
        return false;
    }

    public static function isNonFieldRecord(array $record): bool
    {
        if (self::isNonFieldRecordCode($record['borehole_code'] ?? null)) return true;
        $layers = is_array($record['layers'] ?? null) ? $record['layers'] : [$record];
        foreach ($layers as $layer) {
            $provenance = strtoupper(trim((string) ($layer['soil_type'] ?? '') . ' ' . (string) ($layer['soil_description'] ?? '')));
            foreach (['SYNTHETIC SAMPLE', 'ARTIFICIAL DEMO', 'NOT MEASURED', 'NOT FOR ENGINEERING USE'] as $marker) {
                if (str_contains($provenance, $marker)) return true;
            }
        }
        return false;
    }

    public static function allowSyntheticTestData(): bool
    {
        return ProductionConfig::environment() === 'test' &&
            (getenv('SBCIS_ALLOW_SYNTHETIC_INTERPOLATION') === '1' || self::qaPublicationEnabled());
    }

    public static function bearingCapacityClasses(): array
    {
        return self::BEARING_CAPACITY_CLASSES;
    }

    public static function classifyBearingCapacity(float $value): array
    {
        foreach (self::BEARING_CAPACITY_CLASSES as $class) {
            $lowerMatches = $class['min'] === null || $value >= $class['min'];
            $upperMatches = $class['max'] === null || ($class['key'] === 'very_low' ? $value < $class['max'] : $value <= $class['max']);
            if ($lowerMatches && $upperMatches) return $class;
        }
        return self::BEARING_CAPACITY_CLASSES[count(self::BEARING_CAPACITY_CLASSES) - 1];
    }

    public function selection(array $query): array
    {
        foreach ($query as $key => $value) {
            if (!in_array($key, ['variable', 'scope'], true) || !is_string($value)) {
                throw new InvalidArgumentException('Unsupported interpolation parameter.');
            }
        }
        $scope = $query['scope'] ?? 'province';
        if ($scope !== 'province') {
            throw new InvalidArgumentException('Only the Southern Leyte scope is currently supported.');
        }
        $variable = $query['variable'] ?? null;
        if ($variable !== null && !in_array($variable, $this->publicVariables, true)) {
            throw new InvalidArgumentException('This measurement variable is not enabled for publication.');
        }
        return ['variable' => $variable, 'scope' => $scope];
    }
}
