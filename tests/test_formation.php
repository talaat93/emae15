<?php
declare(strict_types=1);
/**
 * Formation des techniciens (includes/formation.php) : cours complets, pages lisibles,
 * aucun autre fichier accessible, connexion exigée avant tout contenu.
 */
$ROOT = dirname(__DIR__);
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_execute(string $s, array $p = []): bool { return true; }
require $ROOT.'/includes/sav_seed.php';
require $ROOT.'/includes/sav.php';
require $ROOT.'/includes/formation.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Chaque cours est complet\n";
foreach (array_keys(formation_catalogue()) as $c) {
    $pages = formation_pages($c);
    check("$c : des pages", count($pages) > 0, true);
    check("$c : mise en forme présente", formation_css($c) !== '', true);
    $manque = $sale = [];
    foreach ($pages as $p) {
        $h = formation_page($c, $p['id']);
        if ($h === null || !str_contains($h, '<section')) $manque[] = $p['id'];
        elseif (preg_match('/<script|<aside|x-shape|_blob/', $h)) $sale[] = $p['id'];
    }
    check("$c : toutes les pages se lisent", $manque, []);
    check("$c : ni script, ni note du formateur", $sale, []);
    check("$c : le sommaire couvre toutes les pages", array_sum(array_column(formation_sommaire($c), 'nb')), count($pages));
}

echo "\n2. Rien d'autre n'est accessible\n";
check('cours inconnu', formation_pages('../formation'), []);
check('remontée de dossier', formation_page('lecon1', '../../config'), null);
check('fichier du cours hors liste', formation_page('lecon1', 'pages'), null);

echo "\n3. La connexion passe avant le contenu\n";
$src = (string)file_get_contents($ROOT.'/tech/formation.php');
check('require_tech_auth() avant toute lecture', strpos($src, 'require_tech_auth()') < strpos($src, 'formation_page('), true);
check('includes/ interdit par le .htaccess', str_contains((string)file_get_contents($ROOT.'/.htaccess'), 'RewriteRule ^includes/ - [F,L]'), true);

echo "\n4. Quiz\n";
foreach (formation_quiz() as $q => [$t, $qs]) {
    $bon = $faux = []; $vide = 0;
    foreach ($qs as $i => $x) {
        $bon[$i] = formation_quiz_cle($q, $i, $x[1][0]); $faux[$i] = formation_quiz_cle($q, $i, $x[1][1]);
        if (count(formation_quiz_reponses($q, $i)) !== count($x[1]) || trim($x[2]) === '') $vide++;
    }
    check("$q : tout juste", formation_quiz_corriger($q, $bon)['score'], count($qs));
    check("$q : tout faux", formation_quiz_corriger($q, $faux)['score'], 0);
    check("$q : sans réponse", formation_quiz_corriger($q, [])['score'], 0);
    check("$q : réponses distinctes et expliquées", $vide, 0);
    check("$q : rattaché à un cours", isset(formation_catalogue()[$q]), true);
}

echo "\n4 bis. Rubriques\n";
$pbr = []; $ranges = ['securite'];
foreach (formation_rubriques() as $r => $x) {
    if ($x[2] !== '' && !isset(formation_rubriques()[$x[2]])) $pbr[] = "$r : parent inconnu";
    foreach ($x[3] as $c) { if (!isset(formation_catalogue()[$c])) $pbr[] = "$r : cours $c inconnu"; $ranges[] = $c; }
}
check('parents et cours existent', $pbr, []);
check('aucun cours oublié', array_values(array_diff(array_keys(formation_catalogue()), $ranges)), []);
check('les quatre métiers', formation_enfants(''), ['electricite', 'chauffage', 'plomberie', 'autres']);
check('chauffe-eau rangé en plomberie', count(formation_cours_de('plomberie')), 6);
check('chauffage compte les cours sans doublon', count(formation_cours_de('chauffage')), 18);

echo "\n5. Pièces\n";
$idsDe = []; foreach (formation_appareils() as $a => $_) $idsDe[$a] = array_column(formation_pages(formation_cours_pannes((string)$a)), 'id'); $pb = [];
$vues = []; // une étiquette n'ouvre qu'une pièce, appareil par appareil
foreach (formation_pieces() as $s => $p) {
    $app = formation_appareil($s);
    if ($app !== '' && !isset(formation_dessins()[$s])) $pb[] = "$s sans dessin";
    foreach (['nom', 'role', 'ou', 'voir', 'panne'] as $k) if (trim($p[$k] ?? '') === '') $pb[] = "$s sans $k";
    foreach ($p['pannes'] as $x) if (!in_array($x, $idsDe[$app], true)) $pb[] = "$s : panne $x";
    foreach ($p['etiquettes'] as $e) { $n = formation_etiquette($e); if (isset($vues[$app][$n])) $pb[] = "étiquette en double : $n"; $vues[$app][$n] = 1; }
    if (isset($p['photo']) && (count($p['photo']) !== 5 || !is_file(formation_dir().'/photos/'.$p['photo'][0].'.jpg'))) $pb[] = "$s : photo";
}
check('fiches complètes, photos présentes et créditées', $pb, []);
check('clé de photo inventée refusée', formation_media_fichier('photo:../../config/config'), null);
check('clé de vidéo inventée refusée', formation_media_cle_ok('video:../x'), false);
check('dossier des envois fermé au web', str_contains((string)file_get_contents($ROOT.'/.htaccess'), 'RewriteRule ^storage/uploads/formation/ - [F,L]'), true);

