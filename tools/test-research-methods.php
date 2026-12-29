<?php
declare(strict_types=1);
use App\Services\ResearchInterpolation as Model;
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/Services/ResearchInterpolation.php';

function checkNear(float $a, float $b):void {
    if (!is_finite($a) || abs($a-$b)>1e-7) throw new RuntimeException("$a != $b");
}
foreach ([['power'=>0],['power'=>4.1],['power'=>2.05],['algorithm'=>'other']] as $params) {
    try { Model::parameters($params); throw new RuntimeException('Invalid parameters accepted'); }
    catch (DomainException) {}
}
$pair=[['coordinates'=>[1,0],'value'=>80],['coordinates'=>[2,0],'value'=>170]];
foreach ([1,2,3.1,4] as $power) {
    checkNear(Model::predict([0,0],$pair,Model::parameters(compact('power'))),80+90/(1+2**$power));
}
$sites=[];
for ($i=0;$i<15;$i++) {
    $sites[]=['coordinates'=>[125+.02*($i%5),10+.03*intdiv($i,5)],'value'=>50+($i*13)%71];
}
$point=[125.033,10.024];
$fit=Model::ensemble($sites);
$estimate=Model::predict($point,$sites,$fit);
foreach ($sites as $s) checkNear(Model::predict($s['coordinates'],$sites,$fit),$s['value']);
$rev=array_reverse($sites);
checkNear(Model::predict($point,$rev,Model::ensemble($rev)),$estimate);
foreach ($sites as &$s) $s['value']+=12;
unset($s);
checkNear(Model::predict($point,$sites,Model::ensemble($sites)),$estimate+12);
foreach ([$sites+ [15=>$sites[0]],array_map(fn($s)=>['value'=>5]+$s,$sites)] as $bad) {
    try { Model::ensemble($bad); throw new RuntimeException('Degenerate model accepted'); }
    catch (DomainException) {}
}
echo "IDW analytical checks and EBK invariance, exact-site and rejection checks passed.\n";
