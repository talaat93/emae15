<?php
declare(strict_types=1);
/**
 * Rentabilité par intervention (marge estimée) et tableau de bord « Pilotage ».
 *
 * Chiffre d'affaires HT : la facture liée (hors annulée), sinon le chiffrage du rapport du
 * technicien (grille + matériel). Coûts estimés, à partir d'hypothèses réglables
 * (Dispatcher → Pilotage → Hypothèses) :
 *  - main d'œuvre : temps sur place + trajet aller-retour, au coût horaire chargé du
 *    technicien (sa fiche, sinon le coût par défaut) ;
 *  - déplacement : km aller-retour depuis la base du technicien × coût au km ;
 *  - matériel : prix facturé × part d'achat (le prix d'achat n'est pas saisi).
 * Tout est une estimation : elle sert à comparer les métiers, les techniciens et les mois.
 */

function profit_settings(): array
{
    $n = static fn(string $k, float $d) => (float)str_replace(',', '.', (string)global_setting($k, (string)$d));
    return [
        'hourly'      => max(0.0, $n('profit_cout_horaire', 35.0)),   // € / h chargé
        'km'          => max(0.0, $n('profit_cout_km', 0.45)),        // € / km
        'mat_part'    => min(1.0, max(0.0, $n('profit_part_achat', 0.6))), // part du prix du matériel = coût d'achat
        'onsite_def'  => max(0.0, $n('profit_duree_defaut', 60.0)),   // min sur place si rien n'est saisi
    ];
}

/**
 * Calcul pur. $in : revenue_ht, onsite_min (?), km_oneway (?), materials_ht, hourly (?).
 * Retour : revenue, labour, travel, materials, cost, margin, rate (% ou null), minutes, km, estimated[].
 */
function profit_compute(array $in, array $cfg): array
{
    $rev = round(max(0.0, (float)($in['revenue_ht'] ?? 0)), 2);
    $est = [];
    $onsite = $in['onsite_min'] ?? null;
    if ($onsite === null || $onsite <= 0) { $onsite = (float)$cfg['onsite_def']; $est[] = 'durée'; }
    $kmOne = $in['km_oneway'] ?? null;
    if ($kmOne === null) { $est[] = 'trajet'; $kmOne = 0.0; }
    $km = round((float)$kmOne * 2 * 1.35, 1);                       // aller-retour, par la route
    $travelMin = $km > 0 ? $km / 50 * 60 : 0.0;                     // 50 km/h de moyenne
    $hourly = (float)($in['hourly'] ?? 0) > 0 ? (float)$in['hourly'] : (float)$cfg['hourly'];
    $labour = round(($onsite + $travelMin) / 60 * $hourly, 2);
    $travel = round($km * (float)$cfg['km'], 2);
    $mat = round(max(0.0, (float)($in['materials_ht'] ?? 0)) * (float)$cfg['mat_part'], 2);
    $cost = round($labour + $travel + $mat, 2);
    $margin = round($rev - $cost, 2);
    return ['revenue' => $rev, 'labour' => $labour, 'travel' => $travel, 'materials' => $mat, 'cost' => $cost, 'margin' => $margin,
            'rate' => $rev > 0 ? (int)round($margin / $rev * 100) : null, 'minutes' => (int)round($onsite + $travelMin), 'km' => $km, 'estimated' => $est];
}

/** Minutes sur place : temps passé saisi, sinon arrivée → fin. */
function profit_onsite_minutes(array $iv): ?float
{
    if ((int)($iv['tech_time_spent'] ?? 0) > 0) return (float)$iv['tech_time_spent'];
    if (!empty($iv['tech_arrived_at']) && !empty($iv['tech_close_time'])) {
        $a = strtotime((string)$iv['tech_arrived_at']);
        $e = strtotime(substr((string)$iv['tech_arrived_at'], 0, 10).' '.$iv['tech_close_time']);
        if ($a && $e && $e > $a && $e - $a < 14 * 3600) return ($e - $a) / 60;
    }
    return null;
}

/** Matériel facturé (HT) d'après le rapport. */
function profit_materials_ht(array $iv): float
{
    $t = 0.0;
    foreach ((array)json_decode((string)($iv['tech_materials_used'] ?? '[]'), true) as $m) {
        if (!is_array($m)) continue;
        $p = (float)str_replace(',', '.', (string)($m['price'] ?? '0'));
        $q = (float)str_replace(',', '.', (string)($m['qty'] ?? '1')) ?: 1.0;
        if ($p > 0) $t += $p * $q;
    }
    return round($t, 2);
}

