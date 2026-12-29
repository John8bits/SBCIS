<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class SiteInterpolationReview
{
    public const HEADERS = ['Project ID','Borehole ID','Report ID','Condition row'];

    public function __construct(private PDO $db) {}

    public function resolve(array $ids): array
    {
        if (count($ids) !== 4 || array_filter($ids, static fn($id) => !preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id))) {
            throw new DomainException('Enter positive IDs and a condition row.');
        }
        $query = $this->db->prepare("SELECT m.project_id,b.borehole_id,b.latitude,b.longitude,p.name,
            r.report_id,r.source_reference,r.version,c.position,c.footing_width,c.foundation_depth,c.foundation_type,c.capacity
            FROM sbc_memberships m JOIN boreholes b USING(borehole_id) JOIN sbc_projects p USING(project_id)
            JOIN sbc_reports r ON r.project_id=m.project_id AND (r.borehole_id IS NULL OR r.borehole_id=b.borehole_id)
            JOIN sbc_conditions c USING(report_id)
            WHERE m.project_id=? AND m.borehole_id=? AND r.report_id=? AND c.position=?
              AND b.archived_at IS NULL AND b.coordinate_status='verified'
              AND c.capacity_type='Allowable' AND c.capacity>0 AND c.footing_width>0 AND c.foundation_depth>=0
              AND TRIM(c.foundation_type)<>'' AND TRIM(r.source_reference)<>''");
        $query->execute($ids);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(new BoundaryService())->contains($row['latitude'], $row['longitude'])) {
            throw new DomainException('Check the project membership, verified coordinates, report reference and allowable footing condition.');
        }
        $row['condition_key'] = hash('sha256', json_encode([mb_strtolower(trim($row['foundation_type'])), $row['footing_width'], $row['foundation_depth']], JSON_THROW_ON_ERROR));
        $row['signature'] = hash('sha256', json_encode([$row['project_id'], $row['borehole_id'], $row['report_id'],
            $row['position'], $row['version'], $row['source_reference'], $row['latitude'], $row['longitude'],
            $row['foundation_type'], $row['footing_width'], $row['foundation_depth'], $row['capacity']], JSON_THROW_ON_ERROR));
        return $row;
    }

    public function approve(array $rows, int $admin): void
    {
        $this->db->beginTransaction();
        try {
            $save = $this->db->prepare('INSERT INTO sbc_interpolation_sites VALUES (?,?,?,?,?,?,?,CURRENT_TIMESTAMP)
                ON DUPLICATE KEY UPDATE signature=VALUES(signature),borehole_id=VALUES(borehole_id),report_id=VALUES(report_id),position=VALUES(position),approved_by=VALUES(approved_by),approved_at=CURRENT_TIMESTAMP');
            foreach ($rows as $row) {
                $current = $this->resolve([$row['project_id'],$row['borehole_id'],$row['report_id'],$row['position']]);
                if (!hash_equals($row['signature'], $current['signature'])) throw new DomainException('The source changed. Preview again.');
                $save->execute([$row['project_id'],$row['condition_key'],$row['signature'],$row['borehole_id'],$row['report_id'],$row['position'],$admin]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
