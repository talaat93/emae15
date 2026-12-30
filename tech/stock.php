<?php
declare(strict_types=1);
/**
 * Application technicien — onglet Stock : ce qu'il y a dans mon véhicule (includes/vehicle_stock.php).
 * + / − pour corriger, « Demander le réassort » prévient le bureau. Le matériel saisi dans un
 * rapport est retiré tout seul quand le rapport est rendu.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/_ui.php';
$tech = require_tech_auth();
$techId = (int)$tech['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'adjust') {
        $item = (int)($_POST['item'] ?? 0);
        $delta = (float)str_replace(',', '.', (string)($_POST['delta'] ?? '0'));
        $ok = $item > 0 && abs($delta) <= 1000 && db_fetch('SELECT id FROM stock_items WHERE id = ? AND active = 1', [$item]);
        $qty = $ok ? stock_adjust($techId, $item, $delta, 'correction', null, 'technicien : '.$tech['name']) : null;
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => (bool)$ok, 'qty' => $qty]); exit; }
    }
    if ($action === 'request') {
        $sent = stock_request($techId, (string)$tech['name'], trim((string)($_POST['note'] ?? '')));
        flash($sent ? 'success' : 'error', $sent ? 'Demande de réassort envoyée au bureau.' : 'Demande déjà envoyée il y a moins d\'une heure.');
    }
    header('Location: '.url_for('tech/stock.php')); exit;
}

$rows = stock_for_tech($techId);
$mine = array_values(array_filter($rows, static fn($r) => (int)$r['in_vehicle'] === 1 || (float)$r['min_qty'] > 0));
$others = array_values(array_filter($rows, static fn($r) => !((int)$r['in_vehicle'] === 1 || (float)$r['min_qty'] > 0)));
$low = array_values(array_filter($mine, static fn($r) => $r['level'] !== 'ok'));
$fmt = static fn(float $q) => rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
$csrf = csrf_token();

ta_head('Mon stock — '.company_name());
?>
<style>
.st-row { display:flex; align-items:center; gap:.6rem; padding:.7rem .9rem; background:var(--card); border:1px solid var(--line); border-radius:var(--r); margin-bottom:.45rem; }
.st-row .grow { flex:1; min-width:0; } .st-row b { display:block; font-size:.93rem; } .st-row small { color:var(--t3); font-size:.76rem; }
.st-row.bas { border-color:#fcd34d; background:#fffbeb; } .st-row.vide { border-color:#fca5a5; background:#fef2f2; }
.st-q { min-width:3.4rem; text-align:center; font-weight:700; font-size:1.05rem; font-variant-numeric:tabular-nums; }
.st-b { width:2.4rem; height:2.4rem; border-radius:50%; border:1px solid var(--line); background:var(--card); font-size:1.25rem; font-weight:700; color:var(--t1); }
.st-tag { font-size:.68rem; font-weight:700; border-radius:20px; padding:.1rem .5rem; }
.st-row.bas .st-tag { background:#fef3c7; color:#92400e; } .st-row.vide .st-tag { background:#fee2e2; color:#991b1b; }
.st-req { background:var(--card); border:1px solid var(--line); border-radius:var(--r); padding:.8rem .9rem; margin-bottom:1rem; }
.st-req textarea { width:100%; box-sizing:border-box; margin:.5rem 0; }
</style>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e(url_for('tech/dashboard.php')) ?>" aria-label="Retour"><?= ta_icon('back') ?></a>
  <div class="grow"><h1>Mon stock</h1><div class="sub">Ce qu'il y a dans mon véhicule</div></div>
</header>
<main class="ta-main">
  <?php if ($m = flash('success')): ?><div class="ta-flash"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="ta-flash" style="background:#fef2f2;color:#991b1b;"><?= e($m) ?></div><?php endif; ?>
  <?php if (!$rows): ?>
    <div class="ta-empty"><b>Pas encore de stock</b>Le bureau n'a pas encore saisi la liste des articles. Elle se gère dans Dispatcher → Stock.</div>
  <?php else: ?>
  <form method="post" class="st-req">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="request">
    <b><?= $low ? count($low).' article'.(count($low) > 1 ? 's' : '').' à réapprovisionner' : 'Stock correct' ?></b>
    <div class="ta-muted" style="font-size:.8rem;">Le matériel indiqué dans vos rapports est retiré tout seul. Corrigez avec − / + si besoin.</div>
    <textarea class="ta-textarea" name="note" rows="2" placeholder="Note pour le bureau (facultatif) : autre chose à prévoir…"></textarea>
    <button class="ta-btn primary" style="width:100%;">Demander le réassort au bureau</button>
  </form>
  <div class="ta-h2">Dans mon véhicule <span><?= count($mine) ?></span></div>
  <?php foreach (array_merge($low, array_filter($mine, static fn($r) => $r['level'] === 'ok')) as $r): ?>
    <div class="st-row <?= e($r['level']) ?>" data-item="<?= (int)$r['item_id'] ?>">
      <div class="grow"><b><?= e((string)$r['name']) ?></b><small><?= e(implode(' · ', array_filter([(string)$r['ref'] !== '' ? 'Réf. '.$r['ref'] : '', (float)$r['min_qty'] > 0 ? 'minimum '.$fmt((float)$r['min_qty']).' '.$r['unit'] : (string)$r['unit']]))) ?></small>
        <?php if ($r['level'] !== 'ok'): ?> <span class="st-tag"><?= $r['level'] === 'vide' ? 'Vide' : 'Bas' ?></span><?php endif; ?></div>
      <button type="button" class="st-b" data-d="-1" aria-label="Retirer un">−</button>
      <span class="st-q"><?= e($fmt($r['qty'])) ?></span>
      <button type="button" class="st-b" data-d="1" aria-label="Ajouter un">+</button>
    </div>
  <?php endforeach; ?>
  <?php if ($others): ?>
  <details style="margin-top:1rem;"><summary class="ta-h2" style="cursor:pointer;">Autres articles du catalogue <span><?= count($others) ?></span></summary>
    <?php foreach ($others as $r): ?>
      <div class="st-row" data-item="<?= (int)$r['item_id'] ?>">
        <div class="grow"><b><?= e((string)$r['name']) ?></b><small><?= e((string)$r['unit']) ?></small></div>
        <button type="button" class="st-b" data-d="-1">−</button><span class="st-q"><?= e($fmt($r['qty'])) ?></span><button type="button" class="st-b" data-d="1">+</button>
      </div>
    <?php endforeach; ?>
  </details>
  <?php endif; ?>
  <?php endif; ?>
</main>
<?= ta_nav('stock') ?>
<script>
document.querySelectorAll('.st-row .st-b').forEach(function (b) {
  b.addEventListener('click', function () {
    var row = b.closest('.st-row'), q = row.querySelector('.st-q');
    var fd = new FormData(); fd.append('csrf_token', <?= json_encode($csrf) ?>); fd.append('action', 'adjust'); fd.append('item', row.dataset.item); fd.append('delta', b.dataset.d);
    var before = q.textContent; q.textContent = '…';
    fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); }).then(function (j) { q.textContent = j.ok ? String(j.qty).replace('.', ',') : before; })
      .catch(function () {
        q.textContent = before;
        if (window.taOffline) window.taOffline.queue(location.pathname, fd, 'Stock').then(function () { q.textContent = String(Math.max(0, parseFloat(before.replace(',', '.')) + parseFloat(b.dataset.d))).replace('.', ','); });
      });
  });
});
</script>
</body></html>