/**
 * Rentabilité d'une intervention. $iv doit contenir les champs de l'intervention, et si possible
 * inv_total_ht (facture liée), t_base_lat/t_base_lng, t_cout_horaire (jointures de profit_rows()).
 */
function profit_for(array $iv, ?array $cfg = null): array
{
    $cfg ??= profit_settings();
    $rev = isset($iv['inv_total_ht']) && $iv['inv_total_ht'] !== null ? (float)$iv['inv_total_ht'] : null;
    $source = 'facture';
    if ($rev === null) {
        $source = 'rapport';
        try { $rev = (float)(tech_report_pricing($iv)['total_ht'] ?? 0); } catch (Throwable $e) { $rev = 0.0; }
    }
    $km = null;
    if (function_exists('geo_valid') && geo_valid($iv['t_base_lat'] ?? null, $iv['t_base_lng'] ?? null) && geo_valid($iv['latitude'] ?? null, $iv['longitude'] ?? null)) {
        $km = geo_km((float)$iv['t_base_lat'], (float)$iv['t_base_lng'], (float)$iv['latitude'], (float)$iv['longitude']);
    }
    $r = profit_compute(['revenue_ht' => $rev, 'onsite_min' => profit_onsite_minutes($iv), 'km_oneway' => $km,
        'materials_ht' => profit_materials_ht($iv), 'hourly' => (float)($iv['t_cout_horaire'] ?? 0)], $cfg);
    $r['source'] = $source;
    return $r;
}

