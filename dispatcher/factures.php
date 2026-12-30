<?php
declare(strict_types=1);
/**
 * Factures : liste filtrable, écran de validation côte à côte (rapport ↔ facture),
 * « Valider et envoyer », paiement, relances rédigées par Claude.
 */
$pageTitle   = 'Factures';
$dispSection = 'factures';
require __DIR__.'/partials/header.php';

review_tables();
reminders_table();
$invId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$self  = 'dispatcher/factures.php'.($invId ? '?id='.$invId : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $inv = $invId ? invoice_by_id($invId) : null;
    if (!$inv) { flash('error', 'Facture introuvable.'); redirect_to('dispatcher/factures.php'); }

    if ($action === 'save' || $action === 'apply_claude') {
        $lines = [];
        if ($action === 'apply_claude') {
            // Proposition de Claude (codes de la grille) + matériel hors grille du rapport.
            $rv = review_latest((int)$inv['intervention_id']);
            $iv = db_fetch('SELECT * FROM interventions WHERE id = ?', [(int)$inv['intervention_id']]);
            foreach ((array)($rv['result']['lines'] ?? []) as $l) $lines[] = ['code' => (string)$l['code'], 'qty' => (float)$l['qty']];
            if ($iv) foreach (tech_report_lines($iv) as $l) if (empty($l['code'])) $lines[] = $l;
            $vat = (float)$inv['vat_rate'];
            $summary = (string)$inv['summary'];
        } else {
            foreach ((array)($_POST['l_kind'] ?? []) as $i => $kind) {
                $qty = (float)str_replace(',', '.', (string)($_POST['l_qty'][$i] ?? '0'));
                if ($qty <= 0) continue;
                if ($kind === 'grid') {
                    $code = strtoupper(trim((string)($_POST['l_code'][$i] ?? '')));
                    if ($code !== '') $lines[] = ['code' => $code, 'qty' => $qty];
                } else {
                    $label = trim((string)($_POST['l_label'][$i] ?? ''));
                    $price = (float)str_replace([',', ' '], ['.', ''], (string)($_POST['l_price'][$i] ?? '0'));
                    if ($label !== '') $lines[] = ['label' => $label, 'qty' => $qty, 'unit_price_ht' => $price];
                }
            }
            $vat = (float)str_replace(',', '.', (string)($_POST['vat_rate'] ?? '20'));
            $summary = (string)($_POST['summary'] ?? '');
        }
        $r = invoice_save_draft($invId, $lines, $vat, $summary, $disp);
        flash($r['ok'] && !$r['error'] ? 'success' : 'error', $r['ok'] ? ($r['error'] ?? ($action === 'apply_claude' ? 'Proposition de Claude appliquée.' : 'Brouillon enregistré.')) : (string)$r['error']);
        redirect_to($self);
    }
    if ($action === 'send') {
        @set_time_limit(120);
        $r = invoice_validate_and_send($invId, (string)($_POST['email'] ?? ''), $disp);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Facture '.$r['number'].' validée et envoyée au client'.(!empty($r['simulated']) ? ' (SIMULATION : aucun e-mail réel envoyé par Pennylane)' : '').'.' : (string)$r['error']);
        redirect_to($self);
    }
    if ($action === 'paid') {
        // Confirmation obligatoire : le premier clic affiche un récapitulatif, le second exécute.
        if (($_POST['confirm'] ?? '') !== '1') redirect_to($self.'&confirmer_paiement=1#paiement');
        $r = invoice_mark_paid($invId, $disp);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Facture marquée payée : le dossier est clôturé.' : (string)$r['error']);
        redirect_to($self);
    }
    if ($action === 'reminder_draft') {
        $d = reminder_draft_ia($invId);
        $_SESSION['reminder_draft_'.$invId] = $d;
        if (!empty($d['notice'])) flash('error', (string)$d['notice']);
        redirect_to($self.'#relance');
    }
    if ($action === 'reminder_send') {
        $r = reminder_send_texte($invId, (string)($_POST['to'] ?? ''), (string)($_POST['subject'] ?? ''), (string)($_POST['body'] ?? ''), (string)($_POST['source'] ?? ''), $disp);
        if ($r['ok']) unset($_SESSION['reminder_draft_'.$invId]);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Relance envoyée.' : (string)$r['error']);
        redirect_to($self.'#relance');
    }
    if ($action === 'pl_refresh' && !empty($inv['pennylane_id']) && !pennylane_simulated()) {
        $g = pennylane_request('GET', '/customer_invoices/'.rawurlencode((string)$inv['pennylane_id']));
        if ($g['ok']) { pennylane_store_invoice($invId, $g['data']); flash('success', 'Facture mise à jour depuis Pennylane.'); }
        else flash('error', (string)$g['error']);
        redirect_to($self);
    }
    redirect_to($self);
}

$stCfg = invoice_status_config();
$csrf  = csrf_token();

