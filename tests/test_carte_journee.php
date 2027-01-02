<?php
declare(strict_types=1);
/**
 * « Carte de ma journée » (tech/_day_map.php) : seulement les interventions prévues
 * ou commencées aujourd'hui. Dates fixes, aucune base, aucun réseau.
 */
require dirname(__DIR__).'/tech/_day_map.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

$today = '2026-11-17';
$vu = static fn(array $iv) => count(ta_day_map_today([$iv], $today)) === 1;

check('prévue aujourd\'hui', $vu(['scheduled_date' => $today, 'status' => 'assigné']), true);
check('prévue hier, pas faite : absente', $vu(['scheduled_date' => '2026-11-16', 'status' => 'assigné']), false);
check('à compléter depuis la semaine dernière : absente', $vu(['scheduled_date' => '2026-11-10', 'status' => 'a_revoir', 'tech_arrived_at' => '2026-11-10 09:00:00']), false);
check('en retard, mais départ aujourd\'hui', $vu(['scheduled_date' => '2026-11-16', 'status' => 'en_route', 'tech_started_at' => '2026-11-17 08:00:00']), true);
check('en retard, arrivé aujourd\'hui', $vu(['scheduled_date' => '2026-11-16', 'status' => 'sur_place', 'tech_arrived_at' => '2026-11-17 08:30:00']), true);
check('restée « sur place » depuis plusieurs jours : absente', $vu(['scheduled_date' => '2026-11-12', 'status' => 'sur_place', 'tech_started_at' => '2026-11-12 08:00:00', 'tech_arrived_at' => '2026-11-12 08:30:00']), false);
check('sans date, commencée aujourd\'hui', $vu(['scheduled_date' => null, 'status' => 'en_route', 'tech_started_at' => '2026-11-17 10:00:00']), true);
check('prévue demain : absente', $vu(['scheduled_date' => '2026-11-18', 'status' => 'assigné']), false);
check('l\'ordre de la liste est gardé', array_column(ta_day_map_today([
    ['id' => 3, 'scheduled_date' => $today], ['id' => 9, 'scheduled_date' => '2026-11-16'], ['id' => 1, 'scheduled_date' => $today]], $today), 'id'), [3, 1]);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
