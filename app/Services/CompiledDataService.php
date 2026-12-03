<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/** Queries only the standalone imported reference table. */
final class CompiledDataService
{
    private const SORTS = [
        'municipality' => 'municipality',
        'barangay' => 'barangay',
        'borehole_id' => 'borehole_id',
        'latitude' => 'CAST(latitude AS DECIMAL(12, 8))',
        'longitude' => 'CAST(longitude AS DECIMAL(12, 8))',
        'depth_m' => 'CAST(depth_m AS DECIMAL(12, 4))',
        'soil_classification' => 'soil_classification',
        'spt_n_value' => 'CAST(spt_n_value AS DECIMAL(12, 4))',
        'bearing_capacity_kpa' => 'CAST(bearing_capacity_kpa AS DECIMAL(12, 4))',
        'foundation_condition' => 'foundation_condition',
    ];

    public function __construct(private PDO $database) {}

    public function municipalities(string $sheet): array
    {
        $query = $this->database->prepare('SELECT DISTINCT municipality FROM compiled_data_records WHERE sheet_name = :sheet ORDER BY municipality');
        $query->execute([':sheet' => $sheet]);
        return $query->fetchAll(PDO::FETCH_COLUMN);
    }

    public function detail(string $sheet, int $id): ?array
    {
        $query = $this->database->prepare('SELECT * FROM compiled_data_records WHERE sheet_name = :sheet AND compiled_id = :id LIMIT 1');
        $query->bindValue(':sheet', $sheet);
        $query->bindValue(':id', $id, PDO::PARAM_INT);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function page(array $input): array
    {
        $option = static fn(string $key, string $default = ''): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : $default;
        $sheet = $option('sheet') === 'dp 1' ? 'dp 1' : 'Sheet3';
        $search = substr(trim($option('search')), 0, 100);
        $municipality = substr(trim($option('municipality')), 0, 120);
        $requestedSort = $option('sort');
        $sort = array_key_exists($requestedSort, self::SORTS) ? $requestedSort : 'municipality';
        $direction = strtoupper($option('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $pageSize = (int) $option('page_size', '25');
        if (!in_array($pageSize, [10, 25, 50, 100], true)) $pageSize = 25;

        $conditions = ['sheet_name = :sheet'];
        $parameters = [':sheet' => $sheet];
        if ($municipality !== '') {
            $conditions[] = 'municipality = :municipality';
            $parameters[':municipality'] = $municipality;
        }
        if ($search !== '') {
            $conditions[] = '(municipality LIKE :search1 OR barangay LIKE :search2 OR borehole_id LIKE :search3)';
            $match = '%' . $search . '%';
            $parameters[':search1'] = $match;
            $parameters[':search2'] = $match;
            $parameters[':search3'] = $match;
        }
        $where = implode(' AND ', $conditions);
        $count = $this->database->prepare('SELECT COUNT(*) FROM compiled_data_records WHERE ' . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($pages, max(1, (int) $option('page', '1')));
        $query = $this->database->prepare(
            'SELECT compiled_id, source_row, municipality, barangay, borehole_id, latitude, longitude, depth_m, '
            . 'soil_classification, spt_n_value, bearing_capacity_kpa, foundation_condition '
            . 'FROM compiled_data_records WHERE ' . $where
            . ' ORDER BY ' . self::SORTS[$sort] . ' ' . $direction . ', source_row ASC, compiled_id ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) $query->bindValue($name, $value);
        $query->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();
        return compact('sheet', 'search', 'municipality', 'sort', 'direction', 'pageSize', 'page', 'pages', 'total')
            + ['rows' => $query->fetchAll(PDO::FETCH_ASSOC)];
    }
}
