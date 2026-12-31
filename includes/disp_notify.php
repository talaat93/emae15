<?php
declare(strict_types=1);
/**
 * Notifications du dispatcher : la cloche de l'en-tête et la page dispatcher/notifications.php.
 *
 * Un seul fil pour le bureau (lu par l'un = lu pour tous). Chaque évènement important appelle
 * disp_notify() ; une clé de dédoublonnage évite d'empiler deux fois la même alerte (fin
 * estimée dépassée vérifiée à chaque page). Les alertes urgentes partent en plus par e-mail
 * là où elles sont créées (refus, devis à faire, aide sans réponse).
 */

/** Types d'alerte : libellé, couleur, urgence. */
function disp_notif_kinds(): array
{
    return [
        'devis_a_faire'  => ['label' => 'Devis à faire',          'color' => '#ea580c', 'urgent' => true],
        'refus'          => ['label' => 'Intervention refusée',   'color' => '#dc2626', 'urgent' => true],
        'aide'           => ['label' => 'Demande d\'aide',        'color' => '#dc2626', 'urgent' => true],
        'eta_depassee'   => ['label' => 'Fin estimée dépassée',   'color' => '#b45309', 'urgent' => false],
        'depart_retard'  => ['label' => 'Risque de retard',       'color' => '#b45309', 'urgent' => false],
        'rapport_rendu'  => ['label' => 'Rapport à valider',      'color' => '#16a34a', 'urgent' => false],
        'devis_reponse'  => ['label' => 'Devis : réponse client', 'color' => '#2563eb', 'urgent' => false],
        'paiement'       => ['label' => 'Paiement reçu',          'color' => '#0d9488', 'urgent' => false],
        'rappel'         => ['label' => 'À rappeler',             'color' => '#F07B1D', 'urgent' => true],
        'message'        => ['label' => 'Message d\'un technicien', 'color' => '#0a84ff', 'urgent' => true],
        'retard'         => ['label' => 'Retard',                 'color' => '#ff3b30', 'urgent' => true],
        'stock_bas'      => ['label' => 'Stock véhicule',         'color' => '#7c3aed', 'urgent' => false],
        'depense'        => ['label' => 'Dépense',                'color' => '#0f766e', 'urgent' => false],
    ];
}

