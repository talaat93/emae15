<?php
declare(strict_types=1);
/**
 * Absences et astreintes des techniciens, alertes de retard (livraison 39).
 *  - Absence (congés, maladie, formation, autre) sur une ou plusieurs journées, entières ou de telle
 *    heure à telle heure : le technicien n'est plus proposé sur ces créneaux, sa colonne du planning
 *    est grisée, on ne peut pas lui confier une intervention ce jour-là depuis le planning.
 *  - Astreinte : le technicien de garde est affiché (accueil, planning) et mis en avant pour une urgence.
 *  - Retard : intervention du jour dont l'heure est passée alors que le technicien n'est pas parti
 *    (ou pas arrivé) : notification au bureau, une fois par intervention et par cas.
 */

function absence_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS tech_absences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            technician_id INT NOT NULL,
            kind VARCHAR(20) NOT NULL DEFAULT 'conge',
            date_from DATE NOT NULL, date_to DATE NOT NULL,
            time_from TIME NULL, time_to TIME NULL,
            note VARCHAR(255) NULL, created_by VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tech (technician_id, date_from, date_to), INDEX idx_dates (date_from, date_to)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Types : clé => [libellé, couleur, est une absence]. */
function absence_kinds(): array
{
    return [
        'conge'     => ['Congés', '#8e8e93', true],
        'maladie'   => ['Maladie', '#ff3b30', true],
        'formation' => ['Formation', '#af52de', true],
        'autre'     => ['Absence', '#636366', true],
        'astreinte' => ['Astreinte', '#0a84ff', false],
    ];
}

/**
 * Vérifie et normalise une saisie. Fonction pure : renvoie [données, null] ou [null, message d'erreur].
 * $in : technician_id, kind, date_from, date_to (vide = même jour), time_from, time_to (vides = journée entière).
 */
function absence_validate(array $in): array
{
    $kind = (string)($in['kind'] ?? '');
    if (!isset(absence_kinds()[$kind])) return [null, 'Type inconnu.'];
    $tid = (int)($in['technician_id'] ?? 0);
    if ($tid <= 0) return [null, 'Choisissez un technicien.'];
    $from = (string)($in['date_from'] ?? ''); $to = (string)($in['date_to'] ?? '') ?: $from;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) return [null, 'Date invalide.'];
    if ($to < $from) return [null, 'La date de fin est avant la date de début.'];
    if ((strtotime($to) - strtotime($from)) / 86400 > 366) return [null, 'Une année au plus à la fois.'];
    $tf = (string)($in['time_from'] ?? ''); $tt = (string)($in['time_to'] ?? '');
    if ($tf === '' && $tt === '') { $tf = null; $tt = null; }
    else {
        if (!preg_match('/^\d{2}:\d{2}$/', $tf) || !preg_match('/^\d{2}:\d{2}$/', $tt)) return [null, 'Heures invalides (ou laissez vide pour la journée entière).'];
        if ($kind !== 'astreinte' && $tt <= $tf) return [null, 'L\'heure de fin est avant l\'heure de début.'];
        $tf .= ':00'; $tt .= ':00';
    }
    return [['technician_id' => $tid, 'kind' => $kind, 'date_from' => $from, 'date_to' => $to, 'time_from' => $tf, 'time_to' => $tt,
             'note' => mb_substr(trim((string)($in['note'] ?? '')), 0, 255)], null];
}

function absence_add(array $in, string $actor): array
{
    absence_table();
    [$d, $err] = absence_validate($in);
    if ($err) return [false, $err];
    db_execute('INSERT INTO tech_absences (technician_id, kind, date_from, date_to, time_from, time_to, note, created_by) VALUES (?,?,?,?,?,?,?,?)',
        [$d['technician_id'], $d['kind'], $d['date_from'], $d['date_to'], $d['time_from'], $d['time_to'], $d['note'] !== '' ? $d['note'] : null, mb_substr($actor, 0, 120)]);
    return [true, null];
}

function absence_delete(int $id): void
{
    absence_table();
    try { db_execute('DELETE FROM tech_absences WHERE id = ?', [$id]); } catch (Throwable $e) {}
}

