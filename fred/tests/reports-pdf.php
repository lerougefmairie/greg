<?php
declare(strict_types=1);
require __DIR__.'/pool-referees.php';
require dirname(__DIR__).'/statistics.php';require dirname(__DIR__).'/people-pdf.php';require dirname(__DIR__).'/reports-pdf.php';
$db->exec("ALTER TABLE fred_competitions ADD COLUMN competition_type TEXT DEFAULT 'individual'");
$competition=$db->query('SELECT * FROM fred_competitions WHERE id=9')->fetch();
record($db,9,'arbitres',['last_name'=>'ABSENT UNIQUE','first_name'=>'Test','presence'=>'no']);
$catalog=fredPoolRefereeCatalog($db,$competition,1);$present=array_values(array_filter($catalog,static fn($r)=>$r['present']));
$p=payload($db,$swapPools[0]);$p['referees']=[$present[0]];fredPlanWrite($db,9,$swapPools[0],$p);
record($db,9,'inscrits',['last_name'=>'MARTIN','first_name'=>'Alice','club'=>'CABRIES','nation'=>'FRA','presence'=>'yes','sex'=>'F']);
record($db,9,'inscrits',['last_name'=>'DUPONT','first_name'=>'Alex','club'=>'AIX','nation'=>'FRA','presence'=>'no','sex'=>'M']);
$records=$db->query('SELECT * FROM fred_records WHERE competition_id=9')->fetchAll();
$html=fredRefereeAssignmentsHtml($db,$competition,1);
ok(str_contains($html,'Libre')&&str_contains($html,'09:00')&&str_contains($html,'Attribué'),'Rapport des arbitres : libres, pistes et horaires attribues');
ok(str_contains($html,'Absent - sans affectation'),'Arbitre absent distingue des libres');
$assignments=fredReportPdf($competition,'Attribution des arbitres',$html);ok($assignments->page===1,'Attribution des arbitres sur une page');
$stats=fredStatisticsPdf($db,$competition,$records,1);$statsBytes=$stats->Output('','S');ok(str_starts_with($statsBytes,'%PDF-'),'Statistiques competition et tournoi exportees');
if(isset($argv[1])){file_put_contents($argv[1].'/attribution-arbitres.pdf',$assignments->Output('','S'));file_put_contents($argv[1].'/stats.pdf',$statsBytes);}
