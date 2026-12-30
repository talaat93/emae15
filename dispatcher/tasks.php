<?php
declare(strict_types=1);
$dispSection = 'tasks';
require_once __DIR__.'/../includes/bootstrap.php';
$disp = require_dispatcher_auth();
$dispId = (int)$disp['id'];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title !== '') {
            $newTask = create_task([
                'dispatcher_id' => $dispId,
                'technician_id' => !empty($_POST['technician_id']) ? (int)$_POST['technician_id'] : null,
                'title'         => $title,
                'description'   => trim((string)($_POST['description'] ?? '')) ?: null,
                'due_date'      => trim((string)($_POST['due_date'] ?? '')) ?: null,
                'due_time'      => trim((string)($_POST['due_time'] ?? '')) ?: null,
                'urgent'        => isset($_POST['urgent']) ? 1 : 0,
                'status'        => 'pending',
            ]);
            notify_task_created($newTask);
            flash('success', 'Tâche créée. Le technicien est prévenu.');
        } else {
            flash('error', 'Le titre est obligatoire.');
        }
        redirect_to('dispatcher/tasks.php');
    }

    if ($action === 'complete') {
        $id = (int)($_POST['task_id'] ?? 0);
        if ($id > 0) {
            update_task($id, ['status' => 'done']);
            flash('success', 'Tâche terminée.');
        }
        redirect_to('dispatcher/tasks.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['task_id'] ?? 0);
        if ($id > 0) {
            delete_task($id);
            flash('success', 'Tâche supprimée.');
        }
        redirect_to('dispatcher/tasks.php');
    }
}

// Filtres (livraison 45 : liste façon Rappels). Par défaut : les tâches à faire.
$filterUrgent = isset($_GET['urgent']) && $_GET['urgent'] === '1';
$filterTechId = !empty($_GET['technician_id']) ? (int)$_GET['technician_id'] : 0;
$filterStatus = in_array($_GET['status'] ?? '', ['pending', 'done', 'all'], true) ? (string)$_GET['status'] : 'pending';

$taskFilters = [];
if ($filterUrgent)      $taskFilters['urgent'] = true;
if ($filterTechId > 0)  $taskFilters['technician_id'] = $filterTechId;
if ($filterStatus !== 'all') $taskFilters['status'] = $filterStatus;

$tasks = all_tasks($taskFilters);
$techs = all_technicians();
$nbPending = count(all_tasks(['status' => 'pending']));
$today = date('Y-m-d');
$tkLink = static function (array $set) use ($filterUrgent, $filterTechId, $filterStatus): string {
    $q = array_filter(array_merge(['status' => $filterStatus === 'pending' ? '' : $filterStatus, 'technician_id' => $filterTechId ?: '', 'urgent' => $filterUrgent ? '1' : ''], $set), static fn($v) => $v !== '' && $v !== null);
    return url_for('dispatcher/tasks.php').($q ? '?'.http_build_query($q) : '');
};

$pageTitle = 'Tâches';
require_once __DIR__.'/partials/header.php';
?>

<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Tâches</div>
      <div class="d-topbar-sub"><?= $nbPending ? $nbPending.' à faire' : 'Rien à faire' ?></div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <button type="button" class="d-btn d-btn--primary d-btn--sm" onclick="var i=document.getElementById('tk-title');i.focus();i.scrollIntoView({block:'center'});">Nouvelle</button>
  </div>
</div>

