<?php
declare(strict_types=1);
// Export CSV des demandes depuis l'administration.

function db_fetch_all(string $s, array $p=[]): array { return []; }
function db_fetch(string $s, array $p=[]): ?array { return null; }
function db_execute(string $s, array $p=[]): void {}

$_SERVER['SCRIPT_NAME']='/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
require $R.'/includes/admin_team.php';

$pass=0;$fail=0;
function check(string $l,mixed $g,mixed $w): void { global $pass,$fail;
  if($g===$w){$pass++;echo "  ok   $l\n";}
  else{$fail++;echo "  FAIL $l\n        obtenu  ".var_export($g,true)."\n        attendu ".var_export($w,true)."\n";} }

$now = date('Y-m-d H:i:s');
$old = date('Y-m-d H:i:s', time() - 100 * 86400);
$quotes = [
  ['id'=>1,'created_at'=>$now,'request_type'=>'rappel','status'=>'nouveau','full_name'=>'Jean "Jo" Test','phone'=>'+33 6 11 22 33 44','email'=>'j@example.invalid','city'=>'Dole','message'=>"Ligne 1\nLigne 2; suite",'urgency'=>'Urgente','archived'=>0],
  ['id'=>2,'created_at'=>$old,'request_type'=>'devis','status'=>'nouveau','full_name'=>'=HYPERLINK("x")','phone'=>'0611','email'=>'','city'=>'','message'=>'Devis','urgency'=>'Normale','archived'=>1],
  ['id'=>3,'created_at'=>$now,'request_type'=>null,'full_name'=>'Ancien','phone'=>'0','message'=>'','archived'=>0],
];

echo "\n1. Format lisible par Excel\n";
$csv = quotes_csv($quotes);
check('BOM UTF-8', str_starts_with($csv, "\xEF\xBB\xBF"), true);
check('séparateur point-virgule', str_contains($csv, '"N°";"Date";"Type"'), true);
check('en-tête + 3 lignes', count(array_filter(explode("\r\n", $csv))), 4);

echo "\n2. Contenu\n";
check('type rappel', str_contains($csv, '"Rappel"'), true);
check('ancienne demande sans type', str_contains($csv, '"Non précisé"'), true);
check('guillemets doublés', str_contains($csv, '"Jean ""Jo"" Test"'), true);
check('retour à la ligne gardé dans la cellule', str_contains($csv, "\"Ligne 1\nLigne 2; suite\""), true);
check('téléphone international intact', str_contains($csv, '"+33 6 11 22 33 44"'), true);
check('formule neutralisée', str_contains($csv, "\"'=HYPERLINK(\"\"x\"\")\""), true);
check('archivée', str_contains($csv, '"Oui"'), true);

echo "\n3. Filtres\n";
check('devis (et anciennes demandes sans type, comptées comme devis)', substr_count(quotes_csv($quotes, 'devis'), "\r\n"), 3);
check('seulement les rappels', str_contains(quotes_csv($quotes, 'rappel'), '"Devis"'), false);
check('30 derniers jours', str_contains(quotes_csv($quotes, '', 30), 'HYPERLINK'), false);

echo "\n4. Droits : l'export suit l'écran des demandes\n";
check('rattaché à quotes.php', admin_hidden_screens()['quotes_export.php'][1] ?? '', 'quotes.php');

echo "\n";
echo $fail === 0 ? "$pass assertions PASSENT\n" : "$fail ÉCHECS sur ".($pass+$fail)."\n";
exit($fail === 0 ? 0 : 1);
