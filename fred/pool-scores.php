<?php
declare(strict_types=1);
function fredPoolScoreToken(string $raw,int $limit): ?array {
 $raw=strtoupper(trim($raw));if($raw==='')return null;
 if($raw==='V')return ['score'=>$limit,'winner'=>true,'loser'=>false];
 if(!preg_match('/^([VWD]?)(\d{1,3})$/D',$raw,$m) || (int)$m[2]>$limit)throw new InvalidArgumentException('Score invalide : utilisez 0 à '.$limit.', V ou W suivi du score.');
 return ['score'=>(int)$m[2],'winner'=>in_array($m[1],['V','W'],true),'loser'=>$m[1]==='D'];
}
function fredPoolScorePair(string $left,string $right,int $limit): ?array {
 $a=fredPoolScoreToken($left,$limit);$b=fredPoolScoreToken($right,$limit);
 if($a===null && $b===null)return null;
 if($a===null || $b===null)throw new InvalidArgumentException('Renseignez les deux cases du match, ou laissez-les toutes les deux vides.');
 if($a['winner'] && $b['winner'])throw new InvalidArgumentException('Deux vainqueurs déclarés pour le même match.');
 if($a['score']===$b['score'] && !$a['winner'] && !$b['winner'])throw new InvalidArgumentException('Un match ne peut pas se terminer à égalité.');
 $aWins=$a['score']===$b['score']?$a['winner']:$a['score']>$b['score'];
 if(($a['winner']&&!$aWins)||($b['winner']&&$aWins)||($a['loser']&&$aWins)||($b['loser']&&!$aWins))throw new InvalidArgumentException('Le vainqueur doit avoir plus de touches que son adversaire.');
 $result=['score_a'=>$a['score'],'score_b'=>$b['score']];if($a['score']===$b['score'])$result['winner']=$aWins?'a':'b';return $result;
}
