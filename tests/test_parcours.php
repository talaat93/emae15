<?php
declare(strict_types=1);
// Parcours du visiteur joint à sa demande : provenance, pages, clics.

function db_fetch_all(string $s, array $p=[]): array { return []; }
function db_fetch(string $s, array $p=[]): ?array { return null; }
function db_execute(string $s, array $p=[]): void {}

$_SERVER['SCRIPT_NAME']='/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
require $R.'/includes/stats.php';
boot_session();

$pass=0;$fail=0;
function check(string $l,mixed $g,mixed $w): void { global $pass,$fail;
  if($g===$w){$pass++;echo "  ok   $l\n";}
  else{$fail++;echo "  FAIL $l\n        obtenu  ".var_export($g,true)."\n        attendu ".var_export($w,true)."\n";} }

echo "\n1. Provenance\n";
$h = 'www.emaee.fr';
check('annonce (gclid)', journey_source(['gclid'=>'abc'], 'https://www.google.com/', $h), 'Google Ads (annonce)');
check('annonce (utm cpc)', journey_source(['utm_medium'=>'cpc'], '', $h), 'Google Ads (annonce)');
check('page d\'annonce', journey_source([], '', $h, 'landing_dole'), 'Google Ads (annonce)');
check('fiche Google', journey_source(['utm_source'=>'gmb'], '', $h), 'Fiche Google (Maps)');
check('recherche Google', journey_source([], 'https://www.google.fr/', $h), 'Recherche Google');
check('recherche Bing', journey_source([], 'https://www.bing.com/search?q=x', $h), 'Recherche Bing');
check('Facebook', journey_source([], 'https://m.facebook.com/', $h), 'Facebook / Instagram');
check('accès direct', journey_source([], '', $h), 'Accès direct (adresse tapée, favori, application)');
check('autre site', journey_source([], 'https://forum.exemple.org/t/1', $h), 'Autre site : forum.exemple.org');
check('page sans identifiant pub', journey_page('/electricien-dole?gclid=xyz&route=quote'), '/electricien-dole?route=quote');

echo "\n2. Une visite complète\n";
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone)'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = $h;
$_SERVER['REQUEST_URI'] = '/electricien-dole?gclid=abc&utm_campaign=Dole'; $_SERVER['HTTP_REFERER'] = 'https://www.google.com/';
$_GET = ['gclid'=>'abc', 'utm_campaign'=>'Dole'];
journey_track_view('electricien-dole');
$_SERVER['REQUEST_URI'] = '/?route=quote'; $_SERVER['HTTP_REFERER'] = 'https://www.emaee.fr/electricien-dole'; $_GET = ['route'=>'quote'];
journey_track_view('quote');
journey_track_click('appel', '03 84 00 00 00');
journey_track_click('clic', 'Demander un devis');
journey_track_click('formulaire');
journey_track_click('pirate', 'x');
$j = journey_take();
check('provenance', $j['src'], 'Google Ads (annonce)');
check('campagne', $j['camp'], 'Dole');
check('types dans l\'ordre', array_column($j['ev'], 1), ['visite', 'page', 'page', 'appel', 'clic', 'formulaire', 'demande']);
check('page d\'entrée', $j['ev'][1][2], '/electricien-dole');
check('libellé du bouton', $j['ev'][4][2], 'Demander un devis');
check('session vidée après la demande', isset($_SESSION['jr']), false);
check('rien à joindre ensuite', journey_take(), null);

echo "\n3. Robots et clics isolés\n";
$_SERVER['HTTP_USER_AGENT'] = 'Googlebot/2.1';
journey_track_view('accueil');
check('robot ignoré', isset($_SESSION['jr']), false);
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0';
journey_track_click('appel', 'x');
check('clic sans visite ignoré', isset($_SESSION['jr']), false);

echo "\n4. Nouvelle visite après 30 min\n";
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_REFERER'] = ''; $_GET = [];
journey_track_view('home');
$_SESSION['jr']['last'] -= 3600;
$_SERVER['HTTP_REFERER'] = 'https://www.google.fr/';
journey_track_view('home');
$j = journey_take();
check('deux visites', $j['visits'], 2);
check('1re provenance gardée', $j['src'], 'Accès direct (adresse tapée, favori, application)');
check('2e arrivée notée', $j['ev'][2], [$j['ev'][2][0], 'visite', 'Recherche Google']);

echo "\n5. Affichage et export\n";
$j['camp'] = '<b>x</b>';
$html = journey_html($j);
check('texte échappé', str_contains($html, '<b>x</b>'), false);
check('arrivée affichée', str_contains($html, 'Arrivé le'), true);
check('durée', journey_duration(65), '1 min');
check('durée longue', journey_duration(3900), '1 h 05');
$csv = quotes_csv([['id'=>1,'created_at'=>date('Y-m-d H:i:s'),'request_type'=>'devis','full_name'=>'A','phone'=>'06','message'=>'m','journey'=>json_encode(['t0'=>time(),'src'=>'Recherche Google','ev'=>[[time(),'visite','Recherche Google'],[time(),'page','/plomberie'],[time(),'appel','x']]])]]);
check('colonnes du parcours', str_contains($csv, '"Origine de la visite"') && str_contains($csv, '"Recherche Google";"/plomberie";"1"'), true);

echo "\n";
echo $fail === 0 ? "$pass assertions PASSENT\n" : "$fail ÉCHECS sur ".($pass+$fail)."\n";
exit($fail === 0 ? 0 : 1);
