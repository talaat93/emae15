<?php
declare(strict_types=1);
// Comptes techniciens (admin/technicians.php, includes/tech_accounts.php) : règles du mot de
// passe, e-mail unique, coupure des sessions, historique sans mot de passe, écran réservé au
// compte principal. Sans base de données.

$DB = ['tech' => [], 'tokens' => [], 'push' => [], 'history' => [], 'links' => 0, 'admins' => []];
$SESSION_ADMIN = 0;

function db_fetch_all(string $s, array $p = []): array { global $DB;
    if (str_contains($s, 'FROM technician_history')) return array_reverse($DB['history']);
    if (str_contains($s, 'FROM settings')) return [];
    return []; }
function db_fetch(string $s, array $p = []): ?array { global $DB;
    if (str_contains($s, 'FROM technicians WHERE LOWER(email)')) {
        foreach ($DB['tech'] as $t) if (mb_strtolower($t['email']) === $p[0] && $t['id'] !== $p[1]) return ['id' => $t['id']];
        return null;
    }
    if (str_contains($s, "FROM technicians WHERE id = ? AND status = 'actif'")) {
        $t = $DB['tech'][(int)$p[0]] ?? null; return $t && $t['status'] === 'actif' ? $t : null;
    }
    if (str_contains($s, 'COUNT(*) AS n FROM interventions')) return ['n' => $DB['links']];
    if (str_contains($s, 'COUNT(*) AS n')) return ['n' => 0];
    return null; }
function db_execute(string $s, array $p = []): void { global $DB;
    if (str_contains($s, 'SET session_version = session_version + 1')) { $DB['tech'][(int)$p[0]]['session_version']++; return; }
    if (str_starts_with($s, 'DELETE FROM tech_remember_tokens WHERE tech_id')) { $DB['tokens'] = array_filter($DB['tokens'], fn($t) => $t !== (int)$p[0]); return; }
    if (str_starts_with($s, 'DELETE FROM push_subscriptions')) { $DB['push'] = array_filter($DB['push'], fn($t) => $t !== (int)$p[0]); return; }
    if (str_starts_with($s, 'INSERT INTO technician_history')) { $DB['history'][] = ['technician_id' => $p[0], 'admin_id' => $p[1], 'admin_name' => $p[2], 'action' => $p[3], 'changes' => $p[4]]; return; } }
function db_last_id(): int { return 1; }

$_SERVER['SCRIPT_NAME'] = '/tech/dashboard.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$R = dirname(__DIR__);
ob_start();   // la session doit démarrer avant tout affichage
function current_admin(): ?array { global $DB, $SESSION_ADMIN; return $DB['admins'][$SESSION_ADMIN] ?? null; }
function admin_logged_in(): bool { return current_admin() !== null; }

require $R.'/includes/helpers.php';
require $R.'/includes/admin_team.php';
require $R.'/includes/tech_accounts.php';

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l\n        obtenu  ".var_export($g, true)."\n        attendu ".var_export($w, true)."\n"; } }

echo "Mot de passe\n";
check('9 caractères refusés', tech_password_error('123456789', '123456789') !== '', true);
check('10 caractères acceptés', tech_password_error('1234567890', '1234567890'), '');
check('10 caractères accentués comptés en caractères', tech_password_error('éééééééééé', 'éééééééééé'), '');
check('confirmation différente refusée', tech_password_error('1234567890', '1234567891') !== '', true);
check('plus de 72 octets refusé (bcrypt tronquerait)', tech_password_error(str_repeat('a', 73), str_repeat('a', 73)) !== '', true);
check('le message ne contient pas le mot de passe', str_contains(tech_password_error('secretXYZ', 'secretXYZ'), 'secretXYZ'), false);

