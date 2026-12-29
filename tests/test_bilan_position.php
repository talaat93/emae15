<?php
declare(strict_types=1);
// Bilan de l'intervention (includes/tech_bilan.php) et partage de position pendant le trajet
// (includes/tech_position.php). Sans base de données.

$DB = ['enroute' => 0, 'upd' => []];
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { global $DB;
    if (str_contains($s, "status = 'en_route'")) return $DB['enroute'] ? ['id' => $DB['enroute']] : null;
    return null; }
function db_execute(string $s, array $p = []): void { global $DB; $DB['upd'][] = [$s, $p]; }
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/tech/dashboard.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/tech_bilan.php';
require $R.'/includes/tech_position.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Bilan\n";
$b = bilan_from_post(['tech_outcome' => 'resolue', 'tech_install_state' => 'fonctionnelle', 'tech_fault_origin' => 'usure', 'bilan_motif' => 'piece']);
check('panne résolue → terminée, réalisable, sans motif', [$b['tech_job_completed'], $b['tech_realizable'], $b['tech_incomplete_reason'], $b['tech_return_visit'], $b['tech_bad_use']], [1, 1, null, null, 0]);
$b = bilan_from_post(['tech_outcome' => 'provisoire', 'bilan_motif' => 'piece', 'bilan_motif_detail' => 'Carte électronique réf. 123', 'tech_fault_origin' => 'mauvaise_util']);
check('provisoire → non terminée, motif lisible', [$b['tech_job_completed'], $b['tech_incomplete_reason']], [0, 'Pièce à commander — Carte électronique réf. 123']);
check('mauvaise utilisation reportée sur l\'ancien champ', $b['tech_bad_use'], 1);
$b = bilan_from_post(['tech_outcome' => 'impossible', 'bilan_motif' => 'absent']);
check('impossible → non réalisable', [$b['tech_realizable'], $b['tech_incomplete_reason']], [0, 'Client absent ou accès impossible']);
$b = bilan_from_post(['tech_outcome' => 'pirate', 'tech_install_state' => '<script>', 'tech_fault_origin' => 'x']);
check('valeurs hors liste ignorées', [$b['tech_outcome'], $b['tech_install_state'], $b['tech_fault_origin'], isset($b['tech_job_completed'])], [null, null, null, false]);
check('motif relu (avec précision)', bilan_motif_split('Pièce à commander — Carte réf. 123'), ['piece', 'Carte réf. 123']);
check('motif relu (sans précision)', bilan_motif_split('Risque lié à la sécurité'), ['securite', '']);
check('ancien texte libre → autre motif', bilan_motif_split('Attente syndic'), ['autre', 'Attente syndic']);
check('ancien rapport terminé → panne résolue présélectionnée', bilan_outcome_of(['tech_job_completed' => 1]), 'resolue');
check('ancien rapport non terminé → non résolue', bilan_outcome_of(['tech_job_completed' => 0]), 'non_resolue');
check('rien de saisi → aucun choix', bilan_outcome_of([]), '');

echo "Clôture\n";
check('tout manque', bilan_missing([]), ['le résultat de l\'intervention', 'l\'état de l\'installation au départ']);
check('résolue + état : complet', bilan_missing(['tech_outcome' => 'resolue', 'tech_install_state' => 'fonctionnelle']), []);
check('non résolue : motif et retour exigés', bilan_missing(['tech_outcome' => 'non_resolue', 'tech_install_state' => 'arret']),
      ['le motif de la non-résolution', 'si un retour est à prévoir']);
check('« Autre motif » sans précision refusé', bilan_missing(['tech_outcome' => 'provisoire', 'tech_install_state' => 'partielle', 'tech_incomplete_reason' => 'Autre motif', 'tech_return_visit' => 1]),
      ['la précision du motif']);
check('non résolue complète', bilan_missing(['tech_outcome' => 'provisoire', 'tech_install_state' => 'partielle', 'tech_incomplete_reason' => 'Pièce à commander', 'tech_return_visit' => 0]), []);
check('lignes lisibles', bilan_rows(['tech_outcome' => 'provisoire', 'tech_install_state' => 'non_verifiee', 'tech_fault_origin' => 'indeterminee']),
      ['Résultat' => 'Dépannage provisoire', 'État de l\'installation au départ' => 'Non vérifiée', 'Origine de la panne' => 'Origine indéterminée']);

echo "Position\n";
$tech = ['id' => 7, 'share_location' => 1];
check('partage activé par défaut (colonne absente)', tech_shares_location(['id' => 7]), true);
check('partage coupé respecté', tech_shares_location(['id' => 7, 'share_location' => 0]), false);
$DB['upd'] = [];
check('hors trajet : refusée', tech_position_save($tech, 48.85, 2.35, 10), false);
check('  et position effacée', str_contains($DB['upd'][0][0] ?? '', 'pos_lat = NULL'), true);
$DB['enroute'] = 42; $DB['upd'] = [];
check('en trajet : enregistrée', tech_position_save($tech, 48.8566, 2.3522, 12), true);
check('  rattachée à l\'intervention en cours', end($DB['upd'][0][1]) === 7 && $DB['upd'][0][1][3] === 42, true);
check('partage coupé : refusée même en trajet', tech_position_save(['id' => 7, 'share_location' => 0], 48.85, 2.35, 10), false);
check('coordonnées impossibles refusées', tech_position_save($tech, 123.0, 2.35, 10), false);
check('point 0,0 refusé', tech_position_save($tech, 0.0, 0.0, 10), false);
$DB['upd'] = [];
tech_set_share_location(7, false);
check('couper le partage efface la position', count($DB['upd']) === 2 && str_contains($DB['upd'][1][0], 'pos_lat = NULL'), true);
check('pas de script de suivi si partage coupé', tech_position_tracker(['id' => 7, 'share_location' => 0]), '');
$DB['enroute'] = 0;
check('pas de script de suivi hors trajet', tech_position_tracker($tech), '');
$DB['enroute'] = 42;
check('script de suivi pendant le trajet', str_contains(tech_position_tracker($tech), 'tech-position.js'), true);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
