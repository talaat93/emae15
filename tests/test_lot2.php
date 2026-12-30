<?php
declare(strict_types=1);
// Lot 2 : plaque signalétique, rapport dicté, codes défaut appris, ticket depuis un e-mail.

function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void {}
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
ob_start();
require $R.'/includes/helpers.php';
require $R.'/includes/sav.php';
require $R.'/includes/fault_guide.php';
require $R.'/includes/device_history.php';
require $R.'/includes/nameplate.php';
require $R.'/includes/dictation.php';
require $R.'/includes/fault_learned.php';
ob_end_clean();

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Plaque signalétique\n";
check('libellé Type · Marque · Modèle', nameplate_installation_label(['type_appareil' => 'Pompe à chaleur', 'marque' => 'Atlantic', 'modele' => 'Alféa  Extensa 8']), 'Pompe à chaleur · Atlantic · Alféa Extensa 8');
check('champs vides ignorés', nameplate_installation_label(['type_appareil' => '', 'marque' => 'Daikin', 'modele' => '']), 'Daikin');
check('doublon ignoré', nameplate_installation_label(['type_appareil' => 'Chaudière', 'marque' => 'chaudière', 'modele' => 'X']), 'Chaudière · X');
$c = nameplate_clean(['lisible' => 1, 'numero_serie' => str_repeat('9', 300), 'inconnu' => 'x']);
check('n° de série borné à 120', mb_strlen($c['numero_serie']), 120);
check('champ inconnu retiré', isset($c['inconnu']), false);
check('lisible en booléen', $c['lisible'], true);
check('schéma : tous les champs requis', count(nameplate_schema()['required']), count(nameplate_fields()) + 2);
check('lignes pour le bureau', nameplate_rows(['tech_nameplate' => json_encode(['marque' => 'Atlantic', 'modele' => '', 'numero_serie' => 'AB12'])]), ['Marque' => 'Atlantic', 'N° de série' => 'AB12']);
check('rien lu → aucune ligne', nameplate_rows([]), []);
check('sans IA, pas de bouton', nameplate_card(['id' => 1], '/x', 't'), '');

echo "Rapport dicté\n";
$p = dictation_prompt('Chauffage', 'la sonde est terre yeure HS je l ai changée', 'Pompe à chaleur · Atlantic', 'Défaut A1');
check('le texte dicté est dans la demande', str_contains($p, 'terre yeure'), true);
check('rappel : ne rien ajouter', str_contains($p, 'N\'ajoute AUCUNE information'), true);
check('l\'appareil est donné', str_contains($p, 'Atlantic'), true);
check('vide refusé', dictation_clean([], '   ')['ok'], false);
$r = dictation_clean(['category' => 'chauffage'], 'remplacé le  thermocouple');
check('sans IA : texte mis tel quel dans les travaux', $r['data']['travaux'], 'remplacé le thermocouple');
check('sans IA : signalé', $r['ok'], false);
check('bloc de dictée affiché', str_contains(dictation_card(5, '/tech/dictee.php', 'tok'), 'data-id="5"'), true);

echo "Codes appris\n";
check('même code, même marque → retenu', fault_learned_matches(['installation_type' => 'PAC Atlantic Alféa'], ['device_words' => 'atlantic loria']), true);
check('autre marque → pas retenu', fault_learned_matches(['installation_type' => 'PAC Daikin Altherma'], ['device_words' => 'atlantic alfea']), false);
check('pas d\'appareil : même métier', fault_learned_matches(['installation_type' => '', 'category' => 'chauffage'], ['device_words' => 'atlantic', 'category' => 'chauffage']), true);
check('pas d\'appareil : autre métier', fault_learned_matches(['category' => 'plomberie'], ['device_words' => '', 'category' => 'chauffage']), false);
$rows = [['code' => 'A1', 'installation' => 'PAC Atlantic', 'outcome' => 'resolue', 'cause' => 'sonde extérieure HS', 'fix' => 'sonde remplacée', 'when' => '2026-11-02 10:00:00', 'tech' => 'Jean', 'intervention_id' => 9, 'id' => 1]];
$pr = fault_learned_prompt($rows);
check('retours donnés à l\'IA', str_contains($pr, 'A1 sur PAC Atlantic (résolu) — cause : sonde extérieure HS — fait : sonde remplacée'), true);
check('aucun retour → rien', fault_learned_prompt([]), '');
$h = fault_learned_html($rows, 'tech');
check('bloc « Déjà résolu par l\'équipe »', str_contains($h, 'Déjà résolu par l\'équipe (1 fois)'), true);
check('technicien : pas de lien vers le bureau', str_contains($h, 'intervention_view'), false);
check('dispatcher : lien vers l\'intervention', str_contains(fault_learned_html($rows, 'disp'), 'intervention_view.php?id=9'), true);
check('texte échappé', str_contains(fault_learned_html([['cause' => '<b>x'] + $rows[0]], 'tech'), '&lt;b&gt;x'), true);
check('prompt de l\'explication : retours inclus', str_contains(fault_guide_prompt(['category' => 'chauffage', 'fault_reported' => 'Défaut A1'], ['fiche' => '', 'codes' => [], 'page' => 0], $rows), 'RETOURS DE NOS TECHNICIENS'), true);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
