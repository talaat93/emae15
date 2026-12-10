<?php
declare(strict_types=1);
// Demandes envoyées par des robots : liens d'hameçonnage, envoi instantané.

$GLOBALS['sql'] = [];
function db_fetch_all(string $s, array $p=[]): array { return []; }
function db_fetch(string $s, array $p=[]): ?array { return null; }
function db_execute(string $s, array $p=[]): void { $GLOBALS['sql'][] = [$s, $p]; }

$_SERVER['SCRIPT_NAME']='/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
boot_session();   // avant tout affichage : le jeton du formulaire vit dans la session

$pass=0;$fail=0;
function check(string $l,mixed $g,mixed $w): void { global $pass,$fail;
  if($g===$w){$pass++;echo "  ok   $l\n";}
  else{$fail++;echo "  FAIL $l\n        obtenu  ".var_export($g,true)."\n        attendu ".var_export($w,true)."\n";} }

echo "\n1. Les liens sont repérés\n";
foreach (['https://bit.ly/x', 'http://phish.example', 'Voir www.gagnant.fr', 'gain-facile.xyz/promo', 'Rejoignez t.me/arnaque',
          'hxxps://cache', 'Votre colis : livraison-poste.com', 'BTC 0,5 sur crypto-win.top.', 'WWW . exemple . fr'] as $t) {
    check('lien : '.$t, text_has_link($t), true);
}
echo "\n2. Les textes normaux passent\n";
foreach (['Plus de courant dans la cuisine', 'Fuite sous l\'évier, 2e étage', 'jean.dupont@orange.fr', 'Saint-Claude', 'M. Dupont',
          'Chauffe-eau 200 L. Merci', 'Disjoncteur qui saute vers 18h.Merci', 'Apt. 4, bât. B', 'J\'ai vu votre annonce'] as $t) {
    check('normal : '.$t, text_has_link($t), false);
}

echo "\n3. Raison du blocage\n";
$ok = ['full_name'=>'Jean Dupont','phone'=>'06 11 22 33 44','email'=>'jean@example.invalid','city'=>'Dole','message'=>'Panne de chauffe-eau','postal_code'=>'39100'];
check('vraie demande', quote_spam_reason($ok), '');
check('vraie demande remplie en 40 s', quote_spam_reason($ok, 40), '');
check('lien dans le nom', quote_spam_reason(['full_name'=>'Vous avez gagné ! https://x.ru'] + $ok), 'lien web dans le nom');
check('lien dans le message', quote_spam_reason(['message'=>'Cliquez www.promo.fr'] + $ok), 'lien web dans le message');
check('champ piège', quote_spam_reason(['website'=>'x'] + $ok), 'champ piège rempli');
check('trop rapide', quote_spam_reason($ok, 1), 'formulaire envoyé en 1 s');
check('nom très long', quote_spam_reason(['full_name'=>str_repeat('a', 90)] + $ok), 'nom anormalement long');

echo "\n4. Horodatage signé du formulaire\n";

preg_match('/value="([^"]+)"/', quote_time_field(), $m);
check('champ lisible', quote_form_age($m[1]), 0);
[$t, $sig] = explode('.', $m[1]);
check('antidaté = refusé', quote_form_age(((int)$t - 60).'.'.$sig), null);
check('absent = ignoré', quote_form_age(''), null);

echo "\n5. Aucun mail au « client » d'une demande piégée\n";
check('confirmation non envoyée', send_quote_confirmation_to_client(['full_name'=>'Gagnant https://x.ru'] + $ok), false);

echo "\n6. Rangement à part\n";
quote_mark_spam(12, 'lien web dans le nom');
[$sql, $p] = end($GLOBALS['sql']);
check('statut spam + archivée', str_contains($sql, "status = 'spam', archived = 1"), true);
check('raison notée', str_ends_with((string)$p[0], 'lien web dans le nom') && $p[1] === 12, true);
check('libellé du statut', intervention_status_config()['spam']['label'] ?? '', 'Indésirable');

echo "\n";
echo $fail === 0 ? "$pass assertions PASSENT\n" : "$fail ÉCHECS sur ".($pass+$fail)."\n";
exit($fail === 0 ? 0 : 1);
