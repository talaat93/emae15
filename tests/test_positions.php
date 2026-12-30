<?php
declare(strict_types=1);
/** Position des techniciens (livraison 40) : âge et fraîcheur de la position, coordonnées plausibles (fonctions pures), accord et branchements. */
require dirname(__DIR__).'/includes/positions.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Âge et fraîcheur\n";
$now = strtotime('2026-03-10 10:00:00');
check('à l\'instant', pos_age_label('2026-03-10 09:59:30', $now), 'à l\'instant');
check('il y a 12 min', pos_age_label('2026-03-10 09:48:00', $now), 'il y a 12 min');
check('il y a 1 h 30', pos_age_label('2026-03-10 08:30:00', $now), 'il y a 1 h30');
check('il y a 5 h', pos_age_label('2026-03-10 05:00:00', $now), 'il y a 5 h');
check('moins de 10 min : en direct', pos_freshness('2026-03-10 09:55:00', $now), 'live');
check('moins d\'une heure : récente', pos_freshness('2026-03-10 09:20:00', $now), 'recent');
check('plus d\'une heure : ancienne', pos_freshness('2026-03-10 08:00:00', $now), 'old');

echo "\n2. Coordonnées plausibles\n";
check('Dijon', pos_valid(47.322, 5.0415), true);
check('0,0 refusé', pos_valid(0.0, 0.0), false);
check('hors de France refusé', pos_valid(40.7, -74.0), false);

echo "\n3. Accord et branchements\n";
$inc = (string)file_get_contents($ROOT.'/includes/positions.php');
check('position enregistrée seulement avec accord', str_contains($inc, "(int)(\$p['consent'] ?? 0) !== 1"), true);
check('arrêt : dernière position effacée', str_contains($inc, 'lat = NULL, lng = NULL'), true);
check('pas d\'historique (une ligne par technicien)', str_contains($inc, 'technician_id INT PRIMARY KEY'), true);
$ep = (string)file_get_contents($ROOT.'/tech/position.php');
check('envoi : jeton de session vérifié', str_contains($ep, "hash_equals((string)(\$_SESSION['csrf_token']"), true);
check('script chargé seulement avec accord', str_contains((string)file_get_contents($ROOT.'/tech/_ui.php'), "(\$posOn ? "), true);
check('carte du bureau : positions', str_contains((string)file_get_contents($ROOT.'/dispatcher/map.php'), 'action=tech_positions'), true);
check('suggestions : position actuelle récente', str_contains((string)file_get_contents($ROOT.'/includes/assignment.php'), 'pos_live_map(30)'), true);
check('aucun service payant de trajet', !preg_match('/directions|distancematrix|routing|osrm|graphhopper/i', $inc), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
