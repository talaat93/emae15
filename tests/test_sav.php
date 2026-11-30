<?php
declare(strict_types=1);
/**
 * Section SAV (includes/sav.php, includes/sav_seed.php) : correspondance appareil → fiche,
 * saisie du bureau en texte simple, et contrôle des fiches de départ (chaque valeur a sa source).
 * Aucune base : fonctions pures seulement.
 */
define('EMAE_TESTS_SANS_RESEAU', true);
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_execute(string $s, array $p = []): bool { return true; }
$ROOT = dirname(__DIR__);
require $ROOT.'/includes/sav_seed.php';
require $ROOT.'/includes/sav.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

$seed = sav_seed_fiches();
$fiches = array_map(static fn($f) => $f + ['contenu' => json_encode($f['contenu'])], $seed);

echo "\n1. Appareil de l'intervention → fiche\n";
$m = sav_match('Chaudière gaz · Saunier Duval · ThemaPlus Condens', $fiches);
check('marque + modèle : fiche exacte', $m['exacte']['slug'] ?? null, 'saunier-duval-themaplus-condens');
$m = sav_match('Saunier Duval', $fiches);
check('marque seule : pas de fiche exacte', $m['exacte'], null);
check('marque seule : les 2 fiches Saunier Duval', array_column($m['marque'], 'slug'), ['saunier-duval-themaplus-condens', 'saunier-duval-isotwin-condens']);
$m = sav_match('chaudiere SAUNIER-DUVAL themaplus condens 25', $fiches);
check('majuscules, tirets et modèle collé', $m['exacte']['slug'] ?? null, 'saunier-duval-themaplus-condens');
$m = sav_match('Pompe à chaleur air/eau · Daikin · Altherma 3 R', $fiches);
check('pompe à chaleur Daikin', $m['exacte']['slug'] ?? null, 'daikin-altherma-3-r');
$m = sav_match('Viessmann Vitodens 200-W', $fiches);
check('autre modèle de la marque : pas de fiche exacte', $m['exacte'], null);
check('… mais la fiche de la marque est proposée', count($m['marque']), 1);
check('appareil vide : rien', sav_match('', $fiches), ['exacte' => null, 'marque' => []]);
check('Repères communs jamais pris pour une marque', sav_match('Toutes marques', $fiches)['marque'], []);

echo "\n2. Saisie du bureau en texte simple\n";
$txt = "## Gaz\nPression G20 | 20 mbar | 39\nPropane | 37 mbar\n\n## Eau\nRemplissage | 1 à 1,5 bar | 18";
$sec = sav_sections_parse($txt);
check('deux blocs', array_column($sec, 'titre'), ['Gaz', 'Eau']);
check('ligne complète', $sec[0]['lignes'][0], ['Pression G20', '20 mbar', '39']);
check('page facultative', $sec[0]['lignes'][1], ['Propane', '37 mbar', '']);
check('aller-retour texte → blocs → texte', sav_sections_parse(sav_sections_text($sec)), $sec);
check('lignes sans titre : bloc « Valeurs »', sav_sections_parse("CO max | 100 ppm")[0]['titre'], 'Valeurs');
check('codes : 3 colonnes', sav_rows_parse("F.28 | Échec d'allumage | 34\nF.22|Manque d'eau", 3), [['F.28', 'Échec d\'allumage', '34'], ['F.22', 'Manque d\'eau', '']]);
check('aller-retour des codes', sav_rows_parse(sav_rows_text([['F.28', 'Allumage', '34']]), 3), [['F.28', 'Allumage', '34']]);

echo "\n3. Fiches de départ : chaque valeur a sa source\n";
$slugs = array_column($seed, 'slug');
check('identifiants uniques', count($slugs), count(array_unique($slugs)));
check('12 appareils + repères communs', count($seed), 13);
$sansPage = []; $urls = true; $completes = 0;
foreach ($seed as $f) {
    if ($f['source_url'] !== '' && !str_starts_with($f['source_url'], 'https://')) $urls = false;
    if ($f['statut'] !== 'complete') {
        check('fiche à compléter vide de valeurs : '.$f['slug'], $f['contenu']['sections'] === [] && $f['contenu']['codes'] === [], true);
        continue;
    }
    $completes++;
    foreach ($f['contenu']['sections'] as $s) foreach ($s['lignes'] as $l) {
        if (trim((string)$l[2]) === '' && !str_starts_with((string)$l[1], 'Non indiqu')) $sansPage[] = $f['slug'].' : '.$l[0];
    }
    foreach ($f['contenu']['codes'] as $k) if (trim((string)$k[2]) === '') $sansPage[] = $f['slug'].' : code '.$k[0];
}
check('toute valeur a une page (sauf « non indiqué »)', $sansPage, []);
check('liens de notice en https', $urls, true);
$entSansPage = [];
foreach ($seed as $f) {
    if ($f['slug'] === 'reperes-communs') continue;
    if (!$f['contenu']['entretien']) $entSansPage[] = $f['slug'].' : aucune étape';
    foreach ($f['contenu']['entretien'] as $k) if (trim((string)$k[1]) === '' && !str_contains((string)$k[0], 'ne détaille pas')) $entSansPage[] = $f['slug'].' : '.$k[0];
    if (($f['contenu']['entretien_page'] ?? 0) <= 0) $entSansPage[] = $f['slug'].' : page du chapitre';
}
check('notice d\'entretien pour les 12 appareils, chaque étape avec sa page', $entSansPage, []);
check('lien PDF à la page de l\'entretien', sav_lien_entretien(['source_url' => 'https://ex.fr/n.pdf', 'contenu' => json_encode(['entretien_page' => 29])]), 'https://ex.fr/n.pdf#page=29');
check('sans page : lien simple', sav_lien_entretien(['source_url' => 'https://ex.fr/n.pdf', 'contenu' => '{}']), 'https://ex.fr/n.pdf');
check('lien non web refusé', sav_lien_entretien(['source_url' => 'javascript:alert(1)', 'contenu' => '{}']), '');
check('13 fiches remplies', $completes, 13);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
