<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\AuditLogger;
use App\Services\BoundaryService;
use InvalidArgumentException;
use PDO;
use PDOStatement;

final class SbcRepository
{
    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function catalogue(): array
    {
        return [
            'projects' => $this->query('SELECT p.*, r.report_id FROM sbc_projects p
                LEFT JOIN sbc_reports r ON r.project_id=p.project_id AND r.borehole_id IS NULL ORDER BY name,location')->fetchAll(),
            'members' => $this->query('SELECT b.borehole_id, COALESCE(b.source_borehole_id,b.borehole_code) code,
                b.source_project, b.archived_at, m.municipality_name, COALESCE(br.barangay_name,b.source_barangay) barangay,
                sm.project_id, r.report_id FROM boreholes b
                LEFT JOIN municipalities m ON m.municipality_id=b.municipality_id
                LEFT JOIN barangays br ON br.barangay_id=b.barangay_id
                LEFT JOIN sbc_memberships sm ON sm.borehole_id=b.borehole_id
                LEFT JOIN sbc_reports r ON r.borehole_id=b.borehole_id
                ORDER BY code,b.borehole_id')->fetchAll()
        ];
    }

    public function createProject(array $data, int $actor): int
    {
        $name = self::field($data, 'name', 255);
        if ($name === '') throw new InvalidArgumentException('Enter the project name.');
        $this->query('INSERT INTO sbc_projects (name,location) VALUES (?,?)', [$name,self::field($data,'location',255)]);
        $id = (int)$this->db->lastInsertId();
        AuditLogger::record($this->db,'create','sbc_project',$id,[], $actor);
        return $id;
    }

    public function assign(int $id, ?int $project, ?int $previous, int $actor): void
    {
        if (!$this->query('SELECT borehole_id FROM boreholes WHERE borehole_id=? FOR UPDATE', [$id])->fetchColumn()) {
            throw new InvalidArgumentException('Select an existing borehole.');
        }
        $old = $this->query('SELECT project_id FROM sbc_memberships WHERE borehole_id=? FOR UPDATE', [$id])->fetchColumn();
        if (($old ?: null) !== $previous) throw new InvalidArgumentException('The association changed. Reload before editing.');
        if ($old == $project) return;
        if ($this->query('SELECT report_id FROM sbc_reports WHERE borehole_id=? FOR UPDATE', [$id])->fetchColumn()) {
            throw new InvalidArgumentException('Review and remove the borehole-specific report before changing its project.');
        }
        $this->query('DELETE FROM sbc_memberships WHERE borehole_id=?', [$id]);
        if ($project) $this->query('INSERT INTO sbc_memberships (borehole_id,project_id) VALUES (?,?)', [$id,$project]);
        AuditLogger::record($this->db,'assign','sbc_membership',$id,['from'=>$previous,'to'=>$project],$actor);
    }

    private function member(int $id, bool $admin): array
    {
        $hole = $this->query('SELECT b.latitude,b.longitude,COALESCE(b.source_borehole_id,b.borehole_code) code,
            p.project_id,p.name,p.location FROM boreholes b LEFT JOIN sbc_memberships sm ON sm.borehole_id=b.borehole_id
            LEFT JOIN sbc_projects p ON p.project_id=sm.project_id WHERE b.borehole_id=? AND b.archived_at IS NULL', [$id])->fetch();
        if (!$hole || (!$admin && !(new BoundaryService())->contains($hole['latitude'],$hole['longitude']))) {
            throw new InvalidArgumentException('Unable to load the information. Please try again.');
        }
        return $hole;
    }

    public function forMap(int $id, bool $admin): array
    {
        $hole = $this->member($id,$admin);
        $hole['reports'] = [];
        if ($hole['project_id']) {
            foreach ([null,$id] as $target) {
                $report = $this->report($hole['project_id'],$target,$admin);
                if ($report) $hole['reports'][] = $report;
            }
        }
        return $hole;
    }

    public function image(int $page, bool $admin, ?int $id): array
    {
        if ($id) {
            $hole = $this->member($id,$admin);
            $row = $this->query('SELECT p.mime,p.image_bytes FROM sbc_pages p JOIN sbc_reports r USING(report_id)
                WHERE p.page_id=? AND (p.is_public=1 OR ?=1) AND r.project_id=? AND (r.borehole_id IS NULL OR r.borehole_id=?)',
                [$page,(int)$admin,$hole['project_id'],$id])->fetch();
        } elseif ($admin) {
            $row = $this->query('SELECT mime,image_bytes FROM sbc_pages WHERE page_id=?',[$page])->fetch();
        }
        if (empty($row)) throw new InvalidArgumentException('Original recommendation image is unavailable.');
        return $row;
    }

    public function report(int $project, ?int $target, bool $admin): ?array
    {
        $report = $this->query('SELECT * FROM sbc_reports WHERE project_id=? AND borehole_id <=> ?',[$project,$target])->fetch();
        if (!$report) return null;
        $id = $report['report_id'];
        $report['rows'] = $this->query('SELECT * FROM sbc_conditions WHERE report_id=? ORDER BY position',[$id])->fetchAll();
        foreach ($report['rows'] as &$row) {
            foreach (['foundation_depth','footing_width','capacity'] as $i=>$key) {
                if ($row[$key] === null) continue;
                $places = (int)$row['decimal_places'][$i];
                [$whole,$fraction] = explode('.', $row[$key]);
                $row[$key] = $whole . ($places ? '.' . substr($fraction,0,$places) : '');
            }
        }
        $report['pages'] = $this->query('SELECT page_id,is_public FROM sbc_pages
            WHERE report_id=? AND (is_public=1 OR ?=1) ORDER BY position',[$id,(int)$admin])->fetchAll();
        return $report;
    }

    private static function field(array $data, string $key, int $max): string
    {
        $value = $data[$key] ?? '';
        if (!is_string($value) || mb_strlen($value)>$max) throw new InvalidArgumentException("Enter up to $max characters for " . str_replace('_',' ',$key) . '.');
        return trim($value);
    }

    private static function condition(array $row, int $position): array
    {
        $places = '';
        $values = [];
        foreach (['foundation_depth','footing_width','capacity'] as $key) {
            $value = self::field($row,$key,24);
            if ($value === '' && $key !== 'capacity') {
                $values[] = null;
                $places .= '0';
                continue;
            }
            if (!preg_match('/^\d{1,11}(?:\.(\d{1,9}))?$/D',$value,$matches) ||
                ($key !== 'foundation_depth' && !preg_match('/[1-9]/',$value))) {
                $label = str_replace('_',' ',$key);
                throw new InvalidArgumentException("Row $position — check $label. Use up to 11 whole and 9 fractional digits. Only depth may be zero.");
            }
            $places .= strlen($matches[1] ?? '');
            $values[] = $value;
        }
        $type = $row['capacity_type'] ?? '';
        if (!in_array($type,['Allowable','Ultimate','Unspecified'],true)) throw new InvalidArgumentException("Check capacity type in row $position.");
        return [...$values,self::field($row,'foundation_type',160),$type,self::field($row,'conditions_text',4000),self::field($row,'remarks',4000),$places];
    }

    // Called inside the controller transaction. A scope cannot change during an edit.
    public function save(int $project, ?int $target, array $data, array $uploads, int $actor, bool $delete): string
    {
        if ($target && !$this->query('SELECT borehole_id FROM sbc_memberships WHERE project_id=? AND borehole_id=? FOR UPDATE',[$project,$target])->fetchColumn()) {
            throw new InvalidArgumentException('Select a verified member of this project.');
        }
        $current = $this->query('SELECT report_id,version FROM sbc_reports WHERE project_id=? AND borehole_id <=> ? FOR UPDATE',[$project,$target])->fetch();
        $id = $current['report_id'] ?? null;
        if (($data['report_id'] ?? null) !== $id || ($data['version'] ?? null) !== ($current['version'] ?? null) || ($delete && !$id)) {
            throw new InvalidArgumentException('This recommendation changed. Reload before editing.');
        }
        $audit = ['project_id'=>$project,'borehole_id'=>$target,'version'=>$current['version'] ?? null];
        if ($delete) {
            $this->query('DELETE FROM sbc_reports WHERE report_id=?',[$id]);
            AuditLogger::record($this->db,'delete','sbc_report',$id,$audit,$actor);
            return 'removed';
        }
        $ref = self::field($data,'source_reference',255);
        if (!$id) {
            $this->query('INSERT INTO sbc_reports(project_id,borehole_id,source_reference) VALUES (?,?,?)',[$project,$target,$ref]);
            $id = (int)$this->db->lastInsertId();
        } else {
            $this->query('UPDATE sbc_reports SET version=version+1,source_reference=? WHERE report_id=?',[$ref,$id]);
            $this->query('DELETE FROM sbc_conditions WHERE report_id=?',[$id]);
        }
        $rows = $data['rows'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || !$rows || count($rows)>100) throw new InvalidArgumentException('Enter 1 to 100 foundation conditions.');
        $seen = [];
        foreach ($rows as $i=>$row) {
            if (!is_array($row)) throw new InvalidArgumentException('Invalid condition.');
            $values = self::condition($row,$i+1);
            // Compare numeric values independently of retained display precision.
            $signature = array_slice($values,0,-1);
            for ($column=0; $column<3; $column++) {
                if ($values[$column] === null) continue;
                [$integer,$fraction] = array_pad(explode('.', $values[$column]),2,'');
                $signature[$column] = ltrim($integer,'0').'.'.rtrim($fraction,'0');
            }
            $key = json_encode($signature,JSON_THROW_ON_ERROR);
            if (isset($seen[$key])) throw new InvalidArgumentException('Remove the duplicate recommendation in row '.($i+1).'.');
            $seen[$key] = true;
            $this->query('INSERT INTO sbc_conditions (report_id,position,foundation_depth,footing_width,capacity,
                foundation_type,capacity_type,conditions_text,remarks,decimal_places) VALUES (?,?,?,?,?,?,?,?,?,?)',[$id,$i+1,...$values]);
        }
        $pages = $data['pages'] ?? null;
        if (!is_array($pages) || !array_is_list($pages) || count($pages)>10) throw new InvalidArgumentException('Use up to 10 pages.');
        // Reserve the first ten positions for the requested sequence. Unretained pages are deleted last.
        $this->query('UPDATE sbc_pages SET position=position+10 WHERE report_id=?',[$id]);
        foreach ($pages as $i=>$page) {
            $public = (int)(($page['is_public'] ?? false) === true);
            if (isset($uploads[$i])) {
                $this->query('INSERT INTO sbc_pages (report_id,position,is_public,mime,image_bytes) VALUES (?,?,?,?,?)',
                    [$id,$i+1,$public,...$uploads[$i]]);
            } elseif (is_int($page['page_id'] ?? null) && $this->query('UPDATE sbc_pages SET position=?,is_public=?
                WHERE report_id=? AND page_id=? AND position>10',[$i+1,$public,$id,$page['page_id']])->rowCount() === 1) {
                continue;
            } else throw new InvalidArgumentException('Check the image selected for page '.($i+1).'.');
        }
        $this->query('DELETE FROM sbc_pages WHERE report_id=? AND position>10',[$id]);
        AuditLogger::record($this->db,$current?'update':'create','sbc_report',$id,$audit+['conditions'=>count($rows),'pages'=>$pages],$actor);
        return $current ? 'updated' : 'saved';
    }
}
