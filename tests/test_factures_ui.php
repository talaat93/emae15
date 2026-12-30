<?php
declare(strict_types=1);
/** Factures et finances (livraison 46) : liste claire, mêmes filtres, textes sans tirets longs. */
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$f = (string)file_get_contents($ROOT.'/dispatcher/factures.php');
$n = (string)file_get_contents($ROOT.'/dispatcher/finances.php');

echo "\n1. Liste des factures\n";
check('une seule recherche (plus la recherche « dans la liste »)', !preg_match('/\$listFilter\s*=/', $f) && substr_count($f, 'type="search"') === 1, true);
check('vues : Toutes, À valider, Impayées, En retard, Payées', str_contains($f, "['' => 'Toutes', 'brouillon' => 'À valider', 'impayees' => 'Impayées', 'retard' => 'En retard', 'payee' => 'Payées']"), true);
check('filtres d\'origine gardés (statut, recherche, dates)', str_contains($f, "\$f['status'] === 'impayees'") && str_contains($f, "\$f['status'] === 'retard'") && str_contains($f, "'from'") && str_contains($f, "'to'"), true);
check('retard affiché avec le nombre de jours', str_contains($f, "'En retard · '.invoice_days_late(\$r).' j'"), true);
check('reste dû en rouge', str_contains($f, "fl-d<?= \$reste > 0 ? ' due' : '' ?>"), true);
check('Pennylane en direct toujours accessible', str_contains($f, "factures.php?vue=pennylane"), true);

echo "\n2. Écran d'une facture\n";
check('retour « ‹ Factures »', str_contains($f, 'class="fac-back"'), true);
check('actions inchangées (save, send, paid, relances, Pennylane)', str_contains($f, "\$action === 'save'") && str_contains($f, "\$action === 'send'") && str_contains($f, "\$action === 'paid'") && str_contains($f, "'reminder_send'") && str_contains($f, "'pl_refresh'"), true);
check('confirmation du paiement conservée', str_contains($f, "confirmer_paiement=1#paiement"), true);
check('plus de tiret long dans les boutons et relances', !str_contains($f, "Valider et envoyer' ?> — ") && !str_contains($f, "Relance n° <?= (int)\$rm['level'] ?> — "), true);
check('pas de débordement sur téléphone', str_contains($f, '.fac-grid { grid-template-columns: minmax(0, 1fr); }'), true);

echo "\n3. Finances\n";
check('une seule recherche (plus la recherche « dans la liste »)', !preg_match('/\$listFilter\s*=/', $n), true);
check('accès réservé aux finances', str_contains($n, 'require_finance_access($disp);'), true);
check('plus de pictogramme ⚠', !str_contains($n, "content: '⚠ '"), true);
check('infobulle sans tiret long', !str_contains($n, "' — facturé '"), true);
check('couleurs du graphique en sombre validées', str_contains($n, '--fin-s1: #338ced; --fin-s2: #e8703a;'), true);
check('sombre automatique sur téléphone', str_contains($f, 'prefers-color-scheme: dark') && str_contains($n, 'prefers-color-scheme: dark'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