/* ═════════════ Pennylane en direct (lecture seule) ═════════════ */
// Lit les factures directement dans Pennylane, page par page, sans rien enregistrer ni modifier.
// Utile pour vérifier que le cache local (onglet « Suivi ») est bien à jour.
if (!$invId && ($_GET['vue'] ?? '') === 'pennylane') {
    $max = 100;
    $direct = []; $bilan = ['ok' => true, 'error' => null];
    $it = pennylane_each('/customer_invoices', ['limit' => 50, 'sort' => '-id']);
    foreach ($it as $pi) {
        $direct[] = $pi;
        if (count($direct) >= $max) break;
    }
    if (count($direct) < $max) $bilan = $it->getReturn();
    $known = [];
    try { foreach (db_fetch_all('SELECT id, pennylane_id FROM invoices WHERE pennylane_id IS NOT NULL') as $r) $known[(string)$r['pennylane_id']] = (int)$r['id']; } catch (Throwable $e) {}
    $custNames = [];
    try { foreach (db_fetch_all("SELECT pennylane_customer_id, lastname, firstname FROM clients WHERE pennylane_customer_id IS NOT NULL AND pennylane_customer_id <> ''") as $r) $custNames[(string)$r['pennylane_customer_id']] = trim($r['lastname'].' '.$r['firstname']); } catch (Throwable $e) {}
    ?>
<div class="d-topbar">
  <div>
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Factures — Pennylane en direct</div><div class="d-topbar-sub">Lecture seule, directement depuis Pennylane (<?= $max ?> plus récentes au maximum)</div></div>
  </div>
  <div class="d-topbar-actions"><a class="d-btn d-btn--sm" href="<?= e(url_for('dispatcher/factures.php')) ?>">← Suivi des factures</a></div>
</div>
<div class="d-content">
  <?php if (pennylane_simulated()): ?><div class="d-flash" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">SIMULATION : aucune requête n'est envoyée à Pennylane, les factures ci-dessous sont fictives.</div><?php endif; ?>
  <?php if (!$bilan['ok']): ?><div class="d-flash d-flash--error">Lecture interrompue : <?= e((string)$bilan['error']) ?></div><?php endif; ?>
  <div class="d-card" style="overflow-x:auto;">
    <table class="d-table">
      <thead><tr><th>Date</th><th>N°</th><th>Client</th><th>Libellé</th><th style="text-align:right;">TTC</th><th style="text-align:right;">Reste dû</th><th>Statut Pennylane</th><th>Dans EMAE</th></tr></thead>
      <tbody>
      <?php if (!$direct): ?><tr><td colspan="8" style="text-align:center;color:var(--d-t3);padding:1.5rem;">Aucune facture lue.</td></tr><?php endif; ?>
      <?php foreach ($direct as $pi): $lid = $known[(string)$pi['id']] ?? null; ?>
        <tr>
          <td style="white-space:nowrap;"><?= !empty($pi['date']) ? e(date('d/m/Y', strtotime((string)$pi['date']))) : '—' ?></td>
          <td style="font-weight:600;white-space:nowrap;"><?= e((string)($pi['invoice_number'] ?? '') ?: 'brouillon') ?></td>
          <td><?= e($custNames[(string)($pi['customer']['id'] ?? '')] ?? ('#'.($pi['customer']['id'] ?? '—'))) ?></td>
          <td style="font-size:.84rem;color:var(--d-t2);"><?= e(mb_strimwidth((string)($pi['label'] ?? ''), 0, 60, '…')) ?></td>
          <td style="text-align:right;white-space:nowrap;"><?= e(money_fr((float)($pi['currency_amount'] ?? $pi['amount'] ?? 0))) ?></td>
          <td style="text-align:right;white-space:nowrap;"><?= isset($pi['remaining_amount_with_tax']) ? e(money_fr((float)$pi['remaining_amount_with_tax'])) : '' ?></td>
          <td><?= e((string)($pi['status'] ?? '')) ?></td>
          <td><?= $lid ? '<a href="'.e(url_for('dispatcher/factures.php?id='.$lid)).'">voir</a>' : '<span style="color:var(--d-t3);">pas encore synchronisée</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
    require __DIR__.'/partials/footer.php';
    return;
}

