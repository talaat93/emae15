<?php
declare(strict_types=1);
/**
 * Relances automatiques des factures impayées (tâches automatiques, toutes les 5 minutes).
 *
 * Désactivées tant que le bureau ne les met pas en marche (Finances → Relances automatiques).
 * Calendrier, par facture envoyée et non soldée dont l'échéance est passée :
 *   1re relance (rappel cordial)       à J+3 après l'échéance ;
 *   2e relance (ferme)                 à J+15, au moins 7 jours après la précédente ;
 *   3e relance (avant recouvrement)    à J+30, au moins 7 jours après la précédente ;
 *   ensuite plus rien d'automatique : le bureau décide (appel, mise en demeure).
 * Les relances envoyées à la main comptent dans ce calendrier. Envoi en semaine de 9 h à 18 h,
 * 10 au plus par passage, au texte standard (aucune IA), avec le lien de paiement par carte
 * si le paiement en ligne est activé. Le mode simulation des réglages est respecté.
 */

const INVOICE_AUTO_MAX_PER_RUN = 10;

function invoice_auto_enabled(): bool
{
    return global_setting('relances_auto', '0') === '1';
}

/**
 * Niveau de relance à envoyer maintenant (0 = rien). Fonction pure.
 * $daysLate : jours depuis l'échéance ; $sent : relances déjà envoyées ; $daysSinceLast : depuis la dernière (null si aucune).
 */
function invoice_auto_level(int $daysLate, int $sent, ?int $daysSinceLast): int
{
    if ($sent >= 3 || $daysLate < 3) return 0;
    if ($daysSinceLast !== null && $daysSinceLast < 7) return 0;
    $need = [0 => 3, 1 => 15, 2 => 30][$sent];
    return $daysLate >= $need ? $sent + 1 : 0;
}

/** Heures d'envoi : du lundi au vendredi, de 9 h à 18 h. Fonction pure. */
function invoice_auto_hours_ok(int $ts): bool
{
    $d = (int)date('N', $ts); $h = (int)date('G', $ts);
    return $d <= 5 && $h >= 9 && $h < 18;
}

/** Lien de paiement par carte pour le reste dû (réutilisé s'il en existe un en attente du même montant). */
function invoice_auto_payment_link(array $inv, float $remaining, array $client): string
{
    if (!function_exists('payments_enabled') || !payments_enabled() || $remaining < 1) return '';
    $cents = (int)round($remaining * 100);
    try {
        payments_table();
        $p = db_fetch("SELECT token FROM online_payments WHERE invoice_id = ? AND amount_cents = ? AND status = 'en_attente' ORDER BY id DESC LIMIT 1", [(int)$inv['id'], $cents]);
    } catch (Throwable $e) { $p = null; }
    $token = $p['token'] ?? payment_create([
        'amount_cents' => $cents, 'description' => 'Facture '.((string)$inv['number'] ?: '#'.$inv['id']),
        'client_name' => trim(($client['firstname'] ?? '').' '.($client['lastname'] ?? '')), 'phone' => (string)($client['phone'] ?? ''),
        'email' => (string)($client['email'] ?? ''), 'invoice_id' => (int)$inv['id'], 'intervention_id' => (int)($inv['intervention_id'] ?? 0), 'created_by' => 'relance automatique',
    ]);
    return $token !== '' ? payment_url($token) : '';
}

/** Tâche automatique. */
function automation_invoice_reminders(?int $now = null): string
{
    if (!invoice_auto_enabled()) return 'désactivées';
    if (!invoice_auto_hours_ok($now ?? time())) return 'hors heures d\'envoi';
    try {
        reminders_table();
        $rows = db_fetch_all("SELECT v.*, (SELECT COUNT(*) FROM invoice_reminders r WHERE r.invoice_id = v.id) AS n_sent,
                (SELECT MAX(r.sent_at) FROM invoice_reminders r WHERE r.invoice_id = v.id) AS last_sent
            FROM invoices v WHERE v.status IN ('envoyee', 'validee') AND v.due_date IS NOT NULL AND v.due_date < CURDATE()
              AND COALESCE(v.remaining_ttc, v.total_ttc) > 0 AND v.client_id IS NOT NULL
            ORDER BY v.due_date LIMIT 200");
    } catch (Throwable $e) { return 'erreur : '.$e->getMessage(); }
    $sent = 0; $skipped = 0;
    foreach ($rows as $inv) {
        if ($sent >= INVOICE_AUTO_MAX_PER_RUN) break;
        $since = $inv['last_sent'] ? (int)floor((time() - strtotime((string)$inv['last_sent'])) / 86400) : null;
        $level = invoice_auto_level(invoice_days_late($inv), (int)$inv['n_sent'], $since);
        if ($level === 0) continue;
        $c = get_client_by_id((int)$inv['client_id']);
        $email = trim((string)($c['email'] ?? ''));
        if (!$c || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $skipped++; continue; }
        $remaining = (float)($inv['remaining_ttc'] ?? $inv['total_ttc']);
        $d = reminder_draft($inv, $level);
        $body = $d['body'];
        if (($link = invoice_auto_payment_link($inv, $remaining, $c)) !== '') {
            $body = str_replace("\n\nPour toute question", "\n\nVous pouvez régler par carte bancaire, en toute sécurité : ".$link."\n\nPour toute question", $body);
        }
        $r = reminder_deliver($inv, $level, $email, $d['subject'], $body, 'auto', 0);
        if ($r['ok']) $sent++; else { $skipped++; if (str_contains((string)$r['error'], 'simulation')) break; }
    }
    return $sent.' relance(s) envoyée(s)'.($skipped ? ', '.$skipped.' sans e-mail ou en échec' : '');
}

/** Relances automatiques prévues dans les 7 prochains jours (aperçu pour l'écran Finances). */
function invoice_auto_upcoming(int $days = 7): array
{
    try {
        reminders_table();
        $rows = db_fetch_all("SELECT v.id, v.number, v.due_date, v.total_ttc, v.remaining_ttc, v.client_id, c.firstname, c.lastname, c.email,
                (SELECT COUNT(*) FROM invoice_reminders r WHERE r.invoice_id = v.id) AS n_sent,
                (SELECT MAX(r.sent_at) FROM invoice_reminders r WHERE r.invoice_id = v.id) AS last_sent
            FROM invoices v LEFT JOIN clients c ON c.id = v.client_id
            WHERE v.status IN ('envoyee', 'validee') AND v.due_date IS NOT NULL AND COALESCE(v.remaining_ttc, v.total_ttc) > 0 ORDER BY v.due_date LIMIT 300");
    } catch (Throwable $e) { return []; }
    $out = [];
    foreach ($rows as $r) {
        for ($k = 0; $k <= $days; $k++) {
            $t = time() + $k * 86400;
            $late = empty($r['due_date']) ? 0 : (int)floor(($t - strtotime((string)$r['due_date'])) / 86400);
            $since = $r['last_sent'] ? (int)floor(($t - strtotime((string)$r['last_sent'])) / 86400) : null;
            if (($lv = invoice_auto_level($late, (int)$r['n_sent'], $since)) > 0) {
                $out[] = $r + ['level' => $lv, 'when' => $k, 'no_email' => !filter_var((string)$r['email'], FILTER_VALIDATE_EMAIL)];
                break;
            }
        }
    }
    return $out;
}
