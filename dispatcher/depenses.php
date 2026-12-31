<?php
declare(strict_types=1);
/**
 * Dépenses des techniciens (includes/expenses.php) : factures des achats à la carte de la société
 * et notes de frais. Vérifier, demander une correction, puis noter « remboursée » ou « ajoutée
 * dans Qonto ». Avec une clé Qonto (Réglages), les tickets carte y sont ajoutés et leur TVA contrôlée
 * (includes/expenses_qonto.php). Cette page ne paie jamais rien.
 */
if (isset($_GET['fichier'])) {
    require_once __DIR__.'/../includes/bootstrap.php';
    require_dispatcher_auth();
    exp_serve(exp_get((int)$_GET['fichier']), max(0, (int)($_GET['n'] ?? 0)));
}
$pageTitle   = 'Dépenses';
$dispSection = 'depenses';
$mobileDark  = true;
require __DIR__.'/partials/header.php';
exp_table();

$views = exp_views();
$view = isset($views[$_GET['vue'] ?? '']) ? (string)$_GET['vue'] : 'verifier';
$techId = max(0, (int)($_GET['tech'] ?? 0));
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)($_GET['mois'] ?? '')) ? (string)$_GET['mois'] : '';
$link = static fn(array $over = []): string => 'dispatcher/depenses.php?'.http_build_query(array_filter(array_merge(['vue' => $view, 'tech' => $techId ?: null, 'mois' => $month], $over)));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['qonto'])) {
        $err = exp_qonto_action($id, (string)$_POST['qonto'], (string)($_POST['tx'] ?? ''), (string)$disp['name']);
        $msg = $_POST['qonto'] === 'check' ? 'La TVA est la même dans Qonto.' : 'Ticket ajouté dans Qonto. La TVA sera contrôlée dès que Qonto l\'aura lue.';
        flash($err === '' ? 'success' : 'error', $err === '' ? $msg : $err);
        redirect_to($link());
    }
    $err = exp_decide($id, (string)($_POST['to'] ?? ''), (string)($_POST['office_note'] ?? ''), (string)$disp['name']);
    flash($err === '' ? 'success' : 'error', $err === '' ? 'Dépense mise à jour.' : $err);
    redirect_to($link());
}

$filter = ''; $p = [];
if ($techId) { $filter .= ' AND technician_id = ?'; $p[] = $techId; }
if ($month !== '') { $filter .= ' AND expense_date BETWEEN ? AND ?'; $p[] = $month.'-01'; $p[] = date('Y-m-t', strtotime($month.'-01')); }
$counts = [];
foreach ($views as $k => [, $cond]) $counts[$k] = db_fetch("SELECT COUNT(*) AS n, COALESCE(SUM(amount_ttc), 0) AS s FROM tech_expenses WHERE ($cond)$filter", $p);
$sql = "SELECT * FROM tech_expenses WHERE ({$views[$view][1]})$filter ORDER BY expense_date DESC, id DESC";

if (isset($_GET['export'])) {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="depenses-techniciens'.($month !== '' ? '-'.$month : '').'.csv"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Technicien', 'Payé avec', 'Magasin', 'Type', 'Montant TTC', 'TVA 20 %', 'TVA 10 %', 'TVA 5,5 %', 'TVA lue par Qonto', 'État', 'Note', 'Réglée le'], ';', '"', '');
    foreach (db_fetch_all($sql, $p) as $r) fputcsv($out, array_map('exp_csv_cell', [
        date('d/m/Y', strtotime((string)$r['expense_date'])), $r['technician_name'], exp_kinds()[$r['kind']], $r['merchant'], exp_categories()[$r['category']] ?? '',
        number_format((float)$r['amount_ttc'], 2, ',', ''), ...array_map(static fn($t) => number_format(exp_vat($r)[$t] ?? 0, 2, ',', ''), exp_vat_rates()),
        $r['qonto_vat'] === null ? '' : number_format((float)$r['qonto_vat'], 2, ',', ''), exp_status($r['status'], $r['kind'])[0], (string)$r['note'], $r['settled_at'] ? date('d/m/Y', strtotime((string)$r['settled_at'])) : '']), ';', '"', '');
    exit;
}

