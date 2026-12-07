<?php
declare(strict_types=1);
require dirname(__DIR__).'/fencers.php';require dirname(__DIR__).'/referees.php';require dirname(__DIR__).'/people-pdf.php';
function checkPdf(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);echo 'OK '.$message.PHP_EOL;}
$records=[];foreach(['inscrits','arbitres'] as $kind){for($i=0;$i<65;$i++){
 $p=['last_name'=>$i===64?'EXCLU ABSENT':'ÉTIENNE-DUPONT '.sprintf('%02d',$i),'first_name'=>'Éléonore Anne-Marie','presence'=>$i===64?'no':'yes','ranking'=>(string)($i+1),'club'=>'Cercle d’escrime de Saint-Maur-des-Fossés','league'=>'Île-de-France','nation'=>'FRA','licence_ffe'=>'123456789012','licence_fie'=>'001234567','level'=>'Formation Départemental'];
 if($kind==='arbitres')$p['club2']='Escrime & Sport <Paris>';
 $records[]=['kind'=>$kind,'payload'=>json_encode($p,JSON_UNESCAPED_UNICODE)];
}}
checkPdf(count(fredPeoplePdfRows($records,'inscrits',true))===64,'Inscrits presents : absents exclus et arbitres ignores');
checkPdf(count(fredPeoplePdfRows($records,'inscrits',false))===65,'Tous les inscrits : absents inclus');
checkPdf(count(fredPeoplePdfRows($records,'arbitres',true))===64,'Arbitres presents filtres');
checkPdf(count(fredPeoplePdfRows($records,'arbitres',false))===65,'Tous les arbitres : absents inclus');
$legacy=[['kind'=>'inscrits','payload'=>'{"last_name":"Ancien","presence":"non"}'],['kind'=>'inscrits','payload'=>'{"last_name":"Present"}']];
checkPdf(count(fredPeoplePdfRows($legacy,'inscrits',true))===1,'Anciennes valeurs de presence normalisees comme dans la page');
$c=['name'=>'Championnat régional - Épreuve de contrôle','competition_date'=>'2027-01-15','location'=>'Aix-en-Provence','weapon'=>'Épée','category'=>'M17','gender'=>'Dames'];
$html=fredPeoplePdfHtml($c,$records,'arbitres',false);
checkPdf(str_contains($html,'Escrime &amp; Sport &lt;Paris&gt;'),'Valeurs echappees dans le PDF');
checkPdf(str_contains(fredPeoplePdfHtml($c,[],'inscrits',true),'Aucune personne'),'Liste vide explicite');
foreach(['inscrits','arbitres'] as $kind)foreach([true,false] as $present){
 $pdf=fredPeoplePdf($c,$records,$kind,$present);$bytes=$pdf->Output('','S');
 checkPdf(str_starts_with($bytes,'%PDF-')&&strlen($bytes)>10000,'PDF valide : '.$kind.' '.($present?'presents':'tous'));
 checkPdf($pdf->page<=3,'Liste compacte de 65 personnes : '.$kind);
 if(isset($argv[1]))file_put_contents(rtrim($argv[1],'/\\').'/'.$kind.'-'.($present?'presents':'tous').'.pdf',$bytes);
}

$allFields=[];foreach(FRED_FENCER_FIELDS as $key=>$label)$allFields[$key]='test';$allFields['presence']='yes';$allFields['ranking']='0';
$columns=fredPeoplePdfColumns([$allFields],'inscrits');checkPdf(array_keys($columns)===array_keys(FRED_FENCER_FIELDS),'Tous les champs renseignes inclus, y compris zero');
$allFields['club']='';$columns=fredPeoplePdfColumns([$allFields],'inscrits');checkPdf(!isset($columns['club'])&&isset($columns['points'])&&isset($columns['birth_date']),'Colonnes entierement vides exclues, autres colonnes conservees');
