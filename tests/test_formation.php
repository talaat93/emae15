<?php
declare(strict_types=1);
/**
 * Formation des techniciens (includes/formation.php) : cours complets, pages lisibles,
 * aucun autre fichier accessible, connexion exigée avant tout contenu.
 */
$ROOT = dirname(__DIR__);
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

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