echo "E-mail\n";
$DB['tech'][1] = ['id' => 1, 'name' => 'Jean', 'email' => 'jean@test.fr', 'status' => 'actif', 'session_version' => 1, 'must_change_password' => 0, 'password_hash' => 'x'];
check('normalisé en minuscules', tech_normalize_email('  Jean@Test.FR '), 'jean@test.fr');
check('doublon détecté sans tenir compte des majuscules', tech_email_taken('JEAN@test.fr'), true);
check('son propre e-mail reste libre', tech_email_taken('jean@test.fr', 1), false);
check('e-mail libre', tech_email_taken('paul@test.fr'), false);

echo "Sessions\n";
boot_session();
$_SESSION = ['tech_id' => 1];
check('session antérieure au compteur conservée', tech_session_user()['id'] ?? null, 1);
check('  et rattachée au compteur', $_SESSION['tech_sv'] ?? null, 1);
$DB['tokens'] = [1, 1, 2]; $DB['push'] = [1, 2];
tech_revoke_sessions(1);
check('compteur incrémenté', $DB['tech'][1]['session_version'], 2);
check('jetons « rester connecté » de ce technicien supprimés', array_values($DB['tokens']), [2]);
check('notifications gardées sans désactivation', array_values($DB['push']), [1, 2]);
check('session ouverte coupée', tech_session_user(), null);
check('  et vidée', isset($_SESSION['tech_id']), false);
$_SESSION = ['tech_id' => 1];
check('session sans compteur coupée après une coupure', tech_session_user(), null);
tech_session_open($DB['tech'][1]);
check('nouvelle connexion valable', tech_session_user()['id'] ?? null, 1);
$DB['tech'][1]['status'] = 'inactif';
check('compte désactivé : session coupée', tech_session_user(), null);
$DB['tech'][1]['status'] = 'actif';
tech_revoke_sessions(1, true);
check('désactivation : notifications supprimées', array_values($DB['push']), [2]);
check('changement imposé détecté', tech_must_change_password(['must_change_password' => 1]), true);

echo "Historique\n";
$DB['admins'][1] = ['id' => 1, 'name' => 'Patron', 'email' => 'p@x.fr', 'role' => 'super', 'permissions' => null, 'status' => 1];
$SESSION_ADMIN = 1;
tech_history_log(1, 'modification', ['email' => ['a@x.fr', 'b@x.fr'], 'password' => ['old', 'new'], 'password_hash' => ['h1', 'h2']]);
$h = end($DB['history']);
check('auteur enregistré', [$h['admin_id'], $h['admin_name']], [1, 'Patron']);
check('seuls nom, e-mail, téléphone et statut sont gardés', json_decode((string)$h['changes'], true), ['email' => ['a@x.fr', 'b@x.fr']]);
tech_history_log(1, 'mot_de_passe');
check('réinitialisation sans aucune valeur', end($DB['history'])['changes'], null);
tech_history_log(1, 'mot_de_passe_tech', [], ['name' => 'Technicien : Jean', 'is_tech' => true]);
check('changement par le technicien : pas d\'id admin', [end($DB['history'])['admin_id'], end($DB['history'])['admin_name']], [null, 'Technicien : Jean']);

echo "Liens et accès\n";
$DB['links'] = 3;
check('interventions liées comptées', tech_linked_count(1) >= 3, true);
$DB['admins'][2] = ['id' => 2, 'name' => 'Marc', 'email' => 'm@x.fr', 'role' => 'admin', 'status' => 1, 'permissions' => json_encode(['technicians.php', 'quotes.php'])];
check('réservé au compte principal', in_array('technicians.php', admin_super_only(), true), true);
check('refusé à un admin secondaire même coché', admin_can_access('technicians.php', $DB['admins'][2]), false);
check('ouvert au principal', admin_can_access('technicians.php', $DB['admins'][1]), true);
check('absent des cases délégables', in_array('technicians.php', admin_screen_files(), true), false);

echo "\n".($fail === 0 ? "TOUS LES TESTS PASSENT ($pass)" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
