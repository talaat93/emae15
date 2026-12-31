<?php
declare(strict_types=1);
/**
 * Dépenses carte des techniciens → Qonto (suite de includes/expenses.php).
 *
 *  1. Le technicien donne la photo et le prix. Paiement cherché : même montant exact, débit carte,
 *     date proche, sans justificatif. Un seul possible → le ticket y est ajouté, et la date et le
 *     magasin viennent du paiement. Plusieurs ou aucun → le bureau choisit.
 *  2. Qonto lit la TVA sur le ticket. Lue → dépense « Rangée ». Pas lue → alerte au bureau.
 *
 * Seuls appels faits à Qonto : lecture du compte et des paiements, ajout d'un justificatif.
 * Aucun virement, aucune suppression, aucune modification. L'API ne permet pas d'écrire la TVA et
 * ne dit pas si quelqu'un l'a confirmée dans Qonto : on vérifie seulement qu'elle a été lue.
 *
 * États (qonto_state) : '' pas concerné · attente · envoi · envoye (TVA pas encore lue)
 *   · tva_ok · tva_absente · choisir · deja (justificatif déjà présent) · erreur
 */

const QONTO_API_URL = 'https://thirdparty.qonto.com/v2';
const EXP_QONTO_BACK_DAYS = 10;       // ticket envoyé quelques jours après l'achat, sans date indiquée
const EXP_QONTO_WAIT_DAYS = 3;        // passé ce délai sans paiement visible, le prix est sans doute faux
const EXP_QONTO_ATTENTION = ['choisir', 'deja', 'erreur', 'tva_absente'];

function qonto_key(): string { return integration_secret('qonto_api_key'); }
function qonto_configured(): bool { return qonto_key() !== ''; }
/** Envoi automatique mis en marche dans Réglages → Qonto (éteint par défaut, le temps de l'essai). */
function exp_qonto_auto(): bool { return qonto_configured() && integration_setting('qonto_depenses_auto', '0') === '1'; }

/** Appel à Qonto. $query : paires [nom, valeur]. */
function qonto_request(string $method, string $path, array $query = [], ?string $body = null, array $headers = []): array
{
    $qs = implode('&', array_map(static fn(array $q): string => rawurlencode($q[0]).'='.rawurlencode($q[1]), $query));
    $base = (string)(app_config()['qonto_api_url'] ?? QONTO_API_URL);   // remplaçable en local pour les tests
    $r = integration_http($method, $base.$path.($qs !== '' ? '?'.$qs : ''), array_merge(['Authorization: '.qonto_key(), 'Accept: application/json'], $headers), $body, 25);
    $r['ok'] = $r['error'] === null && $r['status'] >= 200 && $r['status'] < 300;
    if (!$r['ok']) integration_log('qonto', $method.' '.preg_replace('#/[0-9a-f-]{20,}#', '/…', $path).' : échec', ['http' => $r['status'], 'erreur' => (string)$r['error'], 'code' => (string)($r['json']['errors'][0]['code'] ?? '')]);
    return $r;
}

function qonto_error_text(array $r): string
{
    return match (true) {
        $r['error'] !== null   => 'Qonto ne répond pas.',
        $r['status'] === 401   => 'Qonto refuse la clé : vérifiez-la dans Réglages → Qonto.',
        $r['status'] === 403   => 'La clé Qonto n\'a pas le droit de faire cette action.',
        $r['status'] === 429   => 'Trop de demandes à Qonto, nouvel essai plus tard.',
        default                => 'Qonto a répondu par une erreur ('.$r['status'].').',
    };
}

/** Lecture seule : la clé marche-t-elle ? */
function qonto_test_connection(): array
{
    if (!qonto_configured()) return ['ok' => false, 'message' => 'Enregistrez d\'abord la clé Qonto.'];
    $r = qonto_request('GET', '/organization');
    if (!$r['ok']) return ['ok' => false, 'message' => qonto_error_text($r)];
    $n = count((array)($r['json']['organization']['bank_accounts'] ?? []));
    return ['ok' => $n > 0, 'message' => $n > 0 ? 'Connexion à Qonto réussie ('.$n.' compte'.($n > 1 ? 's' : '').').' : 'Qonto répond, mais ne montre aucun compte.'];
}

/* ── TVA ──────────────────────────────────────────────────── */

/** Total de TVA vu par Qonto ; null si Qonto n'a rien lu. */
function exp_qonto_vat(array $tx): ?float
{
    if (isset($tx['vat_amount']) && is_numeric($tx['vat_amount'])) return round((float)$tx['vat_amount'], 2);
    $items = (array)($tx['vat_details']['items'] ?? []);
    return $items ? round(array_sum(array_map(static fn($i) => (float)($i['amount'] ?? 0), $items)), 2) : null;
}

