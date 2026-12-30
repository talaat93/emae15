<?php
declare(strict_types=1);
$pageTitle   = 'Interventions';
$dispSection = 'interventions';
require __DIR__.'/partials/header.php';

/* ─────────────────────────────────────────────────────
   POST — actions rapides
───────────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = trim((string)($_POST['action'] ?? ''));
    $pid    = (int)($_POST['id'] ?? 0);

    if ($action === 'update_status' && $pid > 0) {
        $validStatuses = array_keys(intervention_status_config());
        $newStatus = trim((string)($_POST['new_status'] ?? ''));
        if (in_array($newStatus, $validStatuses, true)) {
            $current = get_intervention_by_id($pid);
            if ($current) {
                update_intervention($pid, ['status' => $newStatus]);
                log_intervention_history($pid, $current['status'], $newStatus, 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Changement de statut rapide');
                flash('success', 'Statut mis à jour.');
            }
        }
    } elseif ($action === 'assign_tech' && $pid > 0) {
        $techId = (int)($_POST['technician_id'] ?? 0);
        $current = get_intervention_by_id($pid);
        if ($current) {
            $data = ['technician_id' => $techId ?: null];
            if ($techId > 0 && in_array($current['status'], ['nouveau','a_assigner','confirmé'], true)) {
                $data['status'] = 'assigné';
                log_intervention_history($pid, $current['status'], 'assigné', 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Technicien assigné');
            }
            update_intervention($pid, $data);
            if ($techId > 0 && $techId !== (int)($current['technician_id'] ?? 0)) notify_intervention_assigned($pid);
            flash('success', 'Technicien assigné.');
        }
    }

    // Redirect back preserving GET filters
    $qs = http_build_query(array_filter([
        'vue'           => $_GET['vue']          ?? '',
        'status'        => $_GET['status']       ?? '',
        'category'      => $_GET['category']     ?? '',
        'technician_id' => $_GET['technician_id']?? '',
        'urgency'       => $_GET['urgency']      ?? '',
        'search'        => $_GET['search']       ?? '',
        'date_from'     => $_GET['date_from']    ?? '',
        'date_to'       => $_GET['date_to']      ?? '',
    ]));
    redirect_to('dispatcher/interventions.php' . ($qs ? '?'.$qs : ''));
}

/* ─────────────────────────────────────────────────────
   GET — vue rapide, recherche et filtres (livraison 43 : includes/liste_interventions.php)
───────────────────────────────────────────────────── */
$vues      = ivl_vues();
$fVue      = isset($vues[$_GET['vue'] ?? '']) ? (string)$_GET['vue'] : '';
$fStatus   = trim((string)($_GET['status']        ?? ''));
$fCat      = trim((string)($_GET['category']      ?? ''));
$fTechId   = (int)($_GET['technician_id']         ?? 0);
$fUrgency  = !empty($_GET['urgency']);
$fSearch   = trim((string)($_GET['search']        ?? ''));
$fDateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_from'] ?? '')) ? (string)$_GET['date_from'] : '';
$fDateTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['date_to'] ?? '')) ? (string)$_GET['date_to'] : '';
$fPay      = in_array($_GET['paiement'] ?? '', ['payé', 'non_payé', 'a_renseigner'], true) ? (string)$_GET['paiement'] : '';

$filters = [];
if ($fStatus)   $filters['status']        = $fStatus;
if ($fCat)      $filters['category']      = $fCat;
if ($fTechId)   $filters['technician_id'] = $fTechId;
if ($fUrgency)  $filters['urgency']       = 1;
if ($fSearch)   $filters['search']        = $fSearch;

$interventions = array_values(array_filter(all_interventions($filters), static function (array $iv) use ($fDateFrom, $fDateTo, $fPay): bool {
    $d = (string)($iv['scheduled_date'] ?? '');
    if ($fDateFrom !== '' && ($d === '' || $d < $fDateFrom)) return false;
    if ($fDateTo !== '' && ($d === '' || $d > $fDateTo)) return false;
    if ($fPay === 'a_renseigner') return empty($iv['payment_status']) && in_array($iv['status'] ?? '', wf_field_done(), true);
    if ($fPay !== '') return ($iv['payment_status'] ?? '') === $fPay;
    return true;
}));
// Nombre par vue (avec les autres filtres), puis la vue choisie.
$vueCounts = [];
foreach ($vues as $vk => $vl) $vueCounts[$vk] = count(array_filter($interventions, static fn($iv) => ivl_match($vk, $iv)));
if ($fVue !== '') $interventions = array_values(array_filter($interventions, static fn($iv) => ivl_match($fVue, $iv)));

