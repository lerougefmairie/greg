<?php
declare(strict_types=1);
require dirname(__DIR__).'/pool-scores.php';
foreach([['V','2',5,5,2],['2','w3',5,2,3],['W3','D2',5,3,2],['V15','12',15,15,12],['0','V',5,0,5]] as [$a,$b,$limit,$sa,$sb]){
 if(fredPoolScorePair($a,$b,$limit)!==['score_a'=>$sa,'score_b'=>$sb])throw new RuntimeException('Conversion des raccourcis');
}
if(fredPoolScorePair('','',5)!==null)throw new RuntimeException('Match vide');
foreach([['W3','3','a'],['V3','D3','a'],['D3','V3','b']] as [$a,$b,$winner])if(fredPoolScorePair($a,$b,5)!==['score_a'=>3,'score_b'=>3,'winner'=>$winner])throw new RuntimeException('Vainqueur explicite à score égal');
foreach([['V','W3'],['V','V'],['W3','4'],['3','3'],['6','0'],['D5','3'],['-1','V'],['abc','V'],['V','']] as [$a,$b]){
 $failed=false;try{fredPoolScorePair($a,$b,5);}catch(InvalidArgumentException $e){$failed=true;}if(!$failed)throw new RuntimeException('Conflit accepté : '.$a.' / '.$b);
}
echo "OK Raccourcis et conflits contrôlés côté serveur\n";
