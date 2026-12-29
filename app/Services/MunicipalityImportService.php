<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InterpolationRepository;
use DomainException;
use PDO;
use Throwable;

/** Plans and applies scoped workbook changes against the live municipality rows. */
final class MunicipalityImportService
{
    public function __construct(private PDO $database) {}

    public function preview(array $parsed, string $mode = 'merge', array $selected = [], array $options = []): array
    {
        if (!in_array($mode, ['merge', 'replace_selected', 'replace_all'], true)) {
            throw new DomainException('Choose an available import mode.');
        }
        $present = array_keys($parsed['sheets'] ?? []);
        if (!$present || array_diff($present, MunicipalityWorkbook::SHEETS)) {
            throw new DomainException('No valid municipality worksheets were found.');
        }
        if ($mode === 'merge') $selected = $present;
        elseif ($mode === 'replace_all') $selected = MunicipalityWorkbook::SHEETS;
        else {
            $selected = array_values(array_unique(array_filter($selected, 'is_string')));
            if (!$selected || array_diff($selected, MunicipalityWorkbook::SHEETS)) {
                throw new DomainException('Select at least one valid municipality for replacement.');
            }
        }
        $blockers = [];
        if (!empty($parsed['images'])) {
            $schemaIssue = MunicipalityPictureSchema::prepare($this->database);
            if ($schemaIssue !== null) $blockers[] = $schemaIssue;
        }
        $sourceWarnings = $parsed['source_issues'] ?? [];
        foreach (array_diff($selected, $present) as $missing) $blockers[] = "Missing selected worksheet: $missing.";
        if ($mode === 'replace_all' && empty($options['finalized'])) {
            $blockers[] = 'Confirm that the complete official workbook is finalized before replacing the entire dataset.';
        }
        $scope = array_fill_keys($selected, true);
        $current = $this->currentRows($scope);
        $existingGroups = $existingIntervals = $existingLocations = [];
        // Repeated labels at distinct locations need separate interval indexes on every merge.
        $sites = [];
        foreach ($parsed['groups'] as $group) {
            $base = self::identity($group['sheet'], $group['barangay'], $group['project'], $group['borehole']);
            $sites[$base][self::siteSuffix($group)] = true;
        }
        $split = array_filter($sites, static fn($locations) => count($locations) > 1 && !isset($locations['']));
        foreach ($current as $record) {
            if (!$record['active_eligible']) continue;
            $identity = self::identity($record['source_sheet'], $record['barangay'], $record['project'], $record['borehole_label']);
            if (isset($split[$identity])) $identity .= self::siteSuffix($record);
            $group = $record['borehole_id'] !== null ? 'b' . $record['borehole_id'] : 'g' . $record['group_key'];
            $existingGroups[$identity][$group] = $record;
            $existingIntervals[$identity][self::existingDepthKey($record)][] = $record;
            $location = self::locationIdentity($record['source_sheet'], $record['barangay'],
                $record['borehole_label'], $record['latitude_raw'], $record['longitude_raw']);
            if ($location !== null) $existingLocations[$location][$group] = $identity;
        }
        $archive = $this->database->query("SELECT b.borehole_code,b.borehole_id archived_borehole_id,r.*,
            sl.depth_from_m,sl.depth_to_m,b.coordinate_status active_status
            FROM boreholes b
            LEFT JOIN municipality_dataset_rows r ON r.borehole_id=b.borehole_id AND r.import_id=b.source_dataset_id
            LEFT JOIN soil_layers sl ON sl.soil_layer_id=r.soil_layer_id
            WHERE b.archived_at IS NOT NULL AND b.source_dataset_id IS NOT NULL ORDER BY r.row_id")
            ->fetchAll(PDO::FETCH_ASSOC);
        $archivedByCode = [];
        foreach ($archive as $record) $archivedByCode[$record['borehole_code']][] = $record;
        $incomingGroups = $groupIdentities = $incomingIntervals = $incomingLocations = $archiveMatches = [];
        foreach ($parsed['groups'] as $key => $group) {
            if (!isset($scope[$group['sheet']])) continue;
            $identity = self::identity($group['sheet'], $group['barangay'], $group['project'], $group['borehole']);
            if (isset($split[$identity])) $identity .= self::siteSuffix($group);
            $groupIdentities[$key] = $identity;
            $incomingGroups[$identity][$key] = $group;
            $code = self::boreholeCode($identity, $group['borehole']);
            if (isset($archivedByCode[$code])) $archiveMatches[$key] = $archivedByCode[$code];
            $location = self::locationIdentity($group['sheet'], $group['barangay'], $group['borehole'],
                $group['latitude_raw'], $group['longitude_raw']);
            if ($location !== null) $incomingLocations[$location][$key] = true;
        }
        foreach ($parsed['rows'] as $index => $row) {
            if (isset($scope[$row['sheet']]) && $row['eligible']) {
                $identity = $groupIdentities[$row['group_key']] ?? '';
                $incomingIntervals[$identity][self::incomingDepthKey($row)][] = $index;
            }
        }
        $restore = $keepArchived = [];
        foreach ($archiveMatches as $key => $records) {
            $group = $parsed['groups'][$key];
            $identity = $groupIdentities[$key];
            if (isset($existingGroups[$identity])) continue;
            $groupName = implode(' / ', array_filter([$group['sheet'], $group['barangay'], $group['project'], $group['borehole']]));
            $previous = $records[0];
            if ($mode !== 'merge' || empty($options['restore_archived']) || $group['coordinate_status'] !== 'verified' ||
                count($incomingGroups[$identity]) !== 1 || $previous['row_id'] === null) {
                $keepArchived[$key] = 'The matching borehole is archived and was excluded.';
                $sourceWarnings[] = "$groupName — matching borehole remains archived.";
                continue;
            }
            $previous['borehole_id'] = (int) $previous['archived_borehole_id'];
            $existingGroups[$identity]['b' . $previous['borehole_id']] = $previous;
            foreach ($records as $record) {
                if ($record['active_eligible'] && $record['soil_layer_id'] !== null) {
                    $existingIntervals[$identity][self::existingDepthKey($record)][] = $record;
                }
            }
            $restore[$key] = $previous['borehole_id'];
            $sourceWarnings[] = "$groupName — will restore the archived borehole if its corrected rows pass validation.";
        }
        $perSheet = [];
        foreach ($selected as $name) {
            $perSheet[$name] = ['existing' => 0, 'incoming' => 0, 'new' => 0, 'updated' => 0,
                'unchanged' => 0, 'invalid' => 0, 'ambiguous' => 0, 'archived' => 0, 'removed' => 0];
        }
        foreach ($current as $record) $perSheet[$record['source_sheet']]['existing']++;
        $actions = $matchedIds = $groupMatches = $review = [];
        foreach ($parsed['rows'] as $index => $row) {
            if (!isset($scope[$row['sheet']])) continue;
            $sheet = $row['sheet'];
            $perSheet[$sheet]['incoming']++;
            $identity = $groupIdentities[$row['group_key']] ?? '';
            $group = $parsed['groups'][$row['group_key']] ?? null;
            $isDuplicate = in_array('Duplicate depth record.', $row['issues'] ?? [], true);
            $type = !$row['eligible'] ? ($isDuplicate ? 'ambiguous' : 'invalid') : '';
            $reason = $type === 'invalid' ? implode('; ', $row['issues']) :
                ($type === 'ambiguous' ? 'Duplicate depth record.' : '');
            if (isset($keepArchived[$row['group_key']])) {
                $type = 'archived';
                $reason = $keepArchived[$row['group_key']];
            }
            $resolvedIdentity = $identity;
            $location = $group ? self::locationIdentity($group['sheet'], $group['barangay'], $group['borehole'],
                $group['latitude_raw'], $group['longitude_raw']) : null;
            if (!isset($existingGroups[$identity]) && $location !== null && isset($existingLocations[$location])) {
                if (count($existingLocations[$location]) === 1 && count($incomingLocations[$location] ?? []) === 1) {
                    $resolvedIdentity = reset($existingLocations[$location]);
                } elseif ($type === '') {
                    $type = 'ambiguous';
                    $reason = 'The same borehole ID and coordinates match multiple existing locations.';
                }
            }
            $existingGroup = $existingGroups[$resolvedIdentity] ?? [];
            if ($type === '' && (count($incomingGroups[$identity] ?? []) !== 1 || count($existingGroup) > 1 ||
                count($incomingIntervals[$identity][self::incomingDepthKey($row)] ?? []) !== 1 ||
                count($existingIntervals[$resolvedIdentity][self::incomingDepthKey($row)] ?? []) > 1)) {
                $type = 'ambiguous';
                $reason = 'Borehole or depth interval matches more than one record.';
            }
            $previousGroup = $existingGroup ? reset($existingGroup) : null;
            if ($type === '' && $mode === 'merge' && $previousGroup &&
                $previousGroup['active_status'] === 'verified' && $group['coordinate_status'] !== 'verified') {
                $type = 'ambiguous'; // An incomplete upload may not erase a verified location.
                $reason = 'The upload would replace verified coordinates with unverified coordinates.';
            }
            $existing = null;
            if ($type === '') {
                $candidate = $existingIntervals[$resolvedIdentity][self::incomingDepthKey($row)] ?? [];
                $existing = $candidate ? $candidate[0] : null;
                $type = $existing ? (self::equivalent($existing, $row, $group) ? 'unchanged' : 'updated') : 'new';
                if ($existing) $matchedIds[(int) $existing['row_id']] = true;
                $groupMatches[$row['group_key']] = $previousGroup['borehole_id'] ?? null;
            }
            $perSheet[$sheet][$type]++;
            if (in_array($type, ['invalid', 'ambiguous'], true) && count($review) < 300) {
                $review[] = ['sheet' => $row['source_tab'] ?? $sheet, 'row' => $row['physical_row'] ?? $row['source_row'],
                    'borehole' => $row['borehole'], 'depth' => $row['depth_raw'], 'reason' => $reason];
            }
            $actions[$index] = ['type' => $type, 'existing_row_id' => $existing['row_id'] ?? null,
                'existing_layer_id' => $existing['soil_layer_id'] ?? null, 'group_key' => $row['group_key'],
                'reason' => $reason];
        }
        $removed = [];
        if ($mode !== 'merge') {
            foreach ($current as $record) {
                if (isset($matchedIds[(int) $record['row_id']])) continue;
                $removed[] = $record;
                $perSheet[$record['source_sheet']]['removed']++;
            }
            foreach ($perSheet as $name => $counts) {
                if ($mode === 'replace_selected' && $counts['existing'] > 0 &&
                    $counts['incoming'] === 0 && empty($options['allow_empty'])) {
                    $blockers[] = "$name is empty and would remove existing records. Confirm empty-sheet removal explicitly.";
                }
            }
        }
        if (!array_filter($actions, static fn(array $action): bool =>
            in_array($action['type'], ['new', 'updated', 'unchanged'], true)) &&
            !($mode !== 'merge' && !empty($options['allow_empty']) && $removed)) {
            $blockers[] = 'No unambiguous valid records are available to import.';
        }
        $totals = ['existing' => 0, 'incoming' => 0, 'new' => 0, 'updated' => 0,
            'unchanged' => 0, 'invalid' => 0, 'ambiguous' => 0, 'archived' => 0, 'removed' => 0];
        foreach ($perSheet as $counts) foreach ($totals as $key => $_) $totals[$key] += $counts[$key];
        $images = array_map(static function (array $image): array {
            $image['bytes'] = hash('sha256', $image['bytes']);
            return $image;
        }, $parsed['images'] ?? []);
        $restore = array_intersect_key($restore, $groupMatches);
        $fingerprint = hash('sha256', json_encode([$mode, $selected, $options, $current, $actions, $removed, $restore,
            $parsed['rows'], $parsed['groups'], $images, $sourceWarnings, $blockers, !empty($parsed['retain_source_rows'])],
            JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        return ['mode' => $mode, 'selected' => $selected, 'options' => $options, 'per_sheet' => $perSheet,
            'totals' => $totals, 'blockers' => array_values(array_unique($blockers)),
            'source_warnings' => $sourceWarnings,
            'can_apply' => !$blockers, 'fingerprint' => $fingerprint,
            'actions' => $actions, 'removed' => $removed, 'current' => $current, 'review' => $review,
            'split' => $split, 'group_matches' => $groupMatches, 'restore' => $restore,
            'keep_archived' => $keepArchived];
    }

    public function apply(array $parsed, string $filename, string $sha256, ?int $adminId,
        int $expectedRevision, string $expectedFingerprint, string $mode = 'merge',
        array $selected = [], array $options = []): array
    {
        $db = $this->database;
        $db->beginTransaction();
        try {
            $state = $db->query('SELECT active_import_id,revision FROM municipality_dataset_state WHERE state_id=1 FOR UPDATE')
                ->fetch(PDO::FETCH_ASSOC);
            if (!$state || (int) $state['revision'] !== $expectedRevision) {
                throw new DomainException('The dataset changed after preview. Upload the workbook again.');
            }
            $plan = $this->preview($parsed, $mode, $selected, $options);
            if (!$plan['can_apply'] || !hash_equals($expectedFingerprint, $plan['fingerprint'])) {
                throw new DomainException('The import preview changed or a requirement for replacement is still unmet. Upload and review again.');
            }
            $selectedSet = array_fill_keys($plan['selected'], true);
            $summary = array_intersect_key($plan, array_flip(['mode', 'selected', 'options', 'per_sheet', 'totals', 'blockers', 'source_warnings']));
            $insertImport = $db->prepare('INSERT INTO municipality_dataset_imports
                (source_file,source_sha256,imported_by,source_sheets,source_rows,active_rows,borehole_count,
                 gis_borehole_count,issue_count,import_mode,selected_sheets,preview_json)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $selectedSheetStats = array_intersect_key($parsed['sheets'], $selectedSet);
            $insertImport->execute([$filename, $sha256, $adminId,
                json_encode($selectedSheetStats, JSON_THROW_ON_ERROR), $plan['totals']['incoming'],
                0, 0, 0, array_sum(array_column($selectedSheetStats, 'issues')), $mode,
                json_encode($plan['selected'], JSON_THROW_ON_ERROR), json_encode($summary, JSON_THROW_ON_ERROR)]);
            $importId = (int) $db->lastInsertId();

            // The snapshot covers every affected imported borehole and all its layers.
            $backup = $db->prepare('INSERT INTO municipality_dataset_backups
                (replacement_import_id,source_table,source_id,row_json) VALUES (?,?,?,?)');
            $oldIds = [];
            foreach ($plan['current'] as $row) if ($row['borehole_id'] !== null) $oldIds[(int) $row['borehole_id']] = true;
            foreach ($plan['restore'] as $id) $oldIds[$id] = true;
            $getBorehole = $db->prepare('SELECT * FROM boreholes WHERE borehole_id=? FOR UPDATE');
            $getLayers = $db->prepare('SELECT * FROM soil_layers WHERE borehole_id=? ORDER BY soil_layer_id');
            foreach (array_keys($oldIds) as $id) {
                $getBorehole->execute([$id]);
                $borehole = $getBorehole->fetch(PDO::FETCH_ASSOC);
                if (!$borehole) throw new DomainException('An active borehole was removed after preview.');
                $backup->execute([$importId, 'boreholes', $id, json_encode($borehole, JSON_THROW_ON_ERROR)]);
                $getLayers->execute([$id]);
                foreach ($getLayers as $layer) {
                    $backup->execute([$importId, 'soil_layers', (int) $layer['soil_layer_id'],
                        json_encode($layer, JSON_THROW_ON_ERROR)]);
                }
            }
            $deactivate = $db->prepare('UPDATE municipality_dataset_rows SET is_current=0 WHERE row_id=? AND is_current=1');
            $deleteLayer = $db->prepare('DELETE FROM soil_layers WHERE soil_layer_id=?');
            $replacedRows = $mode === 'replace_all' ? $plan['current'] : $plan['removed'];
            foreach ($replacedRows as $old) {
                $deactivate->execute([(int) $old['row_id']]);
                if ($old['soil_layer_id'] !== null) $deleteLayer->execute([(int) $old['soil_layer_id']]);
            }

            $municipalities = [];
            foreach ($db->query('SELECT municipality_id,municipality_name FROM municipalities') as $row) {
                $municipalities[self::key($row['municipality_name'])] = (int) $row['municipality_id'];
            }
            $barangays = [];
            foreach ($db->query('SELECT barangay_id,municipality_id,barangay_name FROM barangays') as $row) {
                $barangays[(int) $row['municipality_id']][self::key($row['barangay_name'])] = (int) $row['barangay_id'];
            }
            $addBorehole = $db->prepare('INSERT INTO boreholes
                (borehole_code,municipality_id,barangay_id,borehole_depth_m,latitude,longitude,
                 source_dataset_id,source_worksheet,source_borehole_id,source_project,source_barangay,coordinate_status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $updateBorehole = $db->prepare('UPDATE boreholes SET municipality_id=?,barangay_id=?,latitude=?,longitude=?,
                source_dataset_id=?,source_worksheet=?,source_borehole_id=?,source_project=?,source_barangay=?,
                coordinate_status=? WHERE borehole_id=?');
            $restoreBorehole = $db->prepare('UPDATE boreholes SET archived_at=NULL,archived_by=NULL,
                lock_version=lock_version+1 WHERE borehole_id=? AND archived_at IS NOT NULL');
            $groupDepth = [];
            foreach ($plan['actions'] as $index => $action) {
                if (!in_array($action['type'], ['new', 'updated', 'unchanged'], true)) continue;
                $row = $parsed['rows'][$index];
                $groupDepth[$row['group_key']] = max($groupDepth[$row['group_key']] ?? 0, (float) $row['depth_to']);
            }
            // A coordinate-based import match must never transfer a verified report to a different project.
            $membership = $db->prepare('SELECT b.source_project FROM boreholes b JOIN sbc_memberships sm USING(borehole_id)
                WHERE b.borehole_id=? FOR UPDATE');
            $groupIds = [];
            foreach ($plan['group_matches'] as $key => $existingId) {
                $group = $parsed['groups'][$key];
                $municipalityId = $municipalities[self::key($group['sheet'])] ?? null;
                if ($municipalityId === null) throw new DomainException('Municipality reference data is incomplete: ' . $group['sheet']);
                $barangayId = $barangays[$municipalityId][self::key($group['barangay'])] ?? null;
                $project = mb_substr($group['project'], 0, 255);
                if ($existingId !== null) {
                    $membership->execute([$existingId]);
                    $verified = $membership->fetch(PDO::FETCH_ASSOC);
                    if ($verified && $verified['source_project'] !== $project) {
                        throw new DomainException('Project text changed for linked borehole #' . $existingId . '. Review its association in Bearing Capacity before importing.');
                    }
                    if (isset($plan['restore'][$key])) {
                        $restoreBorehole->execute([$existingId]);
                        if ($restoreBorehole->rowCount() !== 1) {
                            throw new DomainException('An archived borehole changed after preview. Upload the workbook again.');
                        }
                    }
                    $updateBorehole->execute([$municipalityId, $barangayId, $group['latitude'], $group['longitude'],
                        $importId, $group['sheet'], $group['borehole'], $project, $group['barangay'],
                        $group['coordinate_status'], (int) $existingId]);
                    $groupIds[$key] = (int) $existingId;
                } else {
                    $identity = self::identity($group['sheet'], $group['barangay'], $group['project'], $group['borehole']);
                    if (isset($plan['split'][$identity])) $identity .= self::siteSuffix($group);
                    $code = self::boreholeCode($identity, $group['borehole']);
                    $addBorehole->execute([$code, $municipalityId, $barangayId, $groupDepth[$key],
                        $group['latitude'], $group['longitude'], $importId, $group['sheet'],
                        $group['borehole'], $project, $group['barangay'], $group['coordinate_status']]);
                    $groupIds[$key] = (int) $db->lastInsertId();
                }
            }
            $addLayer = $db->prepare('INSERT INTO soil_layers
                (borehole_id,layer_number,soil_type,soil_classification,depth_from_m,depth_to_m,spt_n_value,
                 bearing_capacity_kpa,source_depth_text,source_spt_text,source_foundation,source_row)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $updateLayer = $db->prepare('UPDATE soil_layers SET soil_type=?,soil_classification=?,depth_from_m=?,
                depth_to_m=?,spt_n_value=?,bearing_capacity_kpa=?,source_depth_text=?,source_spt_text=?,
                source_foundation=?,source_row=? WHERE soil_layer_id=?');
            $nextLayer = $db->prepare('SELECT COALESCE(MAX(layer_number),0) FROM soil_layers WHERE borehole_id=?');
            $addRow = $db->prepare('INSERT INTO municipality_dataset_rows
                (import_id,source_sheet,source_row,group_key,municipality,barangay,project,borehole_label,
                 latitude_raw,longitude_raw,depth_raw,soil_classification,spt_raw,bearing_capacity_raw,
                 foundation_condition,active_eligible,coordinate_status,issue_json,borehole_id,soil_layer_id,is_current)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $layerNumbers = [];
            $saveSourceNo = null;
            $hasSourceNo = $db->query("SHOW COLUMNS FROM municipality_dataset_rows LIKE 'source_no'")->fetchColumn() !== false;
            $retainSource = !empty($parsed['retain_source_rows']);
            // Contributor worksheets can move when another sheet is shortened. Match
            // shifted review records only by a unique, complete source identity.
            $reviewKey = static fn(array $fields): string => json_encode(array_map(
                static fn($value) => trim((string) $value), $fields), JSON_THROW_ON_ERROR);
            $priorReviews = [];
            if ($retainSource && $mode === 'merge') {
                foreach ($plan['current'] as $old) {
                    if ($old['active_eligible']) continue;
                    $identity = $reviewKey([$old['source_sheet'], $old['barangay'], $old['project'],
                        $old['borehole_label'], $old['latitude_raw'], $old['longitude_raw'], $old['depth_raw'],
                        $old['soil_classification'], $old['spt_raw']]);
                    $priorReviews[$identity][] = $old['row_id'];
                }
            }
            $replaceReviewRow = $retainSource && $mode === 'merge' ? $db->prepare('UPDATE municipality_dataset_rows r
                JOIN municipality_dataset_imports i ON i.import_id=r.import_id
                SET r.is_current=0 WHERE r.is_current=1 AND r.active_eligible=0
                    AND r.source_sheet=? AND r.source_row=? AND (i.source_sha256=? OR (r.group_key=? AND r.depth_raw=?))') : null;
            foreach ($parsed['rows'] as $index => $row) {
                if (!isset($selectedSet[$row['sheet']])) continue;
                $action = $plan['actions'][$index];
                if ($action['type'] === 'archived') continue;
                $active = in_array($action['type'], ['new', 'updated', 'unchanged'], true);
                if ($priorReviews) {
                    $identity = $reviewKey([$row['sheet'], $row['barangay'], $row['project'],
                        $row['borehole'], $row['latitude_raw'], $row['longitude_raw'], $row['depth_raw'],
                        $row['soil'], $row['spt_raw']]);
                    if (count($priorReviews[$identity] ?? []) === 1) {
                        $deactivate->execute([$priorReviews[$identity][0]]);
                        unset($priorReviews[$identity]);
                    }
                }
                $replaceReviewRow?->execute([$row['sheet'], $row['source_row'], $sha256, $row['group_key'], $row['depth_raw']]);
                $boreholeId = $active || $retainSource ? ($groupIds[$row['group_key']] ?? null) : null;
                $layerId = null;
                if ($active) {
                    if ($boreholeId === null) throw new DomainException('A matched borehole could not be resolved.');
                    if ($action['existing_row_id'] !== null) $deactivate->execute([(int) $action['existing_row_id']]);
                    $layerId = $mode !== 'replace_all' && $action['existing_layer_id'] !== null ?
                        (int) $action['existing_layer_id'] : null;
                    $soil = mb_substr($row['soil'], 0, 100);
                    $spt = preg_match('/^\d+(?:\.0+)?$/D', $row['spt_raw']) ? (int) $row['spt_raw'] : null;
                    $capacity = $row['sbc_raw'] !== '' ? (float) $row['sbc_raw'] : null;
                    $values = [$soil, $soil, $row['depth_from'], $row['depth_to'], $spt, $capacity,
                        $row['depth_raw'], $row['spt_raw'] !== '' ? $row['spt_raw'] : null,
                        $row['foundation'], $row['source_row']];
                    if ($layerId !== null) {
                        if ($action['type'] === 'updated') $updateLayer->execute([...$values, $layerId]);
                    } else {
                        if (!isset($layerNumbers[$boreholeId])) {
                            $nextLayer->execute([$boreholeId]);
                            $layerNumbers[$boreholeId] = (int) $nextLayer->fetchColumn();
                        }
                        $layerNumbers[$boreholeId]++;
                        $addLayer->execute([$boreholeId, $layerNumbers[$boreholeId], ...$values]);
                        $layerId = (int) $db->lastInsertId();
                    }
                }
                $group = $parsed['groups'][$row['group_key']] ?? null;
                $addRow->execute([$importId, $row['sheet'], $row['source_row'], $row['group_key'],
                    $row['municipality'], $row['barangay'], mb_substr($row['project'], 0, 255), $row['borehole'],
                    $row['latitude_raw'], $row['longitude_raw'], $row['depth_raw'], $row['soil'],
                    $row['spt_raw'], $row['sbc_raw'], $row['foundation'], $active ? 1 : 0,
                    $group['coordinate_status'] ?? 'missing',
                    json_encode(array_values(array_unique(array_filter([...$row['issues'], $action['reason']]))), JSON_THROW_ON_ERROR),
                    $boreholeId, $layerId, $active || $retainSource ? 1 : 0]);
                if ($hasSourceNo && ($row['source_no'] ?? '') !== '') {
                    $rowId = (int) $db->lastInsertId();
                    $saveSourceNo ??= $db->prepare('UPDATE municipality_dataset_rows SET source_no=? WHERE row_id=?');
                    $saveSourceNo->execute([$row['source_no'], $rowId]);
                }
            }
            $pictureStatement = null;
            foreach ($parsed['images'] ?? [] as $image) {
                if (isset($plan['keep_archived'][$image['group_key']])) continue;
                if (!isset($groupIds[$image['group_key']]) &&
                    (!$retainSource || ($image['sheet'] !== null && !isset($selectedSet[$image['sheet']])))) continue;
                $pictureStatement ??= $db->prepare('INSERT INTO municipality_workbook_images
                    (import_id,group_key,source_row,mime,image_bytes,related_groups) VALUES (?,?,?,?,?,?)');
                $pictureStatement->execute([$importId, $image['group_key'], $image['source_row'], $image['mime'],
                    base64_decode($image['bytes'], true), json_encode($image['related_groups'] ?? [], JSON_THROW_ON_ERROR)]);
            }
            $checkCurrent = $db->prepare('SELECT COUNT(*) FROM municipality_dataset_rows WHERE is_current=1 AND borehole_id=?');
            $remainingLayers = $db->prepare('SELECT COUNT(*) FROM soil_layers WHERE borehole_id=?');
            $deleteBorehole = $db->prepare('DELETE FROM boreholes WHERE borehole_id=?');
            $archiveBorehole = $db->prepare('UPDATE boreholes SET archived_at=NOW() WHERE borehole_id=?');
            $updateDepth = $db->prepare('UPDATE boreholes SET borehole_depth_m=(SELECT COALESCE(MAX(depth_to_m),0)
                FROM soil_layers WHERE borehole_id=?) WHERE borehole_id=?');
            foreach (array_unique([...array_keys($oldIds), ...array_values($groupIds)]) as $id) {
                $checkCurrent->execute([$id]);
                if ((int) $checkCurrent->fetchColumn() === 0 && isset($oldIds[$id]) && $mode !== 'merge') {
                    $remainingLayers->execute([$id]);
                    if ((int) $remainingLayers->fetchColumn() > 0) $archiveBorehole->execute([$id]);
                    else {
                        $membership->execute([$id]);
                        if ($membership->fetch()) throw new DomainException('Review and unlink borehole #' . $id . ' in Bearing Capacity before replacing it.');
                        $deleteBorehole->execute([$id]);
                    }
                } else {
                    $updateDepth->execute([$id, $id]);
                }
            }
            $metrics = $db->query('SELECT COUNT(IF(active_eligible=1,1,NULL)) active_rows,
                COUNT(DISTINCT borehole_id) boreholes,
                COUNT(DISTINCT IF(coordinate_status=\'verified\',borehole_id,NULL)) gis_boreholes
                FROM municipality_dataset_rows WHERE is_current=1')->fetch(PDO::FETCH_ASSOC);
            $db->prepare('UPDATE municipality_dataset_imports SET active_rows=?,borehole_count=?,gis_borehole_count=? WHERE import_id=?')
                ->execute([(int) $metrics['active_rows'], (int) $metrics['boreholes'],
                    (int) $metrics['gis_boreholes'], $importId]);
            if ($state['active_import_id'] !== null) {
                $db->prepare("UPDATE municipality_dataset_imports SET status='historical' WHERE import_id=?")
                    ->execute([(int) $state['active_import_id']]);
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
            (new InterpolationResultStore())->markOutdated((new InterpolationRepository($db))->revision());
        } catch (Throwable $error) {
            error_log('Municipality import cache invalidation: ' . $error->getMessage());
        }
        return ['import_id' => $importId, 'mode' => $mode, 'totals' => $plan['totals'], 'retained_source_rows' => $retainSource,
            'restored_boreholes' => count($plan['restore']),
            'active_rows' => (int) $metrics['active_rows'], 'boreholes' => (int) $metrics['boreholes'],
            'gis_boreholes' => (int) $metrics['gis_boreholes']];
    }

    private function currentRows(array $scope): array
    {
        $rows = $this->database->query('SELECT r.*,sl.depth_from_m,sl.depth_to_m,
            b.coordinate_status active_status,b.latitude active_lat,b.longitude active_lon
            FROM municipality_dataset_rows r
            LEFT JOIN soil_layers sl ON sl.soil_layer_id=r.soil_layer_id
            LEFT JOIN boreholes b ON b.borehole_id=r.borehole_id
            WHERE r.is_current=1 AND b.archived_at IS NULL ORDER BY r.row_id')->fetchAll(PDO::FETCH_ASSOC);
        return array_values(array_filter($rows, static fn(array $row): bool => isset($scope[$row['source_sheet']])));
    }

    private static function siteSuffix(array $row): string
    {
        $lat = rtrim($row['latitude_raw'] ?? '', '.');
        $lon = rtrim($row['longitude_raw'] ?? '', '.');
        if (!is_numeric($lat) || !is_numeric($lon)) return '';
        return '|' . MunicipalityXlsxParts::decimalKey($lat) . ',' . MunicipalityXlsxParts::decimalKey($lon);
    }

    private static function boreholeCode(string $identity, string $borehole): string
    {
        return 'MUN-' . strtoupper(substr(hash('sha256', $identity), 0, 20)) . '-' .
            mb_substr(preg_replace('/[^A-Za-z0-9-]/', '', $borehole), 0, 20);
    }

    private static function identity(string $sheet, string $barangay, string $project, string $borehole): string
    {
        return implode('|', array_map([self::class, 'key'], [$sheet, $barangay, $project, $borehole]));
    }

    private static function locationIdentity(string $sheet, string $barangay, string $borehole,
        string $latitude, string $longitude): ?string
    {
        if (!is_numeric($latitude) || !is_numeric($longitude)) return null;
        return self::identity($sheet, $barangay, '', $borehole) . '|' .
            MunicipalityXlsxParts::decimalKey($latitude) . ',' . MunicipalityXlsxParts::decimalKey($longitude);
    }

    private static function key(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/[^\pL\pN]+/u', '', $value);
        return in_array($value, ['maasin', 'maasincity', 'cityofmaasin'], true) ? 'maasin' : $value;
    }

    private static function incomingDepthKey(array $row): string
    {
        if ($row['depth_from'] !== null && $row['depth_to'] !== null) {
            return MunicipalityXlsxParts::decimalKey((string) $row['depth_from']) . ':' . MunicipalityXlsxParts::decimalKey((string) $row['depth_to']);
        }
        return 'raw:' . self::key($row['depth_raw']);
    }

    private static function existingDepthKey(array $row): string
    {
        if ($row['depth_from_m'] !== null && $row['depth_to_m'] !== null) {
            return MunicipalityXlsxParts::decimalKey((string) $row['depth_from_m']) . ':' . MunicipalityXlsxParts::decimalKey((string) $row['depth_to_m']);
        }
        return 'raw:' . self::key($row['depth_raw']);
    }

    private static function equivalent(array $old, array $row, array $group): bool
    {
        $fields = ['municipality' => 'municipality', 'barangay' => 'barangay', 'project' => 'project',
            'borehole_label' => 'borehole', 'latitude_raw' => 'latitude_raw', 'longitude_raw' => 'longitude_raw',
            'depth_raw' => 'depth_raw', 'soil_classification' => 'soil', 'spt_raw' => 'spt_raw',
            'bearing_capacity_raw' => 'sbc_raw', 'foundation_condition' => 'foundation'];
        foreach ($fields as $previous => $incoming) {
            if (trim((string) $old[$previous]) !== trim((string) $row[$incoming])) return false;
        }
        return (int) $old['active_eligible'] === (int) $row['eligible'] &&
            $old['coordinate_status'] === $group['coordinate_status'];
    }
}
