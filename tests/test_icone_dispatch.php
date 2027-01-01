<?php
declare(strict_types=1);
/** Icône propre au dispatcher (blanc et or), distincte de celle des techniciens (bleu marine). */
$ROOT = dirname(__DIR__);
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
$lire = static fn(string $p): string => (string)file_get_contents($ROOT.'/'.$p);

echo "\n1. Fichiers\n";
foreach (['dispatch-icon-192.png' => 192, 'dispatch-icon-512.png' => 512, 'dispatch-icon-maskable-512.png' => 512, 'dispatch-apple-touch-icon.png' => 180, 'dispatch-favicon-32.png' => 32] as $f => $t) {
    $info = @getimagesize($ROOT.'/assets/img/'.$f);
    check("$f : PNG carré de $t px", $info ? [$info[0], $info[1], $info['mime']] : null, [$t, $t, 'image/png']);
}
if (function_exists('imagecreatefrompng')) {   // couleurs vérifiées seulement si l'extension GD est là
$im = imagecreatefrompng($ROOT.'/assets/img/dispatch-icon-512.png');
$c = imagecolorsforindex($im, imagecolorat($im, 8, 8));
check('fond blanc (coin de l\'icône)', $c['red'] > 240 && $c['green'] > 240 && $c['blue'] > 240, true);
$t = imagecreatefrompng($ROOT.'/assets/img/icon-512.png');
$ct = imagecolorsforindex($t, imagecolorat($t, 8, 8));
check('l\'icône technicien reste bleu marine', $ct['blue'] > $ct['red'] && $ct['red'] < 60, true);
}

echo "\n2. Branchements\n";
$m = $lire('dispatcher/manifest.php');
check('manifeste dispatcher : icônes blanc et or (dont « maskable »)', str_contains($m, "dispatch-icon-192.png") && str_contains($m, "dispatch-icon-512.png") && str_contains($m, "'dispatch-icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'"), true);
check('manifeste dispatcher : plus l\'icône des techniciens', !str_contains($m, "\$icon('icon-"), true);
check('en-tête : onglet et écran d\'accueil iPhone', str_contains($lire('dispatcher/partials/header.php'), 'dispatch-favicon-32.png') && str_contains($lire('dispatcher/partials/header.php'), 'dispatch-apple-touch-icon.png'), true);
check('page de connexion dispatcher', str_contains($lire('dispatcher/login.php'), 'dispatch-apple-touch-icon.png'), true);
check('notifications du dispatcher', str_contains($lire('dispatcher/sw.js'), 'dispatch-icon-192.png'), true);
check('application technicien inchangée', !str_contains($lire('tech/manifest.php'), 'dispatch-') && !str_contains($lire('tech/_ui.php'), 'dispatch-icon') && !str_contains($lire('tech/login.php'), 'dispatch-icon'), true);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
