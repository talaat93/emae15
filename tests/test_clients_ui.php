<?php
declare(strict_types=1);
/** Clients façon Contacts (livraison 44) : initiales, lettres, ancienneté, numéros lisibles, pages. */
require dirname(__DIR__).'/includes/clients_ui.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Initiales et lettres\n";
check('initiales nom + prénom', cl_initiales('Durand', 'Paul'), 'DP');
check('initiales accentuées', cl_initiales('élise', 'Ève'), 'ÉÈ');
check('initiales sans prénom', cl_initiales('Martin', null), 'M');
check('initiales vides', cl_initiales('', ''), '?');
check('lettre simple', cl_lettre('martin'), 'M');
check('lettre sans accent', cl_lettre('Étienne'), 'E');
check('lettre Ç', cl_lettre('Çelik'), 'C');
check('chiffre → #', cl_lettre('3F Habitat'), '#');
check('vide → #', cl_lettre(''), '#');
$g = cl_grouper([['lastname' => '1001 Nuits'], ['lastname' => 'Abel'], ['lastname' => 'Émile'], ['lastname' => 'Durand'], ['lastname' => 'Eric']]);
check('groupes dans l\'ordre, # en dernier', array_keys($g), ['A', 'E', 'D', '#']);
check('Émile et Eric dans E', count($g['E']), 2);

echo "\n2. Ancienneté et téléphone\n";
check('client depuis', cl_depuis('2024-03-15 10:00:00'), 'Client depuis mars 2024');
check('août accentué', cl_depuis('2023-08-01'), 'Client depuis août 2023');
check('sans date', cl_depuis(null), '');
check('mobile par paires', cl_tel('0612121212'), '06 12 12 12 12');
check('déjà espacé', cl_tel('06.12.12.12.12'), '06 12 12 12 12');
check('+33', cl_tel('+33 612121212'), '+33 6 12 12 12 12');
check('étranger inchangé', cl_tel('+41 22 123 45 67'), '+41 22 123 45 67');

echo "\n3. Pages\n";
$l = (string)file_get_contents($ROOT.'/dispatcher/clients.php');
$v = (string)file_get_contents($ROOT.'/dispatcher/client_view.php');
check('liste : une seule recherche (pas la recherche « dans la liste » en double)', !preg_match('/\$listFilter\s*=/', $l) && substr_count($l, 'type="search"') === 1, true);
check('liste : Tous / Impayés', str_contains($l, '>Tous</a>') && str_contains($l, '>Impayés</a>'), true);
check('liste : interventions comptées en une requête', str_contains($l, 'GROUP BY client_id') && !str_contains($l, 'client_intervention_count('), true);
check('liste : création de client inchangée', str_contains($l, "'create_client'") && str_contains($l, 'redirect_to(\'dispatcher/client_view.php?id=\' . $newId)'), true);
check('fiche : appeler garde le journal d\'appels', str_contains($v, 'data-j-client="\'.$id.\'"'), true);
check('fiche : boutons Appeler, SMS, E-mail, Itinéraire', str_contains($v, '>Appeler</a>') && str_contains($v, '>SMS</a>') && str_contains($v, '>E-mail</a>') && str_contains($v, '>Itinéraire</a>'), true);
check('fiche : champs vides masqués', str_contains($v, "static fn(\$r) => \$r[1] !== ''"), true);
check('fiche : ancres conservées', str_contains($v, 'id="finances"') && str_contains($v, 'id="documents"') && str_contains($v, 'id="notes"'), true);
check('fiche : modification et notes inchangées', str_contains($v, "=== 'update'") && str_contains($v, "=== 'add_note'"), true);
check('pas de tiret long dans les libellés de documents', !str_contains($v, "'Devis '.\$dv['number'].' — '"), true);
check('sombre automatique sur téléphone', str_contains($l, 'prefers-color-scheme: dark') && str_contains($v, 'prefers-color-scheme: dark'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
