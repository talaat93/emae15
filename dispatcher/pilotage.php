<?php
declare(strict_types=1);
/**
 * Pilotage (tableau de bord du patron) : activité, marge estimée, techniciens, métiers et pannes.
 * Complète « Finances » (factures, encaissements, impayés), sans la répéter.
 * Réservé aux comptes avec l'« Accès aux finances ». Calculs : includes/profitability.php.
 */
$pageTitle   = 'Pilotage';
$dispSection = 'pilotage';
require __DIR__.'/partials/header.php';
require_finance_access($disp);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'hypotheses') {
        $num = static fn(string $k, float $min, float $max) => (string)min($max, max($min, (float)str_replace([',', ' '], ['.', ''], (string)($_POST[$k] ?? '0'))));
        growth_save('profit_cout_horaire', $num('cout_horaire', 0, 500));
        growth_save('profit_cout_km', $num('cout_km', 0, 10));
        growth_save('profit_part_achat', (string)((float)$num('part_achat', 0, 100) / 100));
        growth_save('profit_duree_defaut', $num('duree_defaut', 0, 600));
        foreach ((array)($_POST['tech_cout'] ?? []) as $tid => $v) {
            $v = trim(str_replace(',', '.', (string)$v));
            try { db_execute('UPDATE technicians SET cout_horaire = ? WHERE id = ?', [$v === '' ? null : min(500, max(0, (float)$v)), (int)$tid]); } catch (Throwable $e) {}
        }
        flash('success', 'Hypothèses enregistrées : les marges sont recalculées.');
    }
    redirect_to('dispatcher/pilotage.php?p='.rawurlencode((string)($_GET['p'] ?? 'mois')).'#hypotheses');
}

$periods = ['mois' => 'Ce mois', 'dernier' => 'Mois dernier', '3m' => '3 mois', '12m' => '12 mois'];
$p = isset($periods[$_GET['p'] ?? '']) ? (string)$_GET['p'] : 'mois';
$today = date('Y-m-d');
[$from, $to, $pFrom, $pTo] = match ($p) {
    'dernier' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month')), date('Y-m-01', strtotime('first day of -2 month')), date('Y-m-t', strtotime('first day of -2 month'))],
    '3m'      => [date('Y-m-d', strtotime('-3 months +1 day')), $today, date('Y-m-d', strtotime('-6 months +1 day')), date('Y-m-d', strtotime('-3 months'))],
    '12m'     => [date('Y-m-d', strtotime('-12 months +1 day')), $today, date('Y-m-d', strtotime('-24 months +1 day')), date('Y-m-d', strtotime('-12 months'))],
    default   => [date('Y-m-01'), $today, date('Y-m-01', strtotime('first day of last month')), date('Y-m-d', strtotime('-1 month'))],
};
$cfg = profit_settings();
$catsCfg = intervention_category_config();

/** Agrégats d'une période. */
$agg = static function (array $rows) use ($cfg): array {
    $a = ['n' => 0, 'rev' => 0.0, 'margin' => 0.0, 'minutes' => 0, 'resolved' => 0, 'outcome' => 0, 'delay' => [], 'items' => []];
    foreach ($rows as $r) {
        $pr = profit_for($r, $cfg);
        $a['n']++; $a['rev'] += $pr['revenue']; $a['margin'] += $pr['margin']; $a['minutes'] += $pr['minutes'];
        if (($o = (string)($r['tech_outcome'] ?? '')) !== '') { $a['outcome']++; if ($o === 'resolue') $a['resolved']++; }
        if (!empty($r['tech_arrived_at']) && !empty($r['created_at'])) {
            $h = (strtotime((string)$r['tech_arrived_at']) - strtotime((string)$r['created_at'])) / 3600;
            if ($h > 0 && $h < 24 * 30) $a['delay'][] = $h;
        }
        $a['items'][] = ['iv' => $r, 'p' => $pr];
    }
    return $a;
};
$rows = profit_rows($from, $to);
$cur = $agg($rows);
$prev = $agg(profit_rows($pFrom, $pTo));
$median = static function (array $v): ?float { if (!$v) return null; sort($v); $n = count($v); return $n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2; };
$delta = static function (float $now, float $before): string {
    if ($before <= 0) return '';
    $d = (int)round(($now - $before) / abs($before) * 100);
    return '<span class="pl-d '.($d >= 0 ? 'up' : 'down').'">'.($d >= 0 ? '+' : '').$d.' %</span>';
};

