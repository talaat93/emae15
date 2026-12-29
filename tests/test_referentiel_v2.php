<?php
declare(strict_types=1);
/**
 * Base complète en cascade (livraison 26) : familles → types → marques → modèles, pannes et
 * intitulés par famille. Vérifie la cohérence du fichier de départ et la structure produite.
 */
define('EMAE_TESTS_SANS_RESEAU', true);
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): bool { return true; }
require dirname(__DIR__).'/includes/referentiel.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

$seed = require dirname(__DIR__).'/includes/referentiel_v2_seed.php';
$old  = require dirname(__DIR__).'/includes/referentiel_seed.php';
$rows = ref_seed_v2_rows($seed);
$ref  = ref_build(array_map(static fn($r) => ['type' => $r[0], 'category' => $r[1], 'label' => $r[2]], array_merge(ref_seed_rows($old), $rows)));
$cats = ['electricite', 'debouchage', 'plomberie', 'chauffage', 'climatisation', 'multitechnique', 'ascenseur', 'maintenance', 'depannage', 'renovation'];

echo "\n1. Cascade famille → type\n";
check('chauffage : Chaudière d\'abord', ($ref['famille']['chauffage'] ?? [])[0] ?? '', 'Chaudière');
check('chaudière : gaz, fioul, granulés, électrique', $ref['type_app']['chauffage|Chaudière'] ?? [], ['Chaudière gaz', 'Chaudière fioul', 'Chaudière à granulés / bois', 'Chaudière électrique']);
check('pompe à chaleur : air/eau, eau/eau, hybride, air-air', $ref['type_app']['chauffage|Pompe à chaleur'] ?? [], ['Pompe à chaleur air/eau', 'Pompe à chaleur eau/eau (géothermie)', 'Pompe à chaleur hybride', 'Climatisation / PAC air-air']);
check('métiers connus seulement', array_values(array_diff(array_keys($seed['familles']), $cats)), []);
$typesAll = [];
foreach ($ref['type_app'] as $k => $types) $typesAll = array_merge($typesAll, $types);
$noEquip = [];
foreach ($ref['type_app'] as $k => $types) { $m = explode('|', $k)[0]; foreach ($types as $t) if (!in_array($t, $ref['equipement'][$m] ?? [], true)) $noEquip[] = $k.' / '.$t; }
check('chaque type est aussi un appareil du métier', $noEquip, []);

echo "\n2. Marques et modèles\n";
$orphanBrands = array_values(array_diff(array_keys($seed['marques']), $typesAll));
check('chaque liste de marques correspond à un type de la cascade', $orphanBrands, []);
check('chaudière gaz : Saunier Duval, Frisquet…', array_slice($ref['marque']['Chaudière gaz'] ?? [], 0, 2), ['Saunier Duval', 'Frisquet']);
check('modèles selon la marque', in_array('ThemaPlus Condens', $ref['modele']['Chaudière gaz|Saunier Duval'] ?? [], true), true);
check('PAC air/eau Daikin : Altherma 3 H HT', in_array('Altherma 3 H HT', $ref['modele']['Pompe à chaleur air/eau|Daikin'] ?? [], true), true);
$dupModels = 0;
foreach ($ref['modele'] as $k => $l) if (count($l) !== count(array_unique($l))) $dupModels++;
check('aucun modèle en double', $dupModels, 0);
$maxCat = max(array_map(static fn($r) => mb_strlen($r[1]), $rows));
check('catégories de 120 caractères au plus', $maxCat <= 120, true);

echo "\n3. Pannes et intitulés par famille\n";
$fams = [];
foreach ($ref['famille'] as $m => $l) foreach ($l as $f) $fams[] = $m.'|'.$f;
check('chaque famille a ses pannes', array_values(array_diff($fams, array_keys($seed['pannes']))), []);
check('chaque famille a ses intitulés', array_values(array_diff($fams, array_keys($seed['intitules']))), []);
check('pannes sans famille inconnue', array_values(array_diff(array_keys($seed['pannes']), $fams)), []);
check('pannes chaudière : odeur de gaz', in_array('Odeur de gaz (urgence)', $ref['panne']['chauffage|Chaudière'] ?? [], true), true);
check('pannes du métier conservées (repli)', in_array('Plus de chauffage', $ref['panne']['chauffage'] ?? [], true), true);
check('intitulé PAC', in_array('Entretien annuel pompe à chaleur', $ref['intitule']['chauffage|Pompe à chaleur'] ?? [], true), true);

echo "\n4. Ajout sans doublon\n";
$keys = array_map(static fn($r) => $r[0].'#'.mb_strtolower($r[1].'#'.$r[2]), $rows);
check('lignes produites sans doublon', count($keys), count(array_unique($keys)));
check('ref_types connaît les nouveaux niveaux', array_intersect(['famille', 'type_app', 'intitule'], array_keys(ref_types())), ['famille', 'type_app', 'intitule']);

echo "\n5. Débouchage rangé dans la plomberie (livraison 28)\n";
$v3 = ref_seed_v2_rows(require dirname(__DIR__).'/includes/referentiel_v3_seed.php');
$r3 = ref_build(array_map(static fn($r) => ['type' => $r[0], 'category' => $r[1], 'label' => $r[2]], $v3));
check('famille Débouchage en plomberie', $r3['famille']['plomberie'] ?? [], ['Débouchage']);
check('types de débouchage', count($r3['type_app']['plomberie|Débouchage'] ?? []), 6);
check('pannes et intitulés de débouchage', [count($r3['panne']['plomberie|Débouchage'] ?? []) > 5, in_array('Hydrocurage', $r3['intitule']['plomberie|Débouchage'] ?? [], true)], [true, true]);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