/* ── Rapprochement ────────────────────────────────────────── */

function exp_paris_date(string $iso): string
{
    try { return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Europe/Paris'))->format('Y-m-d'); }
    catch (Throwable $e) { return ''; }
}

function exp_words(string $s): array
{
    $s = strtolower((string)@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s));
    return array_values(array_filter(preg_split('/[^a-z0-9]+/', $s) ?: [], static fn($w) => strlen($w) >= 4));
}

/**
 * Paiements qui peuvent correspondre au ticket. $taken : paiements déjà pris par une autre dépense.
 * Retour : ['found' => ?paiement, 'candidates' => [...], 'already' => bool].
 */
function exp_match(array $row, array $txs, array $taken): array
{
    $day = strtotime((string)$row['expense_date'].' 12:00');
    $cents = (int)round((float)$row['amount_ttc'] * 100);
    $all = []; $already = false;
    foreach ($txs as $t) {
        if (($t['side'] ?? '') !== 'debit' || ($t['operation_type'] ?? '') !== 'card' || !in_array($t['status'] ?? '', ['completed', 'pending'], true)) continue;
        if ((int)round((float)$t['amount'] * 100) !== $cents) continue;
        $d = exp_paris_date((string)($t['emitted_at'] ?? ''));
        if ($d === '') continue;
        $gap = (int)round((strtotime($d.' 12:00') - $day) / 86400);
        if ($gap < -EXP_QONTO_BACK_DAYS || $gap > 4) continue;
        if (isset($taken[(string)$t['id']])) continue;
        if (!empty($t['attachment_ids'])) { $already = true; continue; }
        $all[] = $t + ['_gap' => $gap];
    }
    $pick = $all;
    if (count($pick) > 1) {   // plusieurs montants identiques : même jour ET même magasin, sinon le bureau choisit
        $words = exp_words((string)$row['merchant']);
        $pick = array_values(array_filter($all, static fn($t) => $t['_gap'] === 0
            && array_intersect($words, exp_words(($t['label'] ?? '').' '.($t['clean_counterparty_name'] ?? '')))));
    }
    return ['found' => count($pick) === 1 ? $pick[0] : null, 'candidates' => $all, 'already' => $already && !$all];
}

/** Paiements carte depuis une date, tous comptes. null si Qonto n'a pas répondu. */
function exp_qonto_payments(string $since, ?string &$error = null): ?array
{
    $org = qonto_request('GET', '/organization');
    if (!$org['ok']) { $error = qonto_error_text($org); return null; }
    $out = [];
    foreach ((array)($org['json']['organization']['bank_accounts'] ?? []) as $acc) {
        if (!empty($acc['is_external_account']) || empty($acc['id'])) continue;
        $page = 1;
        for ($i = 0; $i < 15 && $page; $i++) {
            $r = qonto_request('GET', '/transactions', [['bank_account_id', (string)$acc['id']], ['side', 'debit'], ['operation_type[]', 'card'], ['status[]', 'completed'], ['status[]', 'pending'],
                ['emitted_at_from', $since.'T00:00:00.000Z'], ['per_page', '100'], ['page', (string)$page]]);
            if (!$r['ok']) { $error = qonto_error_text($r); return null; }
            foreach ((array)($r['json']['transactions'] ?? []) as $t) $out[] = $t;
            $page = (int)($r['json']['meta']['next_page'] ?? 0);
        }
    }
    return $out;
}

function exp_qonto_transaction(string $txId): array
{
    return qonto_request('GET', '/transactions/'.rawurlencode($txId), [['includes[]', 'vat_details']]);
}

function exp_qonto_set(int $id, array $v): void
{
    db_execute('UPDATE tech_expenses SET '.implode(', ', array_map(static fn($k) => $k.' = ?', array_keys($v))).' WHERE id = ?', [...array_values($v), $id]);
}

/** Met la dépense dans « à regarder » et prévient le bureau (une fois par problème). */
function exp_qonto_attention(array $row, string $state, string $msg, array $more = []): void
{
    exp_qonto_set((int)$row['id'], ['qonto_state' => $state, 'qonto_msg' => mb_substr($msg, 0, 500), 'qonto_checked_at' => date('Y-m-d H:i:s')] + $more);
    if ($row['qonto_state'] !== $state) disp_notify('depense', 'Qonto à regarder — '.exp_title($row).' '.number_format((float)$row['amount_ttc'], 2, ',', ' ').' €',
        $msg, 'dispatcher/depenses.php?vue=qonto#d'.(int)$row['id'], null, 'qonto-'.(int)$row['id'].'-'.$state.'-'.date('Ymd'));
}

