<?php
declare(strict_types=1);
/**
 * Saisie rapide (livraison 25) : code postal → communes (liste officielle enregistrée dans le
 * site) et photos demandées selon le métier et l'appareil.
 */
require dirname(__DIR__).'/includes/codes_postaux.php';
require dirname(__DIR__).'/includes/nouvelle_intervention.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$cps = static fn(array $r) => array_map(static fn($x) => $x['cp'].' '.$x['ville'], $r);

echo "\n1. Fichier officiel des codes postaux\n";
$all = cpost_lines();
check('plus de 35 000 couples code postal / commune', count($all) > 35000, true);
check('chaque ligne : 5 chiffres et un nom', count(array_filter($all, static fn($l) => !preg_match('/^\d{5}$/', $l[0]) || trim($l[1]) === '')), 0);

echo "\n2. Recherche par code postal\n";
check('21000 → Dijon', $cps(cpost_search('21000')), ['21000 Dijon']);
check('dès 2 chiffres : liste', count(cpost_search('21')) > 10, true);
check('un seul chiffre : rien', cpost_search('2'), []);
$p16 = array_values(array_filter(cpost_search('75016'), static fn($x) => str_starts_with($x['commune'], 'Paris')));
check('Paris 16e : ville « Paris »', $p16[0]['ville'] ?? '', 'Paris');
check('Paris 16e : commune complète affichée', $p16[0]['commune'] ?? '', 'Paris 16e Arrondissement');
check('Corse (20000) trouvée', in_array('20000 Ajaccio', $cps(cpost_search('20000')), true), true);

echo "\n3. Recherche par nom de ville\n";
check('« dijon » : Dijon en premier', $cps(cpost_search('dijon'))[0] ?? '', '21000 Dijon');
check('« st etienne » = « Saint-Étienne »', $cps(cpost_search('st etienne'))[0] ?? '', '42000 Saint-Étienne');
check('« paris » : arrondissements en premier', $cps(cpost_search('paris'))[0] ?? '', '75001 Paris');
check('sans accent', $cps(cpost_search('chalon sur saone'))[0] ?? '', '71100 Chalon-sur-Saône');
check('une lettre : rien', cpost_search('d'), []);

echo "\n4. Photos demandées selon l'intervention\n";
check('chaudière', newiv_photos_for('chauffage', 'Chaudière gaz · Saunier Duval'), ['Photo de la chaudière', 'Photo plaque signalétique']);
check('pompe à chaleur', newiv_photos_for('chauffage', 'Pompe à chaleur air/eau'), ['Photo de l\'unité extérieure (PAC)', 'Photo plaque signalétique']);
check('électricité : tableau', newiv_photos_for('electricite', 'Tableau électrique'), ['Photo tableau électrique']);
check('électricité, portail : appareil + tableau', newiv_photos_for('electricite', 'Portail motorisé'), ['Photo de l\'appareil en cause', 'Photo tableau électrique']);
check('chauffe-eau', newiv_photos_for('plomberie', 'Chauffe-eau électrique'), ['Photo du chauffe-eau', 'Photo plaque signalétique']);
check('chauffage sans appareil : appareil + plaque', newiv_photos_for('chauffage', ''), ['Photo de l\'appareil (chaudière ou PAC)', 'Photo plaque signalétique']);
check('métier sans règle : rien', newiv_photos_for('renovation', ''), []);
check('débouchage (plomberie) : avant / après', newiv_photos_for('plomberie', 'Évacuation WC'), ['Photo avant intervention', 'Photo après intervention']);
check('5 corps de métier proposés', newiv_trades(), ['electricite', 'plomberie', 'chauffage', 'climatisation', 'ascenseur']);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
