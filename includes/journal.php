<?php
declare(strict_types=1);
/**
 * Journal d'appels et rappels (livraison 37) : une note à chaque appel ou SMS, rattachée au client,
 * à l'intervention ou à la demande du site ; « à rappeler » à une heure choisie : le bureau reçoit
 * une notification (et une notification push sur l'application) quand l'heure arrive.
 * Modèles de SMS pour le client (rendez-vous confirmé, technicien en route…).
 */

function journal_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS call_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NULL, intervention_id INT NULL, quote_id INT NULL,
            dispatcher_id INT NULL, dispatcher_name VARCHAR(120) NULL,
            outcome VARCHAR(20) NOT NULL DEFAULT 'note',
            note TEXT NULL,
            remind_at DATETIME NULL, reminded_at DATETIME NULL, done_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_client (client_id), INDEX idx_iv (intervention_id), INDEX idx_quote (quote_id), INDEX idx_remind (remind_at, done_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Résultats possibles d'un appel (et SMS, note). */
function journal_outcomes(): array
{
    return ['repondu' => 'A répondu', 'pas_de_reponse' => 'Pas de réponse', 'messagerie' => 'Message laissé', 'a_rappeler' => 'À rappeler',
            'sms' => 'SMS envoyé', 'note' => 'Note'];
}

/**
 * Heures proposées pour « à rappeler » à partir de maintenant ($now, horodatage) : dans 1 h,
 * cet après-midi 14 h (si pas encore passé), ce soir 18 h (si pas encore passé), demain 9 h.
 * Fonction pure : [clé => [libellé, 'Y-m-d H:i:s']].
 */
function journal_remind_presets(int $now): array
{
    $out = ['1h' => ['Dans 1 heure', date('Y-m-d H:i:00', $now + 3600)]];
    $today = date('Y-m-d', $now);
    if ($now < strtotime($today.' 13:30:00')) $out['aprem'] = ['Cet après-midi (14 h)', $today.' 14:00:00'];
    if ($now < strtotime($today.' 17:30:00')) $out['soir'] = ['Ce soir (18 h)', $today.' 18:00:00'];
    $out['demain'] = ['Demain matin (9 h)', date('Y-m-d', strtotime($today.' +1 day')).' 09:00:00'];
    return $out;
}

/** Enregistre une note d'appel. $o : client_id, intervention_id, quote_id, outcome, note, remind_at. Renvoie l'id ou null. */
function journal_add(array $o, array $actor): ?int
{
    journal_table();
    $outcome = isset(journal_outcomes()[$o['outcome'] ?? '']) ? (string)$o['outcome'] : 'note';
    $note = mb_substr(trim((string)($o['note'] ?? '')), 0, 2000);
    $remind = (string)($o['remind_at'] ?? '');
    $remind = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $remind) ? substr($remind, 0, 16).':00' : null;
    $cid = (int)($o['client_id'] ?? 0) ?: null; $iid = (int)($o['intervention_id'] ?? 0) ?: null; $qid = (int)($o['quote_id'] ?? 0) ?: null;
    // Rattachée à une intervention : son client aussi.
    if ($iid && !$cid) { $iv = get_intervention_by_id($iid); $cid = $iv ? ((int)($iv['client_id'] ?? 0) ?: null) : null; }
    if (!$cid && !$iid && !$qid) return null;
    if ($note === '' && $outcome === 'note' && !$remind) return null;
    db_execute('INSERT INTO call_log (client_id, intervention_id, quote_id, dispatcher_id, dispatcher_name, outcome, note, remind_at) VALUES (?,?,?,?,?,?,?,?)',
        [$cid, $iid, $qid, (int)($actor['id'] ?? 0) ?: null, mb_substr((string)($actor['name'] ?? ''), 0, 120), $outcome, $note !== '' ? $note : null, $remind]);
    $id = db_last_id();
    if ($iid) {
        $iv = $iv ?? get_intervention_by_id($iid);
        log_intervention_history($iid, (string)($iv['status'] ?? ''), (string)($iv['status'] ?? ''), 'dispatcher', (int)($actor['id'] ?? 0), (string)($actor['name'] ?? ''),
            journal_outcomes()[$outcome].($note !== '' ? ' : '.mb_substr($note, 0, 150) : '').($remind ? ' — à rappeler le '.date('d/m à H\hi', strtotime($remind)) : ''));
    }
    return $id;
}

