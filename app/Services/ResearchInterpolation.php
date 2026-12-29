<?php
declare(strict_types=1);
namespace App\Services;

use Config\InterpolationConfig;
use DomainException;

/** Private research fits only. The published IDW model remains the coverage reference. */
final class ResearchInterpolation
{
    public static function parameters(array $input): array
    {
        $method=$input['algorithm']??'idw';
        if($method==='ebk') return ['algorithm'=>'ebk'];
        $p=$input['power']??'2';
        if($method!=='idw'||!is_numeric($p)||!is_finite((float)$p)||$p<1||$p>4||round((float)$p,1)!=(float)$p)
            throw new DomainException('Choose IDW power 1.0–4.0 in steps of 0.1, or EBK.');
        return ['algorithm'=>'idw','power'=>(float)$p];
    }

    public static function build(ProjectSurface $service,string $condition,array $input): array
    {
        $params=self::parameters($input);
        $m=$service->model($condition);
        if(($params['power']??null)===2.0)return $m;
        $sites=$m['sites'];
        $n=count($sites);
        $ebk=$params['algorithm']==='ebk';
        if($ebk&&($n<10||$n>40))throw new DomainException('This single-region EBK preview supports 10–40 verified sites. Select another condition or use IDW.');
        $fit=$ebk?self::ensemble($sites):$params;
        $m['fit']=$fit;
        $m['label']=$ebk?'EBK · exponential · 100 simulations':'IDW (p = '.$params['power'].')';
        $m['method']=$m['label'].' · '.$condition.' · 35 km nearest-site limit';
        $m['hash']=hash('sha256',$m['hash'].json_encode($params).'research-v1');
        $vals=[];
        foreach($m['surface_values'] as &$r){
            $v=round(self::predict($r['prediction_coordinates'],$sites,$fit),2);
            $vals[]=$r['value']=$v;
            $r['classification']=InterpolationConfig::classifyBearingCapacity($v)['key'];
        }
        unset($r);
        $m['legend']['min']=min($vals);
        $m['legend']['max']=max($vals);
        $errors=[];
        $count=$m['validation']['sample_count'];
        for($j=0;$j<$count;$j++){
            $index=(int)round($j*($n-1)/($count-1));
            $train=$sites;
            $test=array_splice($train,$index,1)[0];
            $prediction=self::predict($test['coordinates'],$train,$ebk?self::ensemble($train):$params);
            $m['heldOut'][]=$prediction;
            $errors[]=$prediction-$test['value'];
        }
        $m['validation']['mae']=round(array_sum(array_map('abs',$errors))/$count,2);
        $m['validation']['rmse']=round(sqrt(array_sum(array_map(fn($e)=>$e*$e,$errors))/$count),2);
        $m['validation']['bias']=round(array_sum($errors)/$count,2);
        return $m;
    }

    private static function distance(array $a,array $b):float
    {
        $h=sin(deg2rad($a[1]-$b[1])/2)**2+cos(deg2rad($a[1]))*cos(deg2rad($b[1]))*sin(deg2rad($a[0]-$b[0])/2)**2;
        return 12742.0176*atan2(sqrt($h),sqrt(max(0,1-$h)));
    }

    public static function predict(array $p,array $sites,array $fit):float
    {
        $value=$fit['mean']??0.0;
        $total=0.0;
        foreach($sites as $i=>$s){
            $d=self::distance($p,$s['coordinates']);
            if($d<1e-8)return (float)$s['value'];
            if(isset($fit['power'])){
                $w=$d**(-$fit['power']);
                $value+=$w*$s['value'];$total+=$w;
            }else foreach($fit['terms'] as $t)$value+=$t['coeff'][$i]*exp(-$d/$t['range']);
        }
        if($total)$value/=$total;
        if(!is_finite($value)||$value<=0)throw new DomainException('Model returned an unsupported SBC. Check the selected data.');
        return $value;
    }

    private static function lower(array $l,array $y):array
    {
        foreach($y as $i=>$v){
            for($j=0;$j<$i;$j++)$v-=$l[$i][$j]*$y[$j];
            $y[$i]=$v/$l[$i][$i];
        }
        return $y;
    }

