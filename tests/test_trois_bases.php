<?php
declare(strict_types=1);
// Trois bases (15/12/2026) : la migration v15.75 corrige les textes des pages ville déjà en base,
// passage par passage, sans toucher un passage réécrit dans l'admin.

$R = dirname(__DIR__);
require $R.'/includes/city_trade_content.php';
require $R.'/includes/city_texts_bases.php';

// Base simulée : les textes tels qu'ils étaient avant (lot appliqué à l'envers).
$ROWS = [];
foreach (city_texts_seed() as $v => $pages) foreach ($pages as $m => $t) $ROWS[$v.'|'.($m === 'ville' ? '' : $m)] = $t + ['updated_by' => 'site'];
foreach (array_reverse(city_texts_bases_patch()) as [$v, $m, $c, $old, $new]) {
    $k = $v.'|'.$m;
    if ($c === 'faq') $ROWS[$k]['faq'] = array_map(fn($qa) => array_map(fn($x) => str_replace($new, $old, $x), $qa), $ROWS[$k]['faq']);
    else $ROWS[$k][$c] = str_replace($new, $old, $ROWS[$k][$c]);
}
// Une page réécrite dans l'admin : le passage visé n'y est plus.
$ROWS['quetigny|plombier']['intro'] = 'Texte réécrit par le gérant, sans le passage d\'origine. '.str_repeat('Plomberie à Quetigny. ', 15);
$ROWS['quetigny|plombier']['updated_by'] = 'admin';
$AVANT = $ROWS;
$SAVED = [];

function city_text_all(bool $reset = false): array { global $ROWS; return $ROWS; }
function city_text_save(string $v, string $m, array $t, string $by = 'admin'): void { global $ROWS, $SAVED; $SAVED[] = "$v|$m"; $ROWS[$v.'|'.$m] = $t; $ROWS[$v.'|'.$m]['updated_by'] = $by; }

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "\n1. Migration des textes en base\n";
$n = city_texts_bases_apply();
$diff = [];
foreach (city_texts_seed() as $v => $pages) foreach ($pages as $m => $t) {
    $k = $v.'|'.($m === 'ville' ? '' : $m);
    if ($k === 'quetigny|plombier') continue;
    foreach (['intro', 'meta', 'faq'] as $c) if (($ROWS[$k][$c] ?? null) !== ($t[$c] ?? null)) $diff[] = "$k/$c";
}
check('textes en base identiques aux textes d\'origine corrigés', $diff, []);
check('page réécrite dans l\'admin : intacte', $ROWS['quetigny|plombier']['intro'], $AVANT['quetigny|plombier']['intro']);
check('page réécrite dans l\'admin : non enregistrée', in_array('quetigny|plombier', $SAVED, true), false);
check('une écriture par page', count($SAVED), count(array_unique($SAVED)));
check('pages modifiées', $n, count(array_unique(array_map(fn($p) => $p[0].'|'.$p[1], city_texts_bases_patch()))) - 1);
check('autres pages non touchées', array_values(array_filter($SAVED, fn($k) => !preg_match('/^(besancon|saone|saint-vit|dijon|chenove|fontaine-les-dijon|quetigny|genlis|nuits-saint-georges)\|/', $k))), []);
check('pages du site restent « site »', $ROWS['dijon|']['updated_by'], 'site');

echo "\n2. Relancée : rien ne change\n";
$SAVED = []; $copie = $ROWS;
check('aucune page', city_texts_bases_apply(), 0);
check('textes identiques', $ROWS, $copie);

echo "\n";
echo $fail === 0 ? "TOUS LES TESTS PASSENT ($pass assertions)\n" : "ÉCHECS : $fail\n";
exit($fail === 0 ? 0 : 1);