/* ═════════════ Liste (livraison 46 : vues en pastilles, liste claire) ═════════════ */
if (!$invId) {
    $f = ['status' => (string)($_GET['status'] ?? ''), 'q' => trim((string)($_GET['q'] ?? '')), 'from' => (string)($_GET['from'] ?? ''), 'to' => (string)($_GET['to'] ?? '')];
    $where = ['1=1']; $params = [];
    if ($f['status'] === 'impayees')   $where[] = "i.status = 'envoyee' AND COALESCE(i.remaining_ttc, i.total_ttc) > 0";
    elseif ($f['status'] === 'retard') $where[] = "i.status = 'envoyee' AND i.due_date < CURDATE() AND COALESCE(i.remaining_ttc, i.total_ttc) > 0";
    elseif (isset($stCfg[$f['status']])) { $where[] = 'i.status = ?'; $params[] = $f['status']; }
    if ($f['q'] !== '') {
        $where[] = '(i.number LIKE ? OR i.label LIKE ? OR c.lastname LIKE ? OR c.firstname LIKE ? OR iv.ref LIKE ?)';
        array_push($params, '%'.$f['q'].'%', '%'.$f['q'].'%', '%'.$f['q'].'%', '%'.$f['q'].'%', '%'.$f['q'].'%');
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) { $where[] = 'COALESCE(i.issue_date, DATE(i.created_at)) >= ?'; $params[] = $f['from']; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to']))   { $where[] = 'COALESCE(i.issue_date, DATE(i.created_at)) <= ?'; $params[] = $f['to']; }
    try {
        $rows = db_fetch_all('SELECT i.*, c.lastname, c.firstname, iv.ref AS iv_ref FROM invoices i
            LEFT JOIN clients c ON c.id = i.client_id LEFT JOIN interventions iv ON iv.id = i.intervention_id
            WHERE '.implode(' AND ', $where).' ORDER BY (i.status = \'brouillon\') DESC, COALESCE(i.issue_date, DATE(i.created_at)) DESC, i.id DESC LIMIT 300', $params);
        $k = db_fetch("SELECT
            SUM(status = 'brouillon') AS a_valider,
            SUM(CASE WHEN status = 'envoyee' THEN COALESCE(remaining_ttc, total_ttc) ELSE 0 END) AS impaye,
            SUM(status = 'envoyee' AND due_date < CURDATE() AND COALESCE(remaining_ttc, total_ttc) > 0) AS retard,
            SUM(CASE WHEN status = 'payee' AND paid_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN total_ttc ELSE 0 END) AS encaisse
            FROM invoices");
    } catch (Throwable $e) { $rows = []; $k = []; }
    $fLink = static function (array $set) use ($f): string {
        $q = array_filter(array_merge($f, $set), static fn($v) => $v !== '' && $v !== null);
        return url_for('dispatcher/factures.php').($q ? '?'.http_build_query($q) : '');
    };
    $vues = ['' => 'Toutes', 'brouillon' => 'À valider', 'impayees' => 'Impayées', 'retard' => 'En retard', 'payee' => 'Payées'];
    $nbDates = ($f['from'] !== '' || $f['to'] !== '') ? 1 : 0;
    $autre = $f['status'] !== '' && !isset($vues[$f['status']]);
    $nb = count($rows);
    ?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Factures</div><div class="d-topbar-sub"><?= $nb ?> facture<?= $nb > 1 ? 's' : '' ?><?= $nb >= 300 ? ' (300 plus récentes)' : '' ?></div></div>
  </div>
  <div class="d-topbar-actions"><a class="d-btn d-btn--sm fl-pl" href="<?= e(url_for('dispatcher/factures.php?vue=pennylane')) ?>">Pennylane en direct</a></div>
</div>
<div class="d-content fl">
  <div class="fl-sum">
    <a href="<?= e($fLink(['status' => 'brouillon'])) ?>"><b><?= (int)($k['a_valider'] ?? 0) ?></b><span>à valider</span></a>
    <a href="<?= e($fLink(['status' => 'impayees'])) ?>"><b><?= e(money_fr((float)($k['impaye'] ?? 0))) ?></b><span>impayés</span></a>
    <a href="<?= e($fLink(['status' => 'retard'])) ?>"<?= (int)($k['retard'] ?? 0) > 0 ? ' class="red"' : '' ?>><b><?= (int)($k['retard'] ?? 0) ?></b><span>en retard</span></a>
    <div><b><?= e(money_fr((float)($k['encaisse'] ?? 0))) ?></b><span>encaissé ce mois</span></div>
  </div>

  <form method="get" class="fl-bar" role="search">
    <?php foreach (['status', 'from', 'to'] as $hk): if ($f[$hk] !== ''): ?><input type="hidden" name="<?= $hk ?>" value="<?= e($f[$hk]) ?>"><?php endif; endforeach; ?>
    <label class="fl-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="N° de facture, client, référence" aria-label="Rechercher une facture" enterkeyhint="search" autocomplete="off">
    </label>
    <button type="button" class="fl-fbtn<?= $nbDates || $autre ? ' on' : '' ?>" aria-expanded="false" aria-controls="fl-panel" onclick="var p=document.getElementById('fl-panel');p.hidden=!p.hidden;this.setAttribute('aria-expanded',String(!p.hidden));">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg><span class="fl-fl">Filtres</span>
    </button>
  </form>
  <form method="get" class="fl-panel" id="fl-panel" hidden>
    <?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($f['q']) ?>"><?php endif; ?>
    <label><span>Statut</span><select name="status"><option value="">Tous</option>
      <?php foreach ($stCfg as $sk => $sc): ?><option value="<?= e($sk) ?>" <?= $f['status'] === $sk ? 'selected' : '' ?>><?= e($sc['label']) ?></option><?php endforeach; ?>
      <option value="impayees" <?= $f['status'] === 'impayees' ? 'selected' : '' ?>>Impayées</option>
      <option value="retard" <?= $f['status'] === 'retard' ? 'selected' : '' ?>>En retard</option></select></label>
    <label><span>Du</span><input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label><span>Au</span><input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <div class="fl-panel-b"><a class="d-btn d-btn--sm" href="<?= e($fLink(['status' => '', 'from' => '', 'to' => ''])) ?>">Effacer</a><button class="d-btn d-btn--primary d-btn--sm" type="submit">Appliquer</button></div>
  </form>

  <nav class="fl-vues" aria-label="Vues">
    <?php foreach ($vues as $vk => $vl): ?><a href="<?= e($fLink(['status' => $vk])) ?>"<?= $f['status'] === $vk ? ' class="on" aria-current="true"' : '' ?>><?= e($vl) ?></a><?php endforeach; ?>
    <?php if ($autre): ?><a class="on" aria-current="true" href="<?= e($fLink(['status' => ''])) ?>"><?= e($stCfg[$f['status']]['label'] ?? $f['status']) ?> ✕</a><?php endif; ?>
    <?php if ($nbDates): ?><a class="fl-chip" href="<?= e($fLink(['from' => '', 'to' => ''])) ?>" aria-label="Retirer les dates"><?= e(trim(($f['from'] ? 'Du '.date('d/m/Y', strtotime($f['from'])) : '').($f['to'] ? ' au '.date('d/m/Y', strtotime($f['to'])) : ''))) ?> ✕</a><?php endif; ?>
  </nav>

  <div class="fl-list">
    <?php if (!$rows): ?><div class="fl-empty"><b>Aucune facture</b><?= array_filter($f) ? '<span>Essayez une autre recherche ou retirez un filtre.</span>' : '' ?></div><?php else: ?>
    <div class="fl-head" aria-hidden="true"><span>Client</span><span>Facture</span><span class="r">TTC</span><span class="r">Reste dû</span><span>Statut</span></div>
    <?php endif; ?>
    <?php foreach ($rows as $r):
      $late = invoice_is_late($r);
      $sc = $late ? ['label' => 'En retard · '.invoice_days_late($r).' j', 'color' => '#d70015'] : ($stCfg[$r['status']] ?? ['label' => (string)$r['status'], 'color' => '#8e8e93']);
      $open = in_array($r['status'], ['envoyee', 'validee'], true);
      $reste = $open ? (float)($r['remaining_ttc'] ?? $r['total_ttc']) : 0.0;
    ?>
    <a class="fl-row" href="<?= e(url_for('dispatcher/factures.php?id='.(int)$r['id'])) ?>">
      <span class="fl-c"><b><?= e(trim(($r['lastname'] ?? '').' '.($r['firstname'] ?? '')) ?: 'Client non lié') ?></b><small><?= e(mb_strimwidth((string)$r['label'], 0, 70, '…')) ?></small></span>
      <span class="fl-n"><b><?= e((string)($r['number'] ?: 'Brouillon')) ?></b><small><?= e(date('d/m/Y', strtotime((string)($r['issue_date'] ?: $r['created_at'])))) ?></small></span>
      <span class="fl-a"><?= e(money_fr((float)$r['total_ttc'])) ?></span>
      <span class="fl-d<?= $reste > 0 ? ' due' : '' ?>"><?= $reste > 0 ? e(money_fr($reste)) : '' ?></span>
      <span class="fl-s"><i style="background:<?= e($sc['color']) ?>"></i><?= e($sc['label']) ?></span>
      <span class="fl-chev" aria-hidden="true">›</span>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<style>
.fl { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; --l-in: #fff; --l-inb: #d2d2d7; max-width: 1200px; }
.fl-sum { display: grid; grid-template-columns: repeat(4, 1fr); background: var(--l-card); border-radius: 14px; margin-bottom: 1rem; overflow: hidden; }
.fl-sum > * { padding: .85rem 1.1rem; text-decoration: none; color: var(--l-t1); border-left: .5px solid var(--l-sep); }
.fl-sum > :first-child { border-left: none; } .fl-sum a:hover { background: var(--l-hover); }
.fl-sum b { display: block; font-size: 1.35rem; font-weight: 600; letter-spacing: -.01em; font-variant-numeric: tabular-nums; white-space: nowrap; } .fl-sum span { font-size: .8rem; color: var(--l-t2); }
.fl-sum .red b { color: #d70015; }
.fl-bar { display: flex; gap: .6rem; margin-bottom: .8rem; }
.fl-search { flex: 1; display: flex; align-items: center; gap: .45rem; background: var(--l-fill); border-radius: 10px; padding: 0 .7rem; color: var(--l-t3); min-width: 0; }
.fl-search svg { width: 16px; height: 16px; flex-shrink: 0; }
.fl-search input { flex: 1; min-width: 0; border: none; background: none; outline: none; font: inherit; font-size: .95rem; color: var(--l-t1); padding: .55rem 0; }
.fl-search:focus-within { box-shadow: 0 0 0 3px rgba(0,113,227,.25); }
.fl-fbtn { display: inline-flex; align-items: center; gap: .4rem; border: none; border-radius: 10px; background: var(--l-fill); color: var(--l-t1); font: inherit; font-size: .9rem; font-weight: 500; padding: 0 .85rem; cursor: pointer; }
.fl-fbtn svg { width: 16px; height: 16px; } .fl-fbtn.on { background: #1d1d1f; color: #fff; }
.fl-panel { background: var(--l-card); border-radius: 14px; padding: .9rem 1rem; margin-bottom: .8rem; display: grid; grid-template-columns: 1.3fr 1fr 1fr auto; gap: .7rem; align-items: end; }
.fl-panel[hidden] { display: none; }
.fl-panel label { display: flex; flex-direction: column; gap: .3rem; font-size: .78rem; font-weight: 500; color: var(--l-t2); min-width: 0; }
.fl-panel select, .fl-panel input { border: .5px solid var(--l-inb); border-radius: 10px; padding: .5rem .6rem; font: inherit; font-size: .9rem; background: var(--l-in); color: var(--l-t1); min-width: 0; }
.fl-panel-b { display: flex; gap: .5rem; }
.fl-vues { display: flex; gap: .4rem; overflow-x: auto; margin-bottom: .8rem; scrollbar-width: none; } .fl-vues::-webkit-scrollbar { display: none; }
.fl-vues a { padding: .38rem .8rem; border-radius: 99px; background: var(--l-fill); color: var(--l-t1); font-size: .86rem; font-weight: 500; text-decoration: none; white-space: nowrap; }
.fl-vues a.on { background: #1d1d1f; color: #fff; } .fl-vues a.fl-chip { background: rgba(0,113,227,.1); color: #0060c0; }
.fl-list { background: var(--l-card); border-radius: 14px; overflow: hidden; }
.fl-head, .fl-row { display: grid; grid-template-columns: minmax(0, 2.2fr) minmax(0, 1.1fr) minmax(0, .8fr) minmax(0, .8fr) minmax(0, 1.2fr) 12px; gap: 1rem; align-items: center; padding: .7rem 1.1rem; }
.fl-head { font-size: .76rem; font-weight: 600; color: var(--l-t2); border-bottom: .5px solid #d2d2d7; padding-top: .6rem; padding-bottom: .55rem; } .fl-head .r { text-align: right; }
.fl-row { color: var(--l-t1); text-decoration: none; font-size: .88rem; border-top: .5px solid var(--l-sep); }
.fl-head + .fl-row { border-top: none; }
.fl-row:hover { background: var(--l-hover); } .fl-row:focus-visible { outline: 2px solid #0071e3; outline-offset: -2px; }
.fl-row > span { min-width: 0; }
.fl-c b, .fl-n b { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .fl-n b { font-weight: 500; font-variant-numeric: tabular-nums; }
.fl-c small, .fl-n small { display: block; font-size: .78rem; color: var(--l-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fl-a, .fl-d { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; } .fl-d.due { color: #d70015; font-weight: 500; }
.fl-s { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; overflow: hidden; } .fl-s i { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.fl-chev { color: #c7c7cc; font-size: 1.2rem; line-height: 1; justify-self: end; }
.fl-empty { padding: 2.5rem 1rem; text-align: center; color: var(--l-t2); display: flex; flex-direction: column; gap: .3rem; } .fl-empty b { color: var(--l-t1); font-size: 1rem; } .fl-empty span { font-size: .88rem; }
@media (max-width: 768px) {
  .fl-pl { display: none; } .fl-fl { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); } .fl-fbtn { padding: 0 .75rem; }
  .fl-sum { grid-template-columns: 1fr 1fr; } .fl-sum > :nth-child(3) { border-left: none; } .fl-sum > :nth-child(n+3) { border-top: .5px solid var(--l-sep); }
  .fl-sum b { font-size: 1.15rem; }
  .fl-panel { grid-template-columns: 1fr 1fr; } .fl-panel label:first-child, .fl-panel-b { grid-column: 1 / -1; } .fl-panel-b { justify-content: flex-end; }
  .fl-head { display: none; }
  .fl-row { grid-template-columns: minmax(0, 1fr) auto 12px; grid-template-areas: "c a chev" "n d chev" "s s chev"; gap: .1rem .6rem; padding: .7rem .9rem; }
  .fl-c { grid-area: c; } .fl-c small { display: none; } .fl-a { grid-area: a; font-weight: 600; }
  .fl-n { grid-area: n; display: flex; gap: .4rem; } .fl-n b, .fl-n small { display: inline; font-size: .8rem; color: var(--l-t2); font-weight: 400; }
  .fl-d { grid-area: d; font-size: .8rem; } .fl-d.due::before { content: 'reste '; color: var(--l-t2); font-weight: 400; }
  .fl-s { grid-area: s; font-size: .82rem; } .fl-chev { grid-area: chev; align-self: center; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .fl { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; --l-in: #2c2c2e; --l-inb: #3a3a3c; }
  body.d-body:has(.fl), body.d-body:has(.fl) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.fl) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.fl) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.fl) .d-topbar-sub { color: #98989d; }
  body.d-body:has(.fl) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.fl) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.fl) .m-tab { color: #8e8e93; } body.d-body:has(.fl) .m-tab.on { color: #F5933B; }
  .fl-vues a.on, .fl-fbtn.on { background: #f5f5f7; color: #1d1d1f; } .fl-vues a.fl-chip { background: rgba(10,132,255,.2); color: #64b0ff; }
  .fl .d-btn:not(.d-btn--primary) { background: #2c2c2e; color: #f5f5f7; border-color: #3a3a3c; }
  .fl-chev { color: #48484a; } .fl-d.due, .fl-sum .red b { color: #ff6961; }
}
</style>
<?php
    require __DIR__.'/partials/footer.php';
    return;
}

/* ═════════════ Écran de validation ═════════════ */
$inv = invoice_by_id($invId);
if (!$inv) { flash('error', 'Facture introuvable.'); redirect_to('dispatcher/factures.php'); }
$iv = !empty($inv['intervention_id']) ? get_intervention_by_id((int)$inv['intervention_id']) : null;
$client = !empty($inv['client_id']) ? get_client_by_id((int)$inv['client_id']) : null;
$review = $iv ? review_latest((int)$iv['id']) : null;
$rv = $review['result'] ?? [];
$isDraft = $inv['status'] === 'brouillon';
$grid = price_grid_rows(true, (string)($iv['category'] ?? ''));
$reminders = invoice_reminders($invId);
$draftRem = $_SESSION['reminder_draft_'.$invId] ?? null;
$photos = $iv ? intervention_photo_paths($iv) : [];
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <a class="fac-back" href="<?= e(url_for('dispatcher/factures.php')) ?>"><span aria-hidden="true">‹</span> Factures</a>
    <div style="min-width:0;">
      <div class="d-topbar-title"><?= $isDraft ? 'Facture à valider' : 'Facture '.e((string)$inv['number']) ?></div>
      <div class="d-topbar-sub"><?= e(implode(' · ', array_filter([trim(($client['lastname'] ?? '').' '.($client['firstname'] ?? '')), (string)($iv['ref'] ?? ''), $stCfg[$inv['status']]['label'] ?? '']))) ?></div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <?php if ($iv): ?><a class="d-btn d-btn--sm" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$iv['id'])) ?>">Intervention</a><?php endif; ?>
  </div>
</div>

<div class="d-content">
  <?php if (!empty($inv['sync_error'])): ?><div class="d-flash" style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;">Pennylane : <?= e((string)$inv['sync_error']) ?></div><?php endif; ?>
  <?php if (pennylane_simulated()): ?><div class="d-flash" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;">Mode SIMULATION : rien n'est transmis à Pennylane et aucun e-mail de facture n'est envoyé au client.</div><?php endif; ?>

  <div class="fac-grid">
    <!-- Rapport -->
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Rapport du technicien</div><?php if ($iv): ?><span style="font-size:.8rem;color:var(--d-t2);"><?= e((string)($iv['tech_name'] ?? '')) ?></span><?php endif; ?></div>
      <div class="d-card-body" style="font-size:.88rem;">
        <?php if (!$iv): ?>
          <div style="color:var(--d-t2);">Facture importée de Pennylane, sans intervention liée.</div>
        <?php else: ?>
          <div class="d-info-row"><span class="d-info-label">Intervention</span><span class="d-info-value"><?= e(intervention_category_config()[$iv['category']]['label'] ?? '') ?> · <?= !empty($iv['tech_arrived_at']) ? e(date('d/m/Y H:i', strtotime((string)$iv['tech_arrived_at']))) : '' ?><?= !empty($iv['tech_close_time']) ? ' → '.e(substr((string)$iv['tech_close_time'], 0, 5)) : '' ?></span></div>
          <div class="d-info-row"><span class="d-info-label">Terminée</span><span class="d-info-value"><?= ($iv['tech_job_completed'] ?? null) === null ? '—' : ((int)$iv['tech_job_completed'] ? 'Oui' : 'Non : '.e((string)$iv['tech_incomplete_reason'])) ?></span></div>
          <?php if (!empty($iv['tech_diagnostic'])): ?><div class="d-label" style="margin-top:.6rem;">Diagnostic</div><div class="fac-text"><?= nl2br(e((string)$iv['tech_diagnostic'])) ?></div><?php endif; ?>
          <?php if (!empty($iv['tech_report'])): ?><div class="d-label" style="margin-top:.6rem;">Travaux réalisés</div><div class="fac-text"><?= nl2br(e((string)$iv['tech_report'])) ?></div><?php endif; ?>
          <?php $decl = tech_report_pricing($iv, $client); if ($decl['lines']): ?>
            <div class="d-label" style="margin-top:.6rem;">Déclaré et signé sur place</div>
            <?php foreach ($decl['lines'] as $l): ?><div class="d-info-row"><span><?= e($l['label']) ?><?= $l['unit'] !== 'pourcent' ? ' × '.e(rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ',')) : '' ?></span><span class="d-info-value"><?= e(money_fr((float)$l['total_ht'])) ?> HT</span></div><?php endforeach; ?>
            <div class="d-info-row"><b>Total</b><b class="d-info-value"><?= e(money_fr($decl['total_ttc'])) ?> TTC</b></div>
          <?php endif; ?>
          <?php if ($photos): ?>
            <div class="d-label" style="margin-top:.6rem;">Photos (<?= count($photos) ?>)</div>
            <div style="display:flex;gap:.4rem;flex-wrap:wrap;"><?php foreach (array_slice($photos, 0, 8) as $p): ?><a href="<?= e(asset_url($p)) ?>" target="_blank" rel="noopener"><img src="<?= e(asset_url($p)) ?>" alt="" style="width:78px;height:78px;object-fit:cover;border-radius:6px;border:1px solid var(--d-border);" loading="lazy"></a><?php endforeach; ?></div>
          <?php endif; ?>
          <?php if (!empty($iv['client_signature'])): ?>
            <div class="d-label" style="margin-top:.6rem;">Signature du client<?= !empty($iv['tech_client_name']) ? ' : '.e((string)$iv['tech_client_name']) : '' ?></div>
            <img src="<?= e((string)$iv['client_signature']) ?>" alt="Signature" style="height:70px;background:#fff;border:1px solid var(--d-border);border-radius:6px;">
          <?php endif; ?>
          <?php if ($review): ?>
            <div class="d-label" style="margin-top:.8rem;">Relecture <?= $review['source'] === 'claude' ? 'par Claude' : '(contrôles standard)' ?></div>
            <?php foreach ((array)($rv['inconsistencies'] ?? []) as $it): ?><div style="color:#92400e;font-size:.84rem;">• <?= e((string)$it) ?></div><?php endforeach; ?>
            <?php if ($review['source'] === 'claude' && !empty($rv['lines']) && $isDraft): ?>
              <div style="font-size:.84rem;margin-top:.4rem;">Proposition : <?= e(implode(', ', array_map(static fn($l) => $l['code'].' ×'.rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ','), $rv['lines']))) ?> → <?= e(money_fr((float)($rv['proposed_total_ttc'] ?? 0))) ?> TTC</div>
              <form method="post" style="margin-top:.4rem;" onsubmit="return confirm('Remplacer les lignes du brouillon par la proposition de Claude ?');">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>">
                <button type="submit" name="action" value="apply_claude" class="d-btn d-btn--sm">Appliquer la proposition de Claude</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Facture -->
    <div>
      <form method="post" class="d-card" id="fac-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>">
        <div class="d-card-head"><div class="d-card-title">Facture</div><span style="font-size:.8rem;color:var(--d-t2);"><?= !empty($inv['pennylane_id']) ? 'Pennylane n° '.e((string)$inv['pennylane_id']) : 'Pas encore dans Pennylane' ?></span></div>
        <div class="d-card-body">
          <div class="d-field"><label for="summary">Description pour le client</label>
            <textarea id="summary" name="summary" rows="10" maxlength="5000" <?= $isDraft ? '' : 'readonly' ?>><?= e((string)$inv['summary']) ?></textarea>
            <?php $rapportTxt = ''; if ($isDraft && !empty($inv['intervention_id'])) { $ivTxt = db_fetch('SELECT * FROM interventions WHERE id = ?', [(int)$inv['intervention_id']]); $rapportTxt = $ivTxt ? invoice_description($ivTxt) : ''; } ?>
            <?php if ($rapportTxt !== ''): ?><button type="button" class="d-btn d-btn--sm" style="margin-top:.4rem;" data-texte="<?= e($rapportTxt) ?>" onclick="document.getElementById('summary').value=this.dataset.texte">Reprendre le texte du rapport</button><?php endif; ?>
            <?php if ($isDraft): ?><small style="display:block;margin-top:.35rem;color:var(--d-t2);">Le client lit ce texte sur la facture. Relisez-le, puis enregistrez le brouillon.</small><?php endif; ?></div>
          <table class="d-table fac-lines" style="font-size:.85rem;">
            <thead><tr><th>Désignation</th><th style="width:70px;">Qté</th><th style="width:95px;text-align:right;">P.U. HT</th><th style="width:95px;text-align:right;">Total HT</th></tr></thead>
            <tbody id="fac-body">
            <?php
            $editLines = $inv['lines'];
            if ($isDraft) { $editLines[] = ['code' => '', 'qty' => 1, 'free' => false, 'label' => '', 'unit' => '', 'unit_price_ht' => 0, 'total_ht' => 0, '_new' => true]; $editLines[] = ['code' => '', 'qty' => 1, 'free' => true, 'label' => '', 'unit' => 'unite', 'unit_price_ht' => 0, 'total_ht' => 0, '_new' => true]; }
            foreach ($editLines as $l):
              $isPct = ($l['unit'] ?? '') === 'pourcent';
              $kind = !empty($l['free']) ? 'free' : 'grid'; ?>
              <tr class="<?= !empty($l['_new']) ? 'fac-new' : '' ?>">
                <td>
                  <?php if (!$isDraft): ?>
                    <?= e((string)$l['label']) ?>
                  <?php else: ?>
                    <input type="hidden" name="l_kind[]" value="<?= $kind ?>">
                    <?php if ($kind === 'grid'): ?>
                      <select name="l_code[]" style="width:100%;"><option value=""><?= !empty($l['_new']) ? 'Ajouter une prestation de la grille…' : 'Choisir…' ?></option>
                        <?php foreach ($grid as $g): ?><option value="<?= e($g['code']) ?>" <?= ($l['code'] ?? '') === $g['code'] ? 'selected' : '' ?>><?= e($g['label']) ?></option><?php endforeach; ?></select>
                      <input type="hidden" name="l_label[]" value=""><input type="hidden" name="l_price[]" value="">
                    <?php else: ?>
                      <input type="hidden" name="l_code[]" value="">
                      <input name="l_label[]" value="<?= e((string)$l['label']) ?>" placeholder="Ajouter une ligne libre (matériel hors grille)" style="width:100%;">
                    <?php endif; ?>
                  <?php endif; ?>
                  <?php if (!empty($l['free']) && empty($l['_new'])): ?><span class="fac-tag">hors grille</span><?php endif; ?>
                </td>
                <td><?php if ($isDraft && !$isPct): ?><input name="l_qty[]" inputmode="decimal" value="<?= e(rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ',')) ?>" style="width:100%;"><?php elseif ($isDraft): ?><input type="hidden" name="l_qty[]" value="1">—<?php else: ?><?= $isPct ? '' : e(rtrim(rtrim(number_format((float)$l['qty'], 2, ',', ''), '0'), ',')) ?><?php endif; ?></td>
                <td style="text-align:right;"><?php if ($isDraft && $kind === 'free'): ?><input name="l_price[]" inputmode="decimal" value="<?= !empty($l['_new']) ? '' : e(number_format((float)$l['unit_price_ht'], 2, ',', '')) ?>" style="width:100%;text-align:right;" placeholder="0,00"><?php else: ?><?= $isPct || !empty($l['_new']) ? '' : e(money_fr((float)$l['unit_price_ht'])) ?><?php endif; ?></td>
                <td style="text-align:right;white-space:nowrap;"><?= !empty($l['_new']) ? '' : e(money_fr((float)$l['total_ht'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr><td colspan="3" style="text-align:right;">Total HT</td><td style="text-align:right;"><?= e(money_fr((float)$inv['total_ht'])) ?></td></tr>
              <tr><td colspan="3" style="text-align:right;">TVA
                <?php if ($isDraft): ?><select name="vat_rate"><?php foreach ([10.0, 20.0, 5.5] as $vr): ?><option value="<?= $vr ?>" <?= abs((float)$inv['vat_rate'] - $vr) < .01 ? 'selected' : '' ?>><?= str_replace('.', ',', (string)$vr) ?> %</option><?php endforeach; ?></select>
                <?php else: ?><?= e(rtrim(rtrim(number_format((float)$inv['vat_rate'], 1, ',', ''), '0'), ',')) ?> %<?php endif; ?></td>
                <td style="text-align:right;"><?= e(money_fr((float)$inv['total_tva'])) ?></td></tr>
              <tr><td colspan="3" style="text-align:right;font-weight:700;">Total TTC</td><td style="text-align:right;font-weight:800;font-size:1rem;"><?= e(money_fr((float)$inv['total_ttc'])) ?></td></tr>
            </tfoot>
          </table>
          <?php if ($isDraft): ?>
            <div style="font-size:.78rem;color:var(--d-t3);margin:.4rem 0 .7rem;">Les prix des prestations viennent de la grille tarifaire ; les totaux sont recalculés à l'enregistrement. TVA 10 % : particulier, logement de plus de 2 ans.</div>
            <button type="submit" name="action" value="save" class="d-btn">Enregistrer et recalculer</button>
          <?php endif; ?>
        </div>
      </form>

      <?php if (in_array($inv['status'], ['brouillon', 'validee'], true)): ?>
      <form method="post" class="d-card" style="margin-top:1rem;" onsubmit="return confirm('Valider définitivement cette facture de ' + <?= e(json_encode(money_fr((float)$inv['total_ttc']))) ?> + ' TTC et l\'envoyer à ' + this.email.value + ' ?\n\nUne facture validée reçoit un numéro définitif et ne peut plus être modifiée.');">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>"><input type="hidden" name="action" value="send">
        <div class="d-card-body">
          <div class="d-field"><label class="req" for="em">E-mail du client</label><input id="em" type="email" name="email" required value="<?= e((string)($client['email'] ?? '')) ?>"></div>
          <button type="submit" class="d-btn d-btn--primary d-btn--lg" style="width:100%;justify-content:center;"><?= $inv['status'] === 'validee' ? 'Envoyer la facture' : 'Valider et envoyer' ?> · <?= e(money_fr((float)$inv['total_ttc'])) ?> TTC</button>
          <div style="font-size:.78rem;color:var(--d-t3);margin-top:.4rem;">Finalisation et envoi par Pennylane ; une copie est adressée au technicien.</div>
        </div>
      </form>
      <?php endif; ?>

      <?php if (in_array($inv['status'], ['validee', 'envoyee', 'payee'], true)): ?>
      <div class="d-card" style="margin-top:1rem;">
        <div class="d-card-body">
          <div class="d-info-row"><span class="d-info-label">Numéro</span><span class="d-info-value"><?= e((string)$inv['number']) ?></span></div>
          <div class="d-info-row"><span class="d-info-label">Date / échéance</span><span class="d-info-value"><?= $inv['issue_date'] ? e(date('d/m/Y', strtotime((string)$inv['issue_date']))) : '—' ?> / <?= $inv['due_date'] ? e(date('d/m/Y', strtotime((string)$inv['due_date']))) : '—' ?></span></div>
          <?php if (!empty($inv['sent_at'])): ?><div class="d-info-row"><span class="d-info-label">Envoyée le</span><span class="d-info-value"><?= e(date('d/m/Y H:i', strtotime((string)$inv['sent_at']))) ?></span></div><?php endif; ?>
          <div class="d-info-row"><span class="d-info-label">Reste dû</span><span class="d-info-value"><b><?= e(money_fr($inv['status'] === 'payee' ? 0 : (float)($inv['remaining_ttc'] ?? $inv['total_ttc']))) ?></b><?= invoice_is_late($inv) ? ' · '.invoice_days_late($inv).' j de retard' : '' ?></span></div>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.7rem;">
            <?php if (!empty($inv['pdf_url']) && !str_contains((string)$inv['pdf_url'], 'example.')): ?><a class="d-btn d-btn--sm" href="<?= e((string)$inv['pdf_url']) ?>" target="_blank" rel="noopener">PDF (Pennylane)</a><?php endif; ?>
            <?php if (!empty($inv['pennylane_id']) && !pennylane_simulated()): ?>
              <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>"><button type="submit" name="action" value="pl_refresh" class="d-btn d-btn--sm">Actualiser depuis Pennylane</button></form>
            <?php endif; ?>
            <?php if (in_array($inv['status'], ['validee', 'envoyee'], true)): ?>
              <form method="post"><input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>"><button type="submit" name="action" value="paid" class="d-btn d-btn--sm d-btn--success">Marquer payée…</button></form>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($_GET['confirmer_paiement']) && in_array($inv['status'], ['validee', 'envoyee'], true)): ?>
      <form method="post" class="d-card" id="paiement" style="margin-top:1rem;border:2px solid #16a34a;">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>">
        <input type="hidden" name="action" value="paid"><input type="hidden" name="confirm" value="1">
        <div class="d-card-head"><div class="d-card-title">Confirmer le paiement</div></div>
        <div class="d-card-body">
          <p style="margin:0 0 .6rem;">Vous allez marquer comme <b>entièrement payée</b> la facture <b><?= e((string)$inv['number']) ?></b>
            de <b><?= e(trim(($client['lastname'] ?? '').' '.($client['firstname'] ?? ''))) ?: 'ce client' ?></b>,
            reste dû <b><?= e(money_fr((float)($inv['remaining_ttc'] ?? $inv['total_ttc']))) ?></b>.</p>
          <p style="margin:0 0 .8rem;font-size:.86rem;color:var(--d-t2);">L'information est transmise à Pennylane<?= pennylane_simulated() ? ' (ici en SIMULATION : rien n\'est transmis)' : '' ?> et le dossier d'intervention est clôturé. À utiliser seulement si l'argent est réellement encaissé (espèces, chèque, virement reçu).</p>
          <div style="display:flex;gap:.5rem;">
            <button type="submit" class="d-btn d-btn--success">Oui, le paiement est encaissé</button>
            <a class="d-btn d-btn--ghost" href="<?= e(url_for('dispatcher/factures.php?id='.$invId)) ?>">Annuler</a>
          </div>
        </div>
      </form>
      <?php endif; ?>

      <?php if (in_array($inv['status'], ['envoyee', 'validee'], true)): ?>
      <div class="d-card" id="relance" style="margin-top:1rem;">
        <div class="d-card-head"><div class="d-card-title">Relances</div><span style="font-size:.8rem;color:var(--d-t2);"><?= count($reminders) ? count($reminders).' envoyée'.(count($reminders) > 1 ? 's' : '') : 'aucune' ?></span></div>
        <div class="d-card-body">
          <?php foreach ($reminders as $rm): ?>
            <div style="font-size:.84rem;margin-bottom:.35rem;">Relance <?= (int)$rm['level'] ?> · <?= e(date('d/m/Y à H:i', strtotime((string)$rm['sent_at']))) ?> · <?= e((string)$rm['recipient']) ?></div>
          <?php endforeach; ?>
          <?php if ($draftRem): ?>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>"><input type="hidden" name="action" value="reminder_send">
              <input type="hidden" name="source" value="<?= e((string)$draftRem['source']) ?>">
              <div style="font-size:.78rem;color:var(--d-t2);margin-bottom:.4rem;"><?= $draftRem['source'] === 'claude' ? 'Rédigée par Claude' : 'Modèle standard' ?>. Relisez avant d'envoyer ; {{client}} sera remplacé par le nom du client.</div>
              <div class="d-field"><label class="req" for="rto">Destinataire</label><input id="rto" type="email" name="to" required value="<?= e((string)($client['email'] ?? '')) ?>"></div>
              <div class="d-field"><label class="req" for="rsub">Objet</label><input id="rsub" name="subject" required value="<?= e((string)$draftRem['subject']) ?>"></div>
              <div class="d-field"><label class="req" for="rbody">Message</label><textarea id="rbody" name="body" rows="9" required><?= e((string)$draftRem['body']) ?></textarea></div>
              <button type="submit" class="d-btn d-btn--primary" onclick="return confirm('Envoyer cette relance au client ?');">Envoyer la relance</button>
            </form>
          <?php else: ?>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="id" value="<?= $invId ?>"><input type="hidden" name="action" value="reminder_draft">
              <button type="submit" class="d-btn d-btn--sm" onclick="this.textContent='Rédaction…';">Préparer une relance<?= claude_is_configured() ? ' avec Claude' : '' ?></button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<style>
.fac-back { color: #0066cc; text-decoration: none; font-size: .95rem; font-weight: 500; white-space: nowrap; } .fac-back span { font-size: 1.3rem; line-height: 0; vertical-align: -.08em; }
.fac-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr); gap: 1rem; align-items: start; }
.fac-grid .d-card { overflow-x: auto; }
@media (max-width: 1000px) { .fac-grid { grid-template-columns: minmax(0, 1fr); } }
.fac-text { background: var(--d-card-2); border-radius: 10px; padding: .6rem .75rem; line-height: 1.55; }
.fac-lines input, .fac-lines select { padding: .4rem .5rem; border: .5px solid var(--d-border-2); border-radius: 8px; font: inherit; font-size: .84rem; background: #fff; }
.fac-new td { background: var(--d-card-2); }
.fac-tag { font-size: .7rem; background: #fff4e5; color: #b25000; border-radius: 99px; padding: .05rem .45rem; margin-left: .3rem; }
@media (max-width: 768px) { .fac-back + div .d-topbar-title { font-size: 1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .fac-back + div .d-topbar-sub { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .fac-lines { min-width: 520px; } .fac-grid .d-info-row { flex-wrap: wrap; gap: .2rem .6rem; } }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