$rows = db_fetch_all($sql.' LIMIT 200', $p);
$doubles = exp_doubles(db_fetch_all("SELECT id, technician_id, expense_date, amount_ttc, status FROM tech_expenses WHERE status <> 'refuse' ORDER BY id"));
$techs = db_fetch_all('SELECT technician_id AS id, MAX(technician_name) AS name FROM tech_expenses GROUP BY technician_id ORDER BY name');
$months = db_fetch_all("SELECT DISTINCT DATE_FORMAT(expense_date, '%Y-%m') AS m FROM tech_expenses ORDER BY m DESC");
$ivs = [];
if ($ivIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['intervention_id'], $rows))))) {
    foreach (db_fetch_all('SELECT i.id, i.scheduled_date, c.lastname, c.city FROM interventions i LEFT JOIN clients c ON c.id = i.client_id WHERE i.id IN ('.implode(',', $ivIds).')') as $iv) $ivs[(int)$iv['id']] = $iv;
}
$qontoOn = qonto_configured();
$byTech = [];
if ($view === 'rembourser') foreach ($rows as $r) $byTech[$r['technician_name']] = ($byTech[$r['technician_name']] ?? 0) + (float)$r['amount_ttc'];
$euro = static fn(mixed $n): string => number_format((float)$n, 2, ',', ' ').' €';
$moisNoms = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Dépenses</div><div class="d-topbar-sub">Factures d'achat et notes de frais des techniciens</div></div>
  </div>
  <div class="d-topbar-actions"><a class="d-btn d-btn--sm" href="<?= e(url_for($link(['export' => 1]))) ?>">Exporter (Excel)</a></div>