    // Use n-1 independent contrasts against the last site to eliminate an unknown constant mean.
    private static function candidate(array $distance,float $range,float $nugget):array
    {
        $n=count($distance)-1;
        $l=[];$last=[];$logdet=0;
        for($i=0;$i<$n;$i++){
            $last[$i]=(1-$nugget)*exp(-$distance[$n][$i]/$range);
            for($j=0;$j<=$i;$j++){
                $v=1-$last[$i]-$last[$j]+($i===$j?1:(1-$nugget)*exp(-$distance[$i][$j]/$range));
                for($k=0;$k<$j;$k++)$v-=$l[$i][$k]*$l[$j][$k];
                if($i===$j){
                    if($v<1e-13)throw new DomainException('Locations are too close to fit a stable EBK model.');
                    $logdet+=log($v);$l[$i][$j]=sqrt($v);
                }else $l[$i][$j]=$v/$l[$j][$j];
            }
        }
        return compact('range','nugget','last','l','logdet');
    }

    // Profile the sill by restricted maximum likelihood on the candidate grid.
    private static function fit(array $y,array $models):array
    {
        $best=INF;$result=[];
        foreach($models as $i=>$m){
            $z=self::lower($m['l'],$y);
            $sum=0;foreach($z as $x)$sum+=$x*$x;
            $sill=$sum/count($z);
            if($sill<=0)throw new DomainException('EBK needs variation in the verified measurements.');
            $score=$m['logdet']+count($z)*log($sill);
            if($score<$best){$best=$score;$result=[$i,$sill];}
        }
        return $result;
    }

    public static function ensemble(array $sites):array
    {
        $original=$sites;
        usort($sites,fn($a,$b)=>$a['coordinates']<=>$b['coordinates']);
        $n=count($sites)-1;
        $d=[];$span=0;$y=[];
        foreach($sites as $i=>$a){
            if($i<$n)$y[]=$a['value']-$sites[$n]['value'];
            foreach($sites as $j=>$b){
                $dist=self::distance($a['coordinates'],$b['coordinates']);
                if($i!==$j&&$dist<1e-8)throw new DomainException('EBK requires distinct project coordinates.');
                $span=max($span,$dist);$d[$i][$j]=$dist;
            }
        }
        $models=[];
        foreach([.025,.05,.1,.2,.4,.8,1.6] as $fraction)
            foreach([0,.1,.35,.65,.9] as $nugget)$models[]=self::candidate($d,$span*$fraction,$nugget);
        [$initial,$sill]=self::fit($y,$models);
        $l=$models[$initial]['l'];
        // Local, repeatable simulation stream. No global random state.
        $seed=17041;
        $uniform=static function()use(&$seed){$seed=($seed*16807)%2147483647;return $seed/2147483647;};
        $draws=[];$maxLog=-INF;
        for($r=0;$r<100;$r++){
            $z=$sim=[];
            for($i=0;$i<$n;$i++){
                $z[]=sqrt(-2*log($uniform())*$sill)*cos(2*M_PI*$uniform());
                $v=0;for($j=0;$j<=$i;$j++)$v+=$l[$i][$j]*$z[$j];
                $sim[]=$v;
            }
            [$k,$scale]=self::fit($sim,$models);
            $sum=0;foreach(self::lower($models[$k]['l'],$y) as $v)$sum+=$v*$v;
            $log=-.5*($models[$k]['logdet']+$n*log($scale)+$sum/$scale);
            $maxLog=max($maxLog,$log);$draws[]=[$k,$log];
        }
        $weights=[];
        foreach($draws as [$k,$log])$weights[$k]=($weights[$k]??0)+exp($log-$maxLog);
        $total=array_sum($weights);$mean=0;$terms=[];
        foreach($weights as $k=>$weight){
            $m=$models[$k];$l=$m['l'];$a=self::lower($l,$y);
            $intercept=$sites[$n]['value'];
            for($i=$n-1;$i>=0;$i--){
                for($j=$i+1;$j<$n;$j++)$a[$i]-=$l[$j][$i]*$a[$j];
                $a[$i]/=$l[$i][$i];
                $intercept+=(1-$m['last'][$i])*$a[$i];
            }
            $mean+=$intercept*$weight/$total;
            $a[]=-array_sum($a);
            $range=(string)$m['range'];
            $terms[$range]??=['range'=>$m['range'],'coeff'=>array_fill(0,$n+1,0.0)];
            foreach($a as $i=>$v)$terms[$range]['coeff'][$i]+=$v*(1-$m['nugget'])*$weight/$total;
        }
        $coords=array_column($sites,'coordinates');
        $indices=array_map(fn($s)=>array_search($s['coordinates'],$coords,true),$original);
        foreach($terms as &$term)$term['coeff']=array_map(fn($i)=>$term['coeff'][$i],$indices);
        unset($term);
        return ['algorithm'=>'ebk','mean'=>$mean,'terms'=>array_values($terms),
            'simulations'=>100,'seed'=>17041];
    }
}