/** Ajoute les fichiers de la dépense au paiement. Retour : message d'erreur ou ''. */
function exp_qonto_attach(array $row, array $tx, string $by): string
{
    $id = (int)$row['id'];
    // La date et le magasin du paiement font foi ; le magasin écrit par le technicien est gardé.
    $row['expense_date'] = $tx['date'] ?? exp_paris_date((string)($tx['emitted_at'] ?? '')) ?: $row['expense_date'];
    if ((string)$row['merchant'] === '') $row['merchant'] = mb_substr((string)(($tx['clean_counterparty_name'] ?? '') ?: ($tx['label'] ?? '')), 0, 120);
    try {   // un paiement ne sert qu'à une dépense, et une dépense n'est envoyée que par un traitement à la fois
        $n = exp_run("UPDATE tech_expenses SET qonto_state = 'envoi', expense_date = ?, merchant = ?, qonto_tx = ?, qonto_label = ?, qonto_msg = NULL, qonto_candidates = NULL, qonto_checked_at = ?
            WHERE id = ? AND qonto_state = ? AND status IN ('a_verifier', 'valide')",
            [$row['expense_date'], $row['merchant'], (string)$tx['id'], mb_substr((string)($tx['label'] ?? ''), 0, 120), date('Y-m-d H:i:s'), $id, $row['qonto_state']]);
    } catch (Throwable $e) { return 'Ce paiement est déjà relié à une autre dépense.'; }
    if ($n !== 1) return 'Cette dépense a changé entre-temps : rechargez la page.';
    $sent = json_decode((string)($row['qonto_files'] ?? ''), true) ?: [];
    foreach (exp_files($row) as $i => $f) {
        if (in_array($f, $sent, true)) continue;
        $bin = @file_get_contents(exp_dir().'/'.basename($f));
        if ($bin === false) { exp_qonto_attention(['qonto_state' => 'envoi'] + $row, 'erreur', 'Fichier introuvable sur le serveur.'); return 'Fichier introuvable sur le serveur.'; }
        $b = 'emae'.bin2hex(random_bytes(12));
        $body = "--$b\r\nContent-Disposition: form-data; name=\"file\"; filename=\"".exp_file_name($row, $i)."\"\r\nContent-Type: ".(str_ends_with($f, '.pdf') ? 'application/pdf' : 'image/jpeg')."\r\n\r\n".$bin."\r\n--$b--\r\n";
        // Même fichier renvoyé = même numéro : Qonto ne l'enregistre pas deux fois.
        $k = md5($f.'|'.$tx['id']);
        $uuid = substr($k, 0, 8).'-'.substr($k, 8, 4).'-4'.substr($k, 13, 3).'-a'.substr($k, 17, 3).'-'.substr($k, 20, 12);
        $r = qonto_request('POST', '/transactions/'.rawurlencode((string)$tx['id']).'/attachments', [], $body, ['Content-Type: multipart/form-data; boundary='.$b, 'X-Qonto-Idempotency-Key: '.$uuid]);
        if (!$r['ok']) {
            $msg = qonto_error_text($r);
            // Pas de réponse claire : l'état « envoi » reste, le passage suivant regarde si le ticket est arrivé.
            if ($r['error'] !== null || $r['status'] >= 500 || $r['status'] === 429) return $msg;
            exp_qonto_attention($row, 'erreur', $msg);
            return $msg;
        }
        $sent[] = $f;
        exp_qonto_set($id, ['qonto_files' => json_encode($sent)]);
    }
    exp_qonto_set($id, ['qonto_state' => 'envoye', 'qonto_sent_at' => date('Y-m-d H:i:s'), 'qonto_checked_at' => null]);
    integration_log('audit', 'justificatif ajouté dans Qonto, dépense #'.$id, ['par' => $by]);
    return '';
}

