<?php
declare(strict_types=1);

/**
 * Mesure d'audience interne, volontairement agrégée.
 *
 * Une seule ligne par jour et par page : aucune adresse IP, aucun
 * identifiant de visiteur, rien qui permette de reconstituer un parcours.
 * La base reste donc minuscule et aucune obligation nouvelle ne pèse sur
 * le site côté données personnelles.
 */

/** Robots connus : ils ne doivent pas gonfler les chiffres. */
function stats_is_bot(string $ua): bool
{
    if ($ua === '') return true;
    return (bool)preg_match(
        '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora|pinterest|vkshare|whatsapp|telegram|headless|lighthouse|pagespeed|gtmetrix|uptime|monitor|curl|wget|python-requests|axios|postman/i',
        $ua
    );
}

/** Nom lisible d'une page, à partir de la route. */
function stats_page_key(string $route): string
{
    $route = trim($route, '/');
    if ($route === '' || $route === 'home') return 'accueil';
    return mb_substr(preg_replace('/[^a-z0-9_-]/i', '', $route) ?: 'autre', 0, 120);
}

/**
 * Compte une page vue. Silencieux en cas d'erreur : la mesure ne doit
 * jamais empêcher la page de s'afficher.
 */
function stats_track_view(string $route, string $zoneSlug = ''): void
{
    if (!stats_should_count()) return;
    try {
        db_execute(
            'INSERT INTO site_stats (stat_date, zone_slug, page_key, views) VALUES (CURDATE(), ?, ?, 1)
             ON DUPLICATE KEY UPDATE views = views + 1',
            [mb_substr($zoneSlug, 0, 80), stats_page_key($route)]
        );
    } catch (Throwable $e) {}
}

/**
 * Évènements mesurables. La liste vit ici et non dans le point d'entrée
 * public : la sécurité ne doit pas dépendre de la vigilance de l'appelant.
 */
function stats_allowed_events(): array
{
    return ['appel', 'whatsapp', 'devis_ouvert', 'ck_accepte', 'ck_refuse', 'ck_choix'];
}

/** Compte un évènement, par exemple un clic sur le bouton d'appel. */
function stats_track_event(string $event, string $zoneSlug = ''): void
{
    // Un nom inconnu est refusé, jamais « nettoyé » : sinon n'importe quelle
    // saisie finirait par créer un compteur.
    if (!in_array($event, stats_allowed_events(), true)) return;
    // Un évènement arrive par POST : contrairement aux pages vues, la méthode
    // n'est pas un critère ici.
    if (!stats_should_count(false)) return;
    try {
        db_execute(
            'INSERT INTO site_events (stat_date, zone_slug, event_key, total) VALUES (CURDATE(), ?, ?, 1)
             ON DUPLICATE KEY UPDATE total = total + 1',
            [mb_substr($zoneSlug, 0, 80), mb_substr($event, 0, 60)]
        );
    } catch (Throwable $e) {}
}

/**
 * Faut-il compter cette requête ? On écarte les robots, les requêtes
 * non-GET et les administrateurs connectés — sinon vos propres visites
 * fausseraient vos chiffres.
 */
