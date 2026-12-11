<?php
declare(strict_types=1);
// Pages ville × métier (24/11/2026) : l'ordre en 11 blocs voulu par le propriétaire, pannes + appareils +
// marques réunis, FAQ limitée à 6 questions, encadré de sécurité, effet orange de l'accueil sur le hero.
$GLOBALS['reals'] = [];
function db_fetch_all(string $s, array $p = []): array { return str_contains($s, 'FROM realisations') ? $GLOBALS['reals'] : []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
require $R.'/includes/city_trade_pages.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

$src = str_replace("\r\n", "\n", (string)file_get_contents($R.'/includes/city_trade_pages.php'));
$f = substr($src, (int)strpos($src, 'function render_city_trade_page('), (int)strpos($src, 'function render_service_offer_block(') - (int)strpos($src, 'function render_city_trade_page('));

echo "\n1. Les 11 blocs, dans l'ordre\n";
$reperes = ['<section class="page-hero hero-glow', 'render_trust_band($trade)', 'Pannes, appareils et marques', 'render_price_block($trade', 'id="realisations"',
            'et ses environs</em>', 'Intervention en <em>3 étapes', "signs_title']", 'Questions <em>fréquentes', "render_quote_form(\$cards, 'service_'.\$trade, 'devis'", 'ct-links'];
$pos = array_map(fn($r) => strpos($f, $r), $reperes);
check('tous les blocs présents', array_values(array_filter(array_combine($reperes, $pos), fn($p) => $p === false)), []);
$tri = $pos; sort($tri);
check('dans l\'ordre voulu', $pos, $tri);

echo "\n1b. Pannes urgentes séparées de l'entretien et du remplacement\n";
foreach (['Entretien annuel de chaudière ou de pompe à chaleur', 'Remplacement de chaudière ou passage à la pompe à chaleur', 'Installation de prises et circuits'] as $_p)
    check("à part : $_p", city_trade_is_projet($_p), true);
foreach (['Chaudière gaz ou fioul en sécurité ou qui ne démarre plus', 'Pompe à chaleur en défaut, code d\'erreur ou givrage', 'Radiateurs froids ou chauffage inégal', 'Thermostat d\'ambiance ou programmation à remplacer'] as $_p)
    check("panne : $_p", city_trade_is_projet($_p), false);
check('bloc « Entretien & remplacement »', str_contains($f, 'Entretien &amp; remplacement'), true);
check('relance d\'appel après les marques', strpos($f, 'ct-relance') > strpos($f, 'render_brand_list($brands)'), true);

echo "\n2. Ce qui a été fusionné ou retiré\n";
check('plus de bandeau défilant des marques', str_contains($f, 'render_service_brands('), false);
check('plus de bandeau défilant des appareils', str_contains($f, 'render_service_equipment('), false);
check('plus de carrousel « Notre offre »', str_contains($f, 'render_service_offer_block('), false);
check('plus de bandeau d\'appel intermédiaire', str_contains($f, 'cta-band'), false);
check('FAQ : 6 questions', str_contains($f, '$faqTop = array_slice($faq, 0, 6);'), true);
check('données structurées = questions affichées', str_contains($f, "'mainEntity' => array_map(static fn(array \$f): array => ['@type' => 'Question', 'name' => \$f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => \$f[1]]], \$faqTop)"), true);
check('lien vers la FAQ complète', str_contains($f, "route_url('faq')"), true);
// Bloc prix commun à la page métier et aux pages ville (11/12/2026)
$_pb = substr($src, (int)strpos($src, 'function render_price_block('), 2500);
check('prix : lien vers l\'onglet du métier', str_contains($_pb, "route_url('tarifs').'#tarifs-'.\$trade"), true);
check('prix : titre du bloc', str_contains($_pb, 'Ce que vous payez'), true);

echo "\n3. Appareils et sécurité\n";
foreach (['electricite', 'plomberie', 'chauffage', 'climatisation'] as $t) {
    $eq = city_trade_equipment($t);
    check("$t : appareils listés", count($eq) >= 6, true);
    check("$t : dessins présents", array_values(array_filter($eq, fn($x) => !is_file($R.'/assets/img/icons/'.$x[0].'.png'))), []);
}
check('chauffage : réflexe gaz', str_contains(city_trade_safety('chauffage')[1], '0 800 47 33 33'), true);
check('électricité : Enedis', str_contains(city_trade_safety('electricite')[1], 'Enedis'), true);
check('climatisation : pas d\'encadré', city_trade_safety('climatisation'), ['', '']);

echo "\n4. Marques : texte, ou logo quand le fichier existe\n";
check('sans fichier : texte', render_brand_list(['Marque Test Inexistante']), '<ul class="ct-brand-list"><li>Marque Test Inexistante</li></ul>');
foreach (['Saunier Duval', 'Frisquet', 'De Dietrich', 'Viessmann', 'Vaillant', 'Chaffoteaux', 'ELM Leblanc', 'Atlantic', 'Bosch', 'Daikin', 'Mitsubishi Electric', 'Fujitsu', 'Hitachi', 'Panasonic'] as $_b)
    check("logo $_b", brand_logo_path($_b) !== '', true);
$_h = render_brand_list(['Bosch', 'Ariston']);
check('logo avec le nom de la marque en texte alternatif', str_contains($_h, 'alt="Bosch"'), true);
check('marque sans logo : « Et aussi »', str_contains($_h, 'Et aussi : Ariston.'), true);

echo "\n5. Effet orange de l'accueil sur les pages métier et ville\n";
check('page ville', str_contains((string)file_get_contents($R.'/includes/city_pages.php'), 'page-hero hero-glow'), true);
check('page métier', str_contains((string)file_get_contents($R.'/index.php'), 'page-hero hero-glow'), true);
check('lueur orange en CSS', str_contains((string)file_get_contents($R.'/assets/css/style.css'), '.page-hero.hero-glow::after{'), true);

echo "\n6. Réalisations avant « Proximité » : locales d'abord, puis celles du métier faites ailleurs\n";
check('une seule fois dans la page', substr_count($f, 'foreach ($reals as $r)'), 1);
check('avant « Proximité »', strpos($f, 'foreach ($reals as $r)') < strpos($f, 'Proximité</div>'), true);
$c = ['nom' => 'Besançon', 'slug' => 'ville-test', 'voisines' => ['Thise']];
$GLOBALS['reals'] = [
    ['title' => 'A', 'city' => 'Dijon', 'service_type' => 'PAC'], ['title' => 'B', 'city' => 'Besançon', 'service_type' => 'Électricité'],
    ['title' => 'C', 'city' => 'Thise', 'service_type' => 'Chauffage'], ['title' => 'D', 'city' => 'Gray', 'service_type' => 'Chauffage'],
    ['title' => 'E', 'city' => 'Gray', 'service_type' => 'Chauffage'],
];
check('chauffage : local en premier, 3 au plus', array_column(city_trade_reals_shown($c, 'chauffage'), 'title'), ['C', 'A', 'D']);
check('métier sans chantier : rien', city_trade_reals_shown($c, 'plomberie'), []);
$GLOBALS['reals'] = [['title' => 'A', 'city' => 'Dijon', 'service_type' => 'PAC']];
check('un chantier lointain est montré', count(city_trade_reals_shown($c, 'chauffage')), 1);
check('mais ne suffit pas à ouvrir la page à Google (local seulement)', city_trade_reals($c, 'chauffage'), []);
check('hero : ville et première voisine', city_trade_hero_lead(['nom' => 'Dole', 'voisines' => ['Tavaux', 'Damparis']]), 'Sur place en moins de 2h autour de Dole et Tavaux, prix confirmé avant déplacement.');
check('H1 : chauffagiste d’urgence', city_trade_h1_pro('Chauffagiste'), 'Chauffagiste d’urgence');
check('H1 : climatisation en urgence', city_trade_h1_pro('Climatisation'), 'Climatisation en urgence');
check('H1 : fin du titre', str_contains((string)file_get_contents($R.'/includes/city_trade_pages.php'), '</em>&nbsp;: intervention &amp; dépannage rapide</h1>'), true);
check('pannes chauffage : plus d\'eau chaude ajoutée', city_trade_pannes_ajoutees('chauffage', ['Chaudière en sécurité']), ['Chaudière en sécurité', "Plus d'eau chaude"]);
check('pannes chauffage : pas de doublon', city_trade_pannes_ajoutees('chauffage', ["Plus d'eau chaude avec une chaudière mixte"]), ["Plus d'eau chaude avec une chaudière mixte"]);
check('pannes : autres métiers inchangés', city_trade_pannes_ajoutees('electricite', ['Panne de courant']), ['Panne de courant']);
check('hero : sans voisine', city_trade_hero_lead(['nom' => 'Dole', 'voisines' => []]), 'Sur place en moins de 2h autour de Dole, prix confirmé avant déplacement.');

echo "\n".($fail === 0 ? "$pass assertions PASSENT" : "$fail ÉCHECS sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
