<?php
declare(strict_types=1);
/** Tableau de bord (livraison 41) : périodes, comparaisons, durées, échelle des graphiques, regroupement des interventions (fonctions pures) et branchements. */
require dirname(__DIR__).'/includes/tableau.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$nb = "\u{00A0}";

echo "\n1. Périodes et comparaison\n";
check('aujourd\'hui, comparé à hier', tb_range('jour', '2026-03-10'), ['2026-03-10', '2026-03-10', '2026-03-09', '2026-03-09', 'à hier']);
check('7 jours (aujourd\'hui compris)', array_slice(tb_range('7j', '2026-03-10'), 0, 4), ['2026-03-04', '2026-03-10', '2026-02-25', '2026-03-03']);
check('30 jours', array_slice(tb_range('30j', '2026-03-10'), 0, 2), ['2026-02-09', '2026-03-10']);
check('ce mois : même début du mois d\'avant', array_slice(tb_range('mois', '2026-03-10'), 0, 4), ['2026-03-01', '2026-03-10', '2026-02-01', '2026-02-10']);
check('ce mois le 31 : mois d\'avant plus court', array_slice(tb_range('mois', '2026-03-31'), 2, 2), ['2026-02-01', '2026-02-28']);
check('période inconnue : aujourd\'hui', tb_range('xx', '2026-03-10')[0], '2026-03-10');
check('hausse', tb_delta(12, 10), ['+20 %', 'up']);
check('baisse (vrai signe moins)', tb_delta(9, 12), ['−25 %', 'down']);
check('stable', tb_delta(10, 10), ['0 %', 'flat']);
check('pas de base : pas de pourcentage', tb_delta(5, 0), null);

echo "\n2. Durées, montants, échelle\n";
check('45 min', tb_duree(45.0), "45{$nb}min");
check('2 h05', tb_duree(125.0), "2{$nb}h05");
check('3 h pile', tb_duree(180.0), "3{$nb}h");
check('1 j 3 h', tb_duree(1620.0), "1{$nb}j{$nb}3{$nb}h");
check('aucune donnée', tb_duree(null), '—');
check('médiane impaire', tb_median([5, 1, 3]), 3.0);
check('médiane paire', tb_median([1, 2, 3, 10]), 2.5);
check('médiane vide', tb_median([]), null);
check('montant', tb_eur(15350.4), "15\u{202F}350 €");
check('échelle 6 → 10', tb_nice_max(6), 10.0);
check('échelle 1 900 → 2 000', tb_nice_max(1900), 2000.0);
check('échelle 0 → 1', tb_nice_max(0), 1.0);

echo "\n3. Regroupement\n";
$rev = ['payé', 'facture_envoyee'];
$rows = [
    ['technician_id' => 1, 'category' => 'chauffage', 'amount_ht' => 200, 'status' => 'payé', 'urgency' => 1, 'created_at' => '2026-03-09 08:00:00', 'scheduled_date' => '2026-03-09', 'scheduled_time' => '10:00:00', 'tech_arrived_at' => '2026-03-09 10:10:00', 'tech_completed_at' => '2026-03-09 11:10:00'],
    ['technician_id' => 1, 'category' => 'plomberie', 'amount_ht' => 100, 'status' => 'rapport_rendu', 'urgency' => 0, 'created_at' => '2026-03-08 09:00:00', 'scheduled_date' => '2026-03-10', 'scheduled_time' => '09:00:00', 'tech_arrived_at' => '2026-03-10 09:40:00', 'tech_completed_at' => '2026-03-10 10:10:00'],
    ['technician_id' => 2, 'category' => 'chauffage', 'amount_ht' => 300, 'status' => 'facture_envoyee', 'urgency' => 0, 'created_at' => '2026-03-10 07:00:00', 'scheduled_date' => null, 'scheduled_time' => null, 'tech_arrived_at' => '2026-03-10 08:00:00', 'tech_completed_at' => '2026-03-10 09:30:00'],
];
$a = tb_aggregate($rows, [3 => 2], '2026-03-09', '2026-03-10', $rev);
check('nombre terminé', $a['n'], 3);
check('CA : seulement les étapes facturables', $a['ca'], 500.0);
check('par jour', $a['days'], ['2026-03-09' => ['n' => 1, 'ca' => 200.0], '2026-03-10' => ['n' => 2, 'ca' => 300.0]]);
check('métiers triés par nombre', array_keys($a['cats']), ['chauffage', 'plomberie']);
check('à l\'heure : 15 min de marge (10 min ok, 40 min en retard)', [$a['on'], $a['timed']], [1, 2]);
check('délai appel → arrivée médian', $a['delay_med'], 60.0 * 2 + 10);
check('délai des urgences', $a['delay_urg_med'], 130.0);
check('technicien 1 : 2 terminées, 1 à l\'heure sur 2', [$a['techs'][1]['n'], $a['techs'][1]['on'], $a['techs'][1]['timed']], [2, 1, 2]);
check('technicien 1 : temps sur place médian', $a['techs'][1]['site_med'], 45.0);
check('refus comptés même sans intervention terminée', [$a['techs'][3]['refus'], $a['techs'][3]['n']], [2, 0]);

echo "\n4. Branchements\n";
$page = (string)file_get_contents($ROOT.'/dispatcher/tableau.php');
$head = (string)file_get_contents($ROOT.'/dispatcher/partials/header.php');
check('chiffre d\'affaires réservé à l\'accès finances', substr_count($page, '<?php if ($fin): ?>') >= 4 && str_contains($page, '$fin     = dispatcher_can_finance($disp);'), true);
check('menu ordinateur', str_contains($head, "disp_is_active(['tableau.php'],'tableau')"), true);
check('feuille « Plus » du téléphone', str_contains($head, "['tableau.php', 'Tableau de bord',"), true);
// Position calculée d'après la liste : ajouter une entrée au menu ne demande pas de retoucher ce test.
preg_match('/\$mMore = \[\n(.*?)\n\];/s', $head, $mm); preg_match_all("/^    \['([a-z_]+\.php)'/m", $mm[1] ?? '', $mf);
preg_match('/array_splice\(\$mMore, (\d+), 0,/', $head, $ms);
check('finances toujours après Factures dans « Plus »', $mf[1][(int)($ms[1] ?? 0) - 1] ?? null, 'factures.php');
check('module chargé', str_contains((string)file_get_contents($ROOT.'/includes/bootstrap.php'), "require_once __DIR__ . '/tableau.php';"), true);
check('table des chiffres sous le graphique', str_contains($page, 'Voir les chiffres jour par jour'), true);
check('infobulle insérée en texte (pas de HTML)', str_contains($page, ".textContent = chart.dataset.m === 'ca'") && !str_contains($page, 'tip.innerHTML'), true);
check('sombre automatique sur téléphone', str_contains($page, '@media (max-width: 768px) and (prefers-color-scheme: dark)'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
