<?php
declare(strict_types=1);
/** Carte du bureau (livraison 40, sur la position partagée pendant le trajet) : liste des techniciens en trajet, appeler, message, affichage sur téléphone. */
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$map = (string)file_get_contents($ROOT.'/dispatcher/map.php');
$api = (string)file_get_contents($ROOT.'/dispatcher/api.php');
$pos = (string)file_get_contents($ROOT.'/includes/tech_position.php');
echo "\n1. Une seule source de position\n";
check('API : positions du trajet (includes/tech_position.php)', str_contains($api, "case 'tech_positions':\n            echo json_encode(tech_live_positions());"), true);
check('une seule action tech_positions', substr_count($api, "case 'tech_positions':"), 1);
check('pas de second système de position', file_exists($ROOT.'/includes/positions.php') || file_exists($ROOT.'/assets/js/partage-position.js'), false);
check('téléphone du technicien pour « Appeler »', str_contains($pos, "'phone'    =>"), true);
echo "\n2. Carte\n";
check('liste des techniciens en trajet', str_contains($map, 'Techniciens en trajet'), true);
check('fenêtre : appeler', str_contains($map, "'<a class=\"popup-link\" href=\"tel:'"), true);
check('fenêtre : message (messagerie de l\'intervention)', str_contains($map, "#messages\">Message</a>"), true);
check('case pour masquer les techniciens', str_contains($map, 'id="show-techs"'), true);
check('marqueurs sous la barre de titre', str_contains($map, 'isolation: isolate'), true);
check('téléphone : carte puis listes', str_contains($map, '#map { height: 58vh; flex: none; }'), true);
check('filtre technicien : identifiant renvoyé par l\'API', str_contains($api, "'tech_id'   => (int)(\$r['technician_id'] ?? 0),"), true);
echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