/** Cherche le paiement puis envoie. $txs : paiements déjà lus. */
function exp_qonto_place(array $row, array $txs, string $by): string
{
    if ((string)$row['qonto_tx'] !== '') {   // ticket corrigé : même paiement qu'avant
        return exp_qonto_attach($row, ['id' => $row['qonto_tx'], 'label' => $row['qonto_label'], 'date' => $row['expense_date']], $by);
    }
    $taken = [];
    foreach (db_fetch_all('SELECT qonto_tx FROM tech_expenses WHERE qonto_tx IS NOT NULL') as $t) $taken[(string)$t['qonto_tx']] = true;
    $m = exp_match($row, $txs, $taken);
    if ($m['found'] && $m['found']['status'] === 'pending') {
        exp_qonto_set((int)$row['id'], ['qonto_state' => 'attente', 'qonto_msg' => 'Paiement trouvé : le ticket sera ajouté dès que la banque l\'aura confirmé.', 'qonto_checked_at' => date('Y-m-d H:i:s')]);
        return 'Paiement trouvé, mais pas encore confirmé par la banque : le ticket sera ajouté ensuite.';
    }
    if ($m['found']) return exp_qonto_attach($row, $m['found'], $by);
    if ($m['candidates']) {
        $c = array_map(static fn($t) => ['id' => (string)$t['id'], 'label' => (string)($t['label'] ?? ''), 'date' => exp_paris_date((string)$t['emitted_at'])], array_slice($m['candidates'], 0, 8));
        exp_qonto_attention($row, 'choisir', 'Plusieurs paiements de ce montant : choisissez le bon.', ['qonto_candidates' => json_encode($c, JSON_UNESCAPED_UNICODE)]);
        return 'Plusieurs paiements de ce montant : choisissez le bon.';
    }
    if ($m['already']) { exp_qonto_attention($row, 'deja', 'Ce paiement a déjà un justificatif dans Qonto : rien n\'a été ajouté.'); return 'Ce paiement a déjà un justificatif dans Qonto.'; }
    $late = strtotime((string)$row['created_at']) < time() - EXP_QONTO_WAIT_DAYS * 86400;
    if ($late) exp_qonto_attention($row, 'choisir', 'Aucun paiement carte de ce prix dans Qonto : vérifiez le prix, la date, ou si c\'était vraiment la carte.');
    else exp_qonto_set((int)$row['id'], ['qonto_state' => 'attente', 'qonto_msg' => 'Paiement pas encore visible dans Qonto.', 'qonto_checked_at' => date('Y-m-d H:i:s')]);
    return 'Aucun paiement carte de ce montant n\'est visible dans Qonto pour l\'instant.';
}

/** Qonto a-t-il lu la TVA ? Il lit le ticket en arrière-plan : on lui laisse le temps. */
function exp_qonto_check_vat(array $row): string
{
    $r = exp_qonto_transaction((string)$row['qonto_tx']);
    $id = (int)$row['id'];
    if (!$r['ok']) return qonto_error_text($r);
    $tx = (array)($r['json']['transaction'] ?? []);
    if (empty($tx['attachment_ids'])) {
        if (strtotime((string)$row['qonto_sent_at']) < time() - 86400) exp_qonto_attention($row, 'erreur', 'Le ticket envoyé n\'apparaît pas sur le paiement dans Qonto.');
        return 'Le ticket n\'est pas encore visible dans Qonto.';
    }
    $seen = exp_qonto_vat($tx);
    if ($seen !== null) {
        exp_qonto_set($id, ['qonto_state' => 'tva_ok', 'qonto_vat' => $seen, 'qonto_msg' => null, 'qonto_checked_at' => date('Y-m-d H:i:s')]);
        exp_run("UPDATE tech_expenses SET status = 'regle', settled_at = NOW(), decided_at = NOW(), decided_by = COALESCE(decided_by, 'automatique') WHERE id = ? AND status IN ('a_verifier', 'valide')", [$id]);
        return '';
    }
    if (strtotime((string)$row['qonto_sent_at']) > time() - 86400) { exp_qonto_set($id, ['qonto_checked_at' => date('Y-m-d H:i:s')]); return 'Qonto n\'a pas fini de lire le ticket.'; }
    $msg = 'Ticket ajouté, mais Qonto n\'y a pas trouvé de TVA : ajoutez-la dans Qonto, ou validez s\'il n\'y en a pas.';
    exp_qonto_attention($row, 'tva_absente', $msg);
    return $msg;
}

