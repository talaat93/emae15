<?php
declare(strict_types=1);
/** Messagerie dispatcher ↔ technicien (livraison 38) : forme des messages à l'écran (fonction pure) et branchements. */
function asset_url(string $p): string { return '/'.$p; }
require dirname(__DIR__).'/includes/messagerie.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Message vu par chaque côté\n";
$m = ['id' => 7, 'sender' => 'disp', 'sender_name' => 'Léa', 'body' => 'Passe avant 10h', 'photos' => null,
      'created_at' => date('Y-m-d').' 09:05:00', 'read_tech_at' => date('Y-m-d').' 09:06:00', 'read_disp_at' => date('Y-m-d').' 09:05:00'];
$vuBureau = msg_public($m, 'disp'); $vuTech = msg_public($m, 'tech');
check('le bureau voit son message à droite', $vuBureau['mine'], true);
check('le technicien le voit à gauche', $vuTech['mine'], false);
check('heure du jour seule', $vuBureau['at'], '09:05');
check('« Lu » : le technicien l\'a ouvert', $vuBureau['read'], true);
check('pas de « Lu » côté technicien pour un message reçu', $vuTech['read'], false);
$hier = msg_public(array_merge($m, ['created_at' => date('Y-m-d', strtotime('-1 day')).' 18:30:00']), 'disp');
check('autre jour : date et heure', $hier['at'], date('d/m', strtotime('-1 day')).' 18:30');
$ph = msg_public(array_merge($m, ['body' => null, 'photos' => json_encode(['storage/uploads/interventions/3/msg_a.jpg'])]), 'tech');
check('photo seule : adresse publique', $ph['photos'], ['/storage/uploads/interventions/3/msg_a.jpg']);
check('photo seule : texte vide', $ph['body'], '');
$nonLu = msg_public(array_merge($m, ['read_tech_at' => null]), 'disp');
check('pas encore lu', $nonLu['read'], false);

echo "\n2. Branchements\n";
$cd = (string)file_get_contents($ROOT.'/dispatcher/messages.php'); $ct = (string)file_get_contents($ROOT.'/tech/messages.php');
check('bureau : connexion dispatcher exigée', str_contains($cd, "empty(\$_SESSION['disp_id'])") && str_contains($cd, "msg_handle('disp'"), true);
check('technicien : seulement le sien ou ses renforts', str_contains($ct, 'team_member($ivId, $techId)') && str_contains($ct, "msg_handle('tech'"), true);
$inc = (string)file_get_contents($ROOT.'/includes/messagerie.php');
check('envoi : jeton de session vérifié', str_contains($inc, "hash_equals((string)(\$_SESSION['csrf_token']"), true);
check('photos : JPEG, PNG, WebP seulement', str_contains($inc, "'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'"), true);
check('coup d\'œil sans marquer lu', str_contains($inc, "\$_GET['peek']"), true);
check('notification du bureau « message »', str_contains((string)file_get_contents($ROOT.'/includes/disp_notify.php'), "'message'"), true);
check('fil sur la fiche du bureau', str_contains((string)file_get_contents($ROOT.'/dispatcher/intervention_view.php'), "dispatcher/messages.php?iv="), true);
check('bulle sur la fiche du technicien', str_contains((string)file_get_contents($ROOT.'/tech/disp_intervention.php'), "tech/messages.php?iv="), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
