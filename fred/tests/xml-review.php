<?php
declare(strict_types=1);
require dirname(__DIR__).'/domain.php';
function reviewCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
function reviewFails(callable $fn,string $label):void{$failed=false;try{$fn();}catch(InvalidArgumentException $e){$failed=true;}reviewCheck($failed,$label);}
$draft=fredReadXml('<CompetitionIndividuelle Sexe="M"><Tireurs><Tireur ID="1" Nom="Test" Prenom="Paul" Classement="5" Ranking="5"/><Tireur ID="2" Nom="" Prenom="" Club="Club test" Classement="7"/></Tireurs><Phases><TourDePoules><Tireur REF="1" RangInitial="12"/><Tireur REF="2" RangInitial="15"/></TourDePoules></Phases></CompetitionIndividuelle>');
reviewCheck(count($draft['ignored_rows'])===1 && $draft['ignored_rows'][0]['payload']['club']==='Club test','Ligne ignorée conservée pour correction');
reviewCheck($draft['records'][0]['payload']['ranking']==='5','Classement fusionné par défaut');
reviewFails(fn()=>fredPrepareXmlImport($draft,[]),'Choix obligatoire si plusieurs classements');
reviewCheck(fredPrepareXmlImport($draft,['xml_ranking'=>'Classement'])['records'][0]['payload']['ranking']==='5','Choix Classement');
reviewCheck(fredPrepareXmlImport($draft,['xml_ranking'=>'RangInitial'])['records'][0]['payload']['ranking']==='12','Choix RangInitial');
reviewFails(fn()=>fredPrepareXmlImport($draft,['xml_ranking'=>'Autre']),'Source inconnue refusée');
$post=['xml_ranking'=>'Classement','xml_ignored'=>[0=>['include'=>'1','last_name'=>'Dupont','first_name'=>'Émile','sex'=>'M']]];
$ready=fredPrepareXmlImport($draft,$post);
reviewCheck(count($ready['records'])===2 && $ready['records'][1]['payload']['ranking']==='7' && $ready['records'][1]['payload']['first_name']==='Émile','Correction manuelle et classement conservés');
$post['xml_ignored'][0]['first_name']='';reviewFails(fn()=>fredPrepareXmlImport($draft,$post),'Fiche cochée incomplète refusée');
$post['xml_ignored'][0]['include']='';reviewCheck(count(fredPrepareXmlImport($draft,$post)['records'])===1,'Fiche non cochée ignorée');
reviewCheck(count($draft['records'])===1,'Brouillon original intact après erreur');
function h($value):string{return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
$_POST=[];ob_start();require dirname(__DIR__).'/xml-review-view.php';$html=ob_get_clean();
reviewCheck(str_contains($html,'name="xml_ranking"') && str_contains($html,'Rang initial (première phase)'),'Choix du classement affiché');
reviewCheck(str_contains($html,'Club test') && str_contains($html,'ID 2') && str_contains($html,'Compléter et importer'),'Ligne ignorée et saisie manuelle affichées');
$base='<Tireurs><Tireur ID="1" Nom="Test" Prenom="Paul" Classement="" Ranking="9"/><Tireur ID="2" Nom="Test" Prenom="Alex" Classement="4" Ranking=""/></Tireurs>';
$simple=fredReadXml('<CompetitionIndividuelle Sexe="M">'.$base.'</CompetitionIndividuelle>');
reviewCheck($simple['ranking_fields']===['Classement'],'Classement et Ranking ne créent pas deux options');
reviewCheck(array_column(array_column($simple['records'],'payload'),'ranking')===['9','4'],'Repli sur le champ non vide pour chaque participant');
reviewCheck(count(fredPrepareXmlImport($simple,[])['records'])===2,'Sans première phase : import sans choix');
$later=fredReadXml('<CompetitionIndividuelle Sexe="M">'.$base.'<Phases><TourDePoules/><TourDePoules><Tireur REF="1" RangInitial="2"/></TourDePoules></Phases></CompetitionIndividuelle>');
reviewCheck($later['ranking_fields']===['Classement'],'RangInitial d’une phase suivante ignoré');
$partial=fredReadXml('<CompetitionIndividuelle Sexe="M">'.$base.'<Phases><TourDePoules><Tireur REF="1" RangInitial="2"/></TourDePoules><TourDePoules><Tireur REF="2" RangInitial="1"/></TourDePoules></Phases></CompetitionIndividuelle>');
$chosen=fredPrepareXmlImport($partial,['xml_ranking'=>'RangInitial']);
reviewCheck(array_column(array_column($chosen['records'],'payload'),'ranking')===['2',''],'Première phase reliée par REF, absent sans classement et sans repli');
$post['xml_ignored'][0]['include']='1';$post['xml_ignored'][0]['first_name']='Émile';$post['xml_ranking']='RangInitial';
reviewCheck(fredPrepareXmlImport($draft,$post)['records'][1]['payload']['ranking']==='15','Fiche complétée : rang de première phase conservé');
$empty=fredReadXml('<CompetitionIndividuelle Sexe="M">'.$base.'<Phases><TourDePoules><Tireur REF="1" RangInitial=""/><Tireur REF="2" RangInitial="0"/></TourDePoules></Phases></CompetitionIndividuelle>');
reviewCheck($empty['ranking_fields']===['Classement'],'Pas de choix si les rangs de première phase sont inutilisables');
$_POST=[];$draft=$simple;ob_start();require dirname(__DIR__).'/xml-review-view.php';$html=ob_get_clean();
reviewCheck(!str_contains($html,'name="xml_ranking"'),'Sélecteur masqué sans rang de première phase');