</div>
<div class="d-content dx">
  <nav class="dx-tabs" aria-label="État">
    <?php foreach ($views as $k => [$l]): ?><a class="<?= $k === $view ? 'on' : '' ?>" <?= $k === $view ? 'aria-current="page"' : '' ?> href="<?= e(url_for($link(['vue' => $k]))) ?>"><?= e($l) ?> <b><?= (int)$counts[$k]['n'] ?></b></a><?php endforeach; ?>
  </nav>
  <?php if ($techs): ?>
  <form class="dx-filter" method="get">
    <input type="hidden" name="vue" value="<?= e($view) ?>">
    <select class="d-select" name="tech" aria-label="Technicien" onchange="this.form.submit()"><option value="">Tous les techniciens</option><?php foreach ($techs as $t): ?><option value="<?= (int)$t['id'] ?>" <?= $techId === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select>
    <select class="d-select" name="mois" aria-label="Mois" onchange="this.form.submit()"><option value="">Tous les mois</option><?php foreach ($months as $m): [$y, $mm] = explode('-', $m['m']); ?><option value="<?= e($m['m']) ?>" <?= $month === $m['m'] ? 'selected' : '' ?>><?= e(ucfirst($moisNoms[(int)$mm]).' '.$y) ?></option><?php endforeach; ?></select>
    <noscript><button class="d-btn d-btn--sm">Filtrer</button></noscript>
    <span class="dx-total">Total : <b><?= e($euro($counts[$view]['s'])) ?></b></span>
  </form>
  <?php endif; ?>
  <?php if ($byTech): ?><div class="d-card dx-due"><?php foreach ($byTech as $n => $s): ?><div><span><?= e((string)$n) ?></span><b><?= e($euro($s)) ?></b></div><?php endforeach; ?></div><?php endif; ?>
  <?php if (!$rows): ?><div class="d-card d-empty"><?= $techs ? 'Rien dans cette liste.' : 'Aucune dépense envoyée. Les techniciens les envoient depuis leur application, bouton « Achats et notes de frais ».' ?></div><?php endif; ?>
  <?php if (count($rows) === 200): ?><p class="dx-more">Les 200 plus récentes sont affichées. Choisissez un mois pour voir les autres.</p><?php endif; ?>
  <div class="dx-grid">
  <?php foreach ($rows as $r): $id = (int)$r['id']; [$sl, $sc] = exp_status((string)$r['status'], (string)$r['kind']); $next = exp_next((string)$r['status'], (string)$r['kind']); ?>
    <article class="d-card dx-card" id="d<?= $id ?>">
      <div class="dx-files">
        <?php foreach (exp_files($r) as $n => $f): $u = url_for('dispatcher/depenses.php?fichier='.$id.'&n='.$n); ?>
          <a href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="Ouvrir le justificatif <?= $n + 1 ?> de <?= e($r['merchant']) ?>"><?php if (str_ends_with($f, '.pdf')): ?><span>PDF</span><?php else: ?><img src="<?= e($u) ?>" alt="" loading="lazy"><?php endif; ?></a>
        <?php endforeach; ?>
      </div>
      <div class="dx-b">
        <div class="dx-l1"><b><?= e($r['merchant']) ?></b><b><?= e($euro($r['amount_ttc'])) ?></b></div>
        <div class="dx-l2"><?= e($r['technician_name'].' · '.date('d/m/Y', strtotime((string)$r['expense_date'])).' · '.(exp_categories()[$r['category']] ?? '')) ?></div>
        <div class="dx-tags"><span class="dx-k <?= e($r['kind']) ?>"><?= e(exp_kinds()[$r['kind']]) ?></span><span class="dx-s" style="--c:<?= e($sc) ?>"><?= e($sl) ?></span><?php if (isset($doubles[$id])): ?><span class="dx-dbl">Doublon possible</span><?php endif; ?></div>
        <div class="dx-vat"><?= e(exp_vat_label(exp_vat($r))) ?></div>
        <?php if ($q = exp_qonto_label($r)): ?><div class="dx-q" style="--c:<?= e($q[1]) ?>"><?= e($q[0]) ?><?php if ($r['qonto_label']): ?> <span>(<?= e($r['qonto_label']) ?>)</span><?php endif; ?></div><?php endif; ?>
        <?php if ($iv = $ivs[(int)$r['intervention_id']] ?? null): ?><a class="dx-iv" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$iv['id'])) ?>">Pour : <?= e(exp_iv_label($iv)) ?></a><?php endif; ?>
        <?php if ($r['note']): ?><p><?= e((string)$r['note']) ?></p><?php endif; ?>
        <?php if ($r['office_note']): ?><p class="dx-on">Votre message : <?= e((string)$r['office_note']) ?></p><?php endif; ?>
        <?php if ($r['kind'] === 'cb' && $qontoOn && in_array($r['status'], ['a_verifier', 'valide'], true)):
          $sendable = in_array($r['qonto_state'], ['', 'attente', 'choisir', 'deja', 'erreur'], true); $cands = json_decode((string)$r['qonto_candidates'], true) ?: []; ?>
        <form method="post" action="<?= e(url_for($link())) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <?php if ($cands): ?><select class="d-select" name="tx" aria-label="Paiement Qonto"><?php foreach ($cands as $c): ?><option value="<?= e($c['id']) ?>"><?= e(date('d/m', strtotime($c['date'])).' · '.$c['label']) ?></option><?php endforeach; ?></select><?php endif; ?>
          <div class="dx-act"><?php if ($cands): ?><button class="d-btn d-btn--sm d-btn--primary" name="qonto" value="pick">Ajouter à ce paiement</button><?php endif; ?>
          <?php if ($sendable): ?><button class="d-btn d-btn--sm" name="qonto" value="send"><?= $r['qonto_state'] === 'choisir' || $r['qonto_state'] === 'erreur' ? 'Chercher à nouveau' : 'Envoyer dans Qonto' ?></button><?php elseif ($r['qonto_sent_at']): ?><button class="d-btn d-btn--sm" name="qonto" value="check">Recontrôler la TVA</button><?php endif; ?></div>
        </form>
        <?php endif; ?>
        <?php if ($next): ?>
        <form method="post" action="<?= e(url_for($link())) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <?php if (array_intersect(array_keys($next), ['a_corriger', 'refuse'])): ?><input class="d-input" name="office_note" maxlength="500" placeholder="Message au technicien (si correction ou refus)" aria-label="Message au technicien"><?php endif; ?>
          <div class="dx-act"><?php $i = 0; foreach ($next as $to => $l): ?><button class="d-btn d-btn--sm<?= $i++ === 0 && $r['status'] !== 'regle' ? ' d-btn--primary' : '' ?>" name="to" value="<?= e($to) ?>"><?= e($l) ?></button><?php endforeach; ?></div>
        </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</div>