/** Notes d'un client, d'une intervention ou d'une demande (les plus récentes d'abord). */
function journal_for(?int $clientId, ?int $ivId = null, ?int $quoteId = null, int $limit = 30): array
{
    journal_table();
    $w = []; $p = [];
    if ($clientId) { $w[] = 'client_id = ?'; $p[] = $clientId; }
    if ($ivId) { $w[] = 'intervention_id = ?'; $p[] = $ivId; }
    if ($quoteId) { $w[] = 'quote_id = ?'; $p[] = $quoteId; }
    if (!$w) return [];
    try { return db_fetch_all('SELECT * FROM call_log WHERE '.implode(' OR ', $w).' ORDER BY id DESC LIMIT '.max(1, min(200, $limit)), $p); }
    catch (Throwable $e) { return []; }
}

/** Rappels à faire (non faits), échus d'abord ; $onlyDue : seulement ceux dont l'heure est passée. */
function journal_reminders(bool $onlyDue = false, int $limit = 50): array
{
    journal_table();
    try {
        return db_fetch_all("SELECT l.*, c.lastname, c.firstname, c.phone AS client_phone, q.full_name AS quote_name, q.phone AS quote_phone, i.ref
            FROM call_log l LEFT JOIN clients c ON c.id = l.client_id LEFT JOIN quotes q ON q.id = l.quote_id LEFT JOIN interventions i ON i.id = l.intervention_id
            WHERE l.remind_at IS NOT NULL AND l.done_at IS NULL".($onlyDue ? ' AND l.remind_at <= NOW()' : '').' ORDER BY l.remind_at LIMIT '.max(1, min(200, $limit)));
    } catch (Throwable $e) { return []; }
}

/** Nom et téléphone à rappeler pour une ligne de rappel. */
function journal_who(array $r): array
{
    $name = trim(($r['lastname'] ?? '').' '.($r['firstname'] ?? '')) ?: (string)($r['quote_name'] ?? 'Client');
    $tel = (string)preg_replace('/[^\d+]/', '', (string)(($r['client_phone'] ?? '') ?: ($r['quote_phone'] ?? '')));
    $url = !empty($r['intervention_id']) ? url_for('dispatcher/intervention_view.php?id='.(int)$r['intervention_id'])
        : (!empty($r['client_id']) ? url_for('dispatcher/client_view.php?id='.(int)$r['client_id']) : url_for('dispatcher/qualify.php?quote='.(int)$r['quote_id']));
    return ['name' => $name, 'tel' => $tel, 'url' => $url];
}

/** Téléphone du client d'une note (client, intervention ou demande du site). */
function journal_phone(?int $clientId, ?int $ivId, ?int $quoteId): string
{
    try {
        if ($ivId) { $iv = get_intervention_by_id($ivId); if ($iv && !empty($iv['client_phone'])) return (string)$iv['client_phone']; }
        if ($clientId) { $c = db_fetch('SELECT phone FROM clients WHERE id = ?', [$clientId]); if ($c && !empty($c['phone'])) return (string)$c['phone']; }
        if ($quoteId) { $q = db_fetch('SELECT phone FROM quotes WHERE id = ?', [$quoteId]); if ($q && !empty($q['phone'])) return (string)$q['phone']; }
    } catch (Throwable $e) {}
    return '';
}

/** Modèles de SMS remplis pour une intervention (ou une demande, sans date ni technicien). */
function sms_templates_for(?array $iv): array
{
    $d = $iv && !empty($iv['scheduled_date']) ? date('d/m', strtotime((string)$iv['scheduled_date'])) : '';
    $h = $iv && !empty($iv['scheduled_time']) ? str_replace(':', 'h', substr((string)$iv['scheduled_time'], 0, 5)) : '';
    return sms_templates(['entreprise' => company_name(), 'telephone' => company_phone(), 'email' => company_email(),
        'date' => $d, 'heure' => $h, 'technicien' => $iv ? (string)($iv['tech_name'] ?? '') : '']);
}

/** Marque un rappel comme fait. */
function journal_done(int $id): bool
{
    journal_table();
    try { db_execute('UPDATE call_log SET done_at = NOW() WHERE id = ? AND done_at IS NULL', [$id]); return true; }
    catch (Throwable $e) { return false; }
}

/** Rappels arrivés à l'heure : une notification du bureau (et push) une seule fois chacun. */
function journal_check_reminders(): int
{
    $n = 0;
    foreach (journal_reminders(true, 20) as $r) {
        if (!empty($r['reminded_at'])) continue;
        $who = journal_who($r);
        try { db_execute('UPDATE call_log SET reminded_at = NOW() WHERE id = ?', [(int)$r['id']]); } catch (Throwable $e) { continue; }
        if (function_exists('disp_notify')) {
            $path = !empty($r['intervention_id']) ? 'dispatcher/intervention_view.php?id='.(int)$r['intervention_id'] : (!empty($r['client_id']) ? 'dispatcher/client_view.php?id='.(int)$r['client_id'] : 'dispatcher/qualify.php?quote='.(int)$r['quote_id']);
            disp_notify('rappel', 'À rappeler : '.$who['name'], trim(($who['tel'] !== '' ? $who['tel'].' · ' : '').(string)($r['note'] ?? '')), $path, !empty($r['intervention_id']) ? (int)$r['intervention_id'] : null, 'rappel-'.(int)$r['id']);
        }
        $n++;
    }
    return $n;
}

/**
 * Modèles de SMS pour le client d'une intervention. $v : entreprise, telephone (entreprise), email,
 * date, heure, technicien. Fonction pure : [clé => [libellé, texte]] ; textes de 160 caractères au plus.
 */
function sms_templates(array $v): array
{
    $co = trim((string)($v['entreprise'] ?? '')) ?: 'Votre dépanneur';
    $tel = trim((string)($v['telephone'] ?? ''));
    $date = trim((string)($v['date'] ?? '')); $heure = trim((string)($v['heure'] ?? '')); $tech = trim((string)($v['technicien'] ?? ''));
    $quand = $date !== '' ? 'le '.$date.($heure !== '' ? ' à '.$heure : '') : '';
    $t = [
        'confirme' => ['Rendez-vous confirmé', $co.' : votre rendez-vous est confirmé'.($quand !== '' ? ' '.$quand : '').'.'.($tech !== '' ? ' Technicien : '.$tech.'.' : '')],
        'en_route' => ['Technicien en route', $co.' : votre technicien'.($tech !== '' ? ' '.$tech : '').' est en route et arrive dans environ 20 minutes.'],
        'retard'   => ['Léger retard', $co.' : votre technicien a un peu de retard, il arrivera au plus vite. Merci de votre patience.'.($tel !== '' ? ' Contact : '.$tel : '')],
        'photo'    => ['Demande de photo', $co.' : pour préparer l\'intervention, merci de nous envoyer une photo de l\'appareil et de sa plaque signalétique'.(($v['email'] ?? '') !== '' ? ' à '.$v['email'] : '').'.'],
        'rappel'   => ['Nous avons essayé de vous joindre', $co.' : nous avons essayé de vous joindre au sujet de votre demande.'.($tel !== '' ? ' Rappelez-nous au '.$tel.'.' : '')],
        'veille'   => ['Rappel de rendez-vous', $co.' : rappel de votre rendez-vous'.($quand !== '' ? ' '.$quand : '').'. Merci de prévoir un accès à l\'appareil.'],
    ];
    foreach ($t as $k => [$l, $txt]) $t[$k] = [$l, mb_strlen($txt) > 160 ? mb_substr($txt, 0, 159).'…' : $txt];
    return $t;
}
