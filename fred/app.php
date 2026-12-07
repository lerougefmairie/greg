<?php
// Application Fred : ce fichier est chargé exclusivement par /fred.php.
declare(strict_types=1);
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/Connection.php';
require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/fencers.php';
require_once __DIR__ . '/referees.php';
require_once __DIR__ . '/fencer-import.php';
require_once __DIR__ . '/referee-import.php';
require_once __DIR__ . '/statistics.php';
require_once __DIR__ . '/formula.php';
require_once __DIR__ . '/pools.php';
require_once __DIR__ . '/planning.php';
require_once __DIR__ . '/pool-referees.php';
require_once __DIR__ . '/dns.php';
require_once __DIR__ . '/people-pdf.php';
require_once __DIR__ . '/reports-pdf.php';
require_once __DIR__ . '/pool-ranking.php';
require_once __DIR__ . '/progression.php';
require_once __DIR__ . '/pool-pdf.php';
ini_set('session.use_strict_mode', '1');
session_name('FREDSESSID');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function go(string $url = 'fred.php'): void { header('Location: '.$url, true, 303); exit; }
function field(string $key, int $max = 150): string {
 $value = $_POST[$key] ?? ''; if (!is_string($value) || mb_strlen(trim($value)) > $max) throw new InvalidArgumentException('Un champ est trop long ou invalide.');
 return trim($value);
}
function required(string $key, int $max = 150): string { $v=field($key,$max); if ($v==='') throw new InvalidArgumentException('Merci de renseigner les champs obligatoires.'); return $v; }
function choice(string $key, array $choices): string { $v=required($key); if (!in_array($v,$choices,true)) throw new InvalidArgumentException('Choix invalide.'); return $v; }
function number(string $key, int $min, int $max): int { $v=filter_var(field($key), FILTER_VALIDATE_INT); if ($v===false || $v<$min || $v>$max) throw new InvalidArgumentException('Valeur numérique hors limites : '.$key); return $v; }
function dateValue(string $key): string { $v=required($key,10); $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v); if (!$d || $d->format('Y-m-d')!==$v) throw new InvalidArgumentException('Date invalide.'); return $v; }
function competitionData(): array { return [required('name'),field('location'),dateValue('competition_date'),choice('weapon',['Épée','Fleuret','Sabre']),field('category',40),choice('gender',['Mixte','Dames','Hommes'])]; }
$schemas = [
 'inscrits'=>['title'=>'Inscrits','fields'=>FRED_FENCER_FIELDS],
 'arbitres'=>['title'=>'Arbitres','fields'=>FRED_REFEREE_FIELDS],
 'pistes'=>['title'=>'Pistes','fields'=>['name'=>'Nom / numéro']]
];
$tabs=['configuration'=>'Configuration','inscrits'=>'Inscrits','formule'=>'Formule','arbitres'=>'Arbitres','pistes'=>'Pistes','horaires'=>'Horaires','poules'=>'Poules','classement_poules'=>'Classement Poules','tableaux'=>'Tableaux'];
$tab = is_string($_GET['tab']??null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'configuration';
$id=filter_var($_GET['competition']??0,FILTER_VALIDATE_INT) ?: 0;
$tournaments=[]; $tournament=null; $draft=null;
$tournamentId=filter_var($_GET['tournament']??0,FILTER_VALIDATE_INT) ?: 0;
$newType=is_string($_GET['new']??null) && in_array($_GET['new'],['individual','team','xml'],true) ? $_GET['new'] : '';
$error=''; $dbError=false; $pdo=null; $user=null; $competition=null; $competitions=[]; $records=[];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$notice=$_SESSION['notice']??''; unset($_SESSION['notice']);
try {
 if ($_SERVER['REQUEST_METHOD']==='POST' && (!is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))) throw new InvalidArgumentException('La session du formulaire a expiré. Rechargez la page.');
 if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='logout') { $_SESSION=[]; session_regenerate_id(true); go(); }
 $pdo=createConnexion();
 // Détecter aussi une migration manquante avant d’afficher les formulaires.
 $pdo->query('SELECT id FROM fred_users LIMIT 0');
 if (isset($_SESSION['user_id'])) { $q=$pdo->prepare('SELECT id,name,email FROM fred_users WHERE id=?');$q->execute([$_SESSION['user_id']]);$user=$q->fetch() ?: null; }
 if ($user) {
  $pdo->query('SELECT tournament_id,competition_type,organizer FROM fred_competitions LIMIT 0');
  $q=$pdo->prepare('SELECT * FROM fred_tournaments WHERE user_id=? ORDER BY start_date DESC,id DESC');$q->execute([$user['id']]);$tournaments=$q->fetchAll();
  if($tournamentId>0) $tournament=fredTournament($pdo,(int)$user['id'],$tournamentId);
  if($newType==='xml' && is_string($_GET['draft']??null)) $draft=fredImportDraft($_GET['draft']);
 }
 if ($_SERVER['REQUEST_METHOD']==='POST') {
  $action=field('action',30);
  if (in_array($action,['register','login'],true)) {
   $email=mb_strtolower(required('email',190)); if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Adresse e-mail invalide.');
   $password=$_POST['password']??''; if (!is_string($password) || strlen($password)>72) throw new InvalidArgumentException('Mot de passe trop long (72 octets maximum).');
   if ($action==='register') {
    $name=required('name',100); if (mb_strlen($password)<12) throw new InvalidArgumentException('Choisissez un mot de passe d’au moins 12 caractères.');
    if ($password!==($_POST['password_confirm']??null)) throw new InvalidArgumentException('Les mots de passe ne correspondent pas.');
    try { $q=$pdo->prepare('INSERT INTO fred_users(name,email,password_hash) VALUES(?,?,?)');$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]); }
    catch (PDOException $e) { if ($e->getCode()==='23000') throw new InvalidArgumentException('Impossible de créer ce compte. Si vous êtes déjà inscrit, connectez-vous.'); throw $e; }
    $userId=(int)$pdo->lastInsertId();
   } else {
    $key=hash('sha256',$email.'|'.($_SERVER['REMOTE_ADDR']??''));
    $q=$pdo->prepare('INSERT INTO fred_login_attempts(attempt_key,attempts,last_attempt) VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE attempts=IF(last_attempt < DATE_SUB(NOW(), INTERVAL 15 MINUTE),1,attempts+1),last_attempt=NOW()');$q->execute([$key]);
    $q=$pdo->prepare('SELECT attempts FROM fred_login_attempts WHERE attempt_key=?');$q->execute([$key]);
    if ((int)$q->fetchColumn()>10) throw new InvalidArgumentException('Trop de tentatives. Réessayez dans 15 minutes.');
    $q=$pdo->prepare('SELECT id,password_hash FROM fred_users WHERE email=?');$q->execute([$email]);$found=$q->fetch();
    $valid=password_verify($password,$found['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
    if (!$found || !$valid) throw new InvalidArgumentException('E-mail ou mot de passe incorrect.');
    $userId=(int)$found['id'];$pdo->prepare('DELETE FROM fred_login_attempts WHERE attempt_key=?')->execute([$key]);
   }
   session_regenerate_id(true);unset($_SESSION['fred_import']);$_SESSION['user_id']=$userId;$_SESSION['csrf']=bin2hex(random_bytes(32));go();
  }
  if (!$user) throw new InvalidArgumentException('Connectez-vous pour gérer une compétition.');
  if($action==='delete_tournament'){
   $deleteId=number('tournament_id',1,PHP_INT_MAX);fredTournament($pdo,(int)$user['id'],$deleteId);$pdo->beginTransaction();
   try{$pdo->prepare('UPDATE fred_competitions SET tournament_id=NULL WHERE tournament_id=? AND user_id=?')->execute([$deleteId,$user['id']]);$pdo->prepare('DELETE FROM fred_tournaments WHERE id=? AND user_id=?')->execute([$deleteId,$user['id']]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $_SESSION['notice']='Tournoi supprimé. Les compétitions sont conservées hors tournoi.';go('fred.php?view=tournaments');
  }
  if ($action==='create_tournament' || $action==='save_tournament') {
   $savedId=fredSaveTournament($pdo,(int)$user['id'],$action==='save_tournament'?number('tournament_id',1,PHP_INT_MAX):null);
   $_SESSION['notice']='Tournoi enregistré.';go('fred.php?tournament='.$savedId);
  }
  if ($action==='preview_xml') {
   $file=$_FILES['xml_file']??null;
   if(!is_array($file) || ($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || !is_string($file['tmp_name']??null) || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Sélectionnez un fichier XML valide (5 Mo maximum).');
   if(($file['size']??0)>5*1024*1024) throw new InvalidArgumentException('Le fichier XML dépasse 5 Mo.');
   $source=file_get_contents($file['tmp_name']);if($source===false) throw new InvalidArgumentException('Impossible de lire le fichier XML.');
   $parsed=fredReadXml($source);$token=bin2hex(random_bytes(24));
   $_SESSION['fred_import']=[...$parsed,'token'=>$token,'expires'=>time()+3600];
   go('fred.php?new=xml&draft='.$token.($tournamentId>0?'&tournament='.$tournamentId:''));
  }
  if ($action==='create') {
   $import=null;$mode=choice('creation_mode',['individual','team','xml']);
   if($mode==='xml') $import=fredPrepareXmlImport(fredImportDraft(required('import_token',48)),$_POST);
   $values=fredCompetitionData($pdo,(int)$user['id'],$import['data']['competition_type']??$mode);
   $pdo->beginTransaction();
   try {
    $q=$pdo->prepare('INSERT INTO fred_competitions(name,location,competition_date,weapon,category,gender,organizer,competition_type,tournament_id,user_id) VALUES(?,?,?,?,?,?,?,?,?,?)');$q->execute([...$values,$user['id']]);
    $createdId=(int)$pdo->lastInsertId();
    if($import) {
     $q=$pdo->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)');
     foreach($import['records'] as $record) {
      $payload=$record['payload'];if($record['kind']==='inscrits' && $values[7]==='individual')$payload=fredValidateFencer($payload);
      $q->execute([$createdId,$record['kind'],json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
     }
    }
    $pdo->commit();
   } catch (Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   if($import) unset($_SESSION['fred_import']);
   $_SESSION['notice']=$import?'Compétition créée depuis le XML. Inscrits et arbitres importés.':'Compétition créée. Vous pouvez maintenant la préparer.';go('fred.php?competition='.$createdId);
  }
 }
 if ($user && $id>0) {
  $q=$pdo->prepare('SELECT * FROM fred_competitions WHERE id=? AND user_id=?');$q->execute([$id,$user['id']]);$competition=$q->fetch();
  if (!$competition) { http_response_code(404);throw new InvalidArgumentException('Compétition introuvable ou inaccessible.'); }
  if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='delete_competition'){
   $pdo->beginTransaction();try{$pdo->prepare('DELETE FROM fred_records WHERE competition_id=?')->execute([$id]);$pdo->prepare('DELETE FROM fred_competitions WHERE id=? AND user_id=?')->execute([$id,$user['id']]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $_SESSION['notice']='Compétition supprimée.';go('fred.php?view=competitions');
  }
  if($competition['competition_type']==='individual' && $competition['gender']==='Dames')$tabs['inscrits']='Inscrites';
  if($competition['competition_type']==='team') {
   $schemas['inscrits']=['title'=>'Équipes','fields'=>['name'=>'Nom de l’équipe','club'=>'Club','members'=>'Tireurs (séparés par une virgule)','ranking'=>'Classement initial']];
   $tabs['inscrits']='Équipes';
  }
  $q=$pdo->prepare('SELECT * FROM fred_records WHERE competition_id=? ORDER BY id');$q->execute([$id]);$records=$q->fetchAll();
  if($_SERVER['REQUEST_METHOD']==='GET' && $tab==='poules' && isset($_GET['referee_review']))go('fred.php?competition='.$id.'&tab=arbitres&section=attribution');
  if($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['export_pools'])){
   $mode=$_GET['export_pools'];$poolId=filter_var($_GET['pool_id']??0,FILTER_VALIDATE_INT);
   if($tab!=='poules'||!is_string($mode)||!in_array($mode,['single','upcoming','all'],true)||($mode==='single'&&(!$poolId||$poolId<1)))throw new InvalidArgumentException('Export des poules invalide.');
   $pdf=fredPoolsPdf($competition,$records,$mode,(int)$poolId,$pdo,(int)$user['id']);
   $pdf->Output('fred-poules-'.$mode.'-'.$id.'.pdf',\Mpdf\Output\Destination::INLINE);exit;
  }
  if($_SERVER['REQUEST_METHOD']==='GET' && (isset($_GET['export_stats'])||isset($_GET['export_referees']))){
   if(isset($_GET['export_stats'])){if($tab!=='inscrits')throw new InvalidArgumentException('Export des stats invalide.');$pdf=fredStatisticsPdf($pdo,$competition,$records,(int)$user['id']);$filename='stats';}
   else {if($tab!=='arbitres')throw new InvalidArgumentException('Export des arbitres invalide.');$pdf=fredReportPdf($competition,'Attribution des arbitres',fredRefereeAssignmentsHtml($pdo,$competition,(int)$user['id']));$filename='attribution-arbitres';}
   $pdf->Output('fred-'.$filename.'-'.$id.'.pdf',\Mpdf\Output\Destination::INLINE);exit;
  }
  if($_SERVER['REQUEST_METHOD']==='GET'&&isset($_GET['export_ranking'])){
   if($tab!=='classement_poules')throw new InvalidArgumentException('Export invalide.');$ranking=fredPoolRanking($records);
   $html=fredReportCss().fredReportHeader($competition,'Classement Poules').'<p>'.($ranking['complete']?'Classement complet':'Classement provisoire - probabilites estimees sur 200 simulations').' - '.$ranking['quota'].' places qualificatives'.($ranking['ties']&&$ranking['complete']?' - Departage requis au seuil de qualification':'').'</p>'.fredPoolRankingTable($ranking);
   $pdf=fredReportPdf($competition,'Classement Poules',$html,true);$pdf->Output('fred-classement-poules-'.$id.'.pdf',\Mpdf\Output\Destination::INLINE);exit;
  }
  if($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['export_pdf'])){
   if(!is_string($_GET['export_pdf'])||!in_array($_GET['export_pdf'],['present','all'],true)||!in_array($tab,['inscrits','arbitres'],true)||($tab==='inscrits'&&$competition['competition_type']!=='individual'))throw new InvalidArgumentException('Export PDF invalide.');
   $pdf=fredPeoplePdf($competition,$records,$tab,$_GET['export_pdf']==='present');
   $pdf->Output('fred-'.$tab.'-'.$_GET['export_pdf'].'-'.$id.'.pdf',\Mpdf\Output\Destination::INLINE);exit;
  }
   if ($_SERVER['REQUEST_METHOD']==='POST') {
   $action=field('action',30);
   if($tab==='classement_poules'&&in_array($action,['resolve_pool_tie','create_next_round'],true)){
    $token=required('draw_token',40);$revision=number('draw_revision',0,PHP_INT_MAX);
    if($action==='resolve_pool_tie'){$selected=$_POST['tie_qualified']??[];if(!is_array($selected))throw new InvalidArgumentException('Choix invalide.');fredResolvePoolTie($pdo,$id,(int)$user['id'],$token,$revision,$selected);go('fred.php?competition='.$id.'&tab=classement_poules');}
    $destination=fredCreateNextRound($pdo,$id,(int)$user['id'],$token,$revision);go('fred.php?competition='.$id.'&tab='.$destination);
   }
   if($tab==='tableaux'&&$action==='save_bracket_score'){
    fredSaveBracketScore($pdo,$id,(int)$user['id'],number('bracket_revision',0,PHP_INT_MAX),number('bracket_round',0,20),number('bracket_match',0,2000),number('score_a',0,45),number('score_b',0,45),field('bracket_group',64)?:'main');go('fred.php?competition='.$id.'&tab=tableaux');
   }
   if(in_array($tab,['poules','classement_poules'],true))foreach($records as $record)if($record['kind']==='bracket')throw new InvalidArgumentException('Les poules sont verrouillees : le tableau a deja ete cree.');
   if($tab==='pistes' && in_array($action,['add','add_track_range','delete'],true)){
    if($action==='delete'){fredDeleteTrack($pdo,$id,(int)$user['id'],number('record_id',1,PHP_INT_MAX));$_SESSION['notice']='Piste supprimée.';}
    else{if($action==='add')$names=[required('name')];else{$from=number('track_from',0,9999);$to=number('track_to',0,9999);if($to<$from || $to-$from>=200)throw new InvalidArgumentException('Choisissez une plage croissante de 200 pistes maximum.');$names=array_map('strval',range($from,$to));}$_SESSION['notice']=fredAddTracks($pdo,$id,(int)$user['id'],$names);}
    go('fred.php?competition='.$id.'&tab=pistes');
   }
   if($tab==='horaires' && $action==='schedule_round'){
    $tracks=$_POST['tracks']??[];if(!is_array($tracks))throw new InvalidArgumentException('Sélection de pistes invalide.');
    $_SESSION['notice']=fredScheduleRound($pdo,$id,(int)$user['id'],required('draw_token',40),number('draw_revision',0,PHP_INT_MAX),required('start',16),number('duration',1,1440),$tracks);go('fred.php?competition='.$id.'&tab=horaires');
   }
   if($tab==='poules' && $action==='set_pool_status'){
    if(field('member_status',3)==='DNS')throw new InvalidArgumentException('Le statut DNS se sélectionne uniquement depuis la liste des poules.');
    fredSetPoolStatus($pdo,$id,(int)$user['id'],required('draw_token',40),number('draw_revision',0,PHP_INT_MAX),number('pool_id',1,PHP_INT_MAX),number('member_id',1,PHP_INT_MAX),field('member_status',3));
    go('fred.php?competition='.$id.'&tab=poules&open_pool='.number('pool_id',1,PHP_INT_MAX));
   }
   if($tab==='poules' && $action==='save_pool_results'){
    $scores=$_POST['scores']??null;if(!is_array($scores))throw new InvalidArgumentException('Résultats invalides.');
    fredSavePoolResults($pdo,$id,(int)$user['id'],required('draw_token',40),number('draw_revision',0,PHP_INT_MAX),number('pool_id',1,PHP_INT_MAX),$scores);
    $_SESSION['notice']='Résultats de la poule enregistrés.';go('fred.php?competition='.$id.'&tab=poules');
   }
   if($tab==='poules' && in_array($action,['pool_dns','balance_dns','reinstate_dns'],true)){
    $token=required('draw_token',40);$revision=number('draw_revision',0,PHP_INT_MAX);
    if($action==='pool_dns'){$_SESSION['balance_pool']=fredSetPoolDns($pdo,$id,(int)$user['id'],$token,$revision,number('member_id',1,PHP_INT_MAX));$_SESSION['notice']='DNS enregistré. L’ordre des matchs a été recalculé.';}
    elseif($action==='reinstate_dns'){fredReinstatePoolDns($pdo,$id,(int)$user['id'],$token,$revision,number('member_id',1,PHP_INT_MAX));$_SESSION['notice']='Participant réintégré et présence mise à Oui.';}
    else{fredBalanceDns($pdo,$id,(int)$user['id'],$token,$revision,number('pool_id',1,PHP_INT_MAX),number('member_id',1,PHP_INT_MAX));$_SESSION['notice']='Poules rééquilibrées. L’ordre prévu a été conservé lorsque les décalages le permettent.';}
    go('fred.php?competition='.$id.'&tab=poules');
   }
   if(in_array($tab,['poules','arbitres'],true) && in_array($action,['clear_round_referees','move_round_referee'],true)){
    $token=required('draw_token',40);$revision=number('draw_revision',0,PHP_INT_MAX);
    if($action==='clear_round_referees')fredClearRoundReferees($pdo,$id,(int)$user['id'],$token,$revision);
    else fredMoveRoundReferee($pdo,$id,(int)$user['id'],$token,$revision,number('source_pool',0,PHP_INT_MAX),number('destination_pool',0,PHP_INT_MAX),required('referee_key',64),field('exchange_ref',64),($_POST['referee_override']??'')==='1');
    go('fred.php?competition='.$id.'&tab=arbitres&section=attribution');
   }
   if(in_array($tab,['poules','arbitres'],true) && $action==='assign_referees_round'){
    $selected=$_POST['selected_refs']??[];$forced=$_POST['forced_refs']??[];if(!is_array($selected)||!is_array($forced))throw new InvalidArgumentException('Sélection d’arbitres invalide.');
    fredAssignRefereesRound($pdo,$id,(int)$user['id'],required('draw_token',40),number('draw_revision',0,PHP_INT_MAX),number('referee_count',1,5),$selected,$forced);
    go('fred.php?competition='.$id.'&tab=arbitres&section=attribution');
   }
   if($tab==='poules' && $action==='swap_pool_referees'){
    fredExchangePoolReferee($pdo,$id,(int)$user['id'],required('draw_token',40),number('draw_revision',0,PHP_INT_MAX),number('pool_id',1,PHP_INT_MAX),required('source_ref',64),required('target_ref',64),($_POST['referee_override']??'')==='1');
    go('fred.php?competition='.$id.'&tab=poules');
   }
   if($tab==='poules' && in_array($action,['assign_pool','move_pool_member'],true)){
    $token=required('draw_token',40);$revision=number('draw_revision',0,PHP_INT_MAX);
    if($action==='assign_pool'){
     $refs=$_POST['pool_referees']??null;if($refs!==null&&!is_array($refs))throw new InvalidArgumentException('Sélection d’arbitres invalide.');
     fredAssignPool($pdo,$id,(int)$user['id'],$token,$revision,number('pool_id',1,PHP_INT_MAX),field('track'),field('start',16),number('duration',1,1440),isset($_POST['edit_referees'])?($refs??[]):null,($_POST['referee_override']??'')==='1');
    }
    else fredMovePoolMember($pdo,$id,(int)$user['id'],$token,$revision,number('member_id',1,PHP_INT_MAX),number('destination',1,PHP_INT_MAX),number('exchange',0,PHP_INT_MAX));
    $_SESSION['notice']='Modification enregistrée.';go('fred.php?competition='.$id.'&tab=poules');
   }
   if(in_array($action,['generate_pools','regenerate_pools'],true) && $tab==='poules'){
    fredSaveFirstPools($pdo,$id,(int)$user['id'],$action==='regenerate_pools',$action==='regenerate_pools'?required('draw_token',40):'',isset($_POST['draw_revision'])?number('draw_revision',0,PHP_INT_MAX):0);
    $_SESSION['notice']='Le premier tour de poules a été généré et enregistré.';go('fred.php?competition='.$id.'&tab=poules');
   }
   if(in_array($action,['all_absent','all_present','set_presence'],true) && ($tab==='arbitres' || ($tab==='inscrits' && $competition['competition_type']==='individual'))) {
    $args=[$id,$tab];$sql='SELECT id,payload FROM fred_records WHERE competition_id=? AND kind=?';
    if($action==='set_presence'){$sql.=' AND id=?';$args[]=number('record_id',1,PHP_INT_MAX);}
    $q=$pdo->prepare($sql);$q->execute($args);$updates=$q->fetchAll();if($action==='set_presence' && !$updates)throw new InvalidArgumentException('Tireur introuvable.');
    $presence=$action==='all_absent'?'no':($action==='all_present'?'yes':choice('presence',['yes','no']));
    $pdo->beginTransaction();try{foreach($updates as $r){$payload=json_decode($r['payload'],true)?:[];$payload['presence']=$presence;$pdo->prepare('UPDATE fred_records SET payload=? WHERE id=? AND competition_id=?')->execute([json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$r['id'],$id]);}$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    if(($_POST['_ajax']??'')==='1'){header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>true,'presence'=>$presence]);exit;}
    $_SESSION['notice']='Présence mise à jour.';go('fred.php?competition='.$id.'&tab='.$tab);
   }
   if(in_array($action,['import_one','import_all','import_general'],true) && $tab==='arbitres'){
    $_SESSION['notice']=fredCopyReferees($pdo,$competition,(int)$user['id'],['import_one'=>'one','import_all'=>'all','import_general'=>'general'][$action]);go('fred.php?competition='.$id.'&tab=arbitres');
   }
   if(in_array($action,['import_one','import_all','import_general'],true) && $tab==='inscrits' && $competition['competition_type']==='individual') {
    $_SESSION['notice']=fredCopyFencers($pdo,$competition,(int)$user['id'],['import_one'=>'one','import_all'=>'all','import_general'=>'general'][$action]);go('fred.php?competition='.$id.'&tab=inscrits');
   }
   if ($action==='configure') { $q=$pdo->prepare('UPDATE fred_competitions SET name=?,location=?,competition_date=?,weapon=?,category=?,gender=?,organizer=?,competition_type=?,tournament_id=? WHERE id=? AND user_id=?');$q->execute([...fredCompetitionData($pdo,(int)$user['id'],$competition['competition_type']),$id,$user['id']]); }
   elseif ($action==='formula') {
    if(($_POST['formula_version']??'')==='2'){$settings=fredValidateFormula($_POST);}else{
    $settings=['pool_size'=>number('pool_size',3,12),'qualified_percent'=>number('qualified_percent',1,100),'pool_touches'=>number('pool_touches',1,45),'table_touches'=>number('table_touches',1,45),'notes'=>field('notes',2000)];}

    $pdo->prepare('UPDATE fred_competitions SET settings=? WHERE id=? AND user_id=?')->execute([json_encode($settings,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$id,$user['id']]);
   } elseif ($action==='add' && isset($schemas[$tab])) {
    if($tab==='arbitres')$payload=fredRefereePost();
    elseif($tab==='inscrits' && $competition['competition_type']==='individual')$payload=fredFencerPost();
    else {$payload=[];foreach ($schemas[$tab]['fields'] as $key=>$label) $payload[$key]=$key===array_key_first($schemas[$tab]['fields']) ? required($key) : field($key,$key==='members'?2000:150);}
    if ($tab==='horaires' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$payload['time'])) throw new InvalidArgumentException('Heure invalide.');
    if ($tab==='inscrits' && $payload['ranking']!=='' && (!ctype_digit($payload['ranking']) || (int)$payload['ranking']<1)) throw new InvalidArgumentException('Le classement doit être un entier positif.');
    $pdo->prepare('INSERT INTO fred_records(competition_id,kind,payload) VALUES(?,?,?)')->execute([$id,$tab,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
   } elseif(($action==='save_referee' && $tab==='arbitres') || ($action==='save_fencer' && $tab==='inscrits' && $competition['competition_type']==='individual')) {
    $recordId=number('record_id',1,PHP_INT_MAX);$q=$pdo->prepare('SELECT payload FROM fred_records WHERE id=? AND competition_id=? AND kind=?');$q->execute([$recordId,$id,$tab]);$stored=$q->fetch();
    if(!$stored)throw new InvalidArgumentException('Tireur introuvable ou inaccessible.');
    $payload=$tab==='arbitres'?fredRefereePost(json_decode($stored['payload'],true)?:[]):fredFencerPost(json_decode($stored['payload'],true)?:[]);
    $pdo->prepare('UPDATE fred_records SET payload=? WHERE id=? AND competition_id=? AND kind=?')->execute([json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$recordId,$id,$tab]);   } elseif ($action==='delete' && isset($schemas[$tab])) {
    $pdo->prepare('DELETE FROM fred_records WHERE id=? AND competition_id=? AND kind=?')->execute([number('record_id',1,PHP_INT_MAX),$id,$tab]);
   } else throw new InvalidArgumentException('Action inconnue.');
   $_SESSION['notice']='Modifications enregistrées.';go('fred.php?competition='.$id.'&tab='.$tab);
  }

 }
 if ($user) { $q=$pdo->prepare('SELECT * FROM fred_competitions WHERE user_id=? ORDER BY competition_date DESC,id DESC');$q->execute([$user['id']]);$competitions=$q->fetchAll(); }
} catch (FredRefereeConfirmation $e) { $refereeConfirmation=['message'=>$e->getMessage(),'fields'=>$_POST]; }
catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
catch (PDOException $e) { error_log('Fred database: '.$e->getMessage());$dbError=true;$error='Fred ne peut pas accéder à ses données. Vérifiez la connexion et les migrations SQL 001 et 002 de Fred.';http_response_code(503); }
if($user && $newType==='xml' && $draft===null && is_string($_POST['import_token']??null)) {
 try {$draft=fredImportDraft($_POST['import_token']);} catch(InvalidArgumentException $e) {}
}
if(($_POST['_ajax']??'')==='1'){http_response_code($dbError?503:400);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>$error?:'Action impossible.']);exit;}
ob_start();require __DIR__.'/accueil.php';$page=ob_get_clean();
$page=preg_replace_callback('/<div class="alert\s+alert-([a-z]+)"[^>]*>(.*?)<\/div>/s',static fn($m)=>'<template data-popup="'.htmlspecialchars($m[1],ENT_QUOTES,'UTF-8').'">'.$m[2].'</template>',$page);
if($competition && $competition['competition_type']==='individual' && $competition['gender']==='Dames')$page=strtr($page,[
 'Importer tous les inscrits'=>'Importer toutes les inscrites','Importer les inscrits'=>'Importer les inscrites','les inscrits'=>'les inscrites','un inscrit'=>'une inscrite','inscrit(s)'=>'inscrite(s)',
 'Enregistrer le tireur'=>'Enregistrer la tireuse','Ajouter le tireur'=>'Ajouter la tireuse','Modifier le tireur'=>'Modifier la tireuse','Aucun tireur inscrit'=>'Aucune tireuse inscrite','Tireur (100'=>'Tireuse (100']);
echo $page;