function disp_notif_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS disp_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kind VARCHAR(30) NOT NULL,
            title VARCHAR(255) NOT NULL,
            body VARCHAR(500) NULL,
            url VARCHAR(255) NULL,
            intervention_id INT NULL,
            dedupe_key VARCHAR(120) NULL,
            read_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_dedupe (dedupe_key),
            INDEX idx_unread (read_at, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/**
 * Ajoute une alerte. $url est un chemin du site (« dispatcher/intervention_view.php?id=3 »).
 * $dedupe : même clé = même alerte, ajoutée une seule fois. Renvoie false si elle existait déjà.
 */
function disp_notify(string $kind, string $title, string $body = '', string $url = '', ?int $ivId = null, ?string $dedupe = null): bool
{
    if (!isset(disp_notif_kinds()[$kind])) return false;
    disp_notif_table();
    try {
        if ($dedupe !== null && db_fetch('SELECT id FROM disp_notifications WHERE dedupe_key = ?', [$dedupe])) return false;
        db_execute('INSERT INTO disp_notifications (kind, title, body, url, intervention_id, dedupe_key) VALUES (?,?,?,?,?,?)',
            [$kind, mb_substr($title, 0, 255), mb_substr($body, 0, 500), mb_substr($url, 0, 255), $ivId, $dedupe]);
        // Application dispatcher installée : notification sur chaque appareil abonné.
        try { push_send_to_type('disp', $title, $body, $url !== '' ? notif_abs_url($url) : notif_abs_url('dispatcher/notifications.php'), 'disp-'.$kind.($ivId ? '-'.$ivId : '')); }
        catch (Throwable $e) { error_log('[EMAE push dispatcher] '.$e->getMessage()); }
        return true;
    } catch (Throwable $e) { return false; }
}

function disp_notif_unread_count(): int
{
    disp_notif_table();
    try { return (int)(db_fetch('SELECT COUNT(*) AS n FROM disp_notifications WHERE read_at IS NULL')['n'] ?? 0); }
    catch (Throwable $e) { return 0; }
}

function disp_notif_list(int $limit = 100): array
{
    disp_notif_table();
    try { return db_fetch_all('SELECT * FROM disp_notifications ORDER BY (read_at IS NULL) DESC, created_at DESC, id DESC LIMIT '.max(1, min(500, $limit))); }
    catch (Throwable $e) { return []; }
}

function disp_notif_mark_read(?int $id = null): void
{
    disp_notif_table();
    try {
        if ($id === null) db_execute('UPDATE disp_notifications SET read_at = NOW() WHERE read_at IS NULL');
        else db_execute('UPDATE disp_notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = ?', [$id]);
    } catch (Throwable $e) {}
}

/** Lien sûr : uniquement un chemin interne du site (jamais une adresse extérieure). */
function disp_notif_safe_url(string $url): string
{
    return preg_match('#^(dispatcher|tech|admin)/[A-Za-z0-9_./?=&%\#-]*$#', $url) ? $url : 'dispatcher/index.php';
}

/**
 * Fins estimées dépassées de plus de $minutes : une alerte par estimation (une nouvelle
 * estimation du technicien peut en redéclencher une). Appelée à l'affichage des pages dispatcher.
 */
function disp_notif_check_eta(int $minutes = 30): int
{
    static $ran = false;
    if ($ran) return 0;
    $ran = true;
    try {
        $rows = db_fetch_all("SELECT i.id, i.ref, i.tech_eta_end, t.name AS tech_name FROM interventions i LEFT JOIN technicians t ON t.id = i.technician_id
            WHERE i.status = 'sur_place' AND i.tech_eta_end IS NOT NULL AND i.tech_eta_end < ? LIMIT 50", [date('Y-m-d H:i:s', time() - $minutes * 60)]);
    } catch (Throwable $e) { return 0; }
    $n = 0;
    foreach ($rows as $r) {
        $end = strtotime((string)$r['tech_eta_end']);
        $late = (int)floor((time() - $end) / 60);
        if (disp_notify('eta_depassee', 'Fin estimée dépassée — '.($r['ref'] ?? '#'.$r['id']),
            ($r['tech_name'] ?? 'Le technicien').' devait finir vers '.date('G\hi', $end).' (retard : '.$late.' min). Le planning suivant peut glisser.',
            'dispatcher/intervention_view.php?id='.(int)$r['id'], (int)$r['id'], 'eta-'.(int)$r['id'].'-'.$end)) $n++;
    }
    return $n;
}

/**
 * Heure limite de départ : heure prévue − trajet − 5 min de marge. Trajet estimé depuis
 * le point de départ du technicien (distance × 1,35 à 50 km/h, 10 min au moins ; 30 min
 * si on ne sait pas d'où il part). Fonction pure.
 * @return array{leave_by: int, travel: int}
 */
function depart_leave_by(int $scheduledTs, ?float $km): array
{
    $travel = $km === null ? 30 : max(10, (int)ceil($km * 1.35 / 50 * 60));
    return ['leave_by' => $scheduledTs - ($travel + 5) * 60, 'travel' => $travel];
}

/**
 * Point de départ du technicien pour l'intervention : celle où il est sur place, sinon la
 * dernière terminée aujourd'hui, sinon sa base. [lat, lng, libellé] ou null.
 */
function depart_origin(int $techId, int $exceptIv): ?array
{
    try {
        $r = db_fetch("SELECT latitude, longitude FROM interventions WHERE technician_id = ? AND id <> ? AND status = 'sur_place' ORDER BY tech_arrived_at DESC LIMIT 1", [$techId, $exceptIv]);
        if ($r && geo_valid($r['latitude'], $r['longitude'])) return [(float)$r['latitude'], (float)$r['longitude'], 'l\'intervention en cours'];
        $r = db_fetch("SELECT latitude, longitude FROM interventions WHERE technician_id = ? AND id <> ? AND tech_completed_at >= ? ORDER BY tech_completed_at DESC LIMIT 1", [$techId, $exceptIv, date('Y-m-d 00:00:00')]);
        if ($r && geo_valid($r['latitude'], $r['longitude'])) return [(float)$r['latitude'], (float)$r['longitude'], 'la dernière intervention'];
        $r = db_fetch('SELECT base_lat, base_lng FROM technicians WHERE id = ?', [$techId]);
        if ($r && geo_valid($r['base_lat'] ?? null, $r['base_lng'] ?? null)) return [(float)$r['base_lat'], (float)$r['base_lng'], 'sa base'];
    } catch (Throwable $e) {}
    return null;
}

/**
 * Techniciens pas encore partis alors qu'il ne leur reste que le temps du trajet : une alerte
 * par intervention et par horaire (un changement d'heure peut en redéclencher une).
 * Appelée à l'affichage des pages dispatcher et par les tâches automatiques.
 */
function disp_notif_check_departures(): int
{
    static $ran = false;
    if ($ran) return 0;
    $ran = true;
    try {
        $rows = db_fetch_all("SELECT i.id, i.ref, i.technician_id, i.scheduled_date, i.scheduled_time, i.latitude, i.longitude, t.name AS tech_name
            FROM interventions i JOIN technicians t ON t.id = i.technician_id
            WHERE i.status IN ('assigné', 'confirmé') AND i.scheduled_date = ? AND i.scheduled_time IS NOT NULL AND i.tech_started_at IS NULL LIMIT 100",
            [date('Y-m-d')]);
    } catch (Throwable $e) { return 0; }
    $n = 0; $now = time();
    foreach ($rows as $r) {
        $sched = strtotime($r['scheduled_date'].' '.substr((string)$r['scheduled_time'], 0, 5));
        // Après l'heure prévue, c'est retard_check() (includes/absences.php) qui prévient : pas de doublon.
        if (!$sched || $now >= $sched) continue;
        $o = geo_valid($r['latitude'], $r['longitude']) ? depart_origin((int)$r['technician_id'], (int)$r['id']) : null;
        $km = $o ? geo_km($o[0], $o[1], (float)$r['latitude'], (float)$r['longitude']) : null;
        $d = depart_leave_by($sched, $km);
        if ($now < $d['leave_by'] + 5 * 60) continue;   // 5 min de tolérance après l'heure limite
        $body = ($r['tech_name'] ?: 'Le technicien').' n\'a pas encore appuyé sur « Je pars » pour '.date('G\hi', $sched)
              .' (trajet ≈ '.$d['travel'].' min'.($o ? ' depuis '.$o[2] : '').') : il risque d\'arriver en retard.';
        if (disp_notify('depart_retard', 'Risque de retard — '.($r['ref'] ?: '#'.$r['id']), $body,
            'dispatcher/intervention_view.php?id='.(int)$r['id'], (int)$r['id'], 'depart-'.(int)$r['id'].'-'.$sched)) $n++;
    }
    return $n;
}

/* ── Affichage (livraison 45) : phrases courtes, minutes en heures, regroupement par jour ── */

/** « 653 » → « 10 h 53 », « 45 » → « 45 min » (espaces insécables). */
function disp_notif_duree(int $min): string
{
    $sp = "\u{00A0}";
    if ($min < 60) return $min.$sp.'min';
    $r = $min % 60;
    return intdiv($min, 60).$sp.'h'.($r ? $sp.sprintf('%02d', $r) : '');
}

/** Texte enregistré rendu lisible : « (+653 min) » → « , 10 h 53 de retard » ; tiret long → $sep. */
function disp_notif_texte(string $s, string $sep = ' · '): string
{
    $s = (string)preg_replace_callback('/\s*\(\+(\d+) min\)/u', static fn($m) => ', '.disp_notif_duree((int)$m[1]).' de retard', $s);
    return str_replace(' — ', $sep, $s);
}

/** En-tête de groupe : « Aujourd'hui », « Hier », « lundi 28 décembre » (année ajoutée si autre année). */
function disp_notif_jour(string $dt, string $today): string
{
    $d = date('Y-m-d', strtotime($dt));
    if ($d === $today) return "Aujourd'hui";
    if ($d === date('Y-m-d', strtotime($today.' -1 day'))) return 'Hier';
    $t = strtotime($d);
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $m = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $j[(int)date('w', $t)].' '.(int)date('j', $t).' '.$m[(int)date('n', $t)].(date('Y', $t) !== substr($today, 0, 4) ? ' '.date('Y', $t) : '');
}

/** Icône de chaque type (tracé SVG 24×24). */
function disp_notif_icon(string $kind): string
{
    return [
        'devis_a_faire' => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>',
        'refus'         => '<circle cx="12" cy="12" r="8.5"/><path d="m9 9 6 6M15 9l-6 6"/>',
        'aide'          => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.5a2.5 2.5 0 1 1 3.4 2.3c-.6.3-1 .8-1 1.5v.4M12 16.8v.2"/>',
        'eta_depassee'  => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'depart_retard' => '<path d="M5 17h14M7 17l1.5-5h7L17 17M9.5 12V9a2.5 2.5 0 0 1 5 0v3"/><circle cx="8" cy="19" r="1.3"/><circle cx="16" cy="19" r="1.3"/>',
        'rapport_rendu' => '<path d="M7 3h7l4 4v14H7z"/><path d="m9.5 13.5 2 2 3.5-4"/>',
        'devis_reponse' => '<path d="M4 19c3-1 4-5 6-5s1 4 4 4 3-3 6-3"/><path d="M14 4l6 6-7 7H7v-6z"/>',
        'paiement'      => '<path d="M17 6.5A6.5 6.5 0 1 0 17 17.5M4 10.5h9M4 13.5h9"/>',
        'rappel'        => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'message'       => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/>',
        'retard'        => '<circle cx="12" cy="13" r="7.5"/><path d="M12 9.5V13l2.5 1.5M9 2.5h6"/>',
        'stock_bas'     => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
        'depense'       => '<path d="M6 3h12v18l-2-1.3L14 21l-2-1.3L10 21l-2-1.3L6 21z"/><path d="M9 8h6M9 12h6"/>',
    ][$kind] ?? '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 20a2 2 0 0 0 4 0"/>';
}

/** Titre sans le préfixe qui répète le type : « Retard — Talaat · INT-1 » → « Talaat · INT-1 ». */
function disp_notif_titre(string $title, string $label): string
{
    // « À rappeler : Durand » quand le type est « À rappeler » → « Durand ».
    if (preg_match('/^'.preg_quote($label, '/').'\s*:\s*(.+)$/u', $title, $m)) return disp_notif_texte($m[1]);
    $p = explode(' — ', $title, 2);
    if (count($p) === 2) {
        $pre = mb_strtolower(trim($p[0]), 'UTF-8');
        if ($pre === mb_strtolower($label, 'UTF-8') || in_array($pre, ['retard', 'risque de retard', 'rapport rendu', 'intervention refusée', 'fin estimée dépassée', 'devis à faire', 'paiement reçu'], true)) {
            $r = disp_notif_texte($p[1]);
            return mb_strtoupper(mb_substr($r, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($r, 1, null, 'UTF-8');
        }
    }
    return disp_notif_texte($title);
}