/** Interventions terminées entre deux dates, avec facture liée et données du technicien. */
function profit_rows(string $from, string $to, int $limit = 3000): array
{
    try {
        return db_fetch_all("SELECT i.*, t.name AS tech_name, t.base_lat AS t_base_lat, t.base_lng AS t_base_lng, t.cout_horaire AS t_cout_horaire,
                (SELECT SUM(v.total_ht) FROM invoices v WHERE v.intervention_id = i.id AND v.status NOT IN ('annulee', 'annulée', 'avoir')) AS inv_total_ht
            FROM interventions i LEFT JOIN technicians t ON t.id = i.technician_id
            WHERE i.status IN (".wf_sql_list(wf_field_done()).")
              AND COALESCE(DATE(i.tech_completed_at), i.scheduled_date, DATE(i.created_at)) BETWEEN ? AND ?
            ORDER BY i.id DESC LIMIT ".(int)$limit, [$from, $to]);
    } catch (Throwable $e) { return []; }
}

/** Ligne « Rentabilité estimée » de la fiche dispatcher (rien tant que le rapport n'est pas rendu). */
function profit_card(array $iv): string
{
    if (empty($iv['tech_completed_at']) && ($iv['status'] ?? '') !== 'rapport_rendu') return '';
    try {
        $t = !empty($iv['technician_id']) ? db_fetch('SELECT base_lat, base_lng, cout_horaire FROM technicians WHERE id = ?', [(int)$iv['technician_id']]) : null;
        $inv = db_fetch("SELECT SUM(total_ht) AS s FROM invoices WHERE intervention_id = ? AND status NOT IN ('annulee', 'annulée', 'avoir')", [(int)$iv['id']]);
    } catch (Throwable $e) { $t = null; $inv = null; }
    $iv['t_base_lat'] = $t['base_lat'] ?? null; $iv['t_base_lng'] = $t['base_lng'] ?? null; $iv['t_cout_horaire'] = $t['cout_horaire'] ?? null;
    $iv['inv_total_ht'] = $inv['s'] ?? null;
    $p = profit_for($iv);
    if ($p['revenue'] <= 0 && $p['cost'] <= 0) return '';
    $col = $p['margin'] < 0 ? '#b91c1c' : ($p['rate'] !== null && $p['rate'] < 25 ? '#b45309' : '#15803d');
    return '<div class="d-info-row" style="flex-direction:column;gap:.3rem;"><span class="d-info-label">Rentabilité estimée</span>'
        .'<span style="font-size:.84rem;line-height:1.55;">'.e(money_fr($p['revenue'])).' HT ('.($p['source'] === 'facture' ? 'facture' : 'rapport').')'
        .' − main d\'œuvre '.e(money_fr($p['labour'])).' ('.$p['minutes'].' min)'.($p['travel'] > 0 ? ' − déplacement '.e(money_fr($p['travel'])).' ('.e((string)$p['km']).' km)' : '')
        .($p['materials'] > 0 ? ' − matériel '.e(money_fr($p['materials'])) : '')
        .' = <b style="color:'.$col.'">'.e(money_fr($p['margin'])).($p['rate'] !== null ? ' ('.$p['rate'].' %)' : '').'</b>'
        .($p['estimated'] ? '<br><span style="color:var(--d-t3);font-size:.76rem;">Estimé sans '.e(implode(' ni ', $p['estimated'])).' réel'.(count($p['estimated']) > 1 ? 's' : '').'. Hypothèses : Pilotage.</span>' : '')
        .'</span></div>';
}

/* ─── Statistiques des pannes ───────────────────────────────── */

/** Marque d'un appareil (« Pompe à chaleur · Atlantic · Alféa » → « Atlantic »). Fonction pure. */
function stats_brand(string $installation): string
{
    static $brands = ['atlantic', 'saunier duval', 'frisquet', 'de dietrich', 'viessmann', 'vaillant', 'chaffoteaux', 'elm leblanc', 'daikin', 'mitsubishi', 'toshiba',
        'panasonic', 'lg', 'samsung', 'fujitsu', 'hitachi', 'bosch', 'buderus', 'ariston', 'thermor', 'sauter', 'chappée', 'chappee', 'riello', 'weishaupt', 'cuenod',
        'ferroli', 'baxi', 'immergas', 'hoval', 'stiebel eltron', 'aldes', 'unelvent', 'legrand', 'schneider', 'hager', 'grohe', 'hansgrohe', 'geberit', 'sfa', 'airwell', 'carrier'];
    $l = ' '.mb_strtolower($installation).' ';
    foreach ($brands as $b) if (preg_match('/[^a-zà-ÿ]'.preg_quote($b, '/').'[^a-zà-ÿ]/u', $l)) return mb_convert_case($b, MB_CASE_TITLE);
    $parts = array_map('trim', explode('·', $installation));
    return count($parts) >= 2 && $parts[1] !== '' ? $parts[1] : '';
}

/**
 * Agrégats des pannes sur des interventions. Fonction pure (les lignes sont fournies).
 * Retour : codes [code => n], marques [marque => n], categories [cat => [n, resolues]], repeats (2e visite même appareil < 6 mois), resolved_rate.
 */
function stats_faults(array $rows): array
{
    $codes = []; $brands = []; $cats = []; $resolved = 0; $withOutcome = 0; $seen = []; $repeats = 0;
    usort($rows, static fn($a, $b) => strcmp((string)($a['scheduled_date'] ?? ''), (string)($b['scheduled_date'] ?? '')));
    foreach ($rows as $r) {
        foreach (array_slice(fault_guide_codes(fault_guide_text($r)), 0, 2) as $c) $codes[$c] = ($codes[$c] ?? 0) + 1;
        $b = stats_brand((string)($r['installation_type'] ?? ''));
        if ($b !== '') $brands[$b] = ($brands[$b] ?? 0) + 1;
        $cat = (string)($r['category'] ?? '') ?: 'autre';
        $cats[$cat] ??= [0, 0];
        $cats[$cat][0]++;
        $out = (string)($r['tech_outcome'] ?? '');
        if ($out !== '') { $withOutcome++; if ($out === 'resolue') { $resolved++; $cats[$cat][1]++; } }
        // Retour chez le même client pour le même appareil en moins de 6 mois.
        $key = (int)($r['client_id'] ?? 0).'|'.implode(' ', device_words((string)($r['installation_type'] ?? ''))).'|'.$cat;
        $d = strtotime((string)($r['scheduled_date'] ?? '')) ?: 0;
        if ((int)($r['client_id'] ?? 0) > 0 && isset($seen[$key]) && $d - $seen[$key] < 183 * 86400) $repeats++;
        $seen[$key] = $d;
    }
    arsort($codes); arsort($brands); uasort($cats, static fn($a, $b) => $b[0] <=> $a[0]);
    return ['codes' => array_slice($codes, 0, 12, true), 'brands' => array_slice($brands, 0, 10, true), 'categories' => $cats,
            'repeats' => $repeats, 'resolved_rate' => $withOutcome ? (int)round($resolved / $withOutcome * 100) : null, 'with_outcome' => $withOutcome];
}
