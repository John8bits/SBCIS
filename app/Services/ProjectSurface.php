<?php
declare(strict_types=1);
namespace App\Services;

use PDO;
use DomainException;

final class ProjectSurface
{
    public const HEAD = ['Project Site','Municipality','Barangay','Project ID','Footing Type','Width (m)','Length (m)','Embedment Depth (m)','Allowable SBC (kPa)','Source Reference','Remarks'];
    public array $sites = [], $data = ['rows'=>[], 'models'=>[]];
    public int $revision = 0;

    public function __construct(public PDO $db, bool $install=false)
    {
        if ($install) $db->exec(file_get_contents(dirname(__DIR__,2).'/database/site_batches.sql'));
        $last = $db->query('SELECT revision,payload FROM site_sbc_versions ORDER BY revision DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if ($last) {
            $this->revision = (int)$last['revision'];
            $this->data = json_decode($last['payload'],true,512,JSON_THROW_ON_ERROR);
        }
        $sql = "SELECT DISTINCT b.borehole_id,b.source_worksheet,b.source_barangay,b.source_project,
            b.source_borehole_id,b.latitude,b.longitude,r.latitude_raw,r.longitude_raw
            FROM boreholes b JOIN municipality_dataset_rows r ON r.borehole_id=b.borehole_id AND r.import_id=b.source_dataset_id
            WHERE r.is_current=1 AND b.archived_at IS NULL AND b.coordinate_status='verified' AND b.latitude IS NOT NULL
            ORDER BY b.borehole_id";
        foreach ($db->query($sql,PDO::FETCH_NUM) as [$id,$town,$village,$project,$bh,$lat,$lon,$x,$y]) {
            if (!$town || !$village || !$project) continue;
            $key = hash('sha256',self::key("$town|$village|$project"));
            $this->sites[$key]['name'] = "$town · $village · $project";
            foreach ([&$x,&$y] as &$v) $v = rtrim(str_replace('..','.',trim((string)$v)),'.');
            unset($v);
            if (is_numeric($x) && is_numeric($y) && round((float)$x,7)==(float)$lat && round((float)$y,7)==(float)$lon) {
                [$lat,$lon]=[$x,$y];
            }
            $this->sites[$key]['pins'][$id]=["$bh #$id",$lat,$lon];
        }
        foreach ($this->data['rows'] as &$r) {
            if (!empty($r['signature']) && $r['signature'] !== $this->signature($r)) $r['signature']='';
        }
        unset($r);
        foreach ($this->data['models'] as $key=>$model) {
            if ($model['hash']!==$this->digest($key)) unset($this->data['models'][$key]);
        }
    }

    public function save(int $expected,int $actor,string $op): void
    {
        if ($expected!==$this->revision) throw new DomainException('Records changed. Reload before saving.');
        $json=json_encode($this->data,JSON_THROW_ON_ERROR);
        if (strlen($json)>3500000) throw new DomainException('Batch exceeds storage limit. Reduce the upload.');
        $this->db->prepare('INSERT INTO site_sbc_versions(revision,actor,operation,payload) VALUES (?,?,?,?)')
            ->execute([$expected+1,$actor,$op,$json]);
        $this->revision++;
    }

    public static function key(string $s): string
    {
        return trim(preg_replace('/[^\pL\d]+/u',' ',mb_strtolower($s)));
    }

    public static function number(string $s): string
    {
        $s=preg_replace('/\s*(m|kpa)$/i','',trim($s));
        if (!preg_match('/^\d+(?:\.\d+)?$/D',$s)) return '';
        return MunicipalityXlsxParts::decimalKey($s);
    }

