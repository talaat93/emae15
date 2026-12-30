<?php
declare(strict_types=1);
/** Notifications du dispatcher : les évènements qui demandent une action (includes/disp_notify.php). */
$pageTitle   = 'Notifications';
$dispSection = 'notifications';
require __DIR__.'/partials/header.php';

// Ouvrir une notification : marquée lue, puis renvoi vers la fiche concernée.
if (isset($_GET['go'])) {
    $n = db_fetch('SELECT id, url FROM disp_notifications WHERE id = ?', [(int)$_GET['go']]);
    if ($n) { disp_notif_mark_read((int)$n['id']); redirect_to(disp_notif_safe_url((string)$n['url'])); }
    redirect_to('dispatcher/notifications.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'all_read') { disp_notif_mark_read(); flash('success', 'Toutes les notifications sont lues.'); }
    if (($_POST['action'] ?? '') === 'read' && (int)($_POST['id'] ?? 0) > 0) disp_notif_mark_read((int)$_POST['id']);
    redirect_to('dispatcher/notifications.php');
}

$all    = disp_notif_list(150);
$kinds  = disp_notif_kinds();
$unread = count(array_filter($all, static fn($n) => $n['read_at'] === null));
$onlyUnread = !empty($_GET['non_lues']);
$items  = $onlyUnread ? array_values(array_filter($all, static fn($n) => $n['read_at'] === null)) : $all;
$today  = date('Y-m-d');
$groups = [];
foreach ($items as $n) $groups[disp_notif_jour((string)$n['created_at'], $today)][] = $n;
$heure = static function (string $dt): string {
    $s = time() - strtotime($dt);
    if ($s < 60) return 'à l\'instant';
    if ($s < 3600) return 'il y a '.intdiv($s, 60).' min';
    return date('H:i', strtotime($dt));
};
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Notifications</div>
      <div class="d-topbar-sub"><?= $unread ? $unread.' non lue'.($unread > 1 ? 's' : '') : 'Tout est lu' ?></div>
    </div>
  </div>
  <?php if ($unread): ?>
  <div class="d-topbar-actions">
    <form method="post" style="margin:0;"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="all_read">
      <button type="submit" class="d-btn d-btn--sm">Tout lire</button></form>
  </div>
  <?php endif; ?>
</div>
<div class="d-content nt">
  <nav class="nt-seg" aria-label="Affichage">
    <a href="<?= e(url_for('dispatcher/notifications.php')) ?>"<?= !$onlyUnread ? ' class="on" aria-current="true"' : '' ?>>Toutes</a>
    <a href="<?= e(url_for('dispatcher/notifications.php?non_lues=1')) ?>"<?= $onlyUnread ? ' class="on" aria-current="true"' : '' ?>>Non lues<?= $unread ? ' · '.$unread : '' ?></a>
  </nav>

  <?php if (!$items): ?>
    <div class="nt-list"><div class="nt-empty"><b><?= $onlyUnread ? 'Tout est lu' : 'Aucune notification' ?></b><span>Les refus, retards, rapports à valider, messages et paiements arrivent ici.</span></div></div>
  <?php endif; ?>

  <?php foreach ($groups as $jour => $rows): ?>
    <h2 class="nt-day"><?= e($jour) ?></h2>
    <div class="nt-list">
      <?php foreach ($rows as $n): $k = $kinds[$n['kind']] ?? ['label' => 'Notification', 'color' => '#8e8e93']; $new = $n['read_at'] === null; ?>
      <a class="nt-row<?= $new ? ' new' : '' ?>" href="<?= e(url_for('dispatcher/notifications.php?go='.(int)$n['id'])) ?>">
        <span class="nt-ic" style="background:<?= e($k['color']) ?>" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= disp_notif_icon((string)$n['kind']) ?></svg></span>
        <span class="nt-t">
          <span class="nt-top"><b><?= e($k['label']) ?></b><time datetime="<?= e(date('c', strtotime((string)$n['created_at']))) ?>"><?= e($heure((string)$n['created_at'])) ?></time></span>
          <span class="nt-title"><?= e(disp_notif_titre((string)$n['title'], (string)$k['label'])) ?></span>
          <?php if (!empty($n['body'])): ?><span class="nt-body"><?= e(disp_notif_texte((string)$n['body'], ', ')) ?></span><?php endif; ?>
        </span>
        <?php if ($new): ?><span class="nt-dot" aria-label="Non lue"></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
<style>
.nt { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; max-width: 760px; }
.nt-seg { display: inline-flex; background: var(--l-fill); border-radius: 9px; padding: 2px; margin-bottom: 1rem; }
.nt-seg a { padding: .38rem 1rem; border-radius: 7px; font-size: .86rem; font-weight: 500; color: var(--l-t1); text-decoration: none; }
.nt-seg a.on { background: var(--l-card); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
.nt-day { font-size: .8rem; font-weight: 600; color: var(--l-t2); margin: 1.1rem 0 .4rem .3rem; }
.nt-day:first-of-type { margin-top: 0; }
.nt-list { background: var(--l-card); border-radius: 14px; overflow: hidden; }
.nt-row { display: flex; gap: .8rem; align-items: flex-start; padding: .75rem 1rem; color: var(--l-t1); text-decoration: none; border-top: .5px solid var(--l-sep); position: relative; }
.nt-row:first-child { border-top: none; }
.nt-row:hover { background: var(--l-hover); }
.nt-row:focus-visible { outline: 2px solid #0071e3; outline-offset: -2px; }
.nt-ic { width: 34px; height: 34px; border-radius: 9px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; margin-top: .1rem; }
.nt-ic svg { width: 19px; height: 19px; }
.nt-t { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: .1rem; }
.nt-top { display: flex; align-items: baseline; gap: .6rem; } .nt-top b { font-size: .9rem; font-weight: 600; flex: 1; }
.nt-top time { font-size: .76rem; color: var(--l-t3); white-space: nowrap; }
.nt-title { font-size: .88rem; } .nt-body { font-size: .84rem; color: var(--l-t2); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.nt-row:not(.new) .nt-top b, .nt-row:not(.new) .nt-title { color: var(--l-t2); font-weight: 500; }
.nt-row:not(.new) .nt-ic { opacity: .55; }
.nt-dot { width: 9px; height: 9px; border-radius: 50%; background: #0071e3; flex-shrink: 0; align-self: center; }
.nt-empty { padding: 2.5rem 1rem; text-align: center; color: var(--l-t2); display: flex; flex-direction: column; gap: .3rem; } .nt-empty b { color: var(--l-t1); font-size: 1rem; } .nt-empty span { font-size: .86rem; }
@media (max-width: 768px) { .nt-seg { display: flex; } .nt-seg a { flex: 1; text-align: center; } }
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .nt { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; }
  body.d-body:has(.nt), body.d-body:has(.nt) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.nt) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.nt) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.nt) .d-topbar-sub { color: #98989d; }
  body.d-body:has(.nt) .d-topbar .d-btn { background: #2c2c2e; color: #f5f5f7; border-color: #3a3a3c; }
  body.d-body:has(.nt) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.nt) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.nt) .m-tab { color: #8e8e93; } body.d-body:has(.nt) .m-tab.on { color: #F5933B; }
  .nt-seg a.on { background: #636366; box-shadow: none; } .nt-dot { background: #0a84ff; }
}
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
