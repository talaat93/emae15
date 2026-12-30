<?php
declare(strict_types=1);
/** Absences, astreintes et retards (livraison 39) : saisie, état d'une journée, détection des retards (fonctions pures) et branchements. */
require dirname(__DIR__).'/includes/absences.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Saisie\n";
[$d, $e] = absence_validate(['technician_id' => 3, 'kind' => 'conge', 'date_from' => '2026-07-01', 'date_to' => '2026-07-15']);
check('congés sur deux semaines', [$d['date_to'], $d['time_from'], $e], ['2026-07-15', null, null]);
[$d] = absence_validate(['technician_id' => 3, 'kind' => 'maladie', 'date_from' => '2026-07-01']);
check('sans date de fin : même jour', $d['date_to'], '2026-07-01');
check('fin avant début : refusé', absence_validate(['technician_id' => 3, 'kind' => 'conge', 'date_from' => '2026-07-10', 'date_to' => '2026-07-01'])[1], 'La date de fin est avant la date de début.');
check('technicien manquant', absence_validate(['kind' => 'conge', 'date_from' => '2026-07-10'])[1], 'Choisissez un technicien.');
check('type inconnu', absence_validate(['technician_id' => 1, 'kind' => 'vacances', 'date_from' => '2026-07-10'])[1], 'Type inconnu.');
[$d] = absence_validate(['technician_id' => 1, 'kind' => 'formation', 'date_from' => '2026-07-10', 'time_from' => '14:00', 'time_to' => '16:00']);
check('quelques heures', [$d['time_from'], $d['time_to']], ['14:00:00', '16:00:00']);
check('heures à l\'envers : refusé (absence)', absence_validate(['technician_id' => 1, 'kind' => 'conge', 'date_from' => '2026-07-10', 'time_from' => '16:00', 'time_to' => '14:00'])[1] !== null, true);
check('astreinte de nuit 18:00 → 08:00 acceptée', absence_validate(['technician_id' => 1, 'kind' => 'astreinte', 'date_from' => '2026-07-10', 'time_from' => '18:00', 'time_to' => '08:00'])[1], null);
check('plus d\'un an : refusé', absence_validate(['technician_id' => 1, 'kind' => 'conge', 'date_from' => '2026-01-01', 'date_to' => '2027-06-01'])[1], 'Une année au plus à la fois.');

echo "\n2. État d'une journée\n";
$s = absence_day_status([['kind' => 'conge', 'time_from' => null, 'time_to' => null]]);
check('congés : absent toute la journée', [$s['absent'], $s['label']], [true, 'Congés']);
$s = absence_day_status([['kind' => 'formation', 'time_from' => '14:00:00', 'time_to' => '16:00:00']]);
check('formation 14 h–16 h : créneau occupé', [$s['absent'], $s['busy'], $s['label']], [false, [[840, 960]], 'Formation 14:00–16:00']);
$s = absence_day_status([['kind' => 'astreinte', 'time_from' => null, 'time_to' => null]]);
check('astreinte : disponible et de garde', [$s['absent'], $s['astreinte']], [false, true]);
check('rien : disponible', absence_day_status([]), ['absent' => false, 'busy' => [], 'astreinte' => false, 'label' => '']);

echo "\n3. Retards\n";
$now = strtotime('2026-03-10 10:30:00');
$iv = ['scheduled_date' => '2026-03-10', 'scheduled_time' => '10:00:00', 'status' => 'assigné', 'technician_id' => 2, 'tech_response' => 'acceptee'];
$r = retard_reason($iv, $now);
check('pas parti 30 min après le rendez-vous', [$r['kind'], $r['min']], ['pas_parti', 30]);
check('pas encore accepté', str_starts_with(retard_reason(array_merge($iv, ['tech_response' => 'en_attente']), $now)['text'], 'pas encore acceptée'), true);
check('5 min : pas encore en retard', retard_reason($iv, strtotime('2026-03-10 10:05:00')), null);
check('en route 30 min après : pas arrivé', retard_reason(array_merge($iv, ['status' => 'en_route']), $now)['kind'], 'pas_arrive');
check('en route 20 min après : normal', retard_reason(array_merge($iv, ['status' => 'en_route']), strtotime('2026-03-10 10:20:00')), null);
check('sur place : pas de retard', retard_reason(array_merge($iv, ['status' => 'sur_place']), $now), null);
check('autre jour : non concerné', retard_reason(array_merge($iv, ['scheduled_date' => '2026-03-09']), $now), null);
check('heure passée et sans technicien', retard_reason(array_merge($iv, ['status' => 'a_assigner', 'technician_id' => null]), $now)['kind'], 'sans_tech');

echo "\n4. Branchements\n";
$as = (string)file_get_contents($ROOT.'/includes/assignment.php');
check('suggestions : absent toute la journée = pas proposé', str_contains($as, 'if (!$okDates) continue;'), true);
check('suggestions : urgence → astreinte d\'abord', str_contains($as, "\$onCall && !empty(\$iv['urgency'])"), true);
check('planning : pas de technicien absent', str_contains((string)file_get_contents($ROOT.'/dispatcher/api.php'), 'est absent'), true);
check('retards dans les tâches automatiques', str_contains((string)file_get_contents($ROOT.'/includes/automations.php'), "'retard_check'"), true);
check('page dans le menu', str_contains((string)file_get_contents($ROOT.'/dispatcher/partials/header.php'), 'dispatcher/absences.php'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
