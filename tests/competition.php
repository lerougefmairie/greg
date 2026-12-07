<?php
require __DIR__.'/../EpreuveParser.php';
require __DIR__.'/../Renderer.php';
set_error_handler(static function($severity,$message,$file,$line) { throw new ErrorException($message,0,$severity,$file,$line); });
foreach (glob(__DIR__.'/../xml/*.xml') as $f) {
 $p=new EpreuveParser(file_get_contents($f));
 foreach (['Inscrits','Poules','Tableau','Classement'] as $m) {
  $r=new Renderer(); $h=$r->render($p->doctype,$m,$p->parse($m),['epreuve'=>1]);
  echo basename($f).' '.$m.' '.strlen($h).PHP_EOL;
 }
}

$p = new EpreuveParser('<CompetitionParEquipes TitreLong="Test" Date="01.01.2024"><Equipes/><Tireurs/><Arbitres/><Phases/></CompetitionParEquipes>');
foreach (['Inscrits','Poules','Tableau','Classement'] as $m) {
 $h=(new Renderer())->render($p->doctype,$m,$p->parse($m),['epreuve'=>1]);
 echo "Equipe $m ".strlen($h).PHP_EOL;
}
try { new EpreuveParser('<broken>'); throw new Exception('XML invalide accepte'); }
catch (RuntimeException $e) { echo "XML invalide rejete\n"; }

// Exports Engarde UTF-8 avec declaration Latin-1, et anciens exports Latin-1 reels.
$xmlUtf8 = '<?xml version="1.0" encoding="iso-8859-1"?>'
    . '<CompetitionIndividuelle TitreCourt="Regional" Date="26.09.2026" Arme="F" Organisateur="EPA">'
    . '<Tireurs><Tireur ID="1" Nom="TEST" Prenom="Arsène" Classement="1"/></Tireurs>'
    . '<Phases/></CompetitionIndividuelle>';
foreach ([$xmlUtf8, mb_convert_encoding($xmlUtf8, 'ISO-8859-1', 'UTF-8')] as $xml) {
    $parser = new EpreuveParser($xml);
    $data = $parser->parse();
    if ($data['tireurs'][0]['prenom'] !== 'Arsène') {
        throw new RuntimeException('Accent perdu pendant la lecture du XML.');
    }
    $html = (new Renderer())->render($parser->doctype, 'Classement', $data, [
        'metadata' => ['lieu' => 'Aix en Provence'],
    ]);
    foreach (['Arsène', 'Regional', '26.09.2026 - EPA - Fleuret - Aix en Provence',
              '<title>Greg 2.5</title>', 'rel="icon"'] as $expected) {
        if (!str_contains($html, $expected)) {
            throw new RuntimeException('Presentation manquante : ' . $expected);
        }
    }
}
echo "Encodages UTF-8 et Latin-1, metadonnees et identite du site OK\n";
