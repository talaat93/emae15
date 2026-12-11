<?php
declare(strict_types=1);
// Fourchettes de prix (21/11/2026) : climatisation et CVC, VMC et ventilation, portail et visiophone,
// automatismes ; migration v15.48 qui ne remplit que les grilles sans aucun prix saisi.
$DB = ['settings' => []];
$SAUV = [];
function db_fetch_all(string $s, array $p = []): array { global $DB;
    if (str_contains($s, 'FROM settings')) return array_map(fn($k, $v) => ['setting_key' => $k, 'setting_value' => $v], array_keys($DB['settings']), $DB['settings']);
    return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void { global $DB;
    if (str_starts_with($s, 'INSERT INTO settings')) $DB['settings'][$p[0]] = $p[1]; }
function db_last_id(): int { return 1; }
function geo_sauvegarde_table(): void {}
function geo_sauvegarder(string $lot, string $cible, ?string $a): void { global $SAUV; $SAUV[$cible] = $a; }
function geo_ecrire_brut(string $k, string $v): void { global $DB; $DB['settings'][$k] = $v; settings_cache(true); }
define('EMAE_TESTS_SANS_RESEAU', true);
$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
require $R.'/includes/workflow.php';
require $R.'/includes/growth.php';
boot_session();
require $R.'/includes/content_pages.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }
function set(string $k, string $v): void { global $DB; $DB['settings'][$k] = $v; settings_cache(true); }

echo "\n1. Grilles par défaut : chaque ligne a une fourchette TTC\n";
$def = tarifs_default_rows();
foreach (['climatisation', 'vmc', 'portail', 'automatisme'] as $t) {
    $vides = array_filter($def[$t], fn($r) => !preg_match('/€ TTC$/u', $r[1]));
    check("$t : aucun prix vide", count($vides), 0);
    check("$t : précision sur chaque ligne", count(array_filter($def[$t], fn($r) => $r[2] === '')), 0);
}
check('visiophone', array_values(array_filter($def['portail'], fn($r) => $r[0] === 'Installation de visiophone'))[0][1], '250 € à 600 € TTC');
check('chauffage garde sa fourchette', $def['chauffage'][1][1], '109 € à 239 € TTC');
check('plomberie inchangée', $def['plomberie'][0], ['Recherche et réparation de fuite', '', '']);

echo "\n2. Page Tarifs et estimation\n";
set('tarifs_enabled', '1');
$g = array_values(array_filter(tarifs_groups(), fn($x) => str_contains($x['label'], 'VMC')));
check('groupe VMC chiffré', $g[0]['rows'][0][1] ?? null, '120 € à 250 € TTC');
check('estimation reprend la grille', estimation_trades()['climatisation']['rows'][2]['price'], '120 € à 200 € TTC');
check('tarif_price', tarif_price('portail', 'Motorisation de portail'), '800 € à 2 000 € TTC');

echo "\n3. Migration v15.48 : seulement les grilles sans aucun prix\n";
$vide = json_encode([['Dépannage de VMC', '', ''], ['Installation de VMC', '', '']], JSON_UNESCAPED_UNICODE);
$saisie = json_encode([['Dépannage de portail bloqué', '99 € TTC', ''], ['Motorisation', '', '']], JSON_UNESCAPED_UNICODE);
$elec = json_encode([['Dépannage électrique', '', '']], JSON_UNESCAPED_UNICODE);
$DB['settings'] = ['tarifs_vmc' => $vide, 'z:doubs:tarifs_vmc' => $vide, 'tarifs_portail' => $saisie, 'tarifs_electricite' => $elec, 'tarifs_enabled' => '1'];
settings_cache(true);
$n = tarifs_fill_empty_grids(tarifs_fourchettes_rows());
$neuf = json_encode(tarifs_fourchettes_rows()['vmc'], JSON_UNESCAPED_UNICODE);
check('2 grilles remplacées', $n, 2);
check('grille globale vide remplacée', $DB['settings']['tarifs_vmc'], $neuf);
check('grille de zone vide remplacée', $DB['settings']['z:doubs:tarifs_vmc'], $neuf);
check('grille avec un prix saisi gardée', $DB['settings']['tarifs_portail'], $saisie);
check('électricité non concernée', $DB['settings']['tarifs_electricite'], $elec);
check('réglage tarifs_enabled intact', $DB['settings']['tarifs_enabled'], '1');
check('ancienne valeur sauvegardée', $SAUV['setting:tarifs_vmc'] ?? null, $vide);
check('relancée : plus rien à remplacer', tarifs_fill_empty_grids(tarifs_fourchettes_rows()), 0);
check('migration branchée dans bootstrap', str_contains((string)file_get_contents($R.'/includes/bootstrap.php'), 'tarifs_fill_empty_grids(tarifs_fourchettes_rows())'), true);

echo "\n4. Grille de base = bloc « Prix annoncés » (11/12/2026)\n";
$DB['settings'] = ['tarifs_enabled' => '1']; settings_cache(true);
$base = tarifs_groups()[0]['rows'];
check('4 lignes, comme le bloc', array_column($base, 0), ['Forfait déplacement + diagnostic, urgence (30 min incluses)', 'Main-d\'œuvre suivante', 'Pièces et réparation', 'Soir, week-end, nuit ou secteur éloigné']);
check('forfait urgence 119 € à 152,90 € TTC', $base[0][1], '119 € à 152,90 € TTC');
check('main-d\'œuvre 75,90 €/h TTC (69 € HT)', $base[1][1].' | '.mb_substr($base[1][2], 0, 9), '75,90 €/h TTC | 69 €/h HT');
check('page ville × métier : même forfait', (require_once $R.'/includes/city_trade_pages.php') && str_contains(city_trade_price_answer(), 'coûte de 119 € à 152,90 € TTC'), true);
check('réponse : demi-heure et suppléments annoncés', str_contains(city_trade_price_answer(), 'à la demi-heure, 75,90 €/h TTC') && str_contains(city_trade_price_answer(), 'annoncé au téléphone avant le départ'), true);
// Ancienne grille (lignes « Déplacement — … ») : toujours regroupée en fourchette si elle revient de l'admin.
$_vieux = tarifs_regrouper_deplacement(tarifs_base_rows_v1564());
check('ancienne grille : déplacement regroupé', $_vieux[0][1], '48,40 € à 114,40 € TTC');
check('ancienne grille : chaque cas écrit en petit', str_contains($_vieux[0][2], 'Nuit 22 h-8 h, urgence : 114,40 €') && str_contains($_vieux[0][2], 'Semaine, sur rendez-vous : 48,40 €'), true);
check('ancienne grille : main-d\'œuvre regroupée', array_column($_vieux, 1)[2], '64,90 € à 119,90 €/h TTC');
check('grille saisie : montants modifiés repris', tarifs_regrouper_deplacement([['Déplacement — semaine', '50 € TTC', ''], ['Déplacement — nuit', '130 € TTC', ''], ['Diagnostic', '70 € TTC', '']])[0][1], '50 € à 130 € TTC');
check('prix illisible : grille inchangée', count(tarifs_regrouper_deplacement([['Déplacement — semaine', 'Sur devis', ''], ['Déplacement — nuit', '130 € TTC', '']])), 2);
// Migration v15.73 : grilles enregistrées (globale et de zone) remplacées, anciennes sauvegardées.
$_old = json_encode(tarifs_base_rows_v1564(), JSON_UNESCAPED_UNICODE);
$DB['settings'] = ['tarifs_base' => $_old, 'z:jura:tarifs_base' => $_old, 'tarifs_chauffage' => '[["x","1 €",""]]']; $SAUV = [];
check('migration v15.73 : 2 grilles remplacées', tarifs_remplacer_grille('base', tarifs_base_rows()), 2);
check('grille de zone = nouvelle grille', json_decode($DB['settings']['z:jura:tarifs_base'], true), tarifs_base_rows());
check('autre métier non touché', $DB['settings']['tarifs_chauffage'], '[["x","1 €",""]]');
check('ancienne grille sauvegardée (v15.73)', ($SAUV['setting:tarifs_base'] ?? null) === $_old, true);
check('relancée : rien à refaire (v15.73)', tarifs_remplacer_grille('base', tarifs_base_rows()), 0);
check('migration v15.73 branchée', str_contains((string)file_get_contents($R.'/includes/bootstrap.php'), "tarifs_remplacer_grille('base', tarifs_base_rows())"), true);
$DB['settings'] = ['tarifs_enabled' => '1']; settings_cache(true);

echo "\n5. TVA et décompte à la demi-heure écrits une seule fois sous la grille\n";
[$rows, $note] = tarifs_mentions_communes(tarifs_groups()[0]['rows']);
check('plus aucune ligne ne répète la TVA', count(array_filter($rows, fn($r) => str_contains($r[2], 'TVA'))), 0);
check('plus aucune ligne ne répète la demi-heure', count(array_filter($rows, fn($r) => str_contains($r[2], 'demi-heure'))), 0);
check('HT gardé sur la ligne', $rows[0][2], '108,18 € à 139 € HT. Prise en charge sur votre secteur, recherche de panne et premières vérifications incluses.');
// Correction v15.64 (déjà passée) : prix et précision identiques à l'ancienne grille, ancien prix à 20 % attendu.
$_c63 = tarifs_corrections_v1564()['base'];
check('v15.64 : les 10 lignes chiffrées', count($_c63), 10);
foreach ($_c63 as $_l => [$_p, $_d, $_old]) {
    $_def = array_values(array_filter(tarifs_base_rows_v1564(), fn($r) => $r[0] === $_l))[0] ?? null;
    check("v15.64 = ancienne grille : $_l", $_def !== null && $_def[1] === $_p && $_def[2] === $_d, true);
}
check('diagnostic à 83,60 € TTC (76 € HT à 10 %)', $_c63['Diagnostic'][0] === '83,60 € TTC' && $_c63['Diagnostic'][2] === '91,20 € TTC', true);
check('plus aucune « attestation à remplir »', str_contains(json_encode(tarifs_default_rows(), JSON_UNESCAPED_UNICODE), 'attestation'), false);
$_old = [['Déplacement — urgence, du lundi au samedi', '76,80 € TTC', 'x'], ['Diagnostic', '95 € TTC', 'perso'], ['Pièces et travaux', 'Sur devis gratuit', '']];
$DB['settings'] = ['tarifs_base' => json_encode($_old, JSON_UNESCAPED_UNICODE), 'z:jura:tarifs_base' => json_encode($_old, JSON_UNESCAPED_UNICODE)]; $SAUV = [];
check('migration v15.64 : 2 grilles corrigées', tarifs_corriger_lignes(tarifs_corrections_v1564()), 2);
$_new = json_decode($DB['settings']['z:jura:tarifs_base'], true);
check('déplacement urgence à 70,40 € TTC', $_new[0][1], '70,40 € TTC');
check("prix modifié dans l'admin gardé", $_new[1], ['Diagnostic', '95 € TTC', 'perso']);
check('ancienne grille sauvegardée', isset($SAUV['setting:tarifs_base']), true);
check('relancée : rien à refaire', tarifs_corriger_lignes(tarifs_corrections_v1564()), 0);
$DB['settings'] = []; settings_cache(true);
check('mention commune', $note, 'Prix TTC avec TVA à 10 %, taux des travaux dans un logement de plus de 2 ans (il suffit de le certifier sur le devis ou la facture) ; 20 % pour un logement de moins de 2 ans. Main-d\'œuvre décomptée par demi-heure.');
check('grille sans TVA répétée : pas de mention', tarifs_mentions_communes(tarifs_default_rows()['vmc'])[1], '');

echo "\n7. Nouvelles prestations ajoutées aux grilles déjà saisies, sans toucher aux prix existants\n";
$saisie = json_encode([['Dépannage électrique', '120 € à 150 € TTC', ''], ['Pose ou remplacement de luminaire', '99 € TTC', '']], JSON_UNESCAPED_UNICODE);
$DB['settings'] = ['tarifs_electricite' => $saisie, 'z:jura:tarifs_plomberie' => json_encode([['Débouchage', '130 € TTC', '']], JSON_UNESCAPED_UNICODE)];
settings_cache(true); $SAUV = [];
check('2 grilles complétées', tarifs_ajouter_lignes(tarifs_lignes_ajoutees()), 2);
$el = json_decode($DB['settings']['tarifs_electricite'], true);
check('prix du propriétaire gardé', $el[0], ['Dépannage électrique', '120 € à 150 € TTC', '']);
check('ligne déjà présente non dupliquée (et son prix gardé)', count(array_filter($el, fn($r) => $r[0] === 'Pose ou remplacement de luminaire')), 1);
check('prix saisi de la ligne existante gardé', array_values(array_filter($el, fn($r) => $r[0] === 'Pose ou remplacement de luminaire'))[0][1], '99 € TTC');
check('lignes ajoutées à la fin', count($el), 2 + count(tarifs_lignes_ajoutees()['electricite']) - 1);
check('grille de zone complétée aussi', count(json_decode($DB['settings']['z:jura:tarifs_plomberie'], true)), 1 + count(tarifs_lignes_ajoutees()['plomberie']));
check('ancienne grille sauvegardée', $SAUV['setting:tarifs_electricite'] ?? null, $saisie);
check('relancée : rien de plus', tarifs_ajouter_lignes(tarifs_lignes_ajoutees()), 0);
check('migration branchée', str_contains((string)file_get_contents($R.'/includes/bootstrap.php'), 'tarifs_ajouter_lignes(tarifs_lignes_ajoutees())'), true);

echo "\n8. Onglets par métier : une icône par prestation\n";
check('chaudière', tarif_icon('Dépannage de chaudière', 'chauffage'), 'assets/img/icons/chaudiere.png');
check('fluide avant fuite', tarif_icon('Recherche de fuite de fluide frigorigène', 'climatisation'), 'assets/img/icons/fluide.png');
check('pompe à chaleur', tarif_icon('Entretien de pompe à chaleur', 'chauffage'), 'assets/img/icons/pac.png');
check('icône du métier par défaut', tarif_icon('Autre chose', 'plomberie'), 'assets/img/icons/robinet.png');
$icones = [];
foreach (tarifs_default_rows() as $t => $rows) foreach ($rows as $r) $icones[] = tarif_icon($r[0], $t);
check('toutes les icônes existent', array_values(array_unique(array_filter($icones, fn($f) => !is_file($R.'/'.$f)))), []);
$idx = (string)file_get_contents($R.'/index.php');
check('onglets accessibles (tablist)', str_contains($idx, 'role="tablist"') && str_contains($idx, 'role="tabpanel"'), true);
check('déplacement et main-d\'œuvre hors onglets (toujours visibles)', str_contains($idx, "\$g['key'] === 'base'"), true);

echo "\n".($fail === 0 ? "$pass assertions PASSENT" : "$fail ÉCHECS sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