$techs     = all_technicians();
$statusCfg = intervention_status_config();
$catCfg    = intervention_category_config();
$today     = date('Y-m-d');
$cur = array_filter(['vue' => $fVue, 'search' => $fSearch, 'status' => $fStatus, 'category' => $fCat, 'technician_id' => $fTechId ?: '',
                     'urgency' => $fUrgency ? '1' : '', 'date_from' => $fDateFrom, 'date_to' => $fDateTo, 'paiement' => $fPay], static fn($v) => $v !== '');
$link = static function (array $set) use ($cur): string {
    $q = array_filter(array_merge($cur, $set), static fn($v) => $v !== '' && $v !== null);
    return url_for('dispatcher/interventions.php').($q ? '?'.http_build_query($q) : '');
};
// Filtres actifs, chacun retirable d'un appui.
$chips = [];
if ($fStatus !== '')  $chips[] = [$statusCfg[$fStatus]['label'] ?? $fStatus, ['status' => '']];
if ($fCat !== '')     $chips[] = [$catCfg[$fCat]['label'] ?? $fCat, ['category' => '']];
if ($fTechId)         { foreach ($techs as $t) if ((int)$t['id'] === $fTechId) $chips[] = [(string)$t['name'], ['technician_id' => '']]; }
if ($fUrgency)        $chips[] = ['Urgentes', ['urgency' => '']];
if ($fDateFrom !== '' || $fDateTo !== '') {
    $chips[] = [$fDateFrom === $fDateTo ? 'Le '.date('d/m', strtotime($fDateFrom)) : trim(($fDateFrom ? 'Du '.date('d/m', strtotime($fDateFrom)) : '').($fDateTo ? ' au '.date('d/m', strtotime($fDateTo)) : '')), ['date_from' => '', 'date_to' => '']];
}
if ($fPay !== '')     $chips[] = [['payé' => 'Payées', 'non_payé' => 'Non payées', 'a_renseigner' => 'Paiement à renseigner'][$fPay], ['paiement' => '']];
$nbFiltres = ($fCat !== '' ? 1 : 0) + ($fTechId ? 1 : 0) + ($fDateFrom !== '' || $fDateTo !== '' ? 1 : 0) + ($fPay !== '' ? 1 : 0);
$n = count($interventions);
?>

<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Interventions</div>
      <div class="d-topbar-sub"><?= $n ?> intervention<?= $n > 1 ? 's' : '' ?></div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <a href="<?= e(url_for('dispatcher/intervention_new.php')) ?>" class="d-btn d-btn--primary d-btn--sm">Nouvelle</a>
  </div>
</div>

