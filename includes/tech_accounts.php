<?php
declare(strict_types=1);

/**
 * Comptes techniciens gérés depuis l'admin (admin/technicians.php).
 *
 * Règles : mot de passe de 10 caractères minimum, jamais affiché ni journalisé ;
 * changement obligatoire après une réinitialisation ; un mot de passe changé ou un
 * compte désactivé coupe toutes les sessions (compteur session_version + jetons
 * « rester connecté » supprimés) ; pas de suppression définitive d'un compte lié à
 * des interventions. Chaque action est tracée dans technician_history, sans mot de passe.
 */

const TECH_PASSWORD_MIN = 10;

/** Message d'erreur si le mot de passe ne convient pas, sinon chaîne vide. */
function tech_password_error(string $pw, string $confirm): string
{
    if (mb_strlen($pw) < TECH_PASSWORD_MIN) return 'Le mot de passe doit contenir au moins '.TECH_PASSWORD_MIN.' caractères.';
    // Au-delà de 72 octets, password_hash() (bcrypt) ignore la fin : on refuse plutôt que tronquer en silence.
    if (strlen($pw) > 72) return 'Le mot de passe est trop long (72 octets maximum).';
    if (!hash_equals($pw, $confirm)) return 'Les deux mots de passe ne correspondent pas.';
    return '';
}

function tech_normalize_email(string $email): string
{
    return mb_strtolower(trim($email));
}

/** Un autre technicien utilise-t-il déjà cet e-mail (sans tenir compte des majuscules) ? */
function tech_email_taken(string $email, int $exceptId = 0): bool
{
    try {
        return (bool)db_fetch('SELECT id FROM technicians WHERE LOWER(email) = ? AND id <> ? LIMIT 1',
            [tech_normalize_email($email), $exceptId]);
    } catch (Throwable $e) { return true; }   // dans le doute, on refuse
}

/** Nombre d'interventions et de demandes rattachées au technicien. */
function tech_linked_count(int $techId): int
{
    $n = 0;
    foreach ([
        'SELECT COUNT(*) AS n FROM interventions WHERE technician_id = ?',
        'SELECT COUNT(*) AS n FROM quotes WHERE technician_id = ?',
        'SELECT COUNT(*) AS n FROM intervention_team WHERE technician_id = ?',
        'SELECT COUNT(*) AS n FROM tech_expenses WHERE technician_id = ?',
    ] as $sql) {
        try { $n += (int)(db_fetch($sql, [$techId])['n'] ?? 0); }
        catch (Throwable $e) {
            // Table absente sur cette installation : rien de lié de ce côté. Toute autre
            // erreur bloque la suppression, par prudence.
            if (!str_contains($e->getMessage(), "doesn't exist")) return PHP_INT_MAX;
        }
    }
    return $n;
}

/**
 * Déconnecte le technicien de toutes ses sessions : les sessions ouvertes
 * deviennent invalides à la page suivante, les connexions durables sont supprimées.
 */
function tech_revoke_sessions(int $techId, bool $dropPush = false): void
{
    db_execute('UPDATE technicians SET session_version = session_version + 1 WHERE id = ?', [$techId]);
    tech_remember_table();
    try { db_execute('DELETE FROM tech_remember_tokens WHERE tech_id = ?', [$techId]); } catch (Throwable $e) {}
    if ($dropPush) {
        try { db_execute("DELETE FROM push_subscriptions WHERE user_type = 'tech' AND user_id = ?", [$techId]); } catch (Throwable $e) {}
    }
}

/**
 * Trace une action sur un compte technicien.
 * $changes : ['champ' => [avant, après]] — uniquement name, email, phone, status.
 */
function tech_history_log(int $techId, string $action, array $changes = [], ?array $actor = null): void
{
    $actor ??= current_admin();
    $allowed = array_intersect_key($changes, array_flip(['name', 'email', 'phone', 'status']));
    try {
        db_execute(
            'INSERT INTO technician_history (technician_id, admin_id, admin_name, action, changes, ip) VALUES (?,?,?,?,?,?)',
            [$techId, $actor && isset($actor['id']) && empty($actor['is_tech']) ? (int)$actor['id'] : null,
             mb_substr((string)($actor['name'] ?? $actor['email'] ?? 'système'), 0, 120),
             mb_substr($action, 0, 40),
             $allowed ? json_encode($allowed, JSON_UNESCAPED_UNICODE) : null,
             client_ip()]
        );
    } catch (Throwable $e) { error_log('[EMAE] historique technicien : '.$e->getMessage()); }
}

function tech_history(int $techId, int $limit = 50): array
{
    try {
        return db_fetch_all('SELECT * FROM technician_history WHERE technician_id = ? ORDER BY created_at DESC, id DESC LIMIT '.max(1, min(200, $limit)), [$techId]);
    } catch (Throwable $e) { return []; }
}

/** Libellé lisible d'une action de l'historique. */
function tech_history_label(string $action): string
{
    return match ($action) {
        'creation'          => 'Compte créé',
        'modification'      => 'Informations modifiées',
        'mot_de_passe'      => 'Mot de passe réinitialisé par l\'admin',
        'mot_de_passe_tech' => 'Mot de passe changé par le technicien',
        'desactivation'     => 'Compte désactivé',
        'reactivation'      => 'Compte réactivé',
        'suppression'       => 'Compte supprimé',
        default             => $action,
    };
}

/**
 * La session technicien en cours est-elle encore valable ?
 * Renvoie le technicien, ou null (session coupée, compte désactivé ou mot de passe changé).
 */
function tech_session_user(): ?array
{
    boot_session();
    if (empty($_SESSION['tech_id'])) return null;
    try {
        $t = db_fetch("SELECT * FROM technicians WHERE id = ? AND status = 'actif'", [(int)$_SESSION['tech_id']]);
    } catch (Throwable $e) { $t = null; }
    $sv = (int)($t['session_version'] ?? 1);
    if ($t && !isset($_SESSION['tech_sv'])) {
        // Session ouverte avant la mise en place du compteur : gardée tant qu'aucune
        // coupure n'a eu lieu depuis (compteur encore à sa valeur de départ).
        if ($sv <= 1) $_SESSION['tech_sv'] = $sv; else $t = null;
    }
    if ($t && (int)$_SESSION['tech_sv'] !== $sv) $t = null;
    if (!$t) {
        unset($_SESSION['tech_id'], $_SESSION['tech_name'], $_SESSION['tech_sv']);
        tech_remember_forget();
        return null;
    }
    return $t;
}

/** Ouvre la session technicien (connexion par mot de passe ou par jeton). */
function tech_session_open(array $tech): void
{
    session_regenerate_id(true);
    $_SESSION['tech_id']   = (int)$tech['id'];
    $_SESSION['tech_name'] = $tech['name'];
    $_SESSION['tech_sv']   = (int)($tech['session_version'] ?? 1);
}

function tech_must_change_password(array $tech): bool
{
    return !empty($tech['must_change_password']);
}
