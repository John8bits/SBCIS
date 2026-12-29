<?php
declare(strict_types=1);
namespace App\Services;

use DomainException;
use PDO;

/** Private snapshots are separate from verified readings and public models. */
final class SbcResearch
{
    public function __construct(private PDO $db, private int $actor) {
        if ($actor < 1) throw new DomainException('Sign in again.');
    }

    public function listResults(): array {
        if (!$this->db->query("SHOW TABLES LIKE 'sbc_research_results'")->fetchColumn()) return [];
        $q=$this->db->prepare('SELECT id,title,revision,created_at FROM sbc_research_results WHERE actor=? ORDER BY id DESC');
        $q->execute([$this->actor]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function read(int $id): array {
        $q=$this->db->prepare('SELECT payload FROM sbc_research_results WHERE id=? AND actor=?');
        $q->execute([$id,$this->actor]);
        $json=$q->fetchColumn();
        if (!$json) throw new DomainException('Saved result unavailable.');
        $result=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if ($result['geometry']!==self::geometry()) throw new DomainException('The map boundaries have changed. This snapshot requires the original boundaries.');
        return $result;
    }

    private static function geometry(): string {
        return hash('sha256',BoundaryData::read('boundary').BoundaryData::read('barangays'));
    }

    public static function settings(array $input): array {
        $choices=['mode'=>['areas','grid','lines','both'],'palette'=>['classic','ocean','purple'],
            'base'=>['Satellite','Streets','Research'],'interval'=>['10','25','50','100']];
        $settings=[];
        foreach($choices as $name=>$options){
            if(!in_array($input[$name]??null,$options,true)) throw new DomainException('Invalid display option.');
            $settings[$name]=$input[$name];
        }
        foreach(['pins','labels','borders','graticule','smooth'] as $name) $settings[$name]=!empty($input[$name]);
        $settings['opacity']=max(0,min(100,(int)($input['opacity']??55)));
        return $settings;
    }

    public function save(ProjectSurface $service,string $condition,array $input): int {
        $model=ResearchInterpolation::build($service,$condition,$input);
        if((int)($input['revision']??-1)!==$service->revision || ($input['digest']??'')!==$model['hash'])
            throw new DomainException('The measurements changed. Generate a new preview.');
        $title=trim((string)($input['title']??''));
        if($title==='' || mb_strlen($title)>100) throw new DomainException('Enter a result name up to 100 characters.');
        $payload=json_encode(['title'=>$title,'condition'=>$condition,'model'=>$model,
            'settings'=>self::settings($input),'geometry'=>self::geometry(),'revision'=>$service->revision],JSON_THROW_ON_ERROR);
        $this->db->exec('CREATE TABLE IF NOT EXISTS sbc_research_results (
            id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,actor BIGINT UNSIGNED NOT NULL,
            revision BIGINT UNSIGNED NOT NULL,title VARCHAR(100) NOT NULL,payload LONGTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX owner_results(actor,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $q=$this->db->prepare('INSERT INTO sbc_research_results(actor,revision,title,payload)
            SELECT ?,?,?,? FROM site_sbc_versions WHERE revision=? AND revision=(SELECT MAX(revision) FROM site_sbc_versions)');
        $q->execute([$this->actor,$service->revision,$title,$payload,$service->revision]);
        if (!$q->rowCount()) throw new DomainException('Reload the latest measurements before saving.');
        return (int)$this->db->lastInsertId();
    }
}
