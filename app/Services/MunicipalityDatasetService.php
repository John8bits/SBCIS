<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;
use Throwable;
use App\Models\InterpolationRepository;

/** One active municipality import; its source rows and replaced records remain auditable. */
final class MunicipalityDatasetService
{
    public function __construct(private PDO $database) {}

    public function state(): array
    {
        $state = $this->database->query('SELECT s.active_import_id,s.revision,i.source_file,i.imported_at,
            i.source_rows,i.active_rows,i.borehole_count,i.gis_borehole_count,i.issue_count,
            (SELECT COUNT(*) FROM municipality_dataset_rows r WHERE r.is_current=1
             AND (JSON_LENGTH(r.issue_json)>0 OR r.coordinate_status<>\'verified\')) AS review_rows
            FROM municipality_dataset_state s LEFT JOIN municipality_dataset_imports i ON i.import_id=s.active_import_id
            WHERE s.state_id=1')->fetch(PDO::FETCH_ASSOC);
        if (!$state) throw new DomainException('Apply the Municipality Data database migration first.');
        return $state;
    }

    public function counts(): array
    {
        $names = array_fill_keys(MunicipalityWorkbook::SHEETS, ['records' => 0, 'boreholes' => 0, 'gis_boreholes' => 0]);
        $query = $this->database->prepare('SELECT source_sheet,COUNT(*) records,
            COUNT(DISTINCT borehole_id) boreholes,
            COUNT(DISTINCT IF(coordinate_status=\'verified\',borehole_id,NULL)) gis_boreholes
            FROM municipality_dataset_rows WHERE is_current=1 GROUP BY source_sheet');
        $query->execute();
        foreach ($query as $row) $names[$row['source_sheet']] = [
            'records' => (int) $row['records'], 'boreholes' => (int) $row['boreholes'],
            'gis_boreholes' => (int) $row['gis_boreholes']];
        return $names;
    }

    public function page(string $sheet, string $search, int $page, int $perPage): array
    {
        $where = 'is_current=1 AND source_sheet=:sheet';
        $params = [':sheet' => $sheet];
        if ($search !== '') {
            $where .= ' AND (barangay LIKE :barangay OR borehole_label LIKE :borehole OR project LIKE :project)';
            $pattern = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            $params += [':barangay' => $pattern, ':borehole' => $pattern, ':project' => $pattern];
        }
        $count = $this->database->prepare("SELECT COUNT(*) FROM municipality_dataset_rows WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $page));
        $query = $this->database->prepare("SELECT * FROM municipality_dataset_rows WHERE $where
            ORDER BY source_row LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) $query->bindValue($key, $value);
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        $pictures = $this->pictures($rows);
        $sourcePictures = $this->sourcePictures($rows);
        foreach ($rows as &$row) {
            $row['images'] = $pictures[$row['borehole_id']] ?? $sourcePictures[$row['import_id']][$row['group_key']] ?? [];
        }
        unset($row);
        return ['rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    public function history(): array
    {
        return $this->database->query('SELECT import_id,source_file,imported_at,source_rows,active_rows,
            borehole_count,gis_borehole_count,issue_count,import_mode,status FROM municipality_dataset_imports
            ORDER BY import_id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function exportWorkbook(string $path, bool $normalizeSpacing = false): void
    {
        $query = $this->database->query('SELECT * FROM municipality_dataset_rows WHERE is_current=1
            ORDER BY source_sheet, import_id, source_row');
        $records = [];
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $record) {
            if ($normalizeSpacing) {
                foreach (['municipality', 'barangay', 'project', 'borehole_label', 'soil_classification'] as $field) {
                    $record[$field] = trim(preg_replace('/[\h]+/u', ' ', $record[$field]));
                }
            }
            $block = $record['borehole_id'] ?? ($record['group_key'] ?: 'row-' . $record['row_id']);
            $records[$record['source_sheet']][$block][] = $record;
        }
        $pictures = $this->pictures($rows);
        $sourcePictures = $this->sourcePictures($rows);
        $review = $this->reviewPictures((int) ($this->state()['active_import_id'] ?? 0));
        $drawings = $pictureColumns = $additionalPictures = [];
        $sheetNumber = count(MunicipalityWorkbook::SHEETS);
        $writer = new MunicipalityXlsxWriter($path);
        try {
            foreach (MunicipalityWorkbook::SHEETS as $index => $name) {
                $writer->startSheet($name, [9, 18, 18, 38, 14, 18, 18, 18, 38, 18, 18, 38, 32, 14], [14]);
                $writer->addRow([...MunicipalityWorkbook::HEADERS, 'Image', MunicipalityWorkbook::BLOCK_COLUMN], 22, true);
                $excelRow = 2;
                foreach ($records[$name] ?? [] as $block) {
                    foreach ($block as $indexInBlock => $row) {
                        $hasLayerData = $row['depth_raw'] !== '' || $row['soil_classification'] !== '' || $row['spt_raw'] !== ''
                            || $row['bearing_capacity_raw'] !== '' || $row['foundation_condition'] !== '';
                        $identity = $indexInBlock === 0 || !$hasLayerData ? [$row['source_no'] ?? '', $row['municipality'], $row['barangay'],
                            $row['project'], $row['borehole_label'], $row['latitude_raw'], $row['longitude_raw']] : array_fill(0, 7, '');
                        $identity[0] = $row['source_no'] ?? '';
                        $images = $indexInBlock === 0 ?
                            ($pictures[$row['borehole_id']] ?? $sourcePictures[$row['import_id']][$row['group_key']] ?? []) : [];
                        $exportRow = [...$identity, $row['depth_raw'],
                            $row['soil_classification'], $row['spt_raw'], $row['bearing_capacity_raw'], $row['foundation_condition'],
                            $indexInBlock === 0 && !$images ? 'No image available' : '',
                            $indexInBlock === 0 ? 'Start' : 'Continuation'];
                        $height = $images ? MunicipalityExcelImages::ROW_HEIGHT : 0;
                        if ($images) {
                            $drawings[$index + 1][$excelRow] = [array_shift($images)];
                            foreach ($images as $additional) $additionalPictures[] = [$name, $excelRow, $additional];
                        }
                        $writer->addRow($exportRow, $height);
                        $excelRow++;
                    }
                }
            }
            if ($additionalPictures) {
                $writer->startSheet(MunicipalityWorkbookImages::ADDITIONAL_SHEET, [23, 19, 32]);
                $writer->addRow(['Municipality', 'Record row', 'Additional image'], 22, true);
                $pictureColumns[++$sheetNumber] = 2;
                foreach ($additionalPictures as $index => [$town, $recordRow, $picture]) {
                    $writer->addRow([$town, $recordRow, ''], MunicipalityExcelImages::ROW_HEIGHT);
                    $drawings[$sheetNumber][$index + 2] = [$picture];
                }
            }
            if ($review) {
                $writer->startSheet(MunicipalityWorkbookImages::REVIEW_SHEET, [18, 48, 32]);
                $writer->addRow(['Source row', 'Status', 'Image'], 22, true);
                $pictureColumns[++$sheetNumber] = 2;
                foreach ($review as $index => $picture) {
                    $writer->addRow([(int) $picture['source_row'], 'Borehole assignment needs review', ''], MunicipalityExcelImages::ROW_HEIGHT);
                    $drawings[$sheetNumber][$index + 2] = [$picture];
                }
            }
        } finally {
            $writer->close();
        }
        if ($drawings) (new MunicipalityExcelImages($this->database))->embed($path, $drawings, $pictureColumns);
    }

    private function pictures(array $rows): array
    {
        $boreholes = array_values(array_unique(array_filter(array_column($rows, 'borehole_id'))));
        if (!$boreholes) return [];
        $placeholders = implode(',', array_fill(0, count($boreholes), '?'));
        try {
            $select = $this->database->prepare("SELECT DISTINCT p.image_id, p.mime, p.source_row, r.borehole_id
                FROM municipality_workbook_images p JOIN municipality_dataset_rows r
                    ON r.import_id=p.import_id AND (r.group_key=p.group_key OR JSON_CONTAINS(p.related_groups, JSON_QUOTE(r.group_key)))
                WHERE r.is_current=1 AND r.active_eligible=1 AND r.borehole_id IN ($placeholders)
                ORDER BY p.source_row,p.image_id");
            $select->execute($boreholes);
            $pictures = [];
            foreach ($select as $picture) $pictures[$picture['borehole_id']][] = $picture;
            return $pictures;
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1146) throw $error;
            return [];
        }
    }

    private function sourcePictures(array $rows): array
    {
        $imports = array_values(array_unique(array_column(array_filter($rows, static fn(array $row): bool =>
            $row['borehole_id'] === null && $row['group_key'] !== ''), 'import_id')));
        if (!$imports) return [];
        $placeholders = implode(',', array_fill(0, count($imports), '?'));
        try {
                $query = $this->database->prepare("SELECT image_id, import_id, group_key, mime, related_groups
                FROM municipality_workbook_images WHERE import_id IN ($placeholders) ORDER BY source_row,image_id");
            $query->execute($imports);
            $pictures = [];
            foreach ($query as $image) {
                foreach ([$image['group_key'], ...json_decode($image['related_groups'] ?? '[]', true, 512, JSON_THROW_ON_ERROR)] as $key) {
                    $pictures[$image['import_id']][$key][] = $image;
                }
            }
            return $pictures;
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1146) throw $error;
            return [];
        }
    }

    public function reviewPictures(int $import): array
    {
        try {
            $query = $this->database->prepare('SELECT p.image_id,p.source_row,p.mime FROM municipality_workbook_images p
                WHERE p.import_id=? AND NOT EXISTS (SELECT 1 FROM municipality_dataset_rows r
                    WHERE r.import_id=p.import_id AND r.group_key=p.group_key AND r.is_current=1)
                ORDER BY p.source_row,p.image_id');
            $query->execute([$import]);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1146) throw $error;
            return [];
        }
    }

    public function sourceImage(int $image, int $import): ?array
    {
        $query = $this->database->prepare('SELECT mime,image_bytes FROM municipality_workbook_images
            WHERE image_id=? AND import_id=?');
        $query->execute([$image, $import]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function validationRows(): array
    {
        $query = $this->database->prepare("SELECT source_sheet,source_row,barangay,project,borehole_label,
            latitude_raw,longitude_raw,depth_raw,soil_classification,spt_raw,bearing_capacity_raw,
            foundation_condition,active_eligible,coordinate_status,issue_json
            FROM municipality_dataset_rows WHERE is_current=1
            AND (JSON_LENGTH(issue_json)>0 OR coordinate_status<>'verified')
            ORDER BY source_sheet,source_row");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function legacyCount(): int
    {
        return (int) $this->database->query("SELECT COUNT(*) FROM boreholes WHERE source_dataset_id IS NOT NULL
            OR borehole_code REGEXP '^(DP1|DP2|S3|S28|DC)-'")->fetchColumn();
    }

    public function replace(array $parsed, string $filename, string $sha256, ?int $adminId, int $expectedRevision): array
    {
        if (count($parsed['sheets'] ?? []) !== 19 || !isset($parsed['sheets']['Limasawa'])) {
            throw new DomainException('The staged workbook is missing a municipality sheet.');
        }
        $db = $this->database;
        $db->beginTransaction();
        try {
            $state = $db->query('SELECT active_import_id,revision FROM municipality_dataset_state WHERE state_id=1 FOR UPDATE')
                ->fetch(PDO::FETCH_ASSOC);
            if (!$state || (int) $state['revision'] !== $expectedRevision) {
                throw new DomainException('The active dataset changed after preview. Upload the workbook again.');
            }
            $eligible = array_filter($parsed['rows'], static fn(array $row): bool => $row['eligible']);
            if (!$eligible) throw new DomainException('No valid depth-level records are available for replacement.');
            $activeGroups = [];
            foreach ($eligible as $row) $activeGroups[$row['group_key']] = true;
            $gisGroups = array_filter($parsed['groups'], static fn(array $g, string $key): bool =>
                isset($activeGroups[$key]) && $g['coordinate_status'] === 'verified', ARRAY_FILTER_USE_BOTH);
            $issueCount = array_sum(array_column($parsed['sheets'], 'issues'));
            $insertImport = $db->prepare('INSERT INTO municipality_dataset_imports
                (source_file,source_sha256,imported_by,source_sheets,source_rows,active_rows,borehole_count,gis_borehole_count,issue_count)
                VALUES (?,?,?,?,?,?,?,?,?)');
            $insertImport->execute([$filename, $sha256, $adminId,
                json_encode($parsed['sheets'], JSON_THROW_ON_ERROR), count($parsed['rows']), count($eligible),
                count($activeGroups), count($gisGroups), $issueCount]);
            $importId = (int) $db->lastInsertId();

            // Snapshot only existing imported rows. Manual and unrelated records are untouched.
            $old = $db->query("SELECT * FROM boreholes WHERE source_dataset_id IS NOT NULL
                OR borehole_code REGEXP '^(DP1|DP2|S3|S28|DC)-' FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC);
            $backup = $db->prepare('INSERT INTO municipality_dataset_backups
                (replacement_import_id,source_table,source_id,row_json) VALUES (?,?,?,?)');
            $selectLayers = $db->prepare('SELECT * FROM soil_layers WHERE borehole_id=? ORDER BY soil_layer_id');
            $deleteLayers = $db->prepare('DELETE FROM soil_layers WHERE borehole_id=?');
            $delete = $db->prepare('DELETE FROM boreholes WHERE borehole_id=?');
            $linked = $db->prepare('SELECT project_id FROM sbc_memberships WHERE borehole_id=? FOR UPDATE');
            foreach ($old as $borehole) {
                $id = (int) $borehole['borehole_id'];
                $linked->execute([$id]);
                if ($linked->fetchColumn()) {
                    throw new DomainException('Review and unlink borehole #' . $id . ' in Bearing Capacity before replacing it.');
                }
                $selectLayers->execute([$id]);
                foreach ($selectLayers as $layer) {
                    $backup->execute([$importId, 'soil_layers', (int) $layer['soil_layer_id'],
                        json_encode($layer, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
                }
                $backup->execute([$importId, 'boreholes', $id,
                    json_encode($borehole, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
                $deleteLayers->execute([$id]);
                $delete->execute([$id]);
            }
            $db->exec('UPDATE municipality_dataset_rows SET is_current=0 WHERE is_current=1');
            if ($state['active_import_id'] !== null) {
                $db->prepare("UPDATE municipality_dataset_imports SET status='replaced' WHERE import_id=?")
                    ->execute([$state['active_import_id']]);
            }

            $munIds = [];
            foreach ($db->query('SELECT municipality_id,municipality_name FROM municipalities') as $row) {
                $munIds[self::key($row['municipality_name'])] = (int) $row['municipality_id'];
            }
            $barangays = [];
            foreach ($db->query('SELECT barangay_id,municipality_id,barangay_name FROM barangays') as $row) {
                $barangays[(int) $row['municipality_id']][self::key($row['barangay_name'])] = (int) $row['barangay_id'];
            }
            $addBorehole = $db->prepare('INSERT INTO boreholes
                (borehole_code,municipality_id,barangay_id,borehole_depth_m,latitude,longitude,
                source_dataset_id,source_worksheet,source_borehole_id,source_project,source_barangay,coordinate_status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $groupIds = [];
            $groupDepth = [];
            foreach ($eligible as $row) {
                $key = $row['group_key'];
                $groupDepth[$key] = max($groupDepth[$key] ?? 0, (float) $row['depth_to']);
            }
            foreach ($parsed['groups'] as $key => $group) {
                if (!isset($activeGroups[$key])) continue;
                $munId = $munIds[self::key($group['sheet'])] ?? null;
                if ($munId === null) throw new DomainException('Municipality reference data is incomplete: ' . $group['sheet']);
                $barangayId = $barangays[$munId][self::key($group['barangay'])] ?? null;
                $code = 'MUN-' . strtoupper(substr($key, 0, 20)) . '-' . mb_substr(preg_replace('/[^A-Za-z0-9-]/', '', $group['borehole']), 0, 20);
                $addBorehole->execute([$code, $munId, $barangayId, $groupDepth[$key],
                    $group['latitude'], $group['longitude'], $importId, $group['sheet'],
                    $group['borehole'], mb_substr($group['project'], 0, 255), $group['barangay'],
                    $group['coordinate_status']]);
                $groupIds[$key] = (int) $db->lastInsertId();
            }
            $addLayer = $db->prepare('INSERT INTO soil_layers
                (borehole_id,layer_number,soil_type,soil_classification,depth_from_m,depth_to_m,
                spt_n_value,bearing_capacity_kpa,source_depth_text,source_spt_text,source_foundation,source_row)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $addRow = $db->prepare('INSERT INTO municipality_dataset_rows
                (import_id,source_sheet,source_row,group_key,municipality,barangay,project,borehole_label,
                latitude_raw,longitude_raw,depth_raw,soil_classification,spt_raw,bearing_capacity_raw,
                foundation_condition,active_eligible,coordinate_status,issue_json,borehole_id,soil_layer_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $layerNumbers = [];
            foreach ($parsed['rows'] as $row) {
                $key = $row['group_key'];
                $group = $parsed['groups'][$key] ?? null;
                $boreholeId = $row['eligible'] ? ($groupIds[$key] ?? null) : null;
                $layerId = null;
                if ($boreholeId !== null) {
                    $layerNumbers[$key] = ($layerNumbers[$key] ?? 0) + 1;
                    $spt = preg_match('/^\d+(?:\.0+)?$/D', $row['spt_raw']) ? (int) $row['spt_raw'] : null;
                    $capacity = $row['sbc_raw'] !== '' ? (float) $row['sbc_raw'] : null;
                    $soil = mb_substr($row['soil'], 0, 100);
                    $addLayer->execute([$boreholeId, $layerNumbers[$key], $soil, $soil,
                        $row['depth_from'], $row['depth_to'], $spt, $capacity,
                        $row['depth_raw'], $row['spt_raw'] !== '' ? $row['spt_raw'] : null,
                        $row['foundation'], $row['source_row']]);
                    $layerId = (int) $db->lastInsertId();
                }
                $addRow->execute([$importId, $row['sheet'], $row['source_row'], $key,
                    $row['municipality'], $row['barangay'], mb_substr($row['project'], 0, 255), $row['borehole'],
                    $row['latitude_raw'], $row['longitude_raw'], $row['depth_raw'], $row['soil'],
                    $row['spt_raw'], $row['sbc_raw'], $row['foundation'], $row['eligible'] ? 1 : 0,
                    $group['coordinate_status'] ?? 'missing', json_encode($row['issues'], JSON_THROW_ON_ERROR),
                    $boreholeId, $layerId]);
            }
            $db->prepare('UPDATE municipality_dataset_state SET active_import_id=?,revision=revision+1 WHERE state_id=1')
                ->execute([$importId]);
            $db->exec("UPDATE system_revisions SET revision_value=revision_value+1 WHERE revision_name='interpolation_source'");
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            throw $error;
        }
        try {
            $revision = (new InterpolationRepository($db))->revision();
            (new InterpolationResultStore())->markOutdated($revision);
        } catch (Throwable $error) {
            error_log('Municipality dataset cache invalidation: ' . $error->getMessage());
        }
        return ['import_id' => $importId, 'source_rows' => count($parsed['rows']),
            'active_rows' => count($eligible), 'boreholes' => count($activeGroups),
            'gis_boreholes' => count($gisGroups), 'previous_boreholes' => count($old)];
    }

    private static function key(string $value): string
    {
        $key = preg_replace('/[^a-z0-9]+/', '', strtolower($value));
        return in_array($key, ['maasin', 'maasincity', 'cityofmaasin'], true) ? 'maasin' : $key;
    }
}