function stats_should_count(bool $exigerGet = true): bool
{
    if ($exigerGet && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return false;
    if (stats_is_bot((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))) return false;
    if (function_exists('admin_logged_in') && admin_logged_in()) return false;
    return true;
}

/* ═══════════════════════════════════════════════════
   LECTURE DES CHIFFRES
═══════════════════════════════════════════════════ */

/** Total des pages vues sur une période, en jours révolus. */
function stats_views_total(int $jours = 30, int $decalage = 0): int
{
    try {
        $r = db_fetch(
            'SELECT COALESCE(SUM(views),0) AS n FROM site_stats
             WHERE stat_date > (CURDATE() - INTERVAL ? DAY) AND stat_date <= (CURDATE() - INTERVAL ? DAY)',
            [$jours + $decalage, $decalage]
        );
        return (int)($r['n'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

function stats_event_total(string $event, int $jours = 30, int $decalage = 0): int
{
    try {
        $r = db_fetch(
            'SELECT COALESCE(SUM(total),0) AS n FROM site_events
             WHERE event_key = ? AND stat_date > (CURDATE() - INTERVAL ? DAY) AND stat_date <= (CURDATE() - INTERVAL ? DAY)',
            [$event, $jours + $decalage, $decalage]
        );
        return (int)($r['n'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

/** Total d'un évènement entre deux dates incluses (AAAA-MM-JJ). */
function stats_event_total_range(string $event, string $from, string $to): int
{
    try {
        $r = db_fetch('SELECT COALESCE(SUM(total),0) AS n FROM site_events WHERE event_key = ? AND stat_date >= ? AND stat_date <= ?', [$event, $from, $to]);
        return (int)($r['n'] ?? 0);
    } catch (Throwable $e) { return 0; }
}

/**
 * Période choisie sur « Parcours des visiteurs » (fonction pure). Paramètres acceptés :
 * j = 1, 7, 30 ou 90 jours (jusqu'à aujourd'hui) ; p = hier ; du / au = période exacte
 * (AAAA-MM-JJ, dans l'ordre ou non, bornée aux $keep derniers jours et à aujourd'hui).
 * Retour : from, to (dates incluses), key (1|7|30|90|hier|exacte), label, query (pour les liens).
 */
function visit_period(array $get, int $now, int $keep = 90): array
{
    $today = date('Y-m-d', $now);
    $min = date('Y-m-d', $now - ($keep - 1) * 86400);
    $valid = static fn($d): bool => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
    $du = $get['du'] ?? ''; $au = $get['au'] ?? '';
    if ($valid($du) || $valid($au)) {
        $from = $valid($du) ? $du : $au; $to = $valid($au) ? $au : $du;
        if ($from > $to) [$from, $to] = [$to, $from];
        $from = max($from, $min); $to = min(max($to, $min), $today); $from = min($from, $to);
        $fr = static fn(string $d): string => substr($d, 8, 2).'/'.substr($d, 5, 2).'/'.substr($d, 0, 4);
        return ['from' => $from, 'to' => $to, 'key' => 'exacte', 'label' => $from === $to ? 'le '.$fr($from) : 'du '.$fr($from).' au '.$fr($to), 'query' => ['du' => $from, 'au' => $to]];
    }
    if (($get['p'] ?? '') === 'hier') {
        $y = date('Y-m-d', $now - 86400);
        return ['from' => $y, 'to' => $y, 'key' => 'hier', 'label' => 'hier', 'query' => ['p' => 'hier']];
    }
    $j = in_array((int)($get['j'] ?? 7), [1, 7, 30, 90], true) ? (int)($get['j'] ?? 7) : 7;
    $labels = [1 => 'aujourd\'hui', 7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '3 derniers mois'];
    return ['from' => date('Y-m-d', $now - ($j - 1) * 86400), 'to' => $today, 'key' => (string)$j, 'label' => $labels[$j], 'query' => ['j' => $j]];
}

/** Pages les plus consultées. */
function stats_top_pages(int $jours = 30, int $limit = 8): array
{
    $limit = max(1, min(50, $limit));
    try {
        return db_fetch_all(
            'SELECT page_key, SUM(views) AS n FROM site_stats
             WHERE stat_date > (CURDATE() - INTERVAL ? DAY)
             GROUP BY page_key ORDER BY n DESC LIMIT '.$limit,
            [$jours]
        );
    } catch (Throwable $e) { return []; }
}

/** Trafic réparti par zone géographique. */
function stats_by_zone(int $jours = 30): array
{
    try {
        return db_fetch_all(
            'SELECT zone_slug, SUM(views) AS n FROM site_stats
             WHERE stat_date > (CURDATE() - INTERVAL ? DAY)
             GROUP BY zone_slug ORDER BY n DESC',
            [$jours]
        );
    } catch (Throwable $e) { return []; }
}

/** Vues jour par jour, pour la courbe. */
function stats_daily(int $jours = 30): array
{
    try {
        return db_fetch_all(
            'SELECT stat_date, SUM(views) AS n FROM site_stats
             WHERE stat_date > (CURDATE() - INTERVAL ? DAY)
             GROUP BY stat_date ORDER BY stat_date ASC',
            [$jours]
        );
    } catch (Throwable $e) { return []; }
}

/** Évolution en pourcentage entre la période et la précédente. */
function stats_evolution(int $actuel, int $precedent): ?int
{
    if ($precedent <= 0) return null;          // pas de base de comparaison
    return (int)round((($actuel - $precedent) / $precedent) * 100);
}

/** Affichage lisible d'une évolution : « +18 % », « −4 % », ou rien. */
function stats_evolution_label(?int $evo): string
{
    if ($evo === null) return '';
    if ($evo === 0) return 'stable';
    return ($evo > 0 ? '+' : '−').abs($evo).' %';
}

/* ═══════════════════════════════════════════════════
   PARCOURS D'UN CLIENT (rattaché à sa demande)
   Pendant la visite, le parcours (heure d'arrivée, provenance, pages vues,
   clics sur le numéro, WhatsApp, boutons, début de saisie) reste dans la
   session du visiteur, sur le serveur. Il n'est enregistré qu'avec la demande
   que le visiteur envoie, pour savoir comment il nous a trouvés. Sans
   demande, rien n'est gardé : la session expire d'elle-même.
═══════════════════════════════════════════════════ */

const JOURNEY_MAX_EVENTS = 60;
const JOURNEY_NEW_VISIT  = 1800;   // 30 min sans activité = nouvelle visite

/** Provenance lisible d'une arrivée, d'après l'adresse et la page précédente. */
function journey_source(array $get, string $referer, string $ownHost, string $route = ''): string
{
    $medium = strtolower((string)($get['utm_medium'] ?? ''));
    $source = strtolower((string)($get['utm_source'] ?? ''));
    if (!empty($get['gclid']) || !empty($get['gbraid']) || !empty($get['wbraid']) || in_array($medium, ['cpc', 'ppc', 'paid', 'paidsearch'], true)
        || str_starts_with($route, 'landing_')) return 'Google Ads (annonce)';
    if (in_array($source, ['gmb', 'gbp', 'google_business', 'googlemybusiness'], true)) return 'Fiche Google (Maps)';
    if ($source !== '') return 'Lien suivi : '.mb_substr($source, 0, 40);
    $host = strtolower((string)parse_url($referer, PHP_URL_HOST));
    $own  = preg_replace('/^www\./', '', strtolower($ownHost));
    if ($host === '' ) return 'Accès direct (adresse tapée, favori, application)';
    if (preg_replace('/^www\./', '', $host) === $own) return 'Accès direct (adresse tapée, favori, application)';
    if (preg_match('/(^|\.)google\./', $host)) return 'Recherche Google';
    if (preg_match('/(^|\.)(bing|duckduckgo|qwant|yahoo|ecosia)\./', $host, $m)) return 'Recherche '.ucfirst($m[2]);
    if (preg_match('/(facebook|instagram|fb\.|messenger)/', $host)) return 'Facebook / Instagram';
    if (preg_match('/(pagesjaunes|leboncoin|houzz|habitatpresto|starofservice)/', $host, $m)) return 'Annuaire : '.$m[1];
    return 'Autre site : '.mb_substr($host, 0, 60);
}

/** Adresse de page à garder : chemin et paramètres utiles, sans les identifiants publicitaires. */
function journey_page(string $uri): string
{
    $path = (string)parse_url($uri, PHP_URL_PATH);
    parse_str((string)parse_url($uri, PHP_URL_QUERY), $q);
    $keep = array_intersect_key($q, array_flip(['route']));
    return mb_substr(rawurldecode($path).($keep ? '?'.http_build_query($keep) : ''), 0, 150);
}

/** Ajoute un évènement au parcours de la session (ouvre une visite si besoin). */
function journey_add(string $type, string $text = '', bool $isLanding = false, array $arrival = []): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) return;
    $now = time();
    $j = is_array($_SESSION['jr'] ?? null) ? $_SESSION['jr'] : [];
    $last = (int)($j['last'] ?? 0);
    if (!$j || ($isLanding && $now - $last > JOURNEY_NEW_VISIT)) {
        $src = (string)($arrival['src'] ?? 'Suite d\'une visite précédente');
        if (!$j) $j = ['t0' => $now, 'src' => $src, 'camp' => (string)($arrival['camp'] ?? ''), 'kw' => (string)($arrival['kw'] ?? ''), 'visits' => 0, 'ev' => []];
        $j['visits'] = (int)$j['visits'] + 1;
        $j['ev'][] = [$now, 'visite', $src];
    }
    $j['ev'][] = [$now, $type, mb_substr($text, 0, 150)];
    visit_add($now, $type, mb_substr($text, 0, 150), $isLanding, $arrival);
    if (count($j['ev']) > JOURNEY_MAX_EVENTS) $j['ev'] = array_merge(array_slice($j['ev'], 0, 2), array_slice($j['ev'], -(JOURNEY_MAX_EVENTS - 2)));
    $j['last'] = $now;
    $_SESSION['jr'] = $j;
}

/** Page vue : appelée à chaque page publique affichée (robots et administrateurs exclus). */
function journey_track_view(string $route = ''): void
{
    if (!stats_should_count() || visit_opted_out()) return;
    visitor_id();
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $own = (string)($_SERVER['HTTP_HOST'] ?? '');
    $refHost = preg_replace('/^www\./', '', strtolower((string)parse_url($ref, PHP_URL_HOST)));
    // Arrivée = page ouverte sans venir d'une page du site.
    $landing = $refHost !== preg_replace('/^www\./', '', strtolower($own)) || $ref === '';
    $arrival = $landing ? [
        'src'  => journey_source($_GET, $ref, $own, $route),
        'camp' => mb_substr((string)($_GET['utm_campaign'] ?? ''), 0, 80),
        'kw'   => mb_substr((string)($_GET['utm_term'] ?? ''), 0, 80),
    ] : [];
    journey_add('page', journey_page($uri), $landing, $arrival);
}

/**
 * Page introuvable (404) : notée dans la visite. Les robots qui cherchent des failles enchaînent
 * des adresses inventées (?route=zzaaaa, ?route=-1…) avec un navigateur ordinaire ; deux 404 dans
 * la même visite, sans contact, et la visite est classée « robot » (voir visit_outcome()).
 */
function journey_track_missing(): void
{
    if (!stats_should_count() || visit_opted_out()) return;
    journey_add('introuvable', journey_page((string)($_SERVER['REQUEST_URI'] ?? '/')));
}

/** Clic ou saisie signalé par le navigateur (api/track.php). */
function journey_track_click(string $type, string $label = ''): void
{
    if (!in_array($type, ['appel', 'whatsapp', 'clic', 'formulaire', 'ck_accepte', 'ck_refuse', 'ck_choix'], true)) return;
    if (!stats_should_count(false) || visit_opted_out() || empty($_SESSION['jr'])) return;
    journey_add($type, trim((string)preg_replace('/\s+/', ' ', $label)));
}

/** Parcours à joindre à la demande envoyée, puis remis à zéro pour la suite. */
function journey_take(int $quoteId = 0): ?array
{
    $j = $_SESSION['jr'] ?? null;
    unset($_SESSION['jr']);
    if (!is_array($j) || empty($j['ev'])) return null;
    $j['ev'][] = [time(), 'demande', ''];
    visit_add(time(), 'demande', $quoteId > 0 ? '#'.$quoteId : '', false, [], $quoteId);
    unset($j['last']);
    return $j;
}

/** Parcours enregistré d'une demande, ou null. */
function journey_of(array $q): ?array
{
    $j = json_decode((string)($q['journey'] ?? ''), true);
    return is_array($j) && !empty($j['ev']) ? $j : null;
}

/** Durée lisible : « 4 min », « 1 h 05 », « 2 j ». */
function journey_duration(int $s): string
{
    if ($s < 60) return $s.' s';
    if ($s < 3600) return intdiv($s, 60).' min';
    if ($s < 86400) return intdiv($s, 3600).' h '.str_pad((string)intdiv($s % 3600, 60), 2, '0', STR_PAD_LEFT);
    return intdiv($s, 86400).' j';
}

/** Frise du parcours pour la fiche de la demande (HTML échappé). */
function journey_html(array $j): string
{
    $labels = ['visite' => '🚪 Arrivée', 'page' => '📄 Page vue', 'appel' => '📞 Clic sur le numéro', 'whatsapp' => '💬 Clic WhatsApp',
               'clic' => '👆 Clic sur', 'introuvable' => '⚠️ Page introuvable', 'formulaire' => '✍️ Commence à remplir le formulaire', 'demande' => '✅ Demande envoyée',
               'ck_accepte' => '🍪 Cookies acceptés', 'ck_refuse' => '🍪 Cookies refusés', 'ck_choix' => '🍪 Cookies : choix personnalisé'];
    $t0 = (int)($j['t0'] ?? 0);
    $ev = $j['ev'] ?? [];
    $end = (int)(end($ev)[0] ?? $t0);
    $out = '<div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-bottom:.8rem;font-size:.9rem;">'
         . '<div><strong>Arrivé le</strong> '.e(date('d/m/Y à H:i', $t0)).'</div>'
         . '<div><strong>Provenance</strong> '.e((string)($j['src'] ?? '')).'</div>'
         . (($j['camp'] ?? '') !== '' ? '<div><strong>Campagne</strong> '.e((string)$j['camp']).'</div>' : '')
         . (($j['kw'] ?? '') !== '' ? '<div><strong>Mot-clé</strong> '.e((string)$j['kw']).'</div>' : '')
         . '<div><strong>Demande envoyée</strong> '.e(journey_duration(max(0, $end - $t0))).' après l\'arrivée'.((int)($j['visits'] ?? 1) > 1 ? ', en '.(int)$j['visits'].' visites' : '').'</div></div>';
    return $out.journey_timeline_html($ev);
}

/** Frise des évènements (heure, action, détail), texte échappé. */
function journey_timeline_html(array $ev): string
{
    $labels = ['visite' => '🚪 Arrivée', 'page' => '📄 Page vue', 'appel' => '📞 Clic sur le numéro', 'whatsapp' => '💬 Clic WhatsApp',
               'clic' => '👆 Clic sur', 'introuvable' => '⚠️ Page introuvable', 'formulaire' => '✍️ Commence à remplir le formulaire', 'demande' => '✅ Demande envoyée',
               'ck_accepte' => '🍪 Cookies acceptés', 'ck_refuse' => '🍪 Cookies refusés', 'ck_choix' => '🍪 Cookies : choix personnalisé'];
    $out = '<ol style="list-style:none;margin:0;padding:0;border-left:3px solid #e3e8f2;">';
    foreach ($ev as [$t, $type, $txt]) {
        $strong = in_array($type, ['visite', 'appel', 'whatsapp', 'demande'], true);
        $out .= '<li style="padding:.25rem 0 .25rem .9rem;font-size:.88rem;'.($strong ? 'font-weight:700;' : '').'">'
              . '<span style="color:#8a9ab8;display:inline-block;width:3.6rem;">'.e(date('H:i:s', (int)$t)).'</span>'
              . e($labels[$type] ?? $type).($txt !== '' ? ' : <span style="font-weight:400;color:#445;">'.e((string)$txt).'</span>' : '').'</li>';
    }
    return $out.'</ol>';
}


/* ═══════════════════════════════════════════════════
   VISITES ANONYMES (toutes, avec ou sans contact)
   Une ligne par visite dans site_visits : provenance, appareil, pages vues,
   clics, résultat. Ni nom, ni numéro, ni adresse IP, ni identifiant durable :
   la visite n'est reliée à rien d'autre qu'à la demande éventuellement envoyée.
   Gardées 90 jours. Le visiteur peut s'y opposer (mentions légales).
═══════════════════════════════════════════════════ */

const VISIT_KEEP_DAYS = 90;

/** Le visiteur a demandé à ne pas être mesuré (cookie posé depuis les mentions légales). */
function visit_opted_out(): bool
{
    return ($_COOKIE['emae_nomesure'] ?? '') === '1';
}

/** Ordinateur, mobile ou tablette, d'après le navigateur. */
function visit_device(string $ua): string
{
    if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua)) return 'tablette';
    if (preg_match('/Mobile|iPhone|Android/i', $ua)) return 'mobile';
    return 'ordinateur';
}

/** Résultat d'une visite d'après ses évènements. */
function visit_outcome(array $events): string
{
    $types = array_column($events, 1);
    if (in_array('demande', $types, true)) return 'demande';
    if (in_array('appel', $types, true)) return 'appel';
    if (in_array('whatsapp', $types, true)) return 'whatsapp';
    if (visit_looks_robot($events)) return 'robot';
    if (in_array('formulaire', $types, true)) return 'abandon';
    return 'rien';
}

/** Ajoute l'évènement à la visite en cours, et l'enregistre (nouvelle ligne à chaque visite). */
function visit_add(int $now, string $type, string $text, bool $isLanding, array $arrival, int $quoteId = 0): void
{
    $v = is_array($_SESSION['vis'] ?? null) ? $_SESSION['vis'] : [];
    $vid = visitor_id(false);
    $fp = visit_fingerprint();
    // Session perdue (expirée, navigateur rouvert) : la visite récente du même visiteur continue.
    if (!$v && $vid !== '') $v = visit_resume($vid, $now);
    // Navigateur qui ne renvoie aucun cookie (ni session, ni « emae_v ») : sans cela, chaque page
    // vue créait une nouvelle ligne. On reprend la visite récente du même appareil, même réseau.
    // Un navigateur qui a renvoyé son cookie n'est jamais rattaché ainsi (deux personnes du même foyer).
    if (!$v && $fp !== '' && !str_contains((string)($_SERVER['HTTP_COOKIE'] ?? ''), 'emae_v=')) $v = visit_resume($fp, $now, 'fp');
    if (!$v || ($isLanding && $now - (int)($v['last'] ?? 0) > JOURNEY_NEW_VISIT) || ($type === 'page' && $now - (int)($v['last'] ?? 0) > JOURNEY_NEW_VISIT)) {
        $v = ['id' => 0, 't0' => $now, 'ev' => [],
              'src' => (string)($arrival['src'] ?? 'Suite d\'une visite précédente'),
              'camp' => (string)($arrival['camp'] ?? ''), 'kw' => (string)($arrival['kw'] ?? ''),
              'dev' => visit_device((string)($_SERVER['HTTP_USER_AGENT'] ?? ''))];
    }
    $v['ev'][] = [$now, $type, $text];
    if (count($v['ev']) > JOURNEY_MAX_EVENTS) $v['ev'] = array_merge(array_slice($v['ev'], 0, 1), array_slice($v['ev'], -(JOURNEY_MAX_EVENTS - 1)));
    $v['last'] = $now;
    if ($quoteId > 0) $v['quote'] = $quoteId;
    $pages = array_values(array_filter($v['ev'], static fn($e): bool => $e[1] === 'page'));
    $row = [
        date('Y-m-d H:i:s', $v['t0']), date('Y-m-d H:i:s', $now), mb_substr($v['src'], 0, 120), mb_substr($v['camp'], 0, 80), mb_substr($v['kw'], 0, 80),
        $v['dev'], (string)($pages[0][2] ?? ''), (string)(end($pages)[2] ?? ''), count($pages), visit_outcome($v['ev']),
        (int)($v['quote'] ?? 0) ?: null, json_encode($v['ev'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $vid !== '' ? $vid : null, $fp !== '' ? $fp : null,
    ];
    try {
        if ((int)$v['id'] > 0) {
            db_execute('UPDATE site_visits SET started_at=?, last_at=?, source=?, campaign=?, keyword=?, device=?, entry_page=?, exit_page=?, pages=?, outcome=?, quote_id=?, events=?, visitor=?, fp=? WHERE id = ?', [...$row, (int)$v['id']]);
        } else {
            db_execute('INSERT INTO site_visits (started_at, last_at, source, campaign, keyword, device, entry_page, exit_page, pages, outcome, quote_id, events, visitor, fp) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $row);
            $v['id'] = (int)db_last_id();
            // De temps en temps, ménage des visites trop anciennes.
            if (random_int(1, 200) === 1) db_execute('DELETE FROM site_visits WHERE started_at < ?', [date('Y-m-d H:i:s', $now - VISIT_KEEP_DAYS * 86400)]);
        }
    } catch (Throwable $e) {}
    $_SESSION['vis'] = $v;
}

/**
 * Identifiant anonyme du navigateur (cookie « emae_v », 6 mois, tiré au hasard) : il sert
 * seulement à regrouper les visites d'une même personne. $create : le poser s'il manque.
 */
function visitor_id(bool $create = true): string
{
    $c = (string)($_COOKIE['emae_v'] ?? '');
    if (preg_match('/^[a-f0-9]{16}$/', $c)) return $c;
    if (!$create || visit_opted_out() || headers_sent()) return '';
    $id = bin2hex(random_bytes(8));
    setcookie('emae_v', $id, ['expires' => time() + 182 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    $_COOKIE['emae_v'] = $id;
    return $id;
}

/**
 * Empreinte anonyme du jour : même réseau + même navigateur, passés dans un hachage dont la clé
 * change chaque nuit. Ni l'adresse IP ni le navigateur ne sont gardés, et deux jours différents
 * donnent deux empreintes sans lien. Sert seulement à regrouper sur une ligne les pages vues
 * par un navigateur qui refuse les cookies, ou qui les perd (navigation privée, application).
 */
function visit_fingerprint(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ip === '' || $ua === '') return '';
    // IPv6 : les téléphones changent souvent la fin de l'adresse ; on garde le réseau (/64).
    if (str_contains($ip, ':')) {
        $bin = @inet_pton($ip);
        if ($bin !== false && strlen($bin) === 16) $ip = bin2hex(substr($bin, 0, 8));
    }
    return substr(hash_hmac('sha256', $ip.'|'.$ua, visit_salt(date('Y-m-d'))), 0, 16);
}

/** Clé secrète du jour (tirée au hasard une fois, gardée dans storage/, jamais affichée). */
function visit_salt(string $day): string
{
    static $base = null;
    if ($base === null) {
        $f = __DIR__.'/../storage/.visit_salt';
        $base = is_readable($f) ? trim((string)@file_get_contents($f)) : '';
        if (strlen($base) < 32) {
            $base = bin2hex(random_bytes(32));
            if (@file_put_contents($f, $base, LOCK_EX) === false) $base = hash('sha256', __DIR__.php_uname());
        }
    }
    return hash('sha256', $base.'|'.$day);
}

/** Reprend la dernière visite de ce visiteur (cookie, ou empreinte du jour) si elle date de moins de 30 minutes. */
function visit_resume(string $vid, int $now, string $col = 'visitor'): array
{
    $col = $col === 'fp' ? 'fp' : 'visitor';
    try {
        $r = db_fetch('SELECT * FROM site_visits WHERE '.$col.' = ? AND last_at >= ? ORDER BY id DESC LIMIT 1', [$vid, date('Y-m-d H:i:s', $now - JOURNEY_NEW_VISIT)]);
    } catch (Throwable $e) { $r = null; }
    if (!$r) return [];
    return ['id' => (int)$r['id'], 't0' => (int)strtotime((string)$r['started_at']), 'last' => (int)strtotime((string)$r['last_at']),
            'ev' => (array)json_decode((string)$r['events'], true), 'src' => (string)$r['source'], 'camp' => (string)$r['campaign'],
            'kw' => (string)$r['keyword'], 'dev' => (string)$r['device'], 'quote' => (int)($r['quote_id'] ?? 0)];
}

/**
 * Clé de regroupement « une personne » pour chaque visite (id => clé). Les visites qui partagent
 * le cookie anonyme ou l'empreinte du jour sont réunies, de proche en proche.
 */
function visit_group_keys(array $visits): array
{
    $parent = [];
    $find = static function (string $x) use (&$parent, &$find): string {
        if (($parent[$x] ?? $x) === $x) return $x;
        return $parent[$x] = $find($parent[$x]);
    };
    $union = static function (string $a, string $b) use (&$parent, $find): void {
        $ra = $find($a); $rb = $find($b);
        if ($ra !== $rb) $parent[$rb] = $ra;
    };
    foreach ($visits as $v) {
        $id = 'v'.(int)$v['id'];
        $parent[$id] ??= $id;
        if (!empty($v['visitor'])) { $parent['p'.$v['visitor']] ??= 'p'.$v['visitor']; $union('p'.$v['visitor'], $id); }
        if (!empty($v['fp']))      { $parent['f'.$v['fp']] ??= 'f'.$v['fp'];             $union('f'.$v['fp'], $id); }
    }
    $out = [];
    foreach ($visits as $v) $out[(int)$v['id']] = $find('v'.(int)$v['id']);
    return $out;
}

/**
 * Visite d'un robot qui teste le site : au moins deux pages introuvables, ou deux adresses
 * inventées typiques des outils d'analyse de failles (vaut aussi pour les visites enregistrées
 * avant le 17/12/2026, qui n'ont pas la marque « introuvable »). Une visite avec contact n'en est jamais une.
 */
function visit_looks_robot(array $events): bool
{
    $missing = 0; $probes = []; $pages = 0;
    foreach ($events as $e) {
        $t = (string)($e[1] ?? ''); $x = (string)($e[2] ?? '');
        if (in_array($t, ['demande', 'appel', 'whatsapp'], true)) return false;
        if ($t === 'introuvable') $missing++;
        if ($t === 'page') {
            $pages++;
            if (preg_match('/[?&]route=(zz[a-z0-9]*|-?\d+|)$/i', $x)) $probes[$x] = true;
        }
    }
    return $missing >= 2 || count($probes) >= 2 || ($missing >= 1 && $pages === 0);
}

/** Visite à écarter des chiffres (robot), d'après son résultat ou ses évènements. */
function visit_is_robot(array $v): bool
{
    if (($v['outcome'] ?? '') === 'robot') return true;
    if (in_array($v['outcome'] ?? '', ['demande', 'appel', 'whatsapp'], true)) return false;
    return visit_looks_robot((array)json_decode((string)($v['events'] ?? ''), true));
}

/** Libellés et couleurs des résultats de visite. */
function visit_outcome_labels(): array
{
    return [
        'demande'  => ['✅ Demande envoyée', '#166534', '#dcfce7'],
        'appel'    => ['📞 Clic sur le numéro', '#9a3412', '#ffedd5'],
        'whatsapp' => ['💬 WhatsApp', '#065f46', '#d1fae5'],
        'abandon'  => ['✍️ Formulaire commencé puis abandonné', '#92400e', '#fef3c7'],
        'rien'     => ['🚪 Parti sans contact', '#475569', '#f1f5f9'],
    ];
}
