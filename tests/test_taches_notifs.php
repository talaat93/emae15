<?php
declare(strict_types=1);
/** Tâches façon Rappels, notifications lisibles, qualifier sans pictogrammes (livraison 45). */
require dirname(__DIR__).'/includes/disp_notify.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$nb = "\u{00A0}";

echo "\n1. Notifications : textes\n";
check('minutes', disp_notif_duree(45), "45{$nb}min");
check('heures pile', disp_notif_duree(120), "2{$nb}h");
check('heures et minutes', disp_notif_duree(653), "10{$nb}h{$nb}53");
check('titre : tiret long remplacé', disp_notif_texte('Retard — Talaat · INT-1'), 'Retard · Talaat · INT-1');
check('corps : retard en heures', disp_notif_texte('Durand (Dijon) : pas parti — rendez-vous à 9h00 (+653 min).', ', '), "Durand (Dijon) : pas parti, rendez-vous à 9h00, 10{$nb}h{$nb}53 de retard.");
check('titre : préfixe redondant retiré', disp_notif_titre('Retard — Talaat · INT-1', 'Retard'), 'Talaat · INT-1');
check('titre : paiement', disp_notif_titre('Paiement reçu — facture F-12', 'Paiement reçu'), 'Facture F-12');
check('titre : qui a écrit reste', disp_notif_titre('Message de Karim — INT-1', "Message d'un technicien"), 'Message de Karim · INT-1');
check('titre : « À rappeler : » retiré', disp_notif_titre('À rappeler : Durand Paul', 'À rappeler'), 'Durand Paul');
check('texte sans retard inchangé', disp_notif_texte('Paiement reçu'), 'Paiement reçu');
check('aujourd\'hui', disp_notif_jour('2026-03-10 09:00:00', '2026-03-10'), "Aujourd'hui");
check('hier', disp_notif_jour('2026-03-09 23:59:00', '2026-03-10'), 'Hier');
check('hier au 1er mars', disp_notif_jour('2026-02-28 10:00:00', '2026-03-01'), 'Hier');
check('jour de la semaine', disp_notif_jour('2026-03-02 10:00:00', '2026-03-10'), 'lundi 2 mars');
check('autre année', disp_notif_jour('2025-12-24 10:00:00', '2026-03-10'), 'mercredi 24 décembre 2025');
$ok = true; foreach (array_keys(disp_notif_kinds()) as $k) if (!str_contains(disp_notif_icon($k), '<')) $ok = false;
check('une icône par type', $ok, true);

echo "\n2. Pages\n";
$n = (string)file_get_contents($ROOT.'/dispatcher/notifications.php');
$t = (string)file_get_contents($ROOT.'/dispatcher/tasks.php');
$q = (string)file_get_contents($ROOT.'/dispatcher/qualify.php');
check('notifications : groupées par jour', str_contains($n, 'disp_notif_jour('), true);
check('notifications : Toutes / Non lues', str_contains($n, '>Toutes</a>') && str_contains($n, 'non_lues=1'), true);
check('notifications : ouverture et lecture inchangées', str_contains($n, "isset(\$_GET['go'])") && str_contains($n, "'all_read'"), true);
check('tâches : à faire par défaut', str_contains($t, ": 'pending';"), true);
check('tâches : création, fin, suppression inchangées', str_contains($t, "'create'") && str_contains($t, "'complete'") && str_contains($t, "'delete'") && str_contains($t, 'notify_task_created($newTask)'), true);
check('tâches : case ronde pour terminer', str_contains($t, 'class="tk-check'), true);
check('tâches : plus de recherche « dans la liste » en double', !preg_match('/\$listFilter\s*=/', $t), true);
check('tâches : plus de formulaire écrasé sur téléphone', !str_contains($t, 'grid-template-columns:1fr 380px'), true);
$emoji = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{26FF}]/u';
check('qualifier : sans pictogramme (hors icône du menu ☰)', !preg_match($emoji, str_replace('☰', '', $q)), true);
check('qualifier : ne parle plus de « Claude » dans le sous-titre', !str_contains($q, "(Claude n\\'est pas configuré)"), true);
check('badge des demandes sans pictogramme', !preg_match($emoji, (string)file_get_contents($ROOT.'/includes/helpers.php') === false ? '' : (function () use ($ROOT) { $s = (string)file_get_contents($ROOT.'/includes/helpers.php'); $i = strpos($s, 'function quote_type_badge'); return substr($s, $i, 900); })()), true);
check('sombre automatique sur téléphone', str_contains($n, 'prefers-color-scheme: dark') && str_contains($t, 'prefers-color-scheme: dark'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
