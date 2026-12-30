<?php
declare(strict_types=1);
/**
 * Tableau de bord du dispatcher (livraison 41) : interventions terminées, chiffre d'affaires,
 * demandes reçues, délai entre l'appel et l'arrivée du technicien, ponctualité, rapports à relire ;
 * détail par jour, par métier et par technicien. Les calculs (tb_*) sont purs et testés sans base ;
 * seules tb_stats() et tb_reports_waiting() lisent la base.
 */

const TB_MARGE_RETARD_MIN = 15;   // arrivé plus de 15 min après l'heure prévue = en retard

function tb_periods(): array
{
    return ['jour' => "Aujourd'hui", '7j' => '7 jours', '30j' => '30 jours', 'mois' => 'Ce mois'];
}

/** [du, au, du (période d'avant), au (période d'avant), suite de « par rapport… »] — dates incluses. */
function tb_range(string $p, string $today): array
{
    $t = strtotime($today);
    $d = static fn(string $rel): string => date('Y-m-d', strtotime($rel, $t));
    switch ($p) {
        case '7j':  return [$d('-6 days'), $today, $d('-13 days'), $d('-7 days'), "aux 7 jours d'avant"];
        case '30j': return [$d('-29 days'), $today, $d('-59 days'), $d('-30 days'), "aux 30 jours d'avant"];
        case 'mois':
            $pf = date('Y-m-01', strtotime('first day of previous month', $t));
            $pt = substr($pf, 0, 8).sprintf('%02d', min((int)date('j', $t), (int)date('t', strtotime($pf))));
            return [date('Y-m-01', $t), $today, $pf, $pt, 'au même début de mois dernier'];
        default:    return [$today, $today, $d('-1 day'), $d('-1 day'), 'à hier'];
    }
}

function tb_median(array $v): ?float
{
    $v = array_values(array_filter($v, 'is_numeric'));
    if (!$v) return null;
    sort($v);
    $n = count($v); $m = intdiv($n, 2);
    return $n % 2 ? (float)$v[$m] : ((float)$v[$m - 1] + (float)$v[$m]) / 2;
}

/** Durée lisible : « 45 min », « 2 h05 », « 1 j 3 h » (espaces insécables : jamais coupée en fin de ligne). */
function tb_duree(?float $min): string
{
    if ($min === null) return '—';
    $m = (int)round($min);
    $sp = "\u{00A0}";
    if ($m < 60) return $m.$sp.'min';
    if ($m < 1440) return intdiv($m, 60).$sp.'h'.($m % 60 ? sprintf('%02d', $m % 60) : '');
    $h = intdiv($m % 1440, 60);
    return intdiv($m, 1440).$sp.'j'.($h ? $sp.$h.$sp.'h' : '');
}

function tb_eur(float $v): string
{
    return number_format($v, 0, ',', "\u{202F}").' €';
}

/** Évolution par rapport à la période d'avant : ['+12 %', 'up'|'down'|'flat'], ou null sans base de comparaison. */
function tb_delta(float $cur, float $prev): ?array
{
    if ($prev <= 0) return null;
    $p = (int)round(($cur - $prev) / $prev * 100);
    return [($p > 0 ? '+' : ($p < 0 ? '−' : '')).abs($p).' %', $p > 0 ? 'up' : ($p < 0 ? 'down' : 'flat')];
}

/** Haut de l'échelle d'un graphique : 1, 2 ou 5 × 10^n juste au-dessus de la valeur. */
function tb_nice_max(float $v): float
{
    if ($v <= 0) return 1.0;
    $p = 10 ** floor(log10($v));
    foreach ([1, 2, 5, 10] as $k) if ($k * $p >= $v) return (float)($k * $p);
    return (float)(10 * $p);
}

/**
 * Regroupe les interventions terminées de la période (pur).
 * $rows : technician_id, category, amount_ht, status, urgency, created_at, scheduled_date,
 *         scheduled_time, tech_arrived_at, tech_completed_at.
 * $refus : [id technicien => nombre de refus sur la période].
 */
