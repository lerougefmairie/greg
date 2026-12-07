<?php
require __DIR__.'/planning.php';
$before=payload($db,$p1);
fredSavePoolResults($db,1,1,$token,3,$p1,['1-2'=>['score_a'=>'5','score_b'=>'3']]);
ok(payload($db,$p1)['results']['1-2']===['score_a'=>5,'score_b'=>3],'Saisie et stockage des scores');
fails(fn()=>fredSavePoolResults($db,1,1,$token,3,$p1,[]),'Ancien formulaire refusé');
fails(fn()=>fredSavePoolResults($db,1,2,$token,4,$p1,[]),'Scores privés au propriétaire');
fails(fn()=>fredSavePoolResults($db,1,1,$token,4,$p1,['1-2'=>['score_a'=>'3','score_b'=>'3']]),'Égalité refusée');
fails(fn()=>fredSavePoolResults($db,1,1,$token,4,$p1,['1-2'=>['score_a'=>'6','score_b'=>'3']]),'Dépassement des touches refusé');
fails(fn()=>fredSavePoolResults($db,1,1,$token,4,$p1,['1-2'=>['score_a'=>'5','score_b'=>'']]),'Score incomplet refusé');
fails(fn()=>fredSavePoolResults($db,1,1,$token,4,$p1,['9-8'=>['score_a'=>'5','score_b'=>'3']]),'Match inconnu refusé');
ok(payload($db,$p1)['results']['1-2']['score_b']===3,'Erreur conserve les scores');
fredSavePoolResults($db,1,1,$token,4,$p1,['1-2'=>['score_a'=>'','score_b'=>'']]);
ok(payload($db,$p1)['results']===[],'Effacement volontaire des scores');
