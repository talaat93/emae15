<?php
declare(strict_types=1);
// Lot 1 : avis seulement si résolue, arrivée estimée du suivi, historique de l'appareil, alerte départ.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/assignment.php';
require $R.'/includes/sav.php';
require $R.'/includes/tech_bilan.php';
require $R.'/includes/fault_guide.php';
require $R.'/includes/device_history.php';
require $R.'/includes/disp_notify.php';
// Fonctions isolées des gros fichiers (sans charger leurs dépendances).
foreach (['automations.php' => 'automation_review_resolved', 'client_space.php' => 'track_eta_from'] as $f => $fn) {
    $src = file_get_contents($R.'/includes/'.$f);
    preg_match('/function '.$fn.'\(.*?\n\}\n/s', $src, $m);
    eval($m[0]);
}

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Avis Google\n";
check('panne résolue → avis', automation_review_resolved(['tech_outcome' => 'resolue']), true);
check('dépannage provisoire → pas d\'avis', automation_review_resolved(['tech_outcome' => 'provisoire']), false);
check('intervention impossible → pas d\'avis', automation_review_resolved(['tech_outcome' => 'impossible']), false);
check('ancien rapport non terminé → pas d\'avis', automation_review_resolved(['tech_job_completed' => 0]), false);
check('ancien rapport sans bilan → avis (comme avant)', automation_review_resolved([]), true);

echo "Arrivée estimée\n";
$now = strtotime('2026-12-30 10:00:00');
$e = track_eta_from(47.0923, 5.4897, 47.3220, 5.0415, $now);   // Dole → Dijon ≈ 42 km à vol d'oiseau
check('Dole → Dijon : ≈ 57 km par la route', $e['km'] >= 50 && $e['km'] <= 65, true);
check('≈ 1 h 10 de trajet', $e['min'] >= 60 && $e['min'] <= 80, true);
check('heure d\'arrivée = maintenant + trajet', $e['at'], $now + $e['min'] * 60);
check('déjà presque arrivé : 3 min au moins', track_eta_from(47.0923, 5.4897, 47.0925, 5.4899, $now)['min'], 3);
check('position manquante → rien', track_eta_from(0.0, 0.0, 47.3, 5.0, $now), null);

echo "Historique de l'appareil\n";
$pac = ['category' => 'chauffage', 'installation_type' => 'Pompe à chaleur · Atlantic · Alféa Extensa'];
check('même marque et modèle → même appareil', device_same($pac, ['category' => 'chauffage', 'installation_type' => 'PAC Atlantic Alfea Extensa Duo']), true);
check('autre marque → autre appareil', device_same($pac, ['category' => 'chauffage', 'installation_type' => 'Chaudière gaz · Saunier Duval · ThemaPlus']), false);
check('même marque, autre modèle → autre appareil', device_same($pac, ['category' => 'chauffage', 'installation_type' => 'Chauffe-eau Atlantic Calypso']), false);
check('ancienne fiche sans appareil, même métier → même appareil', device_same($pac, ['category' => 'chauffage', 'installation_type' => '']), true);
check('métier différent → non', device_same(['category' => 'plomberie', 'installation_type' => ''], ['category' => 'chauffage', 'installation_type' => '']), false);
$rows = [['same' => true, 'same_code' => 'A1', 'when' => '2026-10-01'], ['same' => true, 'same_code' => '', 'when' => '2026-08-15'], ['same' => false, 'same_code' => '', 'when' => '2025-01-01']];
check('alerte « 3e visite » et code', device_history_alert($rows, $now), '3e visite pour cet appareil en 6 mois · déjà venu pour le code A1');
check('visite ancienne hors des 6 mois', device_history_alert([['same' => true, 'same_code' => '', 'when' => '2025-01-01']], $now), '');
check('résultat lisible', device_outcome_label(['tech_outcome' => 'provisoire']), 'Dépannage provisoire');

echo "Alerte départ\n";
$s = strtotime('2026-12-30 14:00:00');
$d = depart_leave_by($s, 20.0);   // 20 km → 27 km de route → 33 min
check('trajet 20 km ≈ 33 min', $d['travel'], 33);
check('doit partir à 13h22 (trajet + 5 min)', date('H:i', $d['leave_by']), '13:22');
check('point de départ inconnu : 30 min de trajet', depart_leave_by($s, null)['travel'], 30);
check('à côté : 10 min au moins', depart_leave_by($s, 1.0)['travel'], 10);
check('type d\'alerte déclaré', isset(disp_notif_kinds()['depart_retard']), true);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
