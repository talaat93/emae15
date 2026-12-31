<?php
declare(strict_types=1);
// Dépenses des techniciens (includes/expenses.php) : saisie, circuit de validation, doublons, fichiers fermés.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$R = dirname(__DIR__);
require $R.'/includes/expenses.php';
require $R.'/includes/expenses_qonto.php';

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
check('photo et prix suffisent', exp_clean(['kind' => 'cb', 'amount' => '33'], '2026-12-31')[1], '');
check('sans date : aujourd\'hui', exp_clean(['kind' => 'cb', 'amount' => '33'], '2026-12-31')[0]['expense_date'], '2026-12-31');
check('sans intervention', $d['intervention_id'], null);
foreach ([['kind' => 'x'], ['amount' => ''], ['date' => '2027-01-01'], ['date' => '2026-02-31'], ['date' => '2025-12-30'], ['kind' => ''], ['amount' => ['a']]] as $over)
    check('refusé : '.json_encode($over), exp_clean($over + [] + array_diff_key($ok, $over), '2026-12-31')[1] !== '', true);

echo "Circuit\n";
check('note de frais validée → remboursée', exp_next('valide', 'frais')['regle'], 'Remboursée');
check('achat carte validé → Qonto', exp_next('valide', 'cb')['regle'], 'Ajoutée dans Qonto');
check('pas de remboursement sans validation', isset(exp_next('a_verifier', 'frais')['regle']), false);
$st = static fn(string $s, string $q = 'attente', ?string $tx = null) => ['status' => $s, 'qonto_state' => $q, 'qonto_tx' => $tx];
check('validée : le technicien ne modifie plus', [exp_tech_editable($st('a_corriger')), exp_tech_editable($st('valide')), exp_tech_editable($st('regle'))], [true, false, false]);
check('partie dans Qonto : ni modifiée ni supprimée', [exp_tech_editable($st('a_verifier', 'envoye', 't')), exp_tech_removable($st('a_corriger', 'tva_absente', 't'))], [false, false]);

echo "TVA\n";
check('lue par Qonto', [exp_qonto_vat(['vat_amount' => 0.8]), exp_qonto_vat(['vat_amount' => null, 'vat_details' => ['items' => []]]), exp_qonto_vat(['vat_details' => ['items' => [['amount' => 0.61], ['amount' => 0.19]]]])], [0.8, null, 0.8]);

echo "Retrouver le paiement\n";
$t = static fn(string $id, float $a, string $at, array $o = []) => $o + ['id' => $id, 'amount' => $a, 'emitted_at' => $at, 'side' => 'debit', 'operation_type' => 'card', 'status' => 'completed', 'label' => 'ADEO*LEROY MERLIN', 'attachment_ids' => []];
$row = ['expense_date' => '2026-12-21', 'amount_ttc' => '87.13', 'merchant' => 'Leroy Merlin'];
$m = static fn(array $txs, array $taken = []) => exp_match($row, $txs, $taken);
check('un seul', $m([$t('a', 87.13, '2026-12-21T17:37:28Z'), $t('b', 87.14, '2026-12-21T17:00:00Z')])['found']['id'], 'a');
check('minuit passé à Paris', exp_paris_date('2026-12-20T23:30:00Z'), '2026-12-21');
check('trop loin', [$m([$t('a', 87.13, '2026-12-27T17:00:00Z')])['found'], $m([$t('a', 87.13, '2026-12-09T17:00:00Z')])['found']], [null, null]);
check('acheté quelques jours avant l\'envoi', $m([$t('a', 87.13, '2026-12-16T17:00:00Z')])['found']['id'], 'a');
check('paiement en cours compté : pas de mauvais choix', count($m([$t('a', 87.13, '2026-12-16T17:00:00Z'), $t('b', 87.13, '2026-12-21T17:00:00Z', ['status' => 'pending', 'label' => 'X'])])['candidates']), 2);
check('virement ignoré', $m([$t('a', 87.13, '2026-12-21T17:00:00Z', ['operation_type' => 'transfer'])])['found'], null);
check('deux paiements : le bon magasin, le même jour', $m([$t('a', 87.13, '2026-12-21T17:00:00Z', ['label' => 'TOTAL']), $t('b', 87.13, '2026-12-21T18:00:00Z')])['found']['id'], 'b');
$two = $m([$t('a', 87.13, '2026-12-21T17:00:00Z'), $t('b', 87.13, '2026-12-21T18:00:00Z')]);
check('deux identiques : le bureau choisit', [$two['found'], count($two['candidates'])], [null, 2]);
check('déjà pris par une autre dépense', $m([$t('a', 87.13, '2026-12-21T17:00:00Z')], ['a' => true])['found'], null);
check('justificatif déjà là : rien ajouté', [$m([$t('a', 87.13, '2026-12-21T17:00:00Z', ['attachment_ids' => ['x']])])['found'], $m([$t('a', 87.13, '2026-12-21T17:00:00Z', ['attachment_ids' => ['x']])])['already']], [null, true]);
$src = (string)file_get_contents($R.'/includes/expenses_qonto.php');
check('un seul type d\'écriture dans Qonto : le justificatif', [preg_match_all("/qonto_request\('POST'/", $src), preg_match("/qonto_request\('(PUT|PATCH|DELETE)'/", $src)], [1, 0]);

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
