<?php
declare(strict_types=1);
/**
 * Tableau de bord (livraison 41) : chiffres de la période choisie (aujourd'hui, 7 jours, 30 jours,
 * ce mois) comparés à la période d'avant, interventions par jour, par métier, et détail par
 * technicien. Le chiffre d'affaires n'apparaît qu'aux comptes ayant l'« Accès aux finances ».
 * Calculs : includes/tableau.php.
 */
$pageTitle   = 'Tableau de bord';
$dispSection = 'tableau';
require __DIR__.'/partials/header.php';

$periods = tb_periods();
$p       = isset($periods[$_GET['p'] ?? '']) ? (string)$_GET['p'] : '7j';
$fin     = dispatcher_can_finance($disp);
$today   = date('Y-m-d');
[$from, $to, $pFrom, $pTo, $vs] = tb_range($p, $today);
$s       = tb_stats($from, $to);
$prev    = tb_stats($pFrom, $pTo);
$waiting = tb_reports_waiting();
$catCfg  = intervention_category_config();
try { $techRows = db_fetch_all("SELECT id, name, status FROM technicians ORDER BY name"); } catch (Throwable $e) { $techRows = []; }

// Techniciens : tous les actifs (même sans intervention) et ceux qui ont des chiffres sur la période.
$techList = [];
foreach ($techRows as $t) {
    $id = (int)$t['id'];
    if ($t['status'] !== 'actif' && !isset($s['techs'][$id])) continue;
    $techList[] = ['name' => (string)$t['name']] + ($s['techs'][$id] ?? ['n' => 0, 'ca' => 0.0, 'on' => 0, 'timed' => 0, 'refus' => 0, 'site_med' => null]);
}
usort($techList, static fn($a, $b) => [$b['n'], $a['name']] <=> [$a['n'], $b['name']]);

$jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$fmtJour = static fn(string $d): string => $jours[(int)date('w', strtotime($d))].' '.date('d/m', strtotime($d));
$deltaHtml = static function (?array $d) use ($vs): string {
    if (!$d) return '<small class="tb-vs">pas de comparaison possible</small>';
    $ico = ['up' => '▲', 'down' => '▼', 'flat' => '='][$d[1]];
    return '<small class="tb-vs"><span class="tb-d">'.$ico.' '.e($d[0]).'</span> par rapport '.e($vs).'</small>';
};
$pct = static fn(int $a, int $b): string => $b > 0 ? (string)round($a / $b * 100).' %' : '—';
$days = $s['days'];
$maxN = tb_nice_max((float)max(array_column($days, 'n') ?: [0]));
$maxC = tb_nice_max((float)max(array_column($days, 'ca') ?: [0]));
$keys = array_keys($days);
$peakN = array_search(max(array_column($days, 'n') ?: [0]), array_column($days, 'n'), true);
$peakC = array_search(max(array_column($days, 'ca') ?: [0]), array_column($days, 'ca'), true);
$step  = count($days) > 10 ? (int)ceil(count($days) / 6) : 1;   // étiquettes de dates : toutes, ou une sur cinq…
$lastI = count($days) - 1;
$showX = static fn(int $i): bool => $i === $lastI || ($i % $step === 0 && $lastI - $i >= $step / 2);   // le dernier jour toujours, sans chevauchement
$catMax = max(array_column($s['cats'], 'n') ?: [1]);
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Tableau de bord</div><div class="d-topbar-sub">Du <?= e(date('d/m', strtotime($from))) ?><?= $from !== $to ? ' au '.e(date('d/m', strtotime($to))) : '' ?> · interventions terminées</div></div>
  </div>
</div>

