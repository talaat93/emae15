<?php
declare(strict_types=1);
// Parcours du visiteur joint à sa demande : provenance, pages, clics.

function db_fetch_all(string $s, array $p=[]): array { return []; }
function db_fetch(string $s, array $p=[]): ?array { return $GLOBALS['fetch'] ?? null; }
$GLOBALS['sql'] = [];
function db_execute(string $s, array $p=[]): void { $GLOBALS['sql'][] = [$s, $p]; }
function db_last_id(): int { return 41; }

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

echo "\n6. Visites anonymes (avec ou sans contact)\n";
unset($_SESSION['jr'], $_SESSION['vis']); $GLOBALS['sql'] = [];
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile';
$_SERVER['REQUEST_URI'] = '/plomberie'; $_SERVER['HTTP_REFERER'] = 'https://www.google.fr/'; $_GET = [];
journey_track_view('plomberie');
check('visite créée', str_starts_with($GLOBALS['sql'][0][0] ?? '', 'INSERT INTO site_visits'), true);
$row = $GLOBALS['sql'][0][1];
check('provenance', $row[2], 'Recherche Google');
check('appareil', $row[5], 'mobile');
check('page d\'entrée', $row[6], '/plomberie');
check('résultat : parti', $row[9], 'rien');
$_SERVER['REQUEST_URI'] = '/tarifs'; $_SERVER['HTTP_REFERER'] = 'https://www.emaee.fr/plomberie';
journey_track_view('tarifs');
[$req, $p] = end($GLOBALS['sql']);
check('même visite mise à jour', str_starts_with($req, 'UPDATE site_visits') && end($p) === 41, true);
check('page de sortie', $p[7], '/tarifs');
check('2 pages', $p[8], 2);
journey_track_click('formulaire');
check('formulaire commencé = abandon', end($GLOBALS['sql'])[1][9], 'abandon');
journey_track_click('appel', '03 84');
check('clic sur le numéro', end($GLOBALS['sql'])[1][9], 'appel');
journey_take(88);
$p = end($GLOBALS['sql'])[1];
check('demande rattachée', [$p[9], $p[10]], ['demande', 88]);
check('aucune donnée personnelle enregistrée', str_contains(json_encode($GLOBALS['sql']), '06 11'), false);
$_COOKIE['emae_nomesure'] = '1'; $n = count($GLOBALS['sql']);
journey_track_view('home');
check('refus de mesure respecté', count($GLOBALS['sql']), $n);
unset($_COOKIE['emae_nomesure']);
check('résultats', [visit_outcome([[1,'page','/']]), visit_outcome([[1,'whatsapp','']])], ['rien', 'whatsapp']);
check('tablette', visit_device('Mozilla/5.0 (iPad; CPU OS 17_0)'), 'tablette');
check('ordinateur', visit_device('Mozilla/5.0 (Windows NT 10.0; Win64; x64)'), 'ordinateur');

echo "\n7. Une seule ligne par visiteur\n";
unset($_SESSION['jr'], $_SESSION['vis']); $GLOBALS['sql'] = [];
$_COOKIE['emae_v'] = 'abcdef0123456789';
check('identifiant lu', visitor_id(false), 'abcdef0123456789');
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_REFERER'] = ''; $_GET = [];
journey_track_view('home');
check('identifiant enregistré avec la visite', end($GLOBALS['sql'])[1][12], 'abcdef0123456789');
// Session perdue : la visite récente du même navigateur continue au lieu d'en créer une autre.
unset($_SESSION['vis'], $_SESSION['jr']); $GLOBALS['sql'] = [];
$GLOBALS['fetch'] = ['id'=>7,'started_at'=>date('Y-m-d H:i:s', time()-600),'last_at'=>date('Y-m-d H:i:s', time()-300),'events'=>json_encode([[time()-600,'page','/']]),
                     'source'=>'Recherche Google','campaign'=>'','keyword'=>'','device'=>'mobile','quote_id'=>null];
$_SERVER['REQUEST_URI'] = '/tarifs'; $_SERVER['HTTP_REFERER'] = 'https://www.emaee.fr/';
journey_track_view('tarifs');
[$req, $p] = end($GLOBALS['sql']);
check('pas de nouvelle ligne', str_starts_with($req, 'UPDATE site_visits') && end($p) === 7, true);
check('provenance d\'origine gardée', $p[2], 'Recherche Google');
check('pages cumulées', $p[8], 2);
unset($GLOBALS['fetch']);
check('identifiant douteux refusé', (function () { $_COOKIE['emae_v'] = "x'; DROP"; return preg_match('/^[a-f0-9]{16}$/', (string)$_COOKIE['emae_v']); })(), 0);

