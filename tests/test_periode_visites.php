<?php
declare(strict_types=1);
/**
 * Parcours des visiteurs — choix de la période (visit_period() dans includes/stats.php) :
 * jours prédéfinis, « Hier », période exacte « du / au » bornée aux jours gardés.
 */
define('EMAE_TESTS_SANS_RESEAU', true);
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_execute(string $s, array $p = []): bool { return true; }
$ROOT = dirname(__DIR__);
require_once $ROOT.'/includes/helpers.php';
require_once $ROOT.'/includes/stats.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

$now = strtotime('2026-12-19 15:00:00');
$f = static fn(array $p) => [$p['from'], $p['to'], $p['key']];
check('par défaut : 7 jours', $f(visit_period([], $now)), ['2026-12-13', '2026-12-19', '7']);
check('aujourd\'hui', $f(visit_period(['j' => '1'], $now)), ['2026-12-19', '2026-12-19', '1']);
check('3 mois', $f(visit_period(['j' => '90'], $now)), ['2026-09-21', '2026-12-19', '90']);
check('valeur inconnue : 7 jours', visit_period(['j' => '12'], $now)['key'], '7');
check('hier', $f(visit_period(['p' => 'hier'], $now)), ['2026-12-18', '2026-12-18', 'hier']);
check('hier : libellé', visit_period(['p' => 'hier'], $now)['label'], 'hier');
check('période exacte', $f(visit_period(['du' => '2026-12-01', 'au' => '2026-12-10'], $now)), ['2026-12-01', '2026-12-10', 'exacte']);
check('libellé de la période', visit_period(['du' => '2026-12-01', 'au' => '2026-12-10'], $now)['label'], 'du 01/12/2026 au 10/12/2026');
check('un seul jour', visit_period(['du' => '2026-12-05', 'au' => '2026-12-05'], $now)['label'], 'le 05/12/2026');
check('dates inversées remises dans l\'ordre', $f(visit_period(['du' => '2026-12-10', 'au' => '2026-12-01'], $now)), ['2026-12-01', '2026-12-10', 'exacte']);
check('une seule date : ce jour-là', $f(visit_period(['du' => '2026-12-03'], $now)), ['2026-12-03', '2026-12-03', 'exacte']);
check('fin dans le futur : bornée à aujourd\'hui', visit_period(['du' => '2026-12-15', 'au' => '2027-01-10'], $now)['to'], '2026-12-19');
check('début trop ancien : borné aux 90 jours gardés', visit_period(['du' => '2026-01-01', 'au' => '2026-12-02'], $now)['from'], '2026-09-21');
check('date invalide ignorée', visit_period(['du' => '2026-02-30', 'au' => 'xx'], $now)['key'], '7');
check('la période exacte l\'emporte sur j', visit_period(['j' => '30', 'du' => '2026-12-01', 'au' => '2026-12-02'], $now)['key'], 'exacte');
check('paramètres des liens', visit_period(['du' => '2026-12-01', 'au' => '2026-12-02'], $now)['query'], ['du' => '2026-12-01', 'au' => '2026-12-02']);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