/** Tâche automatique : envois puis contrôles. */
function exp_qonto_run(): string
{
    if (!qonto_configured()) return 'pas de clé';
    exp_table();
    $end = time() + 40; $sent = 0; $checked = 0;
    // Envoi interrompu : le ticket est-il arrivé ? Sinon on le renvoie.
    foreach (db_fetch_all("SELECT * FROM tech_expenses WHERE qonto_state = 'envoi' AND qonto_checked_at < ? LIMIT 5", [date('Y-m-d H:i:s', time() - 600)]) as $row) {
        $r = exp_qonto_transaction((string)$row['qonto_tx']);
        if (!$r['ok']) continue;
        $done = !empty($r['json']['transaction']['attachment_ids']) && count(exp_files($row)) === 1;
        exp_qonto_set((int)$row['id'], $done ? ['qonto_state' => 'envoye', 'qonto_sent_at' => date('Y-m-d H:i:s')] : ['qonto_state' => 'attente']);
    }
    $err = '';
    if (exp_qonto_auto()) {
        $rows = db_fetch_all("SELECT * FROM tech_expenses WHERE kind = 'cb' AND qonto_state = 'attente' AND status IN ('a_verifier', 'valide')
            AND (qonto_checked_at IS NULL OR qonto_checked_at < ?) ORDER BY id LIMIT 20", [date('Y-m-d H:i:s', time() - 3600)]);
        if ($rows) {
            $txs = exp_qonto_payments(date('Y-m-d', strtotime(min(array_column($rows, 'expense_date')).' -12 days')), $err);
            if ($txs !== null) foreach ($rows as $row) { if (time() > $end) break; if (exp_qonto_place($row, $txs, 'automatique') === '') $sent++; }
            elseif (str_contains($err, 'clé')) disp_notify('depense', 'Qonto : envoi des tickets arrêté', $err, 'dispatcher/settings.php?tab=qonto', null, 'qonto-cle-'.date('Ymd'));
        }
    }
    // TVA absente : revérifiée pendant 30 jours, au cas où elle est ajoutée dans Qonto.
    foreach (db_fetch_all("SELECT * FROM tech_expenses WHERE (qonto_state = 'envoye' AND qonto_sent_at < ? AND (qonto_checked_at IS NULL OR qonto_checked_at < ?))
            OR (qonto_state = 'tva_absente' AND qonto_checked_at < ? AND qonto_sent_at > ?) ORDER BY qonto_checked_at LIMIT 20",
            [date('Y-m-d H:i:s', time() - 300), date('Y-m-d H:i:s', time() - 1200), date('Y-m-d H:i:s', time() - 21600), date('Y-m-d H:i:s', time() - 30 * 86400)]) as $row) {
        if (time() > $end) break;
        exp_qonto_check_vat($row); $checked++;
    }
    return $err !== '' ? $err : $sent.' ticket(s) envoyé(s), '.$checked.' TVA vérifiée(s)';
}

/** Boutons du bureau : envoyer / rechercher, choisir le paiement, revérifier la TVA. */
function exp_qonto_action(int $id, string $do, string $txId, string $by): string
{
    $row = exp_get($id);
    if (!$row || $row['kind'] !== 'cb') return 'Dépense introuvable.';
    if (!qonto_configured()) return 'Qonto n\'est pas branché (Réglages → Qonto).';
    if ($do === 'check') {
        if ((string)$row['qonto_tx'] === '' || !$row['qonto_sent_at']) return 'Ce ticket n\'est pas encore dans Qonto.';
        return exp_qonto_check_vat($row);
    }
    if (!in_array($row['qonto_state'], ['', 'attente', 'choisir', 'deja', 'erreur'], true)) return 'Ce ticket est déjà dans Qonto.';
    if ($do === 'pick') {
        $c = array_column(json_decode((string)$row['qonto_candidates'], true) ?: [], null, 'id')[$txId] ?? null;
        return $c ? exp_qonto_attach($row, $c, $by) : 'Paiement inconnu : relancez la recherche.';
    }
    if ($do !== 'send') return 'Action inconnue.';
    $err = '';
    $txs = exp_qonto_payments(date('Y-m-d', strtotime((string)$row['expense_date'].' -12 days')), $err);
    return $txs === null ? (string)$err : exp_qonto_place($row, $txs, $by);
}

/** Ce que le bureau lit sur la carte : [texte, couleur] ou null. */
function exp_qonto_label(array $row): ?array
{
    return match ((string)$row['qonto_state']) {
        'attente'     => [(string)$row['qonto_msg'] ?: (exp_qonto_auto() ? 'Envoi dans Qonto en attente' : 'Pas encore dans Qonto'), '#b45309'],
        'envoi'       => ['Envoi dans Qonto en cours', '#b45309'],
        'envoye'      => ['Dans Qonto, lecture de la TVA en cours', '#2563eb'],
        'tva_ok'      => ['Dans Qonto, TVA lue : '.number_format((float)$row['qonto_vat'], 2, ',', ' ').' €', '#16a34a'],
        '', 'vide'    => null,
        default       => [(string)$row['qonto_msg'], '#dc2626'],
    };
}
