<?php
declare(strict_types=1);
// Lot 4 : stock du véhicule, mode hors connexion.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/vehicle_stock.php';
require $R.'/includes/tech_offline.php';
ob_end_clean();

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Stock\n";
check('nom comparable', stock_norm('  Sonde   EXTÉRIEURE '), 'sonde exterieure');
check('quantité décimale', stock_qty('1,5'), 1.5);
check('quantité vide → 1', stock_qty(''), 1.0);
$stock = [['item_id' => 3, 'name' => 'Sonde extérieure'], ['item_id' => 7, 'name' => 'Joint 15x21']];
check('matériel du rapport retiré du véhicule', stock_consumption([
    ['name' => 'sonde exterieure', 'qty' => '1'], ['name' => 'Joint 15x21', 'qty' => '2'], ['name' => 'Joint 15x21', 'qty' => '1,5'], ['name' => 'Silicone', 'qty' => '1'],
], $stock), [3 => 1.0, 7 => 3.5]);
check('rien ne correspond', stock_consumption([['name' => 'Autre']], $stock), []);
check('lignes invalides ignorées', stock_consumption(['x', ['qty' => 2]], $stock), []);
check('vide', stock_level(0, 2), 'vide');
check('bas (au minimum)', stock_level(2, 2), 'bas');
check('ok', stock_level(3, 2), 'ok');
check('sans minimum : ok', stock_level(1, null), 'ok');
check('motifs', array_keys(stock_reasons()), ['utilise', 'reassort', 'correction', 'inventaire']);

echo "Hors connexion\n";
$now = 1_800_000_000;
check('sans offline_at : maintenant', offline_ts([], $now), $now);
check('action faite il y a 40 min', offline_ts(['offline_at' => (string)(($now - 2400) * 1000)], $now), $now - 2400);
check('il y a plus de 12 h : maintenant', offline_ts(['offline_at' => (string)(($now - 13 * 3600) * 1000)], $now), $now);
check('dans le futur (horloge du téléphone) : maintenant', offline_ts(['offline_at' => (string)(($now + 600) * 1000)], $now), $now);
check('légère avance tolérée, ramenée à maintenant', offline_ts(['offline_at' => (string)(($now + 60) * 1000)], $now), $now);
check('valeur farfelue : maintenant', offline_ts(['offline_at' => 'abc'], $now), $now);
check('parti en retard (> 20 min)', offline_late(20, ['offline_at' => (string)(($now - 1800) * 1000)], $now), true);
check('pas en retard', offline_late(20, ['offline_at' => (string)(($now - 60) * 1000)], $now), false);

$sw = file_get_contents($R.'/tech/sw.js');
check('service worker : pages réseau d\'abord', str_contains($sw, "Promise.race([fetch(req), timeout(8000)])"), true);
check('service worker : redirection (connexion) jamais gardée', str_contains($sw, '!res.redirected'), true);
check('service worker : les envois ne passent pas par le cache', str_contains($sw, "if (req.method !== 'GET') return;"), true);
$js = file_get_contents($R.'/assets/js/tech-offline.js');
check('file : heure réelle jointe', str_contains($js, "entries.push(['offline_at', String(Date.now()), null]);"), true);
check('file : jeton de la session en cours', str_contains($js, "if (e[0] === 'csrf_token' && cfg.csrf) fd.append(e[0], cfg.csrf);"), true);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
