<?php
declare(strict_types=1);
// Dépenses des techniciens (includes/expenses.php) : saisie, circuit de validation, doublons, fichiers fermés.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$R = dirname(__DIR__);
require $R.'/includes/expenses.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Montant\n";
check('virgule', exp_amount('24,90'), 24.9);
check('espaces et euro', exp_amount("1 234,5\u{202F}€"), 1234.5);
foreach (['', '0', '-5', '12,345', 'abc', '1.234,50'] as $bad) check('refusé : « '.$bad.' »', exp_amount($bad), null);

echo "Formulaire\n";
$ok = ['kind' => 'cb', 'amount' => '33', 'date' => '2026-12-30', 'merchant' => '  Leroy   Merlin ', 'category' => 'materiel', 'intervention_id' => '', 'note' => ''];
[$d, $err] = exp_clean($ok, '2026-12-31');
check('accepté', $err, '');
check('magasin nettoyé', $d['merchant'], 'Leroy Merlin');
check('sans intervention', $d['intervention_id'], null);
foreach ([['kind' => 'x'], ['amount' => ''], ['date' => '2027-01-01'], ['date' => '2026-02-31'], ['date' => '2025-12-30'], ['merchant' => ' '], ['category' => ''], ['merchant' => ['a']]] as $over)
    check('refusé : '.json_encode($over), exp_clean($over + [] + array_diff_key($ok, $over), '2026-12-31')[1] !== '', true);

echo "Circuit\n";
check('note de frais validée → remboursée', exp_next('valide', 'frais')['regle'], 'Remboursée');
check('achat carte validé → Qonto', exp_next('valide', 'cb')['regle'], 'Ajoutée dans Qonto');
check('pas de remboursement sans validation', isset(exp_next('a_verifier', 'frais')['regle']), false);
check('validée : le technicien ne modifie plus', [exp_tech_editable('a_corriger'), exp_tech_editable('valide'), exp_tech_editable('regle')], [true, false, false]);

echo "Doublons et export\n";
$l = static fn(int $id, int $t, string $a, string $s = 'a_verifier') => ['id' => $id, 'technician_id' => $t, 'expense_date' => '2026-12-30', 'amount_ttc' => $a, 'status' => $s];
check('même technicien, date et montant', exp_doubles([$l(1, 1, '14.50'), $l(2, 1, '14.50'), $l(3, 2, '14.50'), $l(4, 1, '9.00')]), [1 => true, 2 => true]);
check('une refusée ne compte pas', exp_doubles([$l(1, 1, '14.50'), $l(2, 1, '14.50', 'refuse')]), []);
check('formule neutralisée dans le tableur', [exp_csv_cell('=1+1'), exp_csv_cell('Total')], ["'=1+1", 'Total']);

echo "Fichiers fermés\n";
check('dossier interdit au web', str_contains((string)file_get_contents($R.'/.htaccess'), 'RewriteRule ^storage/uploads/depenses/ - [F,L]'), true);
check('jamais versionné', str_contains((string)file_get_contents($R.'/.gitignore'), 'storage/uploads/depenses/'), true);
check('le technicien ne lit que les siens', str_contains((string)file_get_contents($R.'/tech/depense_fichier.php'), "(int)\$tech['id'])"), true);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
