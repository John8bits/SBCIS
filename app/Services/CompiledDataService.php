<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use DomainException;
use Throwable;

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

    public function sheets(): array
    {
        return $this->database->query(
            'SELECT s.*, (SELECT COUNT(*) FROM compiled_data_records r WHERE r.sheet_name = s.sheet_key) AS record_count
             FROM compiled_data_sheets s ORDER BY s.sheet_id'
        )->fetchAll();
    }

    public static function sheetLabel(string $label): string
    {
        $label = trim($label);
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\p{M} ._&()\x{2019}\x{0027}-]{0,79}$/uD', $label)) {
            throw new DomainException('Use 1–80 characters for the sheet name. Start with a letter or number.');
        }
        return $label;
    }

    public function assertAvailableLabel(string $label, int $except = 0): void
    {
        $query = $this->database->prepare('SELECT 1 FROM compiled_data_sheets WHERE sheet_label = ? AND sheet_id <> ?');
        $query->execute([$label, $except]);
        if ($query->fetchColumn()) throw new DomainException('A sheet already uses that name.');
    }

    public function rename(int $id, string $label): void
    {
        $label = self::sheetLabel($label);
        $this->assertAvailableLabel($label, $id);
        try {
            $query = $this->database->prepare(
                'UPDATE compiled_data_sheets SET sheet_label = ?, revision = revision + 1 WHERE sheet_id = ?'
            );
            $query->execute([$label, $id]);
            if (!$query->rowCount()) throw new DomainException('This sheet no longer exists.');
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) throw new DomainException('A sheet already uses that name.');
            throw $exception;
        }
    }

    public function import(array $preview, int $adminId): int
    {
        if (!$preview['rows']) throw new DomainException('The import must contain at least one valid row.');
        $this->database->beginTransaction();
        try {
            $id = $preview['sheet_id'];
            if ($id === null) {
                $key = bin2hex(random_bytes(8));
                $create = $this->database->prepare('INSERT INTO compiled_data_sheets (sheet_key, sheet_label) VALUES (?, ?)');
                try {
                    $create->execute([$key, $preview['label']]);
                } catch (PDOException $exception) {
                    if (($exception->errorInfo[1] ?? null) === 1062) throw new DomainException('A sheet already uses that name.');
                    throw $exception;
                }
                $id = (int) $this->database->lastInsertId();
            } else {
                $lock = $this->database->prepare('SELECT sheet_key, revision FROM compiled_data_sheets WHERE sheet_id = ? FOR UPDATE');
                $lock->execute([$id]);
                $sheet = $lock->fetch();
                if (!$sheet || (int) $sheet['revision'] !== $preview['revision']) {
                    throw new DomainException('This sheet changed after preview. Upload the file again to review the latest sheet.');
                }
                $key = $sheet['sheet_key'];
                $delete = $this->database->prepare('DELETE FROM compiled_data_records WHERE sheet_name = ?');
                $delete->execute([$key]);
            }

            $columns = implode(', ', array_keys(CompiledDataImport::COLUMNS));
            $insert = $this->database->prepare(
                "INSERT INTO compiled_data_records (sheet_name, source_row, $columns, record_hash)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UNHEX(?))"
            );
            foreach ($preview['rows'] as $row) {
                $insert->execute([$key, $row['number'], ...$row['values'], $row['hash']]);
            }
            $update = $this->database->prepare(
                'UPDATE compiled_data_sheets
                 SET revision = revision + 1, imported_at = UTC_TIMESTAMP(), imported_by = ?, source_file = ?, source_worksheet = ?
                 WHERE sheet_id = ?'
            );
            $update->execute([$adminId, $preview['filename'], $preview['worksheet'], $id]);
            $this->database->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) $this->database->rollBack();
            throw $exception;
        }
    }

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

    public function page(array $input, ?string $sheetKey = null): array
    {
        $option = static fn(string $key, string $default = ''): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : $default;
        $sheet = $sheetKey ?? ($option('sheet') === 'dp 1' ? 'dp 1' : 'Sheet3');
        $search = mb_substr(trim($option('search')), 0, 100);
        $municipality = mb_substr(trim($option('municipality')), 0, 120);
        $requestedSort = $option('sort');
        $workbookSheet = str_starts_with($sheet, 'muni-');
        $sortFields = $workbookSheet ? self::SORTS + ['source_row' => 'source_row'] : self::SORTS;
        $sort = array_key_exists($requestedSort, $sortFields) ? $requestedSort : ($workbookSheet ? 'source_row' : 'municipality');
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
        $workbookColumns = $workbookSheet ? ', source_number, source_project ' : ' ';
        $query = $this->database->prepare(
            'SELECT compiled_id, source_row, municipality, barangay, borehole_id, latitude, longitude, depth_m, '
            . 'soil_classification, spt_n_value, bearing_capacity_kpa, foundation_condition' . $workbookColumns
            . 'FROM compiled_data_records WHERE ' . $where
            . ' ORDER BY ' . $sortFields[$sort] . ' ' . $direction . ', source_row ASC, compiled_id ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) $query->bindValue($name, $value);
        $query->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();
        return compact('sheet', 'search', 'municipality', 'sort', 'direction', 'pageSize', 'page', 'pages', 'total')
            + ['rows' => $query->fetchAll(PDO::FETCH_ASSOC)];
    }
}