    public function read(string $path,string $file): array
    {
        $batch=[];
        foreach (MunicipalityXlsxParts::worksheets($path,1000) as [$name,$rows]) {
            if (!$rows) continue;
            $head=reset($rows);
            $short=self::key($head[1]??'')==='footing width m' && self::key($head[2]??'')==='embedment depth m' && self::key($head[3]??'')==='sbc kpa';
            if (!$short && array_slice($head,0,11)!==self::HEAD) throw new DomainException("The worksheet '$name' does not use the SBC Interpolation measurement columns. Download this page's project measurement template and copy the readings into it. Municipality borehole and soil workbooks belong in Municipality Data.");
            unset($rows[array_key_first($rows)]);
            foreach ($rows as $i=>$cells) {
                $a=array_pad($cells,11,'');
                if ($short) {
                    $size=preg_split('/[x×]/iu',$a[1]);
                    $a=[$a[0],'','','','',$size[0]??'',count($size)===2?$size[1]:'',$a[2],$a[3],"$file · $name $i",''];
                }
                $a=array_map('trim',array_slice($a,0,11));
                $key=self::key($a[0]);
                $matches=[];
                foreach ($this->sites as $id=>$site) {
                    $full=self::key($site['name']);
                    if ($key!=='' && ($full===$key || str_starts_with($full,$key.' '))) $matches[]=$id;
                }
                if ($a[3]==='' && count($matches)===1) $a[3]=$matches[0];
                $batch[]=['a'=>$a,'original'=>$cells,'source'=>"$file · $name $i",'pin'=>'','signature'=>''];
                if(count($batch)>500) throw new DomainException('This workbook has more than 500 project measurements. Split it into smaller workbooks and import each one separately.');
            }
        }
        if (!$batch) throw new DomainException('No project measurements were found in this workbook. Check that the worksheet contains data below the column headings.');
        return $batch;
    }

    public static function condition(array $a): string
    {
        $size=[];
        foreach ([5,6,7] as $i) {
            $v=self::number($a[$i]);
            if ($v==='' || ($i!==7 && $v==='0')) return '';
            if (strlen($v)>15 && abs((float)$v-round((float)$v,10))<1e-14) $v=(string)round((float)$v,10);
            $size[]=$v;
        }
        return (self::key($a[4])?:'Unconfirmed').' · '.$size[0].' × '.$size[1].' m · '.$size[2].' m deep';
    }

    public function signature(array $r): string
    {
        return hash('sha256',json_encode([$r['a'],$r['pin'],$this->sites[$r['a'][3]]??null],JSON_THROW_ON_ERROR));
    }

    public function issue(array $r): string
    {
        $a=$r['a'];
        if (self::number($a[8])==='' || (float)$a[8]<=0 || !is_finite((float)$a[8])) return 'Check SBC';
        if (!isset($this->sites[$a[3]])) return 'Match project';
        if (!self::condition($a) || !self::key($a[4])) return 'Review footing';
        if (!isset($this->sites[$a[3]]['pins'][$r['pin']])) return 'Select location';
        if (!$a[9]) return 'Add reference';
        return '';
    }

    public function approve(array $r,string $id): array
    {
        if ($issue=$this->issue($r)) throw new DomainException($issue);
        $a=$r['a'];
        [, $lat,$lon]=$this->sites[$a[3]]['pins'][$r['pin']];
        if (!(new BoundaryService())->contains($lat,$lon)) throw new DomainException('Location needs boundary review.');
        foreach ($this->data['rows'] as $other=>$old) {
            if ($other===$id || !$old['signature'] || self::condition($old['a'])!==self::condition($a)) continue;
            [, $x,$y]=$this->sites[$old['a'][3]]['pins'][$old['pin']];
            if ($old['a'][3]===$a[3] || ($lat==$x && $lon==$y)) throw new DomainException('This site or location already has an approved reading for this condition.');
        }
        $r['signature']=$this->signature($r);
        return $r;
    }

    public function points(string $condition): array
    {
        $points=[];
        foreach ($this->data['rows'] as $r) {
            $a=$r['a'];
            if (!$r['signature'] || self::condition($a)!==$condition) continue;
            [, $lat,$lon]=$this->sites[$a[3]]['pins'][$r['pin']];
            $points[]=['coordinates'=>[(float)$lon,(float)$lat],'value'=>(float)$a[8],'signature'=>$r['signature']];
        }
        return $points;
    }

    public function digest(string $key): string
    {
        return hash('sha256',json_encode($this->points($key),JSON_THROW_ON_ERROR));
    }

