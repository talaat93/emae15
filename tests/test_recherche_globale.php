<?php
declare(strict_types=1);
/** Recherche partout (livraison 34, barre façon Spotlight) : découpage des mots et conditions SQL (fonctions pures). */
require dirname(__DIR__).'/includes/recherche.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Mots et téléphone\n";
check('mots', recherche_mots('  Jean   Petit Dijon ')['mots'], ['Jean', 'Petit', 'Dijon']);
check('téléphone tapé avec espaces', recherche_mots('06 12 34 56 78')['tel'], '0612345678');
check('+33 devient 0', recherche_mots('+33 6 12 34 56 78')['tel'], '0612345678');
check('texte : pas de téléphone', recherche_mots('rue Pasteur')['tel'], '');
check('5 mots au plus', count(recherche_mots('a b c d e f g')['mots']), 5);

echo "\n2. Conditions\n";
[$w, $p] = recherche_condition(['Martin', 'Dijon'], ['c.lastname', 'c.city']);
check('chaque mot dans un champ', $w, '(c.lastname LIKE ? OR c.city LIKE ?) AND (c.lastname LIKE ? OR c.city LIKE ?)');
check('paramètres', $p, ['%Martin%', '%Martin%', '%Dijon%', '%Dijon%']);
[$w, $p] = recherche_condition(['0612'], ['c.lastname'], 'TEL');
check('chiffres : téléphone aussi', [$w, $p], ['(c.lastname LIKE ? OR TEL LIKE ?)', ['%0612%', '%0612%']]);
[$w, $p] = recherche_condition(['x'], ['a'], 'TEL', '0612345678');
check('téléphone complet : seul critère', [$w, $p], ['(TEL LIKE ?)', ['%0612345678%']]);
check('rien : aucun résultat', recherche_condition([], ['a'])[0], '1=0');

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
