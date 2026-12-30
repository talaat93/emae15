<?php
declare(strict_types=1);
/** Journal d'appels et modèles de SMS (livraison 37) : heures de rappel proposées et textes des SMS (fonctions pures), branchements. */
require dirname(__DIR__).'/includes/journal.php';
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

echo "\n1. Heures de rappel proposées\n";
$matin = journal_remind_presets(strtotime('2026-03-10 09:15:00'));
check('le matin : 1 h, 14 h, 18 h, demain', array_keys($matin), ['1h', 'aprem', 'soir', 'demain']);
check('dans 1 heure', $matin['1h'][1], '2026-03-10 10:15:00');
check('cet après-midi', $matin['aprem'][1], '2026-03-10 14:00:00');
check('demain 9 h', $matin['demain'][1], '2026-03-11 09:00:00');
$apm = journal_remind_presets(strtotime('2026-03-10 15:00:00'));
check('l\'après-midi : plus de 14 h', array_keys($apm), ['1h', 'soir', 'demain']);
$soir = journal_remind_presets(strtotime('2026-03-31 19:00:00'));
check('le soir : 1 h et demain', array_keys($soir), ['1h', 'demain']);
check('fin de mois : lendemain correct', $soir['demain'][1], '2026-04-01 09:00:00');

echo "\n2. Modèles de SMS\n";
$t = sms_templates(['entreprise' => 'EMAE', 'telephone' => '06 00 00 00 00', 'email' => 'contact@emae.fr', 'date' => '12/03', 'heure' => '14h00', 'technicien' => 'Thomas']);
check('six modèles', array_keys($t), ['confirme', 'en_route', 'retard', 'photo', 'rappel', 'veille']);
check('rendez-vous confirmé', $t['confirme'][1], 'EMAE : votre rendez-vous est confirmé le 12/03 à 14h00. Technicien : Thomas.');
check('technicien en route', $t['en_route'][1], 'EMAE : votre technicien Thomas est en route et arrive dans environ 20 minutes.');
check('nous avons essayé de vous joindre', $t['rappel'][1], 'EMAE : nous avons essayé de vous joindre au sujet de votre demande. Rappelez-nous au 06 00 00 00 00.');
check('photo avec e-mail', str_contains($t['photo'][1], 'contact@emae.fr'), true);
$vide = sms_templates([]);
check('sans date ni technicien : phrase correcte', $vide['confirme'][1], 'Votre dépanneur : votre rendez-vous est confirmé.');
check('sans numéro : pas de « Rappelez-nous »', str_contains($vide['rappel'][1], 'Rappelez'), false);
$long = sms_templates(['entreprise' => str_repeat('A', 200)]);
check('160 caractères au plus', max(array_map(static fn($x) => mb_strlen($x[1]), $long)) <= 160, true);
check('résultats possibles', array_keys(journal_outcomes()), ['repondu', 'pas_de_reponse', 'messagerie', 'a_rappeler', 'sms', 'note']);

echo "\n3. Branchements\n";
$api = (string)file_get_contents($ROOT.'/dispatcher/api.php');
check('API : noter un appel (jeton de session vérifié)', str_contains($api, "case 'journal_add':") && str_contains($api, "hash_equals((string)(\$_SESSION['csrf_token']"), true);
check('rappels dans les tâches automatiques', str_contains((string)file_get_contents($ROOT.'/includes/automations.php'), "'journal_check_reminders'"), true);
check('notification « À rappeler »', str_contains((string)file_get_contents($ROOT.'/includes/disp_notify.php'), "'rappel'"), true);
check('script chargé sur le dispatcher', str_contains((string)file_get_contents($ROOT.'/dispatcher/partials/footer.php'), 'assets/js/journal.js'), true);
check('carte sur la fiche intervention', str_contains((string)file_get_contents($ROOT.'/dispatcher/intervention_view.php'), "partials/journal_card.php"), true);
check('carte sur la fiche client', str_contains((string)file_get_contents($ROOT.'/dispatcher/client_view.php'), "partials/journal_card.php"), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
