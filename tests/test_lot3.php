<?php
declare(strict_types=1);
// Lot 3 : rentabilité, relances automatiques, statistiques des pannes, paiement technicien.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/sav.php';
require $R.'/includes/fault_guide.php';
require $R.'/includes/device_history.php';
require $R.'/includes/profitability.php';
require $R.'/includes/invoice_auto.php';
require $R.'/includes/tech_pay.php';
ob_end_clean();

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

$cfg = ['hourly' => 40.0, 'km' => 0.5, 'mat_part' => 0.6, 'onsite_def' => 60.0];
echo "Rentabilité\n";
$p = profit_compute(['revenue_ht' => 200, 'onsite_min' => 90, 'km_oneway' => 10, 'materials_ht' => 50], $cfg);
check('km aller-retour par la route', $p['km'], 27.0);
check('main d\'œuvre (90 min + 32,4 min de trajet)', $p['labour'], 81.6);
check('déplacement', $p['travel'], 13.5);
check('matériel à 60 %', $p['materials'], 30.0);
check('marge', $p['margin'], 74.9);
check('taux', $p['rate'], 37);
check('rien d\'estimé', $p['estimated'], []);
$p = profit_compute(['revenue_ht' => 100], $cfg);
check('durée et trajet estimés', $p['estimated'], ['durée', 'trajet']);
check('durée par défaut', $p['labour'], 40.0);
check('coût horaire du technicien prioritaire', profit_compute(['revenue_ht' => 0, 'onsite_min' => 60, 'km_oneway' => 0, 'hourly' => 25], $cfg)['labour'], 25.0);
check('sans CA : pas de taux', profit_compute(['revenue_ht' => 0, 'onsite_min' => 30, 'km_oneway' => 0], $cfg)['rate'], null);
check('temps saisi', profit_onsite_minutes(['tech_time_spent' => 45]), 45.0);
check('arrivée → fin', profit_onsite_minutes(['tech_arrived_at' => '2026-12-30 10:00:00', 'tech_close_time' => '11:30']), 90.0);
check('fin avant l\'arrivée : inconnu', profit_onsite_minutes(['tech_arrived_at' => '2026-12-30 10:00:00', 'tech_close_time' => '09:00']), null);
check('matériel facturé', profit_materials_ht(['tech_materials_used' => json_encode([['name' => 'Sonde', 'price' => '45,50', 'qty' => '2'], ['name' => 'Joint']])]), 91.0);

echo "Relances automatiques\n";
check('pas encore à J+2', invoice_auto_level(2, 0, null), 0);
check('1re relance à J+3', invoice_auto_level(3, 0, null), 1);
check('2e pas avant J+15', invoice_auto_level(14, 1, 10), 0);
check('2e à J+15', invoice_auto_level(15, 1, 12), 2);
check('7 jours entre deux', invoice_auto_level(20, 1, 3), 0);
check('3e à J+30', invoice_auto_level(30, 2, 15), 3);
check('après la 3e : plus rien', invoice_auto_level(90, 3, 40), 0);
check('relance manuelle comptée : 2e directement si très en retard', invoice_auto_level(40, 1, 8), 2);
check('lundi 10 h : envoi', invoice_auto_hours_ok(strtotime('2027-01-04 10:00')), true);
check('lundi 19 h : non', invoice_auto_hours_ok(strtotime('2027-01-04 19:00')), false);
check('samedi : non', invoice_auto_hours_ok(strtotime('2027-01-02 11:00')), false);
check('désactivées par défaut', invoice_auto_enabled(), false);

echo "Statistiques des pannes\n";
check('marque connue', stats_brand('PAC Atlantic Alféa'), 'Atlantic');
check('marque en deux mots', stats_brand('Chaudière Saunier Duval ThemaPlus'), 'Saunier Duval');
check('format Type · Marque · Modèle', stats_brand('Chaudière · Kaiser · K2'), 'Kaiser');
check('pas de marque', stats_brand('Chauffe-eau'), '');
$rows = [
    ['client_id' => 1, 'category' => 'chauffage', 'installation_type' => 'PAC Atlantic Alféa', 'fault_reported' => 'Défaut A1', 'tech_outcome' => 'provisoire', 'scheduled_date' => '2026-09-01'],
    ['client_id' => 1, 'category' => 'chauffage', 'installation_type' => 'PAC Atlantic Alféa', 'fault_reported' => 'Défaut A1', 'tech_outcome' => 'resolue', 'scheduled_date' => '2026-11-01'],
    ['client_id' => 2, 'category' => 'plomberie', 'installation_type' => '', 'fault_reported' => 'Fuite', 'tech_outcome' => 'resolue', 'scheduled_date' => '2026-11-02'],
    ['client_id' => 3, 'category' => 'chauffage', 'installation_type' => 'Chaudière Frisquet', 'fault_reported' => 'Code F28', 'scheduled_date' => '2026-11-03'],
];
$s = stats_faults($rows);
check('codes comptés', $s['codes'], ['A1' => 2, 'F28' => 1]);
check('marques', $s['brands'], ['Atlantic' => 2, 'Frisquet' => 1]);
check('retour même appareil < 6 mois', $s['repeats'], 1);
check('taux de résolution (sur les bilans)', $s['resolved_rate'], 67);
check('métiers : chauffage en tête', array_key_first($s['categories']), 'chauffage');

echo "Paiement technicien\n";
check('montant saisi prioritaire', tech_pay_amount(['amount_ttc' => '120.5']), 120.5);
check('pas de paiement en ligne : pas de bloc', tech_pay_card(['id' => 1], '/x', 't'), '');

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