<div class="d-content tb-page">
  <nav class="tb-seg" aria-label="Période">
    <?php foreach ($periods as $k => $l): ?>
      <a href="?p=<?= e($k) ?>"<?= $k === $p ? ' class="on" aria-current="true"' : '' ?>><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="tb-tiles">
    <div class="tb-tile"><span class="tb-k">Interventions terminées</span><b class="tb-v"><?= (int)$s['n'] ?></b><?= $deltaHtml(tb_delta((float)$s['n'], (float)$prev['n'])) ?></div>
    <?php if ($fin): ?>
    <div class="tb-tile"><span class="tb-k">Chiffre d'affaires HT</span><b class="tb-v"><?= e(tb_eur((float)$s['ca'])) ?></b><?= $deltaHtml(tb_delta((float)$s['ca'], (float)$prev['ca'])) ?></div>
    <?php endif; ?>
    <div class="tb-tile"><span class="tb-k">Demandes reçues</span><b class="tb-v"><?= (int)$s['recues'] ?></b><?= $deltaHtml(tb_delta((float)$s['recues'], (float)$prev['recues'])) ?></div>
    <div class="tb-tile"><span class="tb-k">Délai appel → arrivée</span><b class="tb-v"><?= e(tb_duree($s['delay_med'])) ?></b>
      <small class="tb-vs">médian<?= $s['delay_urg_med'] !== null ? ' · urgences : '.e(tb_duree($s['delay_urg_med'])) : '' ?></small></div>
    <div class="tb-tile"><span class="tb-k">À l'heure</span><b class="tb-v"><?= e($pct((int)$s['on'], (int)$s['timed'])) ?></b>
      <small class="tb-vs"><?= $s['timed'] ? (int)$s['on'].' sur '.(int)$s['timed'].', '.TB_MARGE_RETARD_MIN.' min de marge' : 'aucun rendez-vous à heure fixe' ?></small></div>
    <a class="tb-tile tb-link" href="<?= e(url_for('dispatcher/interventions.php')) ?>?status=rapport_rendu"><span class="tb-k">Rapports à relire</span><b class="tb-v"><?= $waiting ?></b><small class="tb-vs">en ce moment ›</small></a>
  </div>

  <?php if (count($days) > 1): ?>
  <section class="tb-card">
    <div class="tb-card-h"><h2>Par jour</h2>
      <?php if ($fin): ?><div class="tb-mini" role="group" aria-label="Mesure"><button type="button" class="on" data-m="n">Interventions</button><button type="button" data-m="ca">Chiffre d'affaires</button></div><?php endif; ?>
    </div>
    <div class="tb-chart" data-m="n">
      <div class="tb-plot">
        <?php foreach ([['n', $maxN, static fn($v) => (string)(int)$v], ['ca', $maxC, static fn($v) => tb_eur((float)$v)]] as [$m, $max, $f]): ?>
          <div class="tb-grid" data-for="<?= $m ?>" aria-hidden="true">
            <span style="bottom:100%"><i><?= e($f($max)) ?></i></span><span style="bottom:50%"><i><?= e($f($max / 2)) ?></i></span><span style="bottom:0"><i>0</i></span>
          </div>
        <?php endforeach; ?>
        <div class="tb-cols">
          <?php foreach ($keys as $i => $d): $v = $days[$d]; $last = $i === $lastI; ?>
            <button type="button" class="tb-col" data-tip="<?= e($fmtJour($d)) ?>" data-n="<?= (int)$v['n'] ?>" data-ca="<?= e(tb_eur((float)$v['ca'])) ?>"
              style="--hn:<?= round($v['n'] / $maxN * 100, 2) ?>%;--hc:<?= round($v['ca'] / $maxC * 100, 2) ?>%"
              aria-label="<?= e($fmtJour($d).' : '.$v['n'].' intervention'.($v['n'] > 1 ? 's' : '').($fin ? ', '.tb_eur((float)$v['ca']).' HT' : '')) ?>">
              <span class="tb-bar"></span>
              <?php if (($i === $peakN || $last) && $v['n'] > 0): ?><b class="tb-lab" data-for="n"><?= (int)$v['n'] ?></b><?php endif; ?>
              <?php if ($fin && ($i === $peakC || $last) && $v['ca'] > 0): ?><b class="tb-lab" data-for="ca"><?= e(tb_eur((float)$v['ca'])) ?></b><?php endif; ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="tb-x" aria-hidden="true">
        <?php foreach ($keys as $i => $d): ?><span><?= $showX($i) ? e(date('d/m', strtotime($d))) : '' ?></span><?php endforeach; ?>
      </div>
      <div class="tb-tip" role="status" hidden><b></b><span></span></div>
    </div>
    <details class="tb-table"><summary>Voir les chiffres jour par jour</summary>
      <table><thead><tr><th>Jour</th><th>Interventions</th><?php if ($fin): ?><th>CA HT</th><?php endif; ?></tr></thead><tbody>
        <?php foreach (array_reverse($keys) as $d): ?><tr><td><?= e($fmtJour($d)) ?></td><td><?= (int)$days[$d]['n'] ?></td><?php if ($fin): ?><td><?= e(tb_eur((float)$days[$d]['ca'])) ?></td><?php endif; ?></tr><?php endforeach; ?>
      </tbody></table>
    </details>
  </section>
  <?php endif; ?>

  <div class="tb-2">
    <section class="tb-card">
      <div class="tb-card-h"><h2>Par métier</h2></div>
      <?php if (!$s['cats']): ?><p class="tb-empty">Aucune intervention terminée sur la période.</p><?php endif; ?>
      <?php foreach ($s['cats'] as $c => $v): ?>
        <div class="tb-hb">
          <div class="tb-hb-l"><span><?= e($catCfg[$c]['label'] ?? ($c === 'autre' ? 'Autre' : ucfirst($c))) ?></span><b><?= (int)$v['n'] ?><?php if ($fin): ?><small> · <?= e(tb_eur((float)$v['ca'])) ?></small><?php endif; ?></b></div>
          <div class="tb-hb-t"><i style="width:<?= round($v['n'] / $catMax * 100, 2) ?>%"></i></div>
        </div>
      <?php endforeach; ?>
    </section>

    <section class="tb-card">
      <div class="tb-card-h"><h2>Par technicien</h2></div>
      <?php if (!$techList): ?><p class="tb-empty">Aucun technicien actif.</p><?php else: ?>
      <table class="tb-tbl">
        <thead><tr><th>Technicien</th><th>Terminées</th><?php if ($fin): ?><th>CA HT</th><?php endif; ?><th>À l'heure</th><th>Sur place</th><th>Refus</th></tr></thead>
        <tbody>
        <?php foreach ($techList as $t): ?>
          <tr>
            <td class="tb-who"><span class="tb-av"><?= e(mb_strtoupper(mb_substr($t['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span><?= e($t['name']) ?></td>
            <td data-l="terminées"><?= (int)$t['n'] ?></td>
            <?php if ($fin): ?><td data-l="HT"><?= e(tb_eur((float)$t['ca'])) ?></td><?php endif; ?>
            <td data-l="à l'heure"><?= e($pct((int)$t['on'], (int)$t['timed'])) ?></td>
            <td data-l="sur place"><?= e(tb_duree($t['site_med'])) ?></td>
            <td data-l="refus"><?= (int)$t['refus'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="tb-help">« Sur place » : durée médiane entre l'arrivée et la fin. « À l'heure » : arrivé au plus <?= TB_MARGE_RETARD_MIN ?> min après l'heure prévue.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<style>
.tb-page { --tb-bg: #f2f2f7; --tb-card: #fff; --tb-t1: #1d1d1f; --tb-t2: #6e6e73; --tb-t3: #8e8e93; --tb-sep: #e5e5ea; --tb-grid: #ececf0; --tb-s1: #257de0; --tb-track: #f2f2f7;
  max-width: 1100px; font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", Inter, system-ui, sans-serif; color: var(--tb-t1); }
body.d-body:has(.tb-page) .d-main { background: var(--tb-bg, #f2f2f7); }
.tb-seg { display: inline-flex; background: #e3e3e8; border-radius: 10px; padding: 2px; margin-bottom: 1rem; max-width: 100%; }
.tb-seg a { padding: .42rem .95rem; border-radius: 8px; font-size: .86rem; font-weight: 600; color: var(--tb-t1); text-decoration: none; white-space: nowrap; }
.tb-seg a.on { background: var(--tb-card); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
.tb-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.tb-tile { background: var(--tb-card); border-radius: 16px; padding: .9rem 1rem; display: flex; flex-direction: column; gap: .2rem; text-decoration: none; color: inherit; min-width: 0; }
.tb-link:hover { box-shadow: 0 2px 10px rgba(0,0,0,.06); }
.tb-k { font-size: .8rem; font-weight: 600; color: var(--tb-t2); }
.tb-v { font-size: 1.85rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; }
.tb-vs { font-size: .76rem; color: var(--tb-t2); line-height: 1.35; } .tb-d { font-weight: 700; color: var(--tb-t1); white-space: nowrap; }
.tb-card { background: var(--tb-card); border-radius: 16px; padding: 1rem 1.1rem; margin-bottom: 1rem; min-width: 0; }
.tb-card-h { display: flex; align-items: center; justify-content: space-between; gap: .6rem; margin-bottom: .8rem; flex-wrap: wrap; }
.tb-card-h h2 { font-size: 1.05rem; font-weight: 700; margin: 0; }
.tb-mini { display: inline-flex; background: var(--tb-track); border-radius: 8px; padding: 2px; }
.tb-mini button { border: none; background: none; font: inherit; font-size: .78rem; font-weight: 600; color: var(--tb-t1); padding: .3rem .65rem; border-radius: 6px; cursor: pointer; }
.tb-mini button.on { background: var(--tb-card); box-shadow: 0 1px 2px rgba(0,0,0,.12); }
.tb-2 { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 3fr); gap: 1rem; align-items: start; } .tb-2 .tb-card { margin-bottom: 0; }
.tb-empty { color: var(--tb-t3); font-size: .88rem; margin: .2rem 0; }
.tb-help { font-size: .74rem; color: var(--tb-t3); margin: .7rem 0 0; }

/* Colonnes par jour : une seule série, barres fines arrondies côté valeur, base commune. */
.tb-chart { position: relative; }
.tb-chart { padding-top: 1.3rem; }
.tb-plot { position: relative; height: 170px; margin-left: 3.4rem; }
.tb-grid { position: absolute; inset: 0; display: none; } .tb-chart[data-m=n] .tb-grid[data-for=n], .tb-chart[data-m=ca] .tb-grid[data-for=ca] { display: block; }
.tb-grid span { position: absolute; left: 0; right: 0; border-top: 1px solid var(--tb-grid); }
.tb-grid span:last-child { border-top-color: var(--tb-t3); }
.tb-grid i { position: absolute; right: calc(100% + .45rem); top: -.55em; font-style: normal; font-size: .7rem; color: var(--tb-t2); white-space: nowrap; font-variant-numeric: tabular-nums; }
.tb-cols { position: absolute; inset: 0; display: flex; }
.tb-col { flex: 1; min-width: 0; position: relative; border: none; background: none; padding: 0; cursor: default; display: flex; align-items: flex-end; justify-content: center; }
.tb-col:focus-visible { outline: 2px solid var(--tb-s1); outline-offset: 2px; border-radius: 4px; }
.tb-bar { width: min(24px, calc(100% - 3px)); height: var(--hn); background: var(--tb-s1); border-radius: 4px 4px 0 0; transition: height .25s ease, opacity .15s; }
.tb-chart[data-m=ca] .tb-bar { height: var(--hc); }
.tb-col:hover .tb-bar, .tb-col:focus-visible .tb-bar { opacity: .75; }
.tb-lab { position: absolute; left: 50%; transform: translateX(-50%); bottom: calc(var(--hn) + 3px); font-size: .72rem; font-weight: 600; color: var(--tb-t1); white-space: nowrap; display: none; pointer-events: none; }
.tb-chart[data-m=n] .tb-lab[data-for=n] { display: block; } .tb-chart[data-m=ca] .tb-lab[data-for=ca] { display: block; bottom: calc(var(--hc) + 3px); }
.tb-x { display: flex; margin: .4rem 0 0 3.4rem; } .tb-x span { flex: 1; min-width: 0; text-align: center; font-size: .7rem; color: var(--tb-t2); white-space: nowrap; overflow: visible; font-variant-numeric: tabular-nums; }
.tb-tip { position: absolute; z-index: 5; background: var(--tb-t1); color: var(--tb-card); border-radius: 10px; padding: .45rem .65rem; font-size: .78rem; pointer-events: none; white-space: nowrap; box-shadow: 0 4px 14px rgba(0,0,0,.18); transform: translate(-50%, -100%); }
.tb-tip b { display: block; font-size: .92rem; } .tb-tip span { opacity: .75; }
.tb-table { margin-top: .8rem; font-size: .84rem; } .tb-table summary { cursor: pointer; color: var(--tb-s1); font-weight: 600; font-size: .82rem; }
.tb-table table { width: 100%; border-collapse: collapse; margin-top: .5rem; font-variant-numeric: tabular-nums; }
.tb-table th, .tb-table td { text-align: left; padding: .35rem .4rem; border-bottom: .5px solid var(--tb-sep); } .tb-table th { color: var(--tb-t2); font-weight: 600; font-size: .76rem; }

/* Barres par métier : nom et chiffre au-dessus, barre fine en dessous. */
.tb-hb { margin-bottom: .75rem; } .tb-hb:last-child { margin-bottom: 0; }
.tb-hb-l { display: flex; justify-content: space-between; gap: .6rem; font-size: .88rem; margin-bottom: .3rem; }
.tb-hb-l b { font-weight: 700; white-space: nowrap; } .tb-hb-l small { font-weight: 500; color: var(--tb-t2); }
.tb-hb-t { height: 8px; } .tb-hb-t i { display: block; height: 100%; min-width: 2px; background: var(--tb-s1); border-radius: 0 4px 4px 0; }

/* Tableau par technicien (lignes empilées sur téléphone). */
.tb-tbl { width: 100%; border-collapse: collapse; font-size: .88rem; font-variant-numeric: tabular-nums; }
.tb-tbl th { text-align: right; font-size: .74rem; font-weight: 600; color: var(--tb-t2); padding: 0 .5rem .45rem; white-space: nowrap; } .tb-tbl th:first-child { text-align: left; padding-left: 0; }
.tb-tbl td { text-align: right; padding: .55rem .5rem; border-top: .5px solid var(--tb-sep); white-space: nowrap; } .tb-tbl td:first-child { padding-left: 0; }
.tb-who { text-align: left !important; font-weight: 600; display: flex; align-items: center; gap: .55rem; white-space: normal !important; }
.tb-av { width: 28px; height: 28px; border-radius: 50%; background: var(--tb-track); color: var(--tb-t1); display: inline-flex; align-items: center; justify-content: center; font-size: .78rem; font-weight: 700; flex-shrink: 0; }

@media (max-width: 900px) { .tb-2 { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 768px) {
  .tb-page { padding: .9rem .9rem 1.5rem; }
  .tb-seg { display: flex; } .tb-seg a { flex: 1; text-align: center; padding: .42rem .3rem; }
  .tb-tiles { grid-template-columns: 1fr 1fr; gap: .6rem; } .tb-tile { padding: .8rem .85rem; } .tb-v { font-size: 1.5rem; }
  .tb-plot { height: 150px; margin-left: 2.9rem; } .tb-x { margin-left: 2.9rem; }
  .tb-tbl thead { display: none; } .tb-tbl, .tb-tbl tbody { display: block; }
  .tb-tbl tr { display: flex; flex-wrap: wrap; align-items: baseline; gap: .15rem .7rem; padding: .6rem 0; border-top: .5px solid var(--tb-sep); } .tb-tbl tr:first-child { border-top: none; }
  .tb-tbl td { border: none; padding: 0; font-size: .8rem; color: var(--tb-t2); }
  .tb-tbl td.tb-who { flex-basis: 100%; font-size: .95rem; color: var(--tb-t1); margin-bottom: .15rem; }
  .tb-tbl td[data-l]::after { content: " " attr(data-l); }
  .tb-tbl td[data-l]:nth-child(2) { color: var(--tb-t1); font-weight: 700; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .tb-page { --tb-bg: #000; --tb-card: #1c1c1e; --tb-t1: #f5f5f7; --tb-t2: #98989d; --tb-t3: #8e8e93; --tb-sep: #38383a; --tb-grid: #2c2c2e; --tb-s1: #338ced; --tb-track: #2c2c2e; }
  body.d-body:has(.tb-page), body.d-body:has(.tb-page) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.tb-page) .d-topbar { background: #000; border-bottom-color: #38383a; } body.d-body:has(.tb-page) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.tb-page) .d-topbar-sub { color: #98989d; }
  .tb-seg { background: #1c1c1e; } .tb-seg a.on { background: #636366; }
  body.d-body:has(.tb-page) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }   /* loupe ajoutée par recherche.js (style en ligne) */
  body.d-body:has(.tb-page) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); }
  body.d-body:has(.tb-page) .m-tab { color: #8e8e93; } body.d-body:has(.tb-page) .m-tab.on { color: #F5933B; }
}
</style>
<script>
(function () {
  var chart = document.querySelector('.tb-chart'); if (!chart) return;
  var tip = chart.querySelector('.tb-tip'), fin = !!document.querySelector('.tb-mini');
  document.querySelectorAll('.tb-mini button').forEach(function (b) {
    b.addEventListener('click', function () {
      chart.dataset.m = b.dataset.m;
      document.querySelectorAll('.tb-mini button').forEach(function (x) { x.classList.toggle('on', x === b); });
    });
  });
  // Infobulle : la valeur d'abord, le jour ensuite (survol, appui ou clavier). Texte inséré avec textContent.
  function show(col) {
    var n = +col.dataset.n;
    tip.querySelector('b').textContent = chart.dataset.m === 'ca' ? col.dataset.ca + ' HT' : n + ' intervention' + (n > 1 ? 's' : '');
    tip.querySelector('span').textContent = col.dataset.tip + (fin && chart.dataset.m !== 'ca' ? ' · ' + col.dataset.ca + ' HT' : '');
    tip.hidden = false;
    var r = col.getBoundingClientRect(), c = chart.getBoundingClientRect(), bar = col.querySelector('.tb-bar').getBoundingClientRect();
    var x = Math.max(tip.offsetWidth / 2, Math.min(c.width - tip.offsetWidth / 2, r.left - c.left + r.width / 2));
    tip.style.left = x + 'px'; tip.style.top = (Math.min(bar.top, r.bottom - 8) - c.top - 8) + 'px';
  }
  chart.querySelectorAll('.tb-col').forEach(function (col) {
    col.addEventListener('pointerenter', function () { show(col); });
    col.addEventListener('focus', function () { show(col); });
    col.addEventListener('click', function () { show(col); });
    col.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') tip.hidden = true; });
    col.addEventListener('blur', function () { tip.hidden = true; });
  });
})();
</script>
<?php require __DIR__.'/partials/footer.php'; ?>
