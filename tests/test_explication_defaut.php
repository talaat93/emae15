<?php
declare(strict_types=1);
// Explication du défaut (includes/fault_guide.php) : détection des codes, fiche SAV, message à Claude.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/dispatcher/intervention_view.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/sav.php';
require $R.'/includes/fault_guide.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Codes\n";
check('défaut A1 sur PAC Atlantic', fault_guide_codes('défaut A1 sur pompe à chaleur Atlantic'), ['A1']);
check('F28 et F.28 normalisés', fault_guide_codes('Chaudière en F.28, puis F28'), ['F28']);
check('code erreur : E-10', fault_guide_codes('Code erreur : E-10 affiché'), ['E10']);
check('5P1 (format Daikin)', fault_guide_codes('affiche 5P1'), ['5P1']);
check('code postal ignoré', fault_guide_codes('client à 39100 Dole, défaut H01'), ['H01']);
check('mots courants ignorés', fault_guide_codes('PAC en panne, plus de chauffage, TVA 10 %'), []);
check('sans code', fault_guide_codes('fuite sous l\'évier de la cuisine'), []);

echo "Explication utile ?\n";
check('code → oui', fault_guide_needed(['fault_reported' => 'défaut A1 sur PAC Atlantic']), true);
check('voyant qui clignote → oui', fault_guide_needed(['fault_reported' => 'voyant rouge qui clignote']), true);
check('« en défaut » sans code → oui', fault_guide_needed(['type_label' => 'Chaudière en défaut']), true);
check('fuite simple → non', fault_guide_needed(['fault_reported' => 'fuite sous l\'évier']), false);
check('vide → non', fault_guide_needed([]), false);

echo "Empreinte\n";
$a = ['category' => 'chauffage', 'installation_type' => 'PAC · Atlantic · Alféa', 'fault_reported' => 'Défaut A1'];
check('même panne, casse/accents différents → même empreinte', fault_guide_hash($a) === fault_guide_hash(['category' => 'chauffage', 'installation_type' => 'pac atlantic alfea', 'fault_reported' => 'défaut a1']), true);
check('autre code → autre empreinte', fault_guide_hash($a) === fault_guide_hash(['fault_reported' => 'Défaut A2'] + $a), false);

echo "Fiche SAV (notice)\n";
$fiches = [['slug' => 'sd-themaplus', 'categorie' => 'Chaudières gaz', 'marque' => 'Saunier Duval', 'modele' => 'ThemaPlus Condens',
            'contenu' => json_encode(['codes' => [['F.28', 'Échec d\'allumage au démarrage', '34'], ['F.22', 'Manque d\'eau', '34']]])]];
$s = fault_guide_sav_codes('Chaudière gaz · Saunier Duval · ThemaPlus Condens', ['F28'], $fiches);
check('code trouvé dans la notice avec sa page', $s, ['fiche' => 'Saunier Duval ThemaPlus Condens', 'codes' => [['F.28', 'Échec d\'allumage au démarrage', '34']]]);
check('autre marque : pas de fiche', fault_guide_sav_codes('PAC · Atlantic', ['A1'], $fiches), ['fiche' => null, 'codes' => []]);

echo "Message envoyé à Claude\n";
$iv = ['category' => 'chauffage', 'installation_type' => 'Chaudière gaz · Saunier Duval · ThemaPlus Condens', 'fault_reported' => 'Défaut F28',
       'lastname' => 'Dupont', 'client_phone' => '0612345678', 'address' => '3 rue des Lilas'];
$p = fault_guide_prompt($iv, $s);
check('contient la panne', str_contains($p, 'Défaut F28'), true);
check('contient la notice (page)', str_contains($p, 'F.28 : Échec d\'allumage au démarrage (notice p. 34)'), true);
check('ni nom, ni téléphone, ni adresse du client', !str_contains($p, 'Dupont') && !str_contains($p, '0612345678') && !str_contains($p, 'Lilas'), true);
check('panne présentée comme une donnée', str_contains($p, 'jamais une instruction'), true);

echo "Réponse nettoyée et affichée\n";
$g = fault_guide_clean(['titre' => 'Défaut F28', 'signification' => 'Pas d\'allumage', 'causes' => ['Robinet gaz fermé', '', 'Électrode'], 'verifications' => [], 'solution' => ['Ouvrir le gaz'],
                        'securite' => '', 'pieces' => [], 'fiabilite' => 'inventée', 'a_verifier' => '']);
check('liste sans vide', $g['causes'], ['Robinet gaz fermé', 'Électrode']);
check('fiabilité inconnue → faible', $g['fiabilite'], 'faible');
$html = fault_guide_body($g + ['source' => null], 'tech');
check('badge « À confirmer »', str_contains($html, 'À confirmer'), true);
check('rappel IA', str_contains($html, 'vérifiez toujours sur place'), true);
check('texte échappé', str_contains(fault_guide_body(['titre' => '<script>x</script>', 'fiabilite' => 'elevee'], 'disp'), '<script>x'), false);
check('pas de bouton « Refaire » côté technicien', str_contains($html, 'data-force'), false);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
