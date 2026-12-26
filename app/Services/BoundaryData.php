<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class BoundaryData
{
    public const NAMES = ['boundary', 'municipalities', 'barangays'];
    private const PACKAGED_PARTS = ['boundary' => 1, 'municipalities' => 1, 'barangays' => 3];

    public static function read(string $name, ?string $directory = null): string
    {
        if (!isset(self::PACKAGED_PARTS[$name])) throw new RuntimeException('Unknown boundary dataset.');
        $directory ??= dirname(__DIR__, 2) . '/src/qgis';
        $file = $directory . '/southern_leyte_' . $name . '.geojson';
        $json = @file_get_contents($file);
        if ($json !== false && str_starts_with($json, "\xEF\xBB\xBF")) $json = substr($json, 3);
        if (self::valid($json)) return $json;

        $encoded = '';
        for ($i = 1; $i <= self::PACKAGED_PARTS[$name]; $i++) {
            $part = @file_get_contents($directory . '/fallback/' . $name . '-' . $i . '.b64');
            if ($part === false) throw new RuntimeException("The $name boundary dataset is unavailable.");
            $encoded .= trim($part);
        }
        $compressed = base64_decode($encoded, true);
        $json = $compressed === false || !function_exists('gzdecode') ? false : @gzdecode($compressed, 2 * 1024 * 1024);
        if (!self::valid($json)) throw new RuntimeException("The $name boundary dataset is invalid.");
        return $json;
    }

    private static function valid(string|false $json): bool
    {
        if ($json === false) return false;
        $collection = json_decode($json, true);
        return ($collection['type'] ?? null) === 'FeatureCollection' &&
            is_array($collection['features'] ?? null) && count($collection['features']) > 0;
    }
}