<div class="d-content tk">

  <form method="post" class="tk-new" id="tk-new">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <div class="tk-new-l">
      <span class="tk-plus" aria-hidden="true">+</span>
      <input type="text" name="title" id="tk-title" required maxlength="255" placeholder="Nouvelle tâche" aria-label="Titre de la nouvelle tâche" autocomplete="off" onfocus="document.getElementById('tk-new').classList.add('open')">
    </div>
    <div class="tk-more">
      <label><span>Pour</span><select name="technician_id"><option value="">Tout le monde</option><?php foreach ($techs as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></label>
      <label><span>Date</span><input type="date" name="due_date"></label>
      <label><span>Heure</span><input type="time" name="due_time"></label>
      <label class="tk-w"><span>Détails</span><textarea name="description" rows="2"></textarea></label>
      <label class="tk-chk"><input type="checkbox" name="urgent" value="1"> Urgente</label>
      <div class="tk-new-b"><button type="button" class="d-btn d-btn--sm" onclick="var f=document.getElementById('tk-new');f.reset();f.classList.remove('open');">Annuler</button><button type="submit" class="d-btn d-btn--primary d-btn--sm">Ajouter</button></div>
    </div>
  </form>

  <div class="tk-bar">
    <nav class="tk-seg" aria-label="Affichage">
      <?php foreach (['pending' => 'À faire', 'done' => 'Terminées', 'all' => 'Toutes'] as $sk => $sl): ?>
        <a href="<?= e($tkLink(['status' => $sk === 'pending' ? '' : $sk])) ?>"<?= $filterStatus === $sk ? ' class="on" aria-current="true"' : '' ?>><?= e($sl) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="tk-pill<?= $filterUrgent ? ' on' : '' ?>" href="<?= e($tkLink(['urgent' => $filterUrgent ? '' : '1'])) ?>">Urgentes</a>
    <form method="get" class="tk-tech">
      <?php if ($filterStatus !== 'pending'): ?><input type="hidden" name="status" value="<?= e($filterStatus) ?>"><?php endif; ?>
      <?php if ($filterUrgent): ?><input type="hidden" name="urgent" value="1"><?php endif; ?>
      <select name="technician_id" onchange="this.form.submit()" aria-label="Technicien"><option value="">Tous les techniciens</option><?php foreach ($techs as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $filterTechId === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select>
    </form>
  </div>

  <div class="tk-list">
    <?php if (!$tasks): ?>
      <div class="tk-empty"><b><?= $filterStatus === 'done' ? 'Aucune tâche terminée' : 'Rien à faire' ?></b><span><?= $filterStatus === 'done' ? 'Les tâches cochées apparaissent ici.' : 'Ajoutez une tâche ci-dessus. Le technicien choisi est prévenu.' ?></span></div>
    <?php endif; ?>
    <?php foreach ($tasks as $tk):
      $isUrgent = !empty($tk['urgent']);
      $isDone   = ($tk['status'] ?? '') === 'done';
      $late     = !$isDone && !empty($tk['due_date']) && (string)$tk['due_date'] < $today;
      $meta = array_filter([
          !empty($tk['due_date']) ? ivl_date_label((string)$tk['due_date'], $tk['due_time'] ?? null, $today) : '',
          (string)($tk['tech_name'] ?? '') ?: 'Tout le monde',
      ]);
    ?>
    <div class="tk-row<?= $isDone ? ' done' : '' ?>">
      <?php if (!$isDone): ?>
      <form method="post" class="tk-check-f">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="complete"><input type="hidden" name="task_id" value="<?= (int)$tk['id'] ?>">
        <button type="submit" class="tk-check<?= $isUrgent ? ' urg' : '' ?>" aria-label="Terminer « <?= e((string)$tk['title']) ?> »" title="Terminer"></button>
      </form>
      <?php else: ?>
      <span class="tk-check on" aria-label="Terminée"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 12.5 4 4 8-9"/></svg></span>
      <?php endif; ?>
      <div class="tk-t">
        <b><?php if ($isUrgent && !$isDone): ?><span class="tk-urg">Urgente</span><?php endif; ?><?= e((string)$tk['title']) ?></b>
        <?php if (!empty($tk['description'])): ?><p><?= nl2br(e((string)$tk['description'])) ?></p><?php endif; ?>
        <small<?= $late ? ' class="late"' : '' ?>><?= e(implode(' · ', $meta)) ?><?= $late ? ' · en retard' : '' ?></small>
      </div>
      <form method="post" class="tk-del-f" onsubmit="return confirm('Supprimer cette tâche ?')">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="task_id" value="<?= (int)$tk['id'] ?>">
        <button type="submit" class="tk-del" aria-label="Supprimer « <?= e((string)$tk['title']) ?> »" title="Supprimer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<style>
.tk { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; --l-in: #fff; --l-inb: #d2d2d7; max-width: 760px; }
.tk-new { background: var(--l-card); border-radius: 14px; padding: .35rem 1rem; margin-bottom: 1rem; }
.tk-new-l { display: flex; align-items: center; gap: .7rem; }
.tk-plus { width: 22px; height: 22px; border-radius: 50%; background: #0071e3; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; line-height: 1; flex-shrink: 0; }
.tk-new-l input { flex: 1; min-width: 0; border: none; outline: none; background: none; font: inherit; font-size: .98rem; color: var(--l-t1); padding: .55rem 0; }
.tk-more { display: none; grid-template-columns: 1.4fr 1fr 1fr; gap: .6rem; padding: .3rem 0 .75rem; border-top: .5px solid var(--l-sep); margin-top: .1rem; }
.tk-new.open .tk-more { display: grid; padding-top: .7rem; }
.tk-more label { display: flex; flex-direction: column; gap: .3rem; font-size: .76rem; font-weight: 500; color: var(--l-t2); min-width: 0; }
.tk-more select, .tk-more input, .tk-more textarea { border: .5px solid var(--l-inb); border-radius: 10px; padding: .5rem .6rem; font: inherit; font-size: .9rem; background: var(--l-in); color: var(--l-t1); min-width: 0; }
.tk-w { grid-column: 1 / -1; }
.tk-more .tk-chk { flex-direction: row; align-items: center; gap: .45rem; font-size: .88rem; color: var(--l-t1); }
.tk-chk input { width: 18px; height: 18px; accent-color: #ff3b30; }
.tk-new-b { grid-column: 2 / -1; display: flex; justify-content: flex-end; gap: .5rem; align-items: center; }
.tk-bar { display: flex; align-items: center; gap: .5rem; margin-bottom: .8rem; flex-wrap: wrap; }
.tk-seg { display: flex; background: var(--l-fill); border-radius: 9px; padding: 2px; }
.tk-seg a { padding: .36rem .9rem; border-radius: 7px; font-size: .86rem; font-weight: 500; color: var(--l-t1); text-decoration: none; }
.tk-seg a.on { background: var(--l-card); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
.tk-pill { padding: .38rem .85rem; border-radius: 99px; background: var(--l-fill); color: var(--l-t1); font-size: .86rem; font-weight: 500; text-decoration: none; }
.tk-pill.on { background: #ff3b30; color: #fff; }
.tk-tech { margin-left: auto; } .tk-tech select { border: none; background: var(--l-fill); border-radius: 9px; padding: .42rem .6rem; font: inherit; font-size: .86rem; color: var(--l-t1); }
.tk-list { background: var(--l-card); border-radius: 14px; overflow: hidden; }
.tk-row { display: flex; align-items: flex-start; gap: .8rem; padding: .7rem 1rem; border-top: .5px solid var(--l-sep); }
.tk-row:first-child { border-top: none; }
.tk-check-f, .tk-del-f { margin: 0; }
.tk-check { width: 22px; height: 22px; border-radius: 50%; border: 1.5px solid #c7c7cc; background: none; cursor: pointer; padding: 0; margin-top: .08rem; flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
.tk-check:hover { border-color: #0071e3; background: rgba(0,113,227,.08); }
.tk-check.urg { border-color: #ff3b30; }
.tk-check.on { background: #0071e3; border-color: #0071e3; cursor: default; } .tk-check svg { width: 14px; height: 14px; }
.tk-t { flex: 1; min-width: 0; } .tk-t b { display: block; font-size: .94rem; font-weight: 500; color: var(--l-t1); }
.tk-t p { margin: .15rem 0 0; font-size: .84rem; color: var(--l-t2); }
.tk-t small { display: block; font-size: .78rem; color: var(--l-t2); margin-top: .15rem; } .tk-t small.late { color: #d70015; }
.tk-urg { display: inline-block; font-size: .72rem; font-weight: 600; color: #ff3b30; margin-right: .4rem; vertical-align: .08em; }
.tk-row.done .tk-t b { color: var(--l-t3); }
.tk-del { width: 30px; height: 30px; border: none; background: none; color: var(--l-t3); border-radius: 8px; cursor: pointer; opacity: 0; display: flex; align-items: center; justify-content: center; }
.tk-del svg { width: 17px; height: 17px; }
.tk-row:hover .tk-del, .tk-del:focus-visible { opacity: 1; } .tk-del:hover { color: #ff3b30; background: rgba(255,59,48,.08); }
.tk-empty { padding: 2.5rem 1rem; text-align: center; color: var(--l-t2); display: flex; flex-direction: column; gap: .3rem; } .tk-empty b { color: var(--l-t1); font-size: 1rem; } .tk-empty span { font-size: .86rem; }
@media (max-width: 768px) {
  .tk-more { grid-template-columns: 1fr 1fr; } .tk-more label:first-child { grid-column: 1 / -1; } .tk-new-b { grid-column: 1 / -1; }
  .tk-seg { flex: 1 1 100%; } .tk-seg a { flex: 1; text-align: center; white-space: nowrap; } .tk-tech { margin-left: 0; flex: 1; min-width: 0; } .tk-tech select { width: 100%; }
  .tk-del { opacity: 1; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .tk { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; --l-in: #2c2c2e; --l-inb: #3a3a3c; }
  body.d-body:has(.tk), body.d-body:has(.tk) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.tk) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.tk) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.tk) .d-topbar-sub { color: #98989d; }
  body.d-body:has(.tk) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.tk) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.tk) .m-tab { color: #8e8e93; } body.d-body:has(.tk) .m-tab.on { color: #F5933B; }
  .tk-seg a.on { background: #636366; box-shadow: none; } .tk-check { border-color: #636366; } .tk-plus, .tk-check.on { background: #0a84ff; border-color: #0a84ff; }
  .tk .d-btn:not(.d-btn--primary) { background: #2c2c2e; color: #f5f5f7; border-color: #3a3a3c; } .tk-t small.late { color: #ff6961; }
}
</style>

<?php require_once __DIR__.'/partials/footer.php'; ?>