function tb_aggregate(array $rows, array $refus, string $from, string $to, array $revenueStatuses): array
{
    $days = [];
    for ($ts = strtotime($from); $ts <= strtotime($to); $ts = strtotime('+1 day', $ts)) $days[date('Y-m-d', $ts)] = ['n' => 0, 'ca' => 0.0];
    $zero = ['n' => 0, 'ca' => 0.0, 'site' => [], 'on' => 0, 'timed' => 0, 'refus' => 0];
    $cats = []; $techs = []; $delays = []; $delaysUrg = []; $on = 0; $timed = 0; $ca = 0.0;
    foreach ($rows as $r) {
        $done = (string)$r['tech_completed_at'];
        $amt  = in_array((string)$r['status'], $revenueStatuses, true) ? (float)($r['amount_ht'] ?? 0) : 0.0;
        $ca  += $amt;
        $day  = substr($done, 0, 10);
        if (isset($days[$day])) { $days[$day]['n']++; $days[$day]['ca'] += $amt; }
        $c = (string)($r['category'] ?? '') !== '' ? (string)$r['category'] : 'autre';
        $cats[$c] ??= ['n' => 0, 'ca' => 0.0];
        $cats[$c]['n']++; $cats[$c]['ca'] += $amt;
        $tid = (int)($r['technician_id'] ?? 0);
        if ($tid) { $techs[$tid] ??= $zero; $techs[$tid]['n']++; $techs[$tid]['ca'] += $amt; }
        $arr = (string)($r['tech_arrived_at'] ?? '');
        if ($arr === '') continue;
        $dl = (strtotime($arr) - strtotime((string)$r['created_at'])) / 60;
        if ($dl >= 0) { $delays[] = $dl; if ((int)($r['urgency'] ?? 0) === 1) $delaysUrg[] = $dl; }
        $site = (strtotime($done) - strtotime($arr)) / 60;
        if ($tid && $site > 0 && $site < 1440) $techs[$tid]['site'][] = $site;
        if (!empty($r['scheduled_date']) && !empty($r['scheduled_time'])) {
            $ok = strtotime($arr) - strtotime($r['scheduled_date'].' '.$r['scheduled_time']) <= TB_MARGE_RETARD_MIN * 60;
            $timed++; $on += $ok ? 1 : 0;
            if ($tid) { $techs[$tid]['timed']++; $techs[$tid]['on'] += $ok ? 1 : 0; }
        }
    }
    foreach ($refus as $tid => $n) { $techs[(int)$tid] ??= $zero; $techs[(int)$tid]['refus'] = (int)$n; }
    foreach ($techs as &$t) { $t['site_med'] = tb_median($t['site']); unset($t['site']); }
    unset($t);
    uasort($cats, static fn($a, $b) => [$b['n'], $b['ca']] <=> [$a['n'], $a['ca']]);
    return [
        'n' => count($rows), 'ca' => $ca, 'days' => $days, 'cats' => $cats, 'techs' => $techs,
        'delay_med' => tb_median($delays), 'delay_urg_med' => tb_median($delaysUrg), 'on' => $on, 'timed' => $timed,
    ];
}

/** Chiffres de la période (du … au, inclus). */
function tb_stats(string $from, string $to): array
{
    $end = date('Y-m-d', strtotime($to.' +1 day'));
    try {
        $rows = db_fetch_all(
            "SELECT technician_id, category, amount_ht, status, urgency, created_at, scheduled_date, scheduled_time, tech_arrived_at, tech_completed_at
             FROM interventions WHERE tech_completed_at >= ? AND tech_completed_at < ? AND status IN (".wf_sql_list(wf_field_done()).")", [$from, $end]);
    } catch (Throwable $e) { $rows = []; }
    $refus = [];
    try {
        foreach (db_fetch_all("SELECT actor_id, COUNT(*) AS n FROM intervention_history WHERE actor_type = 'technicien' AND note LIKE 'Refus%' AND created_at >= ? AND created_at < ? GROUP BY actor_id", [$from, $end]) as $r) {
            $refus[(int)$r['actor_id']] = (int)$r['n'];
        }
    } catch (Throwable $e) {}
    $agg = tb_aggregate($rows, $refus, $from, $to, wf_revenue());
    try { $agg['recues'] = (int)(db_fetch('SELECT COUNT(*) AS c FROM interventions WHERE created_at >= ? AND created_at < ?', [$from, $end])['c'] ?? 0); }
    catch (Throwable $e) { $agg['recues'] = 0; }
    return $agg;
}

/** Rapports rendus par les techniciens et pas encore relus (en ce moment). */
function tb_reports_waiting(): int
{
    try { return (int)(db_fetch("SELECT COUNT(*) AS c FROM interventions WHERE status IN ('rapport_rendu', 'a_revoir')")['c'] ?? 0); }
    catch (Throwable $e) { return 0; }
}
