<?php
declare(strict_types=1);
// Photo de fond des en-têtes de page : copies réduites au lieu de l'original (4 Mo sur la page Chauffage).

$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';

$pass=0;$fail=0;
function check(string $l,mixed $g,mixed $w): void { global $pass,$fail;
  if($g===$w){$pass++;echo "  ok   $l\n";}
  else{$fail++;echo "  FAIL $l\n        obtenu  ".var_export($g,true)."\n        attendu ".var_export($w,true)."\n";} }

$dir = $R.'/storage/uploads/test_fond_'.bin2hex(random_bytes(3));
@mkdir($dir, 0777, true);
$rel = 'storage/uploads/'.basename($dir).'/photo.jpg';
// Photo lourde : bruit aléatoire en qualité maximale, comme une photo de téléphone.
$im = imagecreatetruecolor(1290, 2089);
for ($y = 0; $y < 2089; $y += 3) for ($x = 0; $x < 1290; $x += 3) imagefilledrectangle($im, $x, $y, $x+2, $y+2, random_int(0, 0xFFFFFF));
imagejpeg($im, $R.'/'.$rel, 100); imagedestroy($im);

echo "\n1. Copies réduites\n";
$style = hero_bg_style($rel);
check('variables CSS mobile et ordinateur', str_contains($style, '--hero-mj:') && str_contains($style, '--hero-w:'), true);
check('original jamais servi', str_contains($style, 'photo.jpg&quot;'), false);
check('copie téléphone de 800 px', getimagesize($R.'/storage/uploads/'.basename($dir).'/photo-w800-q60.jpg')[0], 800);
check('copie téléphone bien plus légère', filesize($R.'/storage/uploads/'.basename($dir).'/photo-w800-q60.jpg') < filesize($R.'/'.$rel) / 3, true);
check('WebP proposé', str_contains($style, 'type(&quot;image/webp&quot;)') === function_exists('imagewebp'), true);
check('guillemets échappés pour l\'attribut style', str_contains($style, '"'), false);
check('copie réutilisée (pas recalculée)', hero_bg_style($rel), $style);

echo "\n2. Repli\n";
check('image absente : original', str_contains(hero_bg_style('storage/uploads/rien/absent.jpg'), 'absent.jpg'), true);

array_map('unlink', glob($dir.'/*')); @rmdir($dir);
echo "\n";
echo $fail === 0 ? "$pass assertions PASSENT\n" : "$fail ÉCHECS sur ".($pass+$fail)."\n";
exit($fail === 0 ? 0 : 1);