/** Absences et astreintes qui touchent la période [$from, $to], avec le nom du technicien. */
function absence_list(string $from, string $to): array
{
    absence_table();
    try {
        return db_fetch_all('SELECT a.*, t.name AS tech_name FROM tech_absences a LEFT JOIN technicians t ON t.id = a.technician_id
            WHERE a.date_to >= ? AND a.date_from <= ? ORDER BY a.date_from, a.time_from, t.name', [$from, $to]);
    } catch (Throwable $e) { return []; }
}

/** [technicien][date] => lignes, pour les dates données. */
function absence_map(array $dates): array
{
    if (!$dates) return [];
    $out = [];
    foreach (absence_list(min($dates), max($dates)) as $a) {
        foreach ($dates as $d) if ($d >= $a['date_from'] && $d <= $a['date_to']) $out[(int)$a['technician_id']][$d][] = $a;
    }
    return $out;
}

/**
 * État d'un technicien pour une journée à partir de ses lignes (fonction pure) :
 * ['absent' => journée entière, 'busy' => [[début, fin] en minutes], 'astreinte' => bool, 'label' => texte court].
 */
function absence_day_status(array $rows): array
{
    $kinds = absence_kinds();
    $st = ['absent' => false, 'busy' => [], 'astreinte' => false, 'label' => ''];
    $labels = [];
    foreach ($rows as $a) {
        $k = (string)$a['kind'];
        if ($k === 'astreinte') { $st['astreinte'] = true; $labels[] = 'Astreinte'.(!empty($a['time_from']) ? ' '.substr((string)$a['time_from'], 0, 5).'–'.substr((string)$a['time_to'], 0, 5) : ''); continue; }
        if (empty($a['time_from'])) { $st['absent'] = true; $labels[] = $kinds[$k][0] ?? 'Absent'; continue; }
        $f = (int)substr((string)$a['time_from'], 0, 2) * 60 + (int)substr((string)$a['time_from'], 3, 2);
        $t = (int)substr((string)$a['time_to'], 0, 2) * 60 + (int)substr((string)$a['time_to'], 3, 2);
        $st['busy'][] = [$f, $t];
        $labels[] = ($kinds[$k][0] ?? 'Absent').' '.substr((string)$a['time_from'], 0, 5).'–'.substr((string)$a['time_to'], 0, 5);
    }
    $st['label'] = implode(' · ', array_unique($labels));
    return $st;
}

/** Techniciens d'astreinte à une date (et heure, minutes depuis minuit ; null = n'importe quand ce jour). */
function astreinte_names(string $date, ?int $atMin = null): array
{
    $names = [];
    foreach (absence_list($date, $date) as $a) {
        if ($a['kind'] !== 'astreinte') continue;
        if ($atMin !== null && !empty($a['time_from'])) {
            $f = (int)substr((string)$a['time_from'], 0, 2) * 60 + (int)substr((string)$a['time_from'], 3, 2);
            $t = (int)substr((string)$a['time_to'], 0, 2) * 60 + (int)substr((string)$a['time_to'], 3, 2);
            $in = $t > $f ? ($atMin >= $f && $atMin < $t) : ($atMin >= $f || $atMin < $t);   // astreinte de nuit (18:00 → 08:00)
            if (!$in) continue;
        }
        $names[] = (string)$a['tech_name'];
    }
    return array_values(array_unique(array_filter($names)));
}

/* ─── Retards ───────────────────────────────────────────── */

/**
 * Retard d'une intervention à l'instant $now (fonction pure). null si à l'heure ou non concernée.
 * Pas parti : rendez-vous du jour passé de 10 min, technicien pas en route ni sur place.
 * Pas arrivé : en route alors que le rendez-vous est passé de 30 min.
 */
function retard_reason(array $iv, int $now): ?array
{
    if (empty($iv['scheduled_date']) || empty($iv['scheduled_time']) || (string)$iv['scheduled_date'] !== date('Y-m-d', $now)) return null;
    $rdv = strtotime((string)$iv['scheduled_date'].' '.substr((string)$iv['scheduled_time'], 0, 5).':00');
    $late = (int)floor(($now - $rdv) / 60);
    $status = (string)($iv['status'] ?? '');
    if (in_array($status, ['assigné', 'confirmé'], true) && !empty($iv['technician_id']) && $late >= 10) {
        $wait = ($iv['tech_response'] ?? '') === 'en_attente';
        return ['kind' => 'pas_parti', 'min' => $late, 'text' => ($wait ? 'pas encore acceptée' : 'pas parti').' — rendez-vous à '.date('G\hi', $rdv).' (+'.$late.' min)'];
    }
    if ($status === 'en_route' && $late >= 30) return ['kind' => 'pas_arrive', 'min' => $late, 'text' => 'en route, pas encore arrivé — rendez-vous à '.date('G\hi', $rdv).' (+'.$late.' min)'];
    if (in_array($status, ['nouveau', 'a_assigner'], true) && empty($iv['technician_id']) && $late >= 0) return ['kind' => 'sans_tech', 'min' => $late, 'text' => 'toujours sans technicien — rendez-vous à '.date('G\hi', $rdv)];
    return null;
}

/** Interventions du jour en retard : [iv + 'retard' => raison]. */
function retard_list(?int $now = null): array
{
    $now = $now ?? time();
    try {
        $rows = db_fetch_all("SELECT i.id, i.ref, i.status, i.technician_id, i.tech_response, i.scheduled_date, i.scheduled_time, i.category, i.urgency,
                c.lastname, c.firstname, c.phone AS client_phone, c.city AS client_city, t.name AS tech_name, t.phone AS tech_phone
            FROM interventions i LEFT JOIN clients c ON c.id = i.client_id LEFT JOIN technicians t ON t.id = i.technician_id
            WHERE i.scheduled_date = ? AND i.scheduled_time IS NOT NULL AND i.status IN ('nouveau', 'a_assigner', 'assigné', 'confirmé', 'en_route')
            ORDER BY i.scheduled_time LIMIT 100", [date('Y-m-d', $now)]);
    } catch (Throwable $e) { return []; }
    $out = [];
    foreach ($rows as $r) if ($why = retard_reason($r, $now)) { $r['retard'] = $why; $out[] = $r; }
    return $out;
}

/** Notification du bureau pour chaque nouveau retard (une fois par intervention et par cas). */
function retard_check(): int
{
    static $ran = false;
    if ($ran) return 0;
    $ran = true;
    $n = 0;
    foreach (retard_list() as $r) {
        if (!function_exists('disp_notify')) break;
        $who = trim(($r['lastname'] ?? '').' '.($r['firstname'] ?? '')) ?: 'Client';
        $title = ($r['retard']['kind'] === 'sans_tech' ? 'Sans technicien — ' : 'Retard — ').($r['tech_name'] ? $r['tech_name'].' · ' : '').($r['ref'] ?? '#'.$r['id']);
        if (disp_notify('retard', $title, $who.($r['client_city'] ? ' ('.$r['client_city'].')' : '').' : '.$r['retard']['text'].'.',
            'dispatcher/intervention_view.php?id='.(int)$r['id'], (int)$r['id'], 'retard-'.(int)$r['id'].'-'.$r['retard']['kind'])) $n++;
    }
    return $n;
}
