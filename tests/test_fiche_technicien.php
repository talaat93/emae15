<?php
declare(strict_types=1);
/**
 * Fiche technicien (livraison 22) : matériel du seul métier de l'intervention classé par partie,
 * liste déroulante avec recherche à la place des bulles, photos jointes à l'aide (le PC est
 * prévenu qu'il ne les voit pas), prestations de chauffage sans prix. Aucune base.
 */
define('EMAE_TESTS_SANS_RESEAU', true);
$PRESETS = [];
function db_fetch_all(string $s, array $p = []): array { global $PRESETS; return str_contains($s, 'preset_items') ? $PRESETS : []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): bool { return true; }
function db_last_id(): int { return 1; }
$ROOT = dirname(__DIR__);
require $ROOT.'/includes/helpers.php';
require $ROOT.'/includes/referentiel.php';
if (!function_exists('get_presets')) { function get_presets(string $t): array { global $PRESETS; return $PRESETS; } }

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$tout = static fn(array $parts): array => array_merge(...array_values($parts));

echo "\n1. Matériel : seulement le métier de l'intervention, classé par partie\n";
$ch = materials_parts_for('chauffage');
check('chauffage : partie gaz et flamme', isset($ch['Chaudière gaz — gaz et flamme']), true);
check('chauffage : parties hydraulique, air et fumées, électrique', isset($ch['Chaudière gaz — hydraulique'], $ch['Chaudière gaz — air et fumées'], $ch['Chaudière gaz — électrique et régulation']), true);
check('chauffage : pas de détecteur de mouvement', in_array('Détecteur de mouvement', $tout($ch), true), false);
check('chauffage : pas de mitigeur évier', in_array('Mitigeur évier', $tout($ch), true), false);
check('chauffage : électrode d\'allumage présente', in_array('Électrode d\'allumage', $tout($ch), true), true);
check('chauffage : au moins 80 pièces', count($tout($ch)) >= 80, true);
$cl = materials_parts_for('climatisation');
check('climatisation : pas de détecteur de mouvement', in_array('Détecteur de mouvement', $tout($cl), true), false);
check('climatisation : gaz R32', in_array('Gaz R32 (kg)', $tout($cl), true), true);
check('électricité : détecteur de mouvement', in_array('Détecteur de mouvement', $tout(materials_parts_for('electricite')), true), true);
check('consommables communs toujours proposés', isset($ch['Consommables']), true);
check('débouchage : liste de plomberie', isset(materials_parts_for('debouchage')['Robinetterie']), true);
check('ascenseur : ancien catalogue', in_array('Galet de porte', $tout(materials_parts_for('ascenseur')), true), true);
$PRESETS = [['label' => 'Kit vanne gaz spécial', 'category' => 'chauffage'], ['label' => 'Prise USB', 'category' => 'electricite'], ['label' => 'Circulateur', 'category' => 'chauffage']];
$ch = materials_parts_for('chauffage');
check('ajout du bureau pour le chauffage : proposé', $ch['Autres (ajoutés par le bureau)'] ?? [], ['Kit vanne gaz spécial']);
check('ajout du bureau pour un autre métier : absent', in_array('Prise USB', $tout($ch), true), false);

echo "\n2. Liste déroulante avec recherche\n";
$h = ta_pick_html(['Pression circuit trop basse', 'Thermostat d\'ambiance défectueux', ' ', 'Pression circuit trop basse'], 'f-diag');
check('un seul champ de recherche', substr_count($h, 'ta-pick-in'), 1);
check('plus de bulles', str_contains($h, '<button'), false);
check('phrases transmises sans doublon ni vide', json_decode(html_entity_decode(preg_replace('/.*data-options="([^"]*)".*/s', '$1', $h), ENT_QUOTES), true), ['Pression circuit trop basse', 'Thermostat d\'ambiance défectueux']);
check('liste vide : rien', ta_pick_html([], 'f-diag'), '');
check('mode remplace', str_contains(ta_pick_html(['Payé'], 'f-paynote', 'remplace'), 'data-mode="remplace"'), true);

echo "\n3. Prestations de chauffage ajoutées sans prix\n";
$seed = (array)require $ROOT.'/includes/price_grid_chauffage_seed.php';
check('15 prestations ajoutées (environ 30 au total)', count($seed), 15);
check('toutes sans prix', array_sum(array_column($seed, 4)), 0);
check('toutes en chauffage', array_unique(array_column($seed, 0)), ['chauffage']);
check('codes uniques', count(array_unique(array_column($seed, 1))), 15);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