    // Reviewed workbook entries must match both the project and the original linked report.
    public function confirmReports(array $checks): void
    {
        $query=$this->db->prepare("SELECT DISTINCT SHA2(i.image_bytes,256) FROM municipality_dataset_rows r
            JOIN municipality_workbook_images i USING(import_id,group_key)
            WHERE r.is_current=1 AND r.borehole_id=?");
        foreach ($checks as $check) {
            [$label,$project,$pin,$lat,$lon,$value,$digest]=$check;
            $matches=array_keys(array_filter($this->data['rows'],fn($row)=>$row['a'][0]===$label));
            if (count($matches)!==1) throw new DomainException("Check source row for $label");
            $id=$matches[0];
            $row=$this->data['rows'][$id];
            $a=$row['a'];
            $depth=self::number((string)($check[7]??'0.8'));
            if ($depth==='') throw new DomainException("Missing report depth for $label");
            $sites=array_filter($this->sites,static fn($site)=>self::key($site['name'])===self::key($project));
            if(count($sites)!==1) throw new DomainException("Check project for $label");
            $projectId=array_key_first($sites);
            if($a[3]!=='' && $a[3]!==$projectId) throw new DomainException("Project conflict for $label");
            $site=$sites[$projectId];
            $a[3]=$projectId;
            $a[8]=preg_replace('/^([0-9]+\.)\s+([0-9]+)$/D','$1$2',$a[8]);
            // Database IDs differ between deployments. Require one exact source coordinate and label.
            $candidates=array_filter($site['pins']??[],static fn($p)=>str_starts_with($p[0],'BH-1 #') && $p[1]==$lat && $p[2]==$lon);
            if(count($candidates)!==1) throw new DomainException("Check BH-1 coordinates for $label");
            $pin=array_key_first($candidates);
            $location=$candidates[$pin];
            if (!$location || $location[1]!=$lat || $location[2]!=$lon ||
                $row['signature'] || self::condition($a)!=="Unconfirmed · 1.5 × 1.5 m · $depth m deep" ||
                self::number($a[8])==='' || (float)$a[8] !== (float)$value) throw new DomainException("Location or value mismatch for $label");
            $query->execute([$pin]);
            if (!in_array($digest,$query->fetchAll(PDO::FETCH_COLUMN),true)) throw new DomainException("Report changed for $label");
            $row['a']=$a;
            $row['pin']=(string)$pin;
            $row['a'][4]='Spread';
            $row['a'][9]=$row['source'].' · '.$location[0]." report, 1.5 m column, $depth m row";
            $row['reportHash']=$digest;
            $this->data['rows'][$id]=$this->approve($row,$id);
        }
    }

    private static function hull(array $points): array
    {
        $xy=array_column($points,'coordinates');
        sort($xy);
        $ring=[];
        foreach ([$xy,array_reverse($xy)] as $sequence) {
            $half=[];
            foreach ($sequence as $c) {
                while (($n=count($half))>=2) {
                    $a=$half[$n-2];
                    $b=$half[$n-1];
                    if (($b[0]-$a[0])*($c[1]-$a[1])>($b[1]-$a[1])*($c[0]-$a[0])) break;
                    array_pop($half);
                }
                $half[]=$c;
            }
            array_pop($half);
            array_push($ring,...$half);
        }
        if (count($ring)<3) throw new DomainException('Locations do not enclose an area.');
        $ring[]=$ring[0];
        return $ring;
    }

    public function model(string $key): array
    {
        $points=$this->points($key);
        if(count($points)<5) throw new DomainException('Verify five distinct locations for this condition first.');
        $result=(new InterpolationGeneratorService())->generate(['variable'=>'bearing_capacity_kpa','unit'=>'kPa','points'=>$points,'status'=>'ready']);
        $coverage=new BoundaryService(['type'=>'FeatureCollection','features'=>[['type'=>'Feature','geometry'=>['type'=>'Polygon','coordinates'=>[self::hull($points)]]]]]);
        $province=new BoundaryService();
        $values=[];
        $result['method']="IDW (p=2) · $key · Barangay centroids within 35 km of a site";
        $result['generated_at']=gmdate('c');
        $result['hash']=$this->digest($key);
        foreach ($result['surface']['features'] as $feature) {
            $p=$feature['properties'];
            [$lon,$lat]=$p['prediction_coordinates'];
            if (!$coverage->contains($lat,$lon) || !$province->contains($lat,$lon)) continue;
            $area=new BoundaryService(['type'=>'FeatureCollection','features'=>[$feature]]);
            if (!$area->contains($lat,$lon)) continue;
            $values[]=$p['value'];
            $result['surface_values'][]=['boundary_id'=>$p['GID_3']]+array_intersect_key($p,array_flip(['value','classification','support_distance_km','observation_count','prediction_coordinates']));
        }
        if (!$values) throw new DomainException('No supported barangay centroids.');
        $result['legend']['min']=min($values);
        $result['legend']['max']=max($values);
        $result['sites']=array_map(fn($p)=>['coordinates'=>$p['coordinates'],'value'=>$p['value']],$points);
        unset($result['surface']);
        return $result;
    }
}
