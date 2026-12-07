<?php
declare(strict_types=1);
require_once __DIR__ . '/fencers.php';
require_once __DIR__ . '/referees.php';
const FRED_CATEGORIES = ['M7','M9','M11','M13','M15','M17','M20','M23','Seniors','Vétérans','V1','V2','V3','V4','Toutes catégories'];
function fredTournament(PDO $db, int $owner, int $id): array {
 $q=$db->prepare('SELECT * FROM fred_tournaments WHERE id=? AND user_id=?');$q->execute([$id,$owner]);$t=$q->fetch();
 if (!$t) throw new InvalidArgumentException('Tournoi introuvable ou inaccessible.');return $t;
}
function fredTournamentId(PDO $db,int $owner,string $date): ?int {
 $raw=field('tournament_id',20);if($raw==='') return null;
 $id=filter_var($raw,FILTER_VALIDATE_INT);if($id===false || $id<1) throw new InvalidArgumentException('Tournoi invalide.');
 $t=fredTournament($db,$owner,$id);
 if($date<$t['start_date'] || $date>$t['end_date']) throw new InvalidArgumentException('La date de la compétition doit être comprise dans la période du tournoi.');
 return $id;
}
function fredCompetitionData(PDO $db,int $owner,?string $fixedType=null): array {
 $base=competitionData();
 // Conserver les catégories déjà présentes, même si elles ne font pas partie des suggestions.
 if($base[4]==='') throw new InvalidArgumentException('Choisissez une catégorie.');
 $type=$fixedType ?? choice('competition_type',['individual','team']);
 return [...$base,field('organizer'),$type,fredTournamentId($db,$owner,$base[2])];
}
function fredSaveTournament(PDO $db,int $owner,?int $id=null): int {
 $name=required('name');$start=dateValue('start_date');$end=dateValue('end_date');$location=required('location');
 if($end<$start) throw new InvalidArgumentException('La fin du tournoi doit être postérieure ou égale à son début.');
 if($id!==null) {
  fredTournament($db,$owner,$id);
  $q=$db->prepare('SELECT COUNT(*) FROM fred_competitions WHERE tournament_id=? AND user_id=? AND (competition_date<? OR competition_date>?)');$q->execute([$id,$owner,$start,$end]);
  if((int)$q->fetchColumn()>0) throw new InvalidArgumentException('Cette période exclurait une compétition déjà rattachée au tournoi. Modifiez d’abord sa date ou son rattachement.');
  $db->prepare('UPDATE fred_tournaments SET name=?,start_date=?,end_date=?,location=? WHERE id=? AND user_id=?')->execute([$name,$start,$end,$location,$id,$owner]);return $id;
 }
 $db->prepare('INSERT INTO fred_tournaments(name,start_date,end_date,location,user_id) VALUES(?,?,?,?,?)')->execute([$name,$start,$end,$location,$owner]);return (int)$db->lastInsertId();
}
/** Lecture limitée aux métadonnées, inscrits et arbitres ; aucune résolution d’entité. */
function fredReadXml(string $source): array {
 if(strlen($source)>5*1024*1024 || str_contains($source,"\0") || preg_match('/<!ENTITY|<!DOCTYPE[^>]*(?:\[|\bSYSTEM\b|\bPUBLIC\b)/i',$source)) throw new InvalidArgumentException('XML refusé : fichier trop volumineux ou déclaration externe/interne non autorisée.');
 if(mb_check_encoding($source,'UTF-8')) $source=preg_replace('/\A(\xEF\xBB\xBF)?(<\?xml\b[^?]*\bencoding\s*=\s*["\x27])(?:iso-8859-1|windows-1252)(["\x27])/i','${1}${2}UTF-8${3}',$source);
 $previous=libxml_use_internal_errors(true);
 try { $xml=simplexml_load_string($source,SimpleXMLElement::class,LIBXML_NONET);if(!$xml) throw new InvalidArgumentException('Le fichier XML est invalide.'); }
 finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
 if(!in_array($xml->getName(),['CompetitionIndividuelle','CompetitionParEquipes','BaseCompetitionIndividuelle','BaseCompetitionParEquipes'],true)) throw new InvalidArgumentException('Format non reconnu : utilisez un XML de compétition ou de base de compétition, individuel ou par équipes.');
 $base=str_starts_with($xml->getName(),'BaseCompetition');
 $team=in_array($xml->getName(),['CompetitionParEquipes','BaseCompetitionParEquipes'],true);$a=$xml->attributes();
 $weapons=['E'=>'Épée','F'=>'Fleuret','S'=>'Sabre','Épée'=>'Épée','Fleuret'=>'Fleuret','Sabre'=>'Sabre'];
 $sexes=['M'=>'Hommes','F'=>'Dames','X'=>'Mixte','Mixte'=>'Mixte'];
 $category=(string)($a['Categorie']??'');$category=['S'=>'Seniors','J'=>'M20','C'=>'M17','V'=>'Vétérans'][$category]??$category;
 $date='';foreach(['!d.m.Y','!Y-m-d','!d/m/Y'] as $format){$d=DateTimeImmutable::createFromFormat($format,(string)($a['Date']??''));if($d && $d->format(substr($format,1))===(string)$a['Date']){$date=$d->format('Y-m-d');break;}}
 $data=['name'=>trim((string)($a['TitreLong']??'')) ?: trim((string)($a['TitreCourt']??'')), 'location'=>trim((string)($a['Lieu']??'')) ?: trim((string)($a['Ville']??'')), 'organizer'=>(string)($a['Organisateur']??''),'competition_date'=>$date,'weapon'=>$weapons[(string)($a['Arme']??'')]??'','category'=>$category,'gender'=>$sexes[(string)($a['Sexe']??'')]??'','competition_type'=>$team?'team':'individual'];
 foreach($data as $value) if(mb_strlen($value)>150) throw new InvalidArgumentException('Un champ du XML dépasse la longueur autorisée.');
 if(mb_strlen($category)>40) throw new InvalidArgumentException('La catégorie du XML dépasse 40 caractères.');
  $records=[];$nodes=$team ? $xml->xpath('./Equipes/Equipe') : $xml->xpath('./Tireurs/Tireur');
 $referees=$xml->xpath('./Arbitres/Arbitre')?:[];
 if(count($nodes?:[])+count($referees)>5000) throw new InvalidArgumentException('Le XML dépasse la limite de 5 000 inscrits et arbitres.');
 $ignored=0;$ignoredRows=[];$rankingFields=['Classement'=>true];$phaseRanks=[];
 // Les références de la première phase renvoient aux ID des inscrits.
 $firstPhase=($xml->xpath('./Phases/*[1]')?:[])[0]??null;
 if($firstPhase){
  $phaseNodes=$firstPhase->xpath($team?'./Equipe | ./Equipes/Equipe':'./Tireur | ./Tireurs/Tireur')?:[];
  foreach($phaseNodes as $participant){$ref=trim((string)$participant['REF']);$raw=trim((string)$participant['RangInitial']);if($ref!=='' && ctype_digit($raw) && (int)$raw>0)$phaseRanks[$ref]=$raw;}
 }
 $athletes=[];foreach($xml->xpath('./Tireurs/Tireur')?:[] as $athlete){$athletes[(string)$athlete['ID']]=$athlete;}
 foreach($nodes?:[] as $node) {
  $v=$node->attributes();$rank='';
  foreach(['Classement','Ranking'] as $field){$raw=trim((string)($v[$field]??''));if(ctype_digit($raw) && (int)$raw>0){$rank=$raw;break;}}
  $ranks=['Classement'=>$rank,'RangInitial'=>$phaseRanks[(string)($v['ID']??'')]??''];
  if($ranks['RangInitial']!=='')$rankingFields['RangInitial']=true;
  $skip=!$team && trim((string)($v['Nom']??''))==='' && trim((string)($v['Prenom']??''))==='';
  if($rank!=='' && (!ctype_digit($rank) || (int)$rank<1)) $rank='';
  if($team){$members=[];foreach($node->Tireur as $member){if(isset($member['REF'])) $member=$athletes[(string)$member['REF']]??$member;$memberName=trim((string)$member['Nom'].' '.(string)$member['Prenom']);if($memberName!=='')$members[]=$memberName;} $payload=['name'=>(string)($v['Nom']??$v['Club']??''),'club'=>(string)($v['Club']??''),'members'=>implode(', ',$members),'ranking'=>$rank];}
  else $payload=['last_name'=>(string)($v['Nom']??''),'first_name'=>(string)($v['Prenom']??''),'club'=>(string)($v['Club']??''),'licence'=>(string)($v['Licence']??$v['LicenceNat']??''),'ranking'=>$rank];
  $payload += ['source_id'=>(string)($v['ID']??''),'nation'=>(string)($v['Nation']??''),'birth_date'=>(string)($v['DateNaissance']??''),'handedness'=>(string)($v['Lateralite']??''),'points'=>(string)($v['Points']??''),'sex'=>(string)($v['Sexe']??'')];
  if(!$team) {
   $international=(string)($a['Domaine']??'')==='I' || in_array((string)($a['Championnat']??''),['FIE','EFC'],true);
   $generic=(string)($v['Licence']??'');
   $payload['licence_ffe']=(string)($v['LicenceFFE']??$v['LicenceNat']??$v['LicenceNationale']??($international?'':$generic));
   $payload['licence_fie']=(string)($v['LicenceFIE']??$v['LicenceFie']??$v['LicenceInternationale']??($international?$generic:''));
   $payload['series']=str_replace('Série','Serie',(string)($v['Serie']??$v['Series']??''));
   $payload['league']=(string)($v['Ligue']??'');$payload['presence']='yes';
   if($payload['sex']==='' && in_array((string)($a['Sexe']??''),['M','F'],true))$payload['sex']=(string)$a['Sexe'];
   $payload=$skip?fredFencerDefaults($payload):fredValidateFencer($payload);
  }
  if($skip){$ignored++;$ignoredRows[]=['payload'=>$payload,'rankings'=>$ranks];continue;}
  if(trim((string)reset($payload))==='') throw new InvalidArgumentException('Un inscrit du XML ne possède pas de nom.');
  $records[]=['kind'=>'inscrits','payload'=>$payload,'rankings'=>$ranks];
 }
 foreach($referees as $node){$v=$node->attributes();$international=(string)($a['Domaine']??'')==='I' || in_array((string)($a['Championnat']??''),['FIE','EFC'],true);
 $p=['last_name'=>(string)($v['Nom']??''),'first_name'=>(string)($v['Prenom']??''),'presence'=>'yes','sex'=>(string)($v['Sexe']??''),'level'=>(string)($v['Niveau']??''),'birth_date'=>(string)($v['DateNaissance']??''),'licence_fie'=>(string)($v['LicenceFIE']??($international?($v['Licence']??''):'')),'licence_ffe'=>(string)($v['LicenceNat']??$v['LicenceFFE']??($international?'':($v['Licence']??''))),'club'=>(string)($v['Club']??''),'club2'=>(string)($v['Club2']??''),'league'=>(string)($v['Ligue']??''),'league2'=>(string)($v['Ligue2']??''),'nation'=>(string)($v['Nation']??''),'nation2'=>(string)($v['Nation2']??''),'nation3'=>(string)($v['Nation3']??'')];
 $p['level']=fredXmlRefereeLevel((string)($v['Niveau']??''),(string)($v['Categorie']??''));
 $records[]=['kind'=>'arbitres','payload'=>fredRefereeDefaults($p)];}
 if(count($records)>5000) throw new InvalidArgumentException('Le XML dépasse la limite de 5 000 inscrits et arbitres.');
 foreach($records as $record) foreach($record['payload'] as $key=>$v) if(mb_strlen($v)>($key==='members'?2000:150)) throw new InvalidArgumentException('Un champ d’inscrit ou d’arbitre du XML est trop long.');
 $warnings=[];if($ignored>0)$warnings[]=$ignored.' fiche(s) de tireur ignorée(s) : nom et prénom manquants.';
 $coaches=count($xml->xpath('./Coaches/Coach')?:[]);
 if($coaches>0) $warnings[]=$coaches.' entraîneur(s) présent(s) dans le XML : non importés à cette étape.';
 return ['data'=>$data,'records'=>$records,'warnings'=>$warnings,'ignored_rows'=>$ignoredRows,'ranking_fields'=>array_keys($rankingFields)];
}
function fredPrepareXmlImport(array $draft,array $post): array {
 $fields=$draft['ranking_fields']??[];$selected=$post['xml_ranking']??null;
 if(count($fields)>1 && $selected===null)throw new InvalidArgumentException('Choisissez le classement à importer.');
 if($selected!==null && (!is_string($selected)||!in_array($selected,$fields,true)))throw new InvalidArgumentException('Source du classement invalide.');
 foreach($draft['records'] as &$record)if($selected!==null && isset($record['rankings']))$record['payload']['ranking']=$record['rankings'][$selected]??'';
 unset($record);
 $manual=$post['xml_ignored']??[];if(!is_array($manual))throw new InvalidArgumentException('Fiches à compléter invalides.');
 foreach($manual as $index=>$entry){
  if(!isset($draft['ignored_rows'][$index])||!is_array($entry))throw new InvalidArgumentException('Fiche ignorée inconnue.');
  if(($entry['include']??'')!=='1')continue;
  $row=$draft['ignored_rows'][$index];$payload=$row['payload'];
  foreach(['last_name','first_name','sex'] as $key){if(!is_string($entry[$key]??null))throw new InvalidArgumentException('Complétez le nom, le prénom et le sexe de la fiche.');$payload[$key]=$entry[$key];}
  if($selected!==null)$payload['ranking']=$row['rankings'][$selected]??'';
  $draft['records'][]=['kind'=>'inscrits','payload'=>fredValidateFencer($payload)];
 }
 return $draft;
}
function fredImportDraft(string $token): array {
 $draft=$_SESSION['fred_import']??null;
 if(!is_array($draft) || !hash_equals($draft['token'],$token) || $draft['expires']<time()) throw new InvalidArgumentException('L’import a expiré. Sélectionnez à nouveau le fichier XML.');
 return $draft;
}