// Par technicien et par métier.
$byTech = []; $byCat = [];
$add = static function (array &$arr, int|string $key, string $label, array $r, array $pr): void {
    $arr[$key] ??= ['label' => $label, 'n' => 0, 'rev' => 0.0, 'margin' => 0.0, 'minutes' => 0, 'resolved' => 0, 'outcome' => 0];
    $arr[$key]['n']++; $arr[$key]['rev'] += $pr['revenue']; $arr[$key]['margin'] += $pr['margin']; $arr[$key]['minutes'] += $pr['minutes'];
    if (($o = (string)($r['tech_outcome'] ?? '')) !== '') { $arr[$key]['outcome']++; if ($o === 'resolue') $arr[$key]['resolved']++; }
};
foreach ($cur['items'] as $it) {
    $r = $it['iv']; $ck = (string)($r['category'] ?? '') ?: 'autre';
    $add($byTech, (int)($r['technician_id'] ?? 0), (string)($r['tech_name'] ?? '') ?: 'Sans technicien', $r, $it['p']);
    $add($byCat, $ck, (string)($catsCfg[$ck]['label'] ?? ucfirst($ck)), $r, $it['p']);
}
uasort($byTech, static fn($a, $b) => $b['margin'] <=> $a['margin']);
uasort($byCat, static fn($a, $b) => $b['rev'] <=> $a['rev']);
$worst = $cur['items'];
usort($worst, static fn($a, $b) => $a['p']['margin'] <=> $b['p']['margin']);
$worst = array_slice(array_filter($worst, static fn($x) => $x['p']['margin'] < 0 || ($x['p']['rate'] ?? 100) < 20), 0, 6);
$faults = stats_faults($rows);
$pct = static fn(int $a, int $b) => $b > 0 ? (int)round($a / $b * 100).' %' : '—';
$rate = static fn(float $m, float $r) => $r > 0 ? (int)round($m / $r * 100).' %' : '—';
$techs = [];
try { $techs = db_fetch_all("SELECT id, name, cout_horaire FROM technicians WHERE status = 'actif' ORDER BY name"); } catch (Throwable $e) {
    try { $techs = db_fetch_all('SELECT id, name, cout_horaire FROM technicians ORDER BY name'); } catch (Throwable $e2) {}
}
$fmt = static fn(float $v) => money_fr(round($v));
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Pilotage</div>
      <div class="d-topbar-sub">Activité, marge estimée, techniciens et pannes — les factures sont dans Finances</div>
    </div>
  </div>