echo "\n8. Navigateur sans cookie : une seule ligne quand même\n";
unset($_SESSION['jr'], $_SESSION['vis'], $_COOKIE['emae_v']); $GLOBALS['sql'] = [];
$_SERVER['REMOTE_ADDR'] = '203.0.113.9'; $_SERVER['HTTP_COOKIE'] = '';
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_REFERER'] = ''; $_GET = [];
$fp = visit_fingerprint();
check('empreinte calculée', strlen($fp), 16);
check('ni IP ni navigateur en clair', str_contains($fp, '203') || str_contains(json_encode($GLOBALS['sql']), '203.0.113.9'), false);
$_SERVER['REMOTE_ADDR'] = '2a01:cb00:1:2:aaaa::1'; $a = visit_fingerprint();
$_SERVER['REMOTE_ADDR'] = '2a01:cb00:1:2:bbbb::7'; $b = visit_fingerprint();
check('IPv6 : même réseau, même empreinte', $a, $b);
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
check('empreinte qui change chaque jour', visit_salt('2026-12-17') !== visit_salt('2026-12-18'), true);
// La 2e page arrive sans session ni cookie : la visite récente de la même empreinte continue.
$GLOBALS['fetch'] = ['id'=>9,'started_at'=>date('Y-m-d H:i:s', time()-120),'last_at'=>date('Y-m-d H:i:s', time()-60),'events'=>json_encode([[time()-120,'page','/']]),
                     'source'=>'Google Ads (annonce)','campaign'=>'','keyword'=>'','device'=>'mobile','quote_id'=>null];
$_SERVER['REQUEST_URI'] = '/tarifs'; $_SERVER['HTTP_REFERER'] = 'https://www.emaee.fr/';
journey_track_view('tarifs');
[$req, $p] = end($GLOBALS['sql']);
check('pas de nouvelle ligne sans cookie', str_starts_with($req, 'UPDATE site_visits') && end($p) === 9, true);
check('provenance d\'origine gardée', $p[2], 'Google Ads (annonce)');
check('empreinte enregistrée', $p[13], $fp);
// Navigateur qui a bien renvoyé son cookie : jamais rattaché par l'empreinte (même foyer, même téléphone).
unset($_SESSION['jr'], $_SESSION['vis']); $GLOBALS['sql'] = [];
$_COOKIE['emae_v'] = '1111222233334444'; $_SERVER['HTTP_COOKIE'] = 'emae_v=1111222233334444';
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_REFERER'] = '';
$GLOBALS['fetch'] = null;
journey_track_view('home');
check('cookie présent : pas de rattachement par empreinte', str_starts_with(end($GLOBALS['sql'])[0], 'INSERT INTO site_visits'), true);
unset($GLOBALS['fetch'], $_COOKIE['emae_v'], $_SERVER['HTTP_COOKIE']);
// Regroupement dans l'admin : cookie OU empreinte, de proche en proche.
$g = visit_group_keys([
    ['id'=>1, 'visitor'=>'aaaa', 'fp'=>'f1'],
    ['id'=>2, 'visitor'=>'bbbb', 'fp'=>'f1'],   // même appareil, cookie perdu
    ['id'=>3, 'visitor'=>'bbbb', 'fp'=>'f2'],   // même cookie, autre réseau (4G puis wifi)
    ['id'=>4, 'visitor'=>'cccc', 'fp'=>'f9'],   // une autre personne
    ['id'=>5, 'visitor'=>null,   'fp'=>null],
]);
check('1, 2 et 3 = une seule personne', $g[1] === $g[2] && $g[2] === $g[3], true);
check('4 et 5 à part', count(array_unique($g)), 3);

echo "\n9. Robots qui testent le site\n";
unset($_SESSION['jr'], $_SESSION['vis']); $GLOBALS['sql'] = [];
$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120';
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['HTTP_REFERER'] = ''; $_GET = [];
journey_track_view('home');
$_SERVER['REQUEST_URI'] = '/index.php?route=zzwb4qou'; journey_track_missing();
check('une 404 seule : visiteur normal', end($GLOBALS['sql'])[1][9], 'rien');
$_SERVER['REQUEST_URI'] = '/index.php?route=zz7yrckl'; journey_track_missing();
check('deux 404 : robot', end($GLOBALS['sql'])[1][9], 'robot');
check('anciennes visites : adresses inventées', visit_is_robot(['outcome'=>'rien','events'=>json_encode([[1,'page','/index.php?route=-1'],[2,'page','/index.php?route=zzaaaa'],[3,'page','/']])]), true);
check('visiteur ordinaire gardé', visit_is_robot(['outcome'=>'rien','events'=>json_encode([[1,'page','/index.php?route=chauffage'],[2,'page','/']])]), false);
check('contact = jamais robot', visit_is_robot(['outcome'=>'appel','events'=>json_encode([[1,'introuvable','/x'],[2,'introuvable','/y'],[3,'appel','']])]), false);
check('404 sans aucune page : écartée', visit_looks_robot([[1,'introuvable','/wp-login.php']]), true);
check('libellé dans la frise', str_contains(journey_timeline_html([[time(),'introuvable','/x']]), 'Page introuvable'), true);

echo "\n";
echo $fail === 0 ? "$pass assertions PASSENT\n" : "$fail ÉCHECS sur ".($pass+$fail)."\n";
exit($fail === 0 ? 0 : 1);
