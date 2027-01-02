<?php
declare(strict_types=1);
// Connexion durable du bureau (14 jours) : reconnexion par le jeton de l'appareil, coupure
// si mot de passe changé, compte désactivé, jeton expiré ou déconnexion. Sans base de données.

$DB = ['disp' => [1 => ['id' => 1, 'name' => 'Bureau', 'status' => 'actif', 'password_hash' => 'h1']], 'tok' => []];
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_fetch(string $s, array $p = []): ?array { global $DB;
    if (str_contains($s, 'FROM disp_remember_tokens')) { $t = $DB['tok'][$p[0]] ?? null; return $t && $t['expires_at'] > $p[1] ? $t : null; }
    if (str_contains($s, 'FROM dispatchers')) { $d = $DB['disp'][$p[0]] ?? null; return $d && $d['status'] === 'actif' ? $d : null; }
    return null; }
function db_execute(string $s, array $p = []): void { global $DB;
    if (str_starts_with($s, 'INSERT INTO disp_remember_tokens')) $DB['tok'][$p[1]] = ['id' => 7, 'dispatcher_id' => $p[0], 'token_hash' => $p[2], 'pw_fingerprint' => $p[3], 'expires_at' => $p[5]];
    if (str_contains($s, 'WHERE selector = ?')) unset($DB['tok'][$p[0]]);
    if (str_starts_with($s, 'UPDATE disp_remember_tokens')) foreach ($DB['tok'] as &$t) $t['expires_at'] = $p[0]; }

ob_start();   // la session doit démarrer avant tout affichage
$R = dirname(__DIR__);
require $R.'/includes/helpers.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

/** Connexion par mot de passe, puis session perdue : seul le jeton de l'appareil reste. */
function connecter(): string { global $DB;
    $DB['tok'] = []; $_SESSION = [];
    $v = disp_remember_issue($DB['disp'][1]);
    disp_session_open($DB['disp'][1], $v);
    $csrf = csrf_token();
    $_COOKIE[DISP_REMEMBER_COOKIE] = array_key_first($DB['tok']).':'.$v;
    $_SESSION = [];
    return $csrf; }

boot_session();
check('durée de 14 jours', DISP_REMEMBER_DAYS, 14);
$csrf = connecter();
$sel = array_key_first($DB['tok']);
check('le secret n\'est pas gardé en clair', str_contains(json_encode($DB['tok']), explode(':', $_COOKIE[DISP_REMEMBER_COOKIE])[1]), false);
$DB['tok'][$sel]['expires_at'] = date('Y-m-d H:i:s', time() + 3600);
check('session perdue : reconnecté', [disp_remember_login(), $_SESSION['disp_id'] ?? null, $_SESSION['disp_name'] ?? null], [true, 1, 'Bureau']);
check('une page restée ouverte peut encore enregistrer', csrf_token(), $csrf);
check('14 jours repartent à chaque retour', abs(strtotime($DB['tok'][$sel]['expires_at']) - time() - 14 * 86400) < 5, true);

connecter(); $DB['tok'][array_key_first($DB['tok'])]['expires_at'] = date('Y-m-d H:i:s', time() - 1);
check('jeton expiré refusé', [disp_remember_login(), isset($_SESSION['disp_id'])], [false, false]);
connecter(); $_COOKIE[DISP_REMEMBER_COOKIE] = substr($_COOKIE[DISP_REMEMBER_COOKIE], 0, 25).str_repeat('0', 64);
check('mauvais secret refusé', disp_remember_login(), false);
connecter(); $DB['disp'][1]['password_hash'] = 'h2';
check('mot de passe changé : coupé', [disp_remember_login(), $DB['tok']], [false, []]);
connecter(); $DB['disp'][1]['status'] = 'inactif';
check('compte désactivé : coupé', disp_remember_login(), false);
$DB['disp'][1]['status'] = 'actif';
connecter(); disp_remember_forget();
check('déconnexion : jeton supprimé', [$DB['tok'], disp_remember_login()], [[], false]);
connecter(); $_SESSION = ['admin_id' => 3, 'csrf_token' => 'admin'];
check('session admin ouverte : son jeton de formulaire est gardé', [disp_remember_login(), csrf_token()], [true, 'admin']);

foreach (['api', 'messages', 'push', 'fault_guide', 'rapport_pdf', 'login'] as $f)
    check("dispatcher/$f.php reconnecte", str_contains((string)file_get_contents("$R/dispatcher/$f.php"), 'disp_remember_login()'), true);
check('déconnexion branchée', str_contains((string)file_get_contents("$R/dispatcher/logout.php"), 'disp_remember_forget()'), true);

echo $fail === 0 ? "\n$pass assertions PASSENT\n" : "\n$fail ÉCHEC(S)\n";
exit($fail === 0 ? 0 : 1);