<style>
.dx { max-width:1200px; }
.dx-tabs { display:flex; gap:.4rem; overflow-x:auto; padding-bottom:.3rem; margin-bottom:.9rem; }
.dx-tabs a { white-space:nowrap; padding:.45rem .85rem; border-radius:99px; background:var(--d-card); color:var(--d-t1); text-decoration:none; font-size:.86rem; font-weight:500; }
.dx-tabs a b { font-weight:600; color:var(--d-t2); margin-left:.15rem; } .dx-tabs a.on { background:var(--d-t1); color:var(--d-card); } .dx-tabs a.on b { color:inherit; }
.dx-filter { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; margin-bottom:1rem; } .dx-filter select { width:auto; min-width:0; flex:0 1 220px; }
.dx-total { margin-left:auto; font-size:.9rem; color:var(--d-t2); } .dx-total b { color:var(--d-t1); }
.dx-due { padding:.4rem 1.1rem; margin-bottom:1rem; max-width:520px; } .dx-due div { display:flex; justify-content:space-between; gap:1rem; padding:.5rem 0; } .dx-due div + div { border-top:.5px solid var(--d-border); }
.dx-more { font-size:.86rem; color:var(--d-t2); margin:0 0 .8rem; }
.dx-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 400px), 1fr)); gap:1rem; align-items:start; }
.dx-card { display:flex; gap:.9rem; padding:.9rem; scroll-margin-top:90px; margin:0; } .dx-card:target { outline:2px solid var(--d-orange); }
.dx-files { display:flex; flex-direction:column; gap:.4rem; flex:0 0 84px; }
.dx-files a { display:block; width:84px; height:112px; border-radius:9px; overflow:hidden; background:var(--d-card-2); border:.5px solid var(--d-border-2); text-decoration:none; }
.dx-files img { width:100%; height:100%; object-fit:cover; } .dx-files span { display:flex; height:100%; align-items:center; justify-content:center; font-weight:700; font-size:.85rem; }
.dx-files a + a { height:44px; }
.dx-b { flex:1; min-width:0; } .dx-l1 { display:flex; justify-content:space-between; gap:.6rem; font-size:1rem; color:var(--d-t1); } .dx-l1 b { font-weight:600; overflow-wrap:anywhere; } .dx-l1 b:last-child { white-space:nowrap; }
.dx-l2 { font-size:.84rem; color:var(--d-t2); margin:.15rem 0 .5rem; }
.dx-tags { display:flex; flex-wrap:wrap; gap:.35rem; margin-bottom:.5rem; } .dx-tags span { font-size:.76rem; font-weight:600; padding:.18rem .55rem; border-radius:99px; background:var(--d-card-2); color:var(--d-t1); }
.dx-tags .frais { background:#ede9fe; color:#5b21b6; } .dx-tags .cb { background:#e0f2fe; color:#075985; } .dx-tags .dx-dbl { background:#fee2e2; color:#991b1b; }
.dx-s::before { content:''; display:inline-block; width:7px; height:7px; border-radius:50%; background:var(--c); margin-right:.35rem; }
.dx-vat { font-size:.86rem; color:var(--d-t1); margin-bottom:.35rem; } .dx-q { font-size:.86rem; font-weight:600; color:var(--d-t1); margin-bottom:.35rem; } .dx-q::before { content:''; display:inline-block; width:8px; height:8px; border-radius:50%; background:var(--c); margin-right:.4rem; } .dx-q span { font-weight:400; color:var(--d-t2); }
.dx-iv { font-size:.85rem; color:#0066cc; } .dx-b p { margin:.35rem 0; font-size:.88rem; color:var(--d-t1); overflow-wrap:anywhere; } .dx-b p.dx-on { color:var(--d-t2); }
.dx-b form { margin-top:.6rem; display:flex; flex-direction:column; gap:.5rem; } .dx-act { display:flex; flex-wrap:wrap; gap:.4rem; }
@media (max-width:640px) { .dx-act .d-btn { display:inline-flex; align-items:center; min-height:40px; } .dx-total { margin-left:0; width:100%; } .dx-filter select { flex:1 1 40%; } }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