<div class="d-content ivl">
  <form method="get" class="ivl-bar" role="search">
    <?php foreach ($cur as $k => $v): if ($k === 'search') continue; ?><input type="hidden" name="<?= e($k) ?>" value="<?= e((string)$v) ?>"><?php endforeach; ?>
    <label class="ivl-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="search" value="<?= e($fSearch) ?>" placeholder="Client, ville, téléphone, référence" aria-label="Rechercher une intervention" enterkeyhint="search" autocomplete="off">
    </label>
    <button type="button" class="ivl-fbtn<?= $nbFiltres ? ' on' : '' ?>" aria-expanded="false" aria-controls="ivl-panel" onclick="var p=document.getElementById('ivl-panel');p.hidden=!p.hidden;this.setAttribute('aria-expanded',String(!p.hidden));">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
      <span class="ivl-fl">Filtres</span><?= $nbFiltres ? '<b>'.$nbFiltres.'</b>' : '' ?>
    </button>
  </form>

  <form method="get" class="ivl-panel" id="ivl-panel" hidden>
    <?php foreach (['vue' => $fVue, 'search' => $fSearch, 'status' => $fStatus, 'urgency' => $fUrgency ? '1' : ''] as $k => $v): if ($v === '') continue; ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <label><span>Métier</span><select name="category"><option value="">Tous</option><?php foreach ($catCfg as $ck => $cv): ?><option value="<?= e($ck) ?>"<?= $fCat === $ck ? ' selected' : '' ?>><?= e($cv['label']) ?></option><?php endforeach; ?></select></label>
    <label><span>Technicien</span><select name="technician_id"><option value="">Tous</option><?php foreach ($techs as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $fTechId === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
    <label><span>Paiement</span><select name="paiement"><option value="">Tous</option><option value="non_payé"<?= $fPay === 'non_payé' ? ' selected' : '' ?>>Non payées</option><option value="a_renseigner"<?= $fPay === 'a_renseigner' ? ' selected' : '' ?>>À renseigner</option><option value="payé"<?= $fPay === 'payé' ? ' selected' : '' ?>>Payées</option></select></label>
    <label><span>Du</span><input type="date" name="date_from" value="<?= e($fDateFrom) ?>"></label>
    <label><span>Au</span><input type="date" name="date_to" value="<?= e($fDateTo) ?>"></label>
    <div class="ivl-panel-b"><a href="<?= e($link(['category' => '', 'technician_id' => '', 'paiement' => '', 'date_from' => '', 'date_to' => ''])) ?>" class="d-btn d-btn--sm">Effacer</a><button type="submit" class="d-btn d-btn--primary d-btn--sm">Appliquer</button></div>
  </form>

  <nav class="ivl-vues" aria-label="Vues">
    <?php foreach ($vues as $vk => $vl): ?>
      <a href="<?= e($link(['vue' => $vk])) ?>"<?= $vk === $fVue ? ' class="on" aria-current="true"' : '' ?>><?= e($vl) ?><?php if ($vk !== '' && $vueCounts[$vk]): ?><b><?= $vueCounts[$vk] ?></b><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($chips): ?>
  <div class="ivl-chips">
    <?php foreach ($chips as [$cl, $unset]): ?><a href="<?= e($link($unset)) ?>" aria-label="Retirer le filtre <?= e($cl) ?>"><?= e($cl) ?><span aria-hidden="true">✕</span></a><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="ivl-list">
    <?php if (!$interventions): ?>
      <div class="ivl-empty"><b>Aucune intervention</b><?= $fSearch !== '' || $chips || $fVue !== '' ? '<span>Essayez une autre recherche ou retirez un filtre.</span>' : '' ?></div>
    <?php else: ?>
      <div class="ivl-head" aria-hidden="true"><span>Client</span><span>Intervention</span><span>Date</span><span>Technicien</span><span>Statut</span></div>
      <?php foreach ($interventions as $iv):
        $st = (string)($iv['status'] ?? 'nouveau'); $sc = $statusCfg[$st] ?? ['label' => $st, 'color' => '#8e8e93'];
        $cat = $catCfg[(string)($iv['category'] ?? '')] ?? null;
        $name = trim(($iv['lastname'] ?? '').' '.($iv['firstname'] ?? '')) ?: 'Client inconnu';
        $done = in_array($st, wf_field_done(), true);
        $pay = ($iv['payment_status'] ?? '') === 'non_payé' ? 'Non payé' : ($done && empty($iv['payment_status']) ? 'Paiement à renseigner' : '');
        $dl = ivl_date_label($iv['scheduled_date'] ?? null, $iv['scheduled_time'] ?? null, $today);
      ?>
      <a class="ivl-row" href="<?= e(url_for('dispatcher/intervention_view.php').'?id='.(int)$iv['id']) ?>">
        <span class="ivl-c">
          <b><?php if (!empty($iv['urgency'])): ?><i class="ivl-urg" title="Urgente"></i><span class="sr-only">Urgente : </span><?php endif; ?><?= e($name) ?></b>
          <small><?= e((string)($iv['client_city'] ?? '')) ?></small>
        </span>
        <span class="ivl-i">
          <span><?php if ($cat): ?><i class="ivl-dot" style="background:<?= e($cat['color']) ?>"></i><?= e($cat['label']) ?><?php endif; ?><?= !empty($iv['type_label']) ? ($cat ? ' · ' : '').e((string)$iv['type_label']) : '' ?></span>
          <small><?= e((string)($iv['ref'] ?? '')) ?></small>
        </span>
        <span class="ivl-d<?= empty($iv['scheduled_date']) ? ' todo' : '' ?>"><?= e($dl) ?></span>
        <span class="ivl-t<?= empty($iv['tech_name']) ? ' none' : '' ?>"><?= e((string)($iv['tech_name'] ?? 'Non assigné')) ?></span>
        <span class="ivl-s"><span class="ivl-st"><i style="background:<?= e($sc['color']) ?>"></i><?= e($sc['label']) ?></span><?php if ($pay): ?><small class="<?= $pay === 'Non payé' ? 'unpaid' : 'todo' ?>"><?= e($pay) ?></small><?php endif; ?></span>
        <span class="ivl-chev" aria-hidden="true">›</span>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<style>
.ivl { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; max-width: 1200px; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
.ivl-bar { display: flex; gap: .6rem; margin-bottom: .8rem; }
.ivl-search { flex: 1; display: flex; align-items: center; gap: .45rem; background: var(--l-fill); border-radius: 10px; padding: 0 .7rem; color: var(--l-t3); }
.ivl-search svg { width: 16px; height: 16px; flex-shrink: 0; }
.ivl-search input { flex: 1; min-width: 0; border: none; background: none; outline: none; font: inherit; font-size: .95rem; color: var(--l-t1); padding: .55rem 0; }
.ivl-search:focus-within { box-shadow: 0 0 0 3px rgba(0,113,227,.25); }
.ivl-fbtn { display: inline-flex; align-items: center; gap: .4rem; border: none; border-radius: 10px; background: var(--l-fill); color: var(--l-t1); font: inherit; font-size: .9rem; font-weight: 500; padding: 0 .85rem; cursor: pointer; white-space: nowrap; }
.ivl-fbtn svg { width: 16px; height: 16px; } .ivl-fbtn.on { background: #1d1d1f; color: #fff; } .ivl-fbtn b { font-weight: 600; }
.ivl-panel { background: var(--l-card); border-radius: 14px; padding: .9rem 1rem; margin-bottom: .8rem; display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .7rem; align-items: end; }
.ivl-panel[hidden] { display: none; }
.ivl-panel label { display: flex; flex-direction: column; gap: .3rem; font-size: .78rem; font-weight: 500; color: var(--l-t2); }
.ivl-panel select, .ivl-panel input { border: .5px solid #d2d2d7; border-radius: 10px; padding: .5rem .6rem; font: inherit; font-size: .9rem; background: var(--l-card); color: var(--l-t1); min-width: 0; }
.ivl-panel-b { grid-column: 1 / -1; display: flex; justify-content: flex-end; gap: .5rem; }
.ivl-vues { display: flex; gap: .4rem; overflow-x: auto; margin: 0 0 .8rem; padding-bottom: 2px; scrollbar-width: none; }
.ivl-vues::-webkit-scrollbar { display: none; }
.ivl-vues a { display: inline-flex; align-items: center; gap: .35rem; padding: .38rem .8rem; border-radius: 99px; background: var(--l-fill); color: var(--l-t1); font-size: .86rem; font-weight: 500; text-decoration: none; white-space: nowrap; }
.ivl-vues a b { font-weight: 500; color: var(--l-t2); font-size: .8rem; }
.ivl-vues a.on { background: #1d1d1f; color: #fff; } .ivl-vues a.on b { color: rgba(255,255,255,.7); }
.ivl-chips { display: flex; flex-wrap: wrap; gap: .4rem; margin: -.2rem 0 .8rem; }
.ivl-chips a { display: inline-flex; align-items: center; gap: .4rem; padding: .28rem .7rem; border-radius: 99px; background: rgba(0,113,227,.1); color: #0060c0; font-size: .82rem; font-weight: 500; text-decoration: none; }
.ivl-chips a span { font-size: .7rem; opacity: .7; }
.ivl-list { background: var(--l-card); border-radius: 14px; overflow: hidden; }
.ivl-head, .ivl-row { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 2fr) minmax(0, 1.1fr) minmax(0, .9fr) minmax(0, 1.1fr) 14px; gap: 1rem; align-items: center; padding: .7rem 1.1rem; }
.ivl-head { font-size: .76rem; font-weight: 600; color: var(--l-t2); border-bottom: .5px solid #d2d2d7; padding-top: .6rem; padding-bottom: .55rem; }
.ivl-row { text-decoration: none; color: var(--l-t1); border-top: .5px solid var(--l-sep); font-size: .88rem; }
.ivl-head + .ivl-row { border-top: none; }
.ivl-row:hover { background: var(--l-hover); }
.ivl-row:focus-visible { outline: 2px solid #0071e3; outline-offset: -2px; }
.ivl-row > span { min-width: 0; }
.ivl-c b, .ivl-i > span { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ivl-c b { font-weight: 600; }
.ivl-c small, .ivl-i small, .ivl-s small { display: block; font-size: .78rem; color: var(--l-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ivl-i small { color: var(--l-t3); font-variant-numeric: tabular-nums; }
.ivl-urg { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #ff3b30; margin-right: .4rem; vertical-align: .1em; }
.ivl-dot { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: .4rem; vertical-align: .05em; }
.ivl-d { white-space: nowrap; } .ivl-d.todo { color: #b25000; }
.ivl-t { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .ivl-t.none { color: var(--l-t3); }
.ivl-st { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }
.ivl-st i { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.ivl-s small.unpaid { color: #d70015; }
.ivl-chev { color: #c7c7cc; font-size: 1.2rem; line-height: 1; justify-self: end; }
.ivl-empty { padding: 2.5rem 1rem; text-align: center; color: var(--l-t2); } .ivl-empty b { display: block; color: var(--l-t1); font-size: 1rem; margin-bottom: .25rem; } .ivl-empty span { font-size: .88rem; }
@media (max-width: 1100px) { .ivl-panel { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 768px) {
  .ivl-panel { grid-template-columns: 1fr 1fr; } .ivl-panel label:nth-child(-n+3) { grid-column: 1 / -1; }
  .ivl-search { min-width: 0; } .ivl-fbtn { padding: 0 .7rem; } .ivl-fl { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
  .ivl-s small.todo { display: none; }
  .ivl-head { display: none; }
  .ivl-row { grid-template-columns: minmax(0, 1fr) auto 12px; grid-template-areas: "c d chev" "i i chev" "s t chev"; gap: .15rem .6rem; padding: .7rem .9rem; }
  .ivl-c { grid-area: c; } .ivl-c small { display: none; }
  .ivl-d { grid-area: d; font-size: .8rem; color: var(--l-t2); text-align: right; }
  .ivl-i { grid-area: i; color: var(--l-t2); } .ivl-i > span { font-size: .86rem; } .ivl-i small { display: none; }
  .ivl-s { grid-area: s; font-size: .82rem; display: flex; align-items: center; gap: .5rem; min-width: 0; } .ivl-s small { display: inline; }
  .ivl-t { grid-area: t; font-size: .82rem; color: var(--l-t2); text-align: right; }
  .ivl-chev { grid-area: chev; align-self: center; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .ivl { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; }
  body.d-body:has(.ivl), body.d-body:has(.ivl) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.ivl) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.ivl) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.ivl) .d-topbar-sub { color: #98989d; }
  body.d-body:has(.ivl) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.ivl) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.ivl) .m-tab { color: #8e8e93; } body.d-body:has(.ivl) .m-tab.on { color: #F5933B; }
  .ivl-vues a.on, .ivl-fbtn.on { background: #f5f5f7; color: #1d1d1f; } .ivl-vues a.on b { color: #6e6e73; }
  .ivl-panel select, .ivl-panel input { border-color: #3a3a3c; } .ivl-chips a { background: rgba(10,132,255,.2); color: #64b0ff; } .ivl-chev { color: #48484a; }
  .ivl-d.todo { color: #ff9f0a; } .ivl-s small.unpaid { color: #ff6961; }
}
</style>

<?php require __DIR__.'/partials/footer.php'; ?>
