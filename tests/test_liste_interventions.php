<?php
declare(strict_types=1);
/** Liste des interventions (livraison 43) : vues rapides, dates lisibles, une seule recherche. */
require dirname(__DIR__).'/includes/workflow.php';
require dirname(__DIR__).'/includes/liste_interventions.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Vues rapides\n";
$iv = static fn(string $st, array $x = []): array => $x + ['status' => $st, 'technician_id' => 1, 'scheduled_date' => '2026-03-10', 'urgency' => 0];
check('à planifier : pas encore assignée', ivl_match('a_planifier', $iv('a_assigner')), true);
check('à planifier : assignée mais sans date', ivl_match('a_planifier', $iv('assigné', ['scheduled_date' => null])), true);
check('à planifier : annulée exclue', ivl_match('a_planifier', $iv('annulé', ['technician_id' => null])), false);
check('planifiée', ivl_match('planifiees', $iv('assigné')), true);
check('en cours : en route', ivl_match('en_cours', $iv('en_route')), true);
check('à relire : rapport rendu', ivl_match('a_relire', $iv('rapport_rendu')), true);
check('à relire : rapport à revoir', ivl_match('a_relire', $iv('a_revoir')), true);
check('terminées : payée', ivl_match('terminees', $iv('payé')), true);
check('terminées : pas le rapport encore à relire', ivl_match('terminees', $iv('rapport_rendu')), false);
check('urgentes : ouverte', ivl_match('urgentes', $iv('assigné', ['urgency' => 1])), true);
check('urgentes : terminée exclue', ivl_match('urgentes', $iv('payé', ['urgency' => 1])), false);
check('toutes', ivl_match('', $iv('annulé')), true);
check('vue « À planifier » en premier après « Toutes »', array_slice(array_keys(ivl_vues()), 0, 2), ['', 'a_planifier']);

echo "\n2. Dates\n";
$t = '2026-03-10';
check('aujourd\'hui avec heure', ivl_date_label('2026-03-10', '14:00:00', $t), "Aujourd'hui · 14:00");
check('demain sans heure', ivl_date_label('2026-03-11', null, $t), 'Demain');
check('hier', ivl_date_label('2026-03-09', '', $t), 'Hier');
check('même année', ivl_date_label('2026-01-05', '08:30:00', $t), 'lun. 5 janv. · 08:30');
check('août (accent)', ivl_date_label('2026-08-14', null, $t), 'ven. 14 août');
check('autre année', ivl_date_label('2025-12-02', null, $t), '02/12/2025');
check('sans date', ivl_date_label(null, null, $t), 'À planifier');
check('passage à l\'heure d\'été sans décalage', ivl_date_label('2026-03-30', null, '2026-03-29'), 'Demain');

echo "\n3. Page\n";
$p = (string)file_get_contents($ROOT.'/dispatcher/interventions.php');
check('une seule recherche (plus la recherche « dans la liste » en double)', !str_contains($p, '$listFilter  = true;') && substr_count($p, 'type="search"') === 1, true);
check('filtres repliés derrière un bouton', str_contains($p, 'id="ivl-panel" hidden'), true);
check('filtres actifs retirables', str_contains($p, 'Retirer le filtre'), true);
check('statut écrit en texte, pas en couleur seule', str_contains($p, "<i style=\"background:<?= e(\$sc['color']) ?>\"></i><?= e(\$sc['label']) ?>"), true);
check('sombre automatique sur téléphone', str_contains($p, '@media (max-width: 768px) and (prefers-color-scheme: dark)'), true);
check('accueil : tuile « À planifier » vers la même vue', str_contains((string)file_get_contents($ROOT.'/dispatcher/index.php'), 'interventions.php?vue=a_planifier'), true);
check('tableau de bord : rapports à relire vers la vue', str_contains((string)file_get_contents($ROOT.'/dispatcher/tableau.php'), 'interventions.php\')) ?>?vue=a_relire'), true);
check('ancien lien ?status= toujours compris', str_contains($p, "if (\$fStatus)   \$filters['status']"), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