</div>
<div class="d-content">
  <div class="pl-pills"><?php foreach ($periods as $k => $l): ?><a class="pl-pill <?= $k === $p ? 'on' : '' ?>" href="<?= e(url_for('dispatcher/pilotage.php?p='.$k)) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
  <?php if ($m = flash('success')): ?><div class="d-flash"><?= e($m) ?></div><?php endif; ?>

  <div class="pl-kpis">
    <div class="pl-kpi"><div class="pl-l">Interventions réalisées</div><div class="pl-v"><?= (int)$cur['n'] ?></div><div class="pl-s"><?= $delta((float)$cur['n'], (float)$prev['n']) ?> vs période précédente (<?= (int)$prev['n'] ?>)</div></div>
    <div class="pl-kpi"><div class="pl-l">Chiffre d'affaires HT</div><div class="pl-v"><?= e($fmt($cur['rev'])) ?></div><div class="pl-s"><?= $delta($cur['rev'], $prev['rev']) ?> facturé ou chiffré</div></div>
    <div class="pl-kpi"><div class="pl-l">Marge estimée</div><div class="pl-v <?= $cur['margin'] < 0 ? 'neg' : '' ?>"><?= e($fmt($cur['margin'])) ?></div><div class="pl-s"><?= $rate($cur['margin'], $cur['rev']) ?> du CA <?= $delta($cur['margin'], $prev['margin']) ?></div></div>
    <div class="pl-kpi"><div class="pl-l">Panier moyen HT</div><div class="pl-v"><?= $cur['n'] ? e($fmt($cur['rev'] / $cur['n'])) : '—' ?></div><div class="pl-s">marge <?= $cur['n'] ? e($fmt($cur['margin'] / $cur['n'])) : '—' ?> / intervention</div></div>
    <div class="pl-kpi"><div class="pl-l">Résolues au 1er passage</div><div class="pl-v"><?= $pct($cur['resolved'], $cur['outcome']) ?></div><div class="pl-s"><?= (int)$faults['repeats'] ?> retour<?= $faults['repeats'] > 1 ? 's' : '' ?> sur un même appareil en moins de 6 mois</div></div>
    <div class="pl-kpi"><div class="pl-l">Délai demande → arrivée</div><div class="pl-v"><?php $md = $median($cur['delay']); echo $md === null ? '—' : ($md < 24 ? e(number_format($md, 1, ',', '')).' h' : e((string)round($md / 24, 1)).' j'); ?></div><div class="pl-s">médiane, toutes urgences confondues</div></div>
  </div>

  <div class="pl-grid">
    <section class="d-card pl-wide">
      <div class="d-card-head"><div class="d-card-title">Par technicien</div><span class="pl-muted">trié par marge</span></div>
      <div style="overflow-x:auto;"><table class="d-table pl-table">
        <thead><tr><th>Technicien</th><th class="r">Interv.</th><th class="r">CA HT</th><th class="r">Marge</th><th class="r">Marge / h</th><th class="r">Résolues</th></tr></thead>
        <tbody>
        <?php foreach ($byTech as $t): ?>
          <tr><td><?= e($t['label']) ?></td><td class="r"><?= (int)$t['n'] ?></td><td class="r"><?= e($fmt($t['rev'])) ?></td>
            <td class="r <?= $t['margin'] < 0 ? 'neg' : '' ?>"><?= e($fmt($t['margin'])) ?> <span class="pl-muted"><?= $rate($t['margin'], $t['rev']) ?></span></td>
            <td class="r"><?= $t['minutes'] > 0 ? e(money_fr(round($t['margin'] / ($t['minutes'] / 60)))) : '—' ?></td><td class="r"><?= $pct($t['resolved'], $t['outcome']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$byTech): ?><tr><td colspan="6" class="d-empty">Aucune intervention terminée sur la période.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>

    <section class="d-card">
      <div class="d-card-head"><div class="d-card-title">Par métier</div></div>
      <div style="overflow-x:auto;"><table class="d-table pl-table">
        <thead><tr><th>Métier</th><th class="r">Interv.</th><th class="r">CA HT</th><th class="r">Marge</th><th class="r">Résolues</th></tr></thead>
        <tbody>
        <?php foreach ($byCat as $c): ?>
          <tr><td><?= e($c['label']) ?></td><td class="r"><?= (int)$c['n'] ?></td><td class="r"><?= e($fmt($c['rev'])) ?></td><td class="r <?= $c['margin'] < 0 ? 'neg' : '' ?>"><?= $rate($c['margin'], $c['rev']) ?></td><td class="r"><?= $pct($c['resolved'], $c['outcome']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$byCat): ?><tr><td colspan="5" class="d-empty">—</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>

    <section class="d-card">
      <div class="d-card-head"><div class="d-card-title">Pannes les plus fréquentes</div><span class="pl-muted">codes défaut</span></div>
      <div class="d-card-body">
        <?php if ($faults['codes']): $mx = max($faults['codes']); foreach ($faults['codes'] as $code => $n): ?>
          <div class="pl-bar"><span class="pl-bl"><?= e((string)$code) ?></span><span class="pl-bt"><i style="width:<?= (int)round($n / $mx * 100) ?>%"></i></span><span class="pl-bn"><?= (int)$n ?></span></div>
        <?php endforeach; else: ?><div class="pl-muted">Aucun code défaut relevé sur la période.</div><?php endif; ?>
        <?php if ($faults['brands']): ?>
        <div class="pl-sub">Marques les plus dépannées</div>
        <?php $mx = max($faults['brands']); foreach ($faults['brands'] as $b => $n): ?>
          <div class="pl-bar"><span class="pl-bl"><?= e((string)$b) ?></span><span class="pl-bt"><i style="width:<?= (int)round($n / $mx * 100) ?>%"></i></span><span class="pl-bn"><?= (int)$n ?></span></div>
        <?php endforeach; endif; ?>
        <p class="pl-note"><a href="<?= e(url_for('dispatcher/sav.php?appris=1')) ?>">Codes appris</a> : ce que l'équipe a fait pour chaque code.</p>
      </div>
    </section>

    <section class="d-card">
      <div class="d-card-head"><div class="d-card-title">À regarder : interventions peu rentables</div></div>
      <div class="d-card-body">
        <?php foreach ($worst as $w): $r = $w['iv']; $pr = $w['p']; ?>
          <a class="pl-worst" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$r['id'])) ?>">
            <span><b><?= e((string)($r['ref'] ?: '#'.$r['id'])) ?></b> · <?= e($catsCfg[$r['category'] ?? '']['label'] ?? '') ?> · <?= e((string)($r['tech_name'] ?? '')) ?><br>
            <span class="pl-muted"><?= e(money_fr($pr['revenue'])) ?> HT, <?= (int)$pr['minutes'] ?> min<?= $pr['km'] > 0 ? ', '.e((string)$pr['km']).' km' : '' ?></span></span>
            <span class="<?= $pr['margin'] < 0 ? 'neg' : '' ?>"><?= e(money_fr($pr['margin'])) ?></span>
          </a>
        <?php endforeach; ?>
        <?php if (!$worst): ?><div class="pl-muted">Rien à signaler : toutes les interventions dégagent au moins 20 % de marge estimée.</div><?php endif; ?>
      </div>
    </section>
  </div>

  <section class="d-card" id="hypotheses">
    <div class="d-card-head"><div class="d-card-title">Hypothèses de calcul de la marge</div></div>
    <form method="post" class="d-card-body">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="hypotheses">
      <p class="pl-muted" style="margin-top:0;">Marge = CA HT (facture, sinon chiffrage du rapport) − main d'œuvre (temps sur place + trajet, au coût horaire chargé) − déplacement (km aller-retour depuis la base du technicien) − part d'achat du matériel facturé. C'est une estimation, utile pour comparer.</p>
      <div class="pl-form">
        <label>Coût horaire chargé par défaut (€ / h)<input class="d-input" name="cout_horaire" value="<?= e(rtrim(rtrim(number_format($cfg['hourly'], 2, ',', ''), '0'), ',')) ?>"></label>
        <label>Coût au km (€)<input class="d-input" name="cout_km" value="<?= e(rtrim(rtrim(number_format($cfg['km'], 2, ',', ''), '0'), ',')) ?>"></label>
        <label>Part d'achat du matériel (%)<input class="d-input" name="part_achat" value="<?= (int)round($cfg['mat_part'] * 100) ?>"></label>
        <label>Durée sur place si non saisie (min)<input class="d-input" name="duree_defaut" value="<?= (int)$cfg['onsite_def'] ?>"></label>
      </div>
      <?php if ($techs): ?>
      <div class="pl-sub">Coût horaire par technicien (vide = coût par défaut)</div>
      <div class="pl-form">
        <?php foreach ($techs as $t): ?><label><?= e((string)$t['name']) ?><input class="d-input" name="tech_cout[<?= (int)$t['id'] ?>]" value="<?= $t['cout_horaire'] !== null ? e(rtrim(rtrim(number_format((float)$t['cout_horaire'], 2, ',', ''), '0'), ',')) : '' ?>" placeholder="<?= e(number_format($cfg['hourly'], 0, ',', '')) ?>"></label><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <button class="d-btn d-btn--primary d-btn--sm" style="margin-top:.8rem;">Enregistrer</button>
    </form>
  </section>