check('chaque appareil garde ses pièces', [formation_etiquettes('')[formation_etiquette('Disjoncteur')] ?? '', formation_etiquettes('ce')['thermostat'] ?? '', isset(formation_etiquettes('ce')['disjoncteur'])], ['alimentation', 'ce-thermostat', false]);
check('mesures fioul complètes', array_unique(array_values(array_map('count', formation_fi_mesures()))), [8]);
check('mesures condensation complètes', array_unique(array_values(array_map('count', formation_cd_mesures()))), [8]);
check('clés rangées par appareil', array_map('formation_appareil', ['lecon1', 'ce-cuve', 'fi-cuve', 'cd-siphon', 'co-ambiant']), ['', 'ce', 'fi', 'cd', '']);
check('mesures du chauffe-eau complètes', array_unique(array_map('count', formation_ce_mesures())), ['ce-tension' => 8]);

echo "\n5 bis. Pannes : réparties dans les leçons et accessibles en dépannage\n";
foreach (['' => 30, 'ce' => 22, 'fi' => 24, 'cd' => 24] as $app => $nb) {
    $toutes = array_keys(formation_pannes_liste($app)); $placees = []; $nom = formation_appareils()[$app][1];
    foreach (formation_pannes_lecons() as $l => $plan) if (formation_appareil($l) === $app) {
        foreach ($plan as $page => $ids) $placees = array_merge($placees, $ids);
        $h = array_column(json_decode((string)file_get_contents(formation_dir()."/$l/pages.json"), true)['pages'], 'id');
        check("$l : pannes placées après des pages qui existent", array_diff(array_keys($plan), $h), []);
        check("$l : trois pages par panne", count(formation_pages($l)), count($h) + 3 * count(array_merge(...array_values($plan))));
        check("$l : pas deux pages de même identifiant", count(array_unique(array_column(formation_pages($l), 'id'))), count(formation_pages($l)));
    }
    sort($placees);
    check("$nom : $nb pannes lisibles", count($toutes), $nb);
    check("$nom : chaque panne dans une leçon et une seule", $placees, $toutes);
    $sym = array_values(array_unique(array_merge(...array_values(formation_symptomes($app))))); sort($sym);
    check("$nom : chaque panne sous un symptôme", $sym, $toutes);
    $trous = [];
    foreach (formation_pannes_liste($app) as $id => $p) if (in_array('', [$p['titre'], $p['famille'], $p['voit'], $p['suspect'], $p['pourquoi'], ...$p['outil']], true) || count($p['etapes']) < 3 || !$p['causes'] || !$p['vous'] || !$p['pro']) $trous[] = $id;
    check("$nom : fiches de dépannage complètes", $trous, []);
}
check('panne inconnue', formation_panne('', '../p01'), null);
check('appareil reconnu : ballon', formation_appareil_du_texte('Fuite sur ballon d\'eau chaude'), 'ce');
check('appareil reconnu : chaudière', formation_appareil_du_texte('Chaudière Saunier Duval en panne'), '');
check('appareil reconnu : fioul', formation_appareil_du_texte('Chaudière fioul'), 'fi');
check('appareil reconnu : condensation', formation_appareil_du_texte('Chaudière gaz à condensation'), 'cd');
check('fioul à condensation : reste du fioul', formation_appareil_du_texte('Chaudière fioul à condensation'), 'fi');
check('appareil non traité : granulés', formation_appareil_du_texte('Chaudière à granulés'), null);
check('intervention sans appareil', formation_appareil_du_texte('Évier bouché'), null);

echo "\n6. Exercices : une seule bonne décision par étape\n";
foreach (formation_exercices() as $x => $ex) {
    $n = array_map(static fn($q) => count(array_filter($q[1], static fn($c) => $c[1])), $ex[2]);
    check($x, array_unique($n), [1]);
    if ($ex[4] !== '') check("$x : panne liée", in_array($ex[4], $idsDe[formation_appareil($x)], true), true);
}

echo "\n7. Codes défaut → pannes du cours\n";
check('manque d\'eau', formation_pannes_du_code('Arrêt de sécurité : manque d\'eau'), ['p10']);
check('ventilateur', formation_pannes_du_code('Défaut ventilateur'), ['p07']);
check('pression d\'eau trop élevée : pas une surchauffe', formation_pannes_du_code('Pression d\'eau trop élevée'), ['p11']);
check('recirculation des fumées : pas un défaut de circulation d\'eau', in_array('p12', formation_pannes_du_code('Perte de flamme (recirculation des fumées)'), true), false);
check('code sans rapport', formation_pannes_du_code('Communication BUS interrompue'), []);
check('codes par marque', count(formation_codes('p10', array_map(static fn($f) => ['contenu' => json_encode($f['contenu'])] + $f, sav_seed_fiches()))) >= 3, true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
