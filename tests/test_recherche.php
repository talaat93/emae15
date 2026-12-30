<?php
declare(strict_types=1);
/**
 * Recherche dans les listes (assets/js/filtre.js) : chaque page de liste du menu l'active,
 * le script est chargé côté dispatcher et côté technicien. Contrôle des fichiers, sans navigateur
 * (le fonctionnement a été vérifié dans Chromium à la livraison).
 */
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$lire = static fn(string $f) => (string)@file_get_contents($ROOT.'/'.$f);

echo "\n1. Pages de liste du menu dispatcher\n";
foreach (['factures', 'finances', 'techniciens', 'tasks', 'tarifs', 'presets'] as $p) {
    check("$p active la recherche", (bool)preg_match('/\$listFilter\s*=/', $lire("dispatcher/$p.php")), true);
}
// Interventions (livraison 43) et clients (44) : leur propre recherche sur toute la base remplace la recherche « dans la liste ».
check('clients : une seule recherche, sur toute la base', !preg_match('/\$listFilter\s*=/', $lire('dispatcher/clients.php')) && str_contains($lire('dispatcher/clients.php'), 'name="q"'), true);
check('interventions : une seule recherche, sur toute la base', !preg_match('/\$listFilter\s*=/', $lire('dispatcher/interventions.php')) && str_contains($lire('dispatcher/interventions.php'), 'name="search"'), true);
check('l\'en-tête pose data-filtre sur la page', str_contains($lire('dispatcher/partials/header.php'), 'data-filtre'), true);
check('le pied de page charge le script', str_contains($lire('dispatcher/partials/footer.php'), 'assets/js/filtre.js'), true);

echo "\n2. Application technicien\n";
check('le script est chargé sur toutes les pages', str_contains($lire('tech/_ui.php'), 'assets/js/filtre.js'), true);
check('la liste des interventions cherche dans tous les onglets', str_contains($lire('tech/dashboard.php'), 'ta_resultats($trouves'), true);
check('une recherche n\'envoie que les interventions du technicien', substr_count($lire('tech/dashboard.php'), 'technician_id = ?') >= 3, true);
check('garder sa place : script chargé sur toutes les pages', str_contains($lire('tech/_ui.php'), 'assets/js/position.js'), true);
require_once dirname(__DIR__).'/includes/tech_recherche.php';
$iv = [['id' => 1, 'lastname' => 'Müller-Lefèvre', 'firstname' => 'Zoé', 'client_phone' => '+33 6 12 34 56 78', 'city' => 'Dole'], ['id' => 2, 'lastname' => 'Martin', 'firstname' => 'Paul', 'client_phone' => '07.99.88.77.66', 'city' => 'Dijon']];
$ids = static fn(string $q): array => array_column(tr_filtrer($iv, $q, ['lastname', 'firstname', 'city'], ['client_phone']), 'id');
check('nom sans accent', $ids('lefevre'), [1]);
check('mots dans le désordre, début du mot', $ids('PAU mart'), [2]);
check('ville', $ids('dole'), [1]);
check('téléphone en 06 alors qu\'il est en +33', $ids('06 12 34'), [1]);
check('téléphone sans les points', $ids('0799887766'), [2]);
check('aucun résultat', $ids('durand'), []);
check('recherche vide', $ids('  '), []);
check('retour à la liste : onglet et recherche gardés', tr_liste_url('done', 'Lefèvre'), 'tech/dashboard.php?v=done&q=Lef%C3%A8vre');
check('retour à la liste : onglet inventé ignoré', tr_liste_url('//evil', ''), 'tech/dashboard.php');
check('recherche dans la liste des prestations', str_contains($lire('tech/disp_intervention.php'), 'emaeSelectRecherche(sel)'), true);

echo "\n3. Le script\n";
$js = $lire('assets/js/filtre.js');
check('masque par une classe (style d\'origine intact)', str_contains($js, "classList.toggle('emae-cache'") && !str_contains($js, "style.display = ok"), true);
check('insensible aux accents', str_contains($js, "normalize('NFD')"), true);
check('menus déroulants de plus de 15 choix', str_contains($js, 'options.length > 15'), true);
check('aucun appel au serveur', !preg_match('/fetch\(|XMLHttpRequest/', $js), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
