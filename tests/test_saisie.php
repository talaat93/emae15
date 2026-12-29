<?php
declare(strict_types=1);
/**
 * Saisie intelligente (livraison 31) : rue extraite d'une adresse, pannes écrites à la main à
 * retenir, listes nationales de prénoms et de noms, types de voie.
 */
require dirname(__DIR__).'/includes/saisie.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Rue d'une adresse (pour l'apprendre)\n";
check('numéro retiré', saisie_rue('12 rue des Lilas'), 'rue des Lilas');
check('bis et virgule', saisie_rue('4 bis, avenue Victor Hugo'), 'avenue Victor Hugo');
check('abréviation remplacée', saisie_rue('7 bd de la Paix'), 'boulevard de la Paix');
check('majuscule de tête mise en minuscule', saisie_rue('3 Rue Pasteur'), 'rue Pasteur');
check('Grande Rue acceptée', saisie_rue('15 grande rue'), 'Grande Rue');
check('sans type de voie : rien', saisie_rue('12 Les Hauts de Dijon'), null);
check('trop court : rien', saisie_rue('2 r'), null);
check('code postal dans le champ : rien', saisie_rue('3 rue X 21000 Dijon'), null);

echo "\n2. Pannes écrites à la main\n";
$known = ['Plus de chauffage', 'Code erreur affiché : '];
check('nouvelle panne retenue', saisie_pannes_nouvelles("Plus de chauffage\nRadiateur de la salle de bain froid", $known), ['Radiateur de la salle de bain froid']);
check('déjà connue (sans accent ni casse) : ignorée', saisie_pannes_nouvelles('plus de CHAUFFAGE.', $known), []);
check('téléphone ou e-mail : ignoré', saisie_pannes_nouvelles("Rappeler au 06 12 34 56 78\nclient@mail.fr à recontacter", []), []);
check('trop court : ignoré', saisie_pannes_nouvelles('Fuite', []), []);
check('majuscule au début', saisie_pannes_nouvelles('fuite sous le ballon', []), ['Fuite sous le ballon']);

echo "\n3. Listes nationales et types de voie\n";
$pre = saisie_liste('prenoms.txt'); $nom = saisie_liste('noms.txt');
check('5 000 prénoms', count($pre), 5000);
check('5 000 noms', count($nom), 5000);
check('sans doublon', [count(array_unique($pre)), count(array_unique($nom))], [5000, 5000]);
check('les plus fréquents en tête', [$pre[0], $nom[0]], ['Jean', 'Martin']);
check('accents remis', [in_array('Hélène', $pre, true), in_array('Guérin', $nom, true), in_array('Petit', $nom, true)], [true, true, true]);
$voies = []; foreach (saisie_voies() as [$v, $ab]) $voies[$v] = $ab;
check('bd → boulevard', in_array('bd', $voies['boulevard'] ?? [], true), true);
check('bou → boulevard', in_array('bou', $voies['boulevard'] ?? [], true), true);
check('environ 800 rues courantes', count(saisie_rues_courantes()) >= 600 && in_array('de la République', saisie_rues_courantes(), true) && in_array('des Tilleuls', saisie_rues_courantes(), true), true);
check('clé de comparaison', saisie_cle('  Hôpital-Saint Éloi '), 'hopital saint eloi');

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
