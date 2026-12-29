<?php
declare(strict_types=1);
/**
 * Page « Nouvelle intervention » en 4 étapes (includes/nouvelle_intervention.php) : priorité
 * unique, intitulé automatique, prestations prévues limitées à la grille, notes internes.
 */
require dirname(__DIR__).'/includes/nouvelle_intervention.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$money = static fn(float $v) => number_format($v, 2, ',', ' ').' €';

echo "\n1. Priorité : un seul choix au lieu de « Priorité » + « Urgence »\n";
check('normale', newiv_level_fields('normale'), ['priority' => 'normale', 'urgency' => 0]);
check('urgente', newiv_level_fields('urgente'), ['priority' => 'haute', 'urgency' => 1]);
check('critique', newiv_level_fields('critique'), ['priority' => 'urgente', 'urgency' => 1]);
check('valeur inconnue : normale', newiv_level_fields('pirate'), ['priority' => 'normale', 'urgency' => 0]);

echo "\n2. Intitulé de la fiche\n";
check('type de demande — appareil', newiv_type_label('depannage', 'Chaudière gaz · Saunier Duval · ThemaPlus', ''), 'Dépannage — Chaudière gaz');
check('sans appareil', newiv_type_label('entretien', '', ''), 'Entretien');
check('intitulé précis prioritaire', newiv_type_label('depannage', 'Chaudière gaz', ' Entretien chaudière '), 'Entretien chaudière');
check('type inconnu, appareil seul', newiv_type_label('x', 'Pompe à chaleur', ''), 'Pompe à chaleur');

echo "\n3. Prestations prévues : seulement des codes de la grille\n";
$grid = ['DEPL' => [], 'CH-DEPANNAGE' => []];
check('codes et quantités gardés', newiv_estimate_lines(['depl', 'CH-DEPANNAGE', 'INVENTE', ''], ['1', '1,5', '2', '1'], $grid), [['code' => 'DEPL', 'qty' => 1.0], ['code' => 'CH-DEPANNAGE', 'qty' => 1.5]]);
check('quantité nulle ou absurde écartée', newiv_estimate_lines(['DEPL', 'DEPL'], ['0', '500'], $grid), []);

echo "\n4. Notes internes\n";
$est = ['lines' => [['code' => 'CH-DEPANNAGE', 'qty' => 1.0], ['code' => 'MO', 'qty' => 2.0]], 'range_min' => 142.8, 'range_max' => 220.8];
check('estimation annoncée + accord', newiv_notes('Code portail 1234', 'normale', true, true, $est, $money),
    "Code portail 1234\nEstimation indicative annoncée au client : 142,80 € à 220,80 € TTC (CH-DEPANNAGE, MO ×2).\nLe client a donné son accord pour l'intervention.");
check('danger signalé en tête des ajouts', str_starts_with(newiv_notes('', 'critique', false, false, null, $money), 'DANGER immédiat'), true);
check('tarif annoncé sans prestation', newiv_notes('', 'normale', true, false, null, $money), 'Tarif annoncé au client.');
check('rien coché : notes inchangées', newiv_notes(' A ', 'urgente', false, false, null, $money), 'A');

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