</div>
<style>
.pl-pills { display:flex; gap:.4rem; overflow-x:auto; margin-bottom:.9rem; scrollbar-width:none; }
.pl-wide { grid-column:1 / -1; }
.pl-pill { white-space:nowrap; display:inline-block; padding:.3rem .75rem; border-radius:999px; font-size:.82rem; text-decoration:none; color:var(--d-t2); background:var(--d-card-2, #f1f5f9); }
.pl-pill.on { background:var(--d-t1, #111827); color:var(--d-card, #fff); }
.pl-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:.8rem; margin-bottom:1rem; }
.pl-kpi { background:var(--d-card); border-radius:14px; padding:.9rem 1.1rem; }
.pl-l { font-size:.8rem; color:var(--d-t2); font-weight:500; }
.pl-v { font-size:1.5rem; font-weight:600; color:var(--d-t1); margin:.15rem 0; font-variant-numeric:tabular-nums; }
.pl-s { font-size:.76rem; color:var(--d-t3); }
.pl-d { font-weight:600; } .pl-d.up { color:#15803d; } .pl-d.down { color:#b91c1c; }
.neg { color:#b91c1c !important; }
.pl-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:1rem; margin-bottom:1rem; }
@media (max-width: 700px) { .pl-grid { grid-template-columns:1fr; } .pl-kpis { grid-template-columns:1fr 1fr; gap:.55rem; } .pl-kpi { padding:.75rem .85rem; } .pl-v { font-size:1.25rem; } }
.pl-table td.r, .pl-table th.r { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
.pl-muted { color:var(--d-t3); font-size:.78rem; }
.pl-bar { display:grid; grid-template-columns:7.5rem 1fr 2.5rem; gap:.5rem; align-items:center; font-size:.84rem; margin:.25rem 0; }
.pl-bl { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.pl-bt { background:var(--d-card-2, #f1f5f9); border-radius:6px; height:.6rem; overflow:hidden; } .pl-bt i { display:block; height:100%; background:#3b82f6; border-radius:6px; }
.pl-bn { text-align:right; font-variant-numeric:tabular-nums; }
.pl-sub { font-size:.8rem; font-weight:600; color:var(--d-t2); margin:.9rem 0 .3rem; }
.pl-note { font-size:.78rem; color:var(--d-t3); margin:.8rem 0 0; }
.pl-worst { display:flex; justify-content:space-between; gap:1rem; padding:.5rem 0; border-bottom:1px solid var(--d-line, #eef0f3); text-decoration:none; color:inherit; font-size:.85rem; }
.pl-worst:last-child { border-bottom:0; }
.pl-form { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:.7rem; }
.pl-form label { font-size:.8rem; color:var(--d-t2); display:flex; flex-direction:column; gap:.25rem; }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
