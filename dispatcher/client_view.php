<?php
declare(strict_types=1);
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { require_once __DIR__.'/../includes/bootstrap.php'; redirect_to('dispatcher/clients.php'); }

$pageTitle = 'Fiche client';
$dispSection = 'clients';
require __DIR__.'/partials/header.php';

$client = get_client_by_id($id);
if (!$client) {
    flash('error', 'Client introuvable.');
    redirect_to('dispatcher/clients.php');
}

// Handle POST: update client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    verify_csrf();
    $data = [
        'lastname'    => trim((string)($_POST['lastname']    ?? '')),
        'firstname'   => trim((string)($_POST['firstname']   ?? '')),
        'phone'       => trim((string)($_POST['phone']       ?? '')),
        'email'       => trim((string)($_POST['email']       ?? '')),
        'address'     => trim((string)($_POST['address']     ?? '')),
        'postal_code' => trim((string)($_POST['postal_code'] ?? '')),
        'city'        => trim((string)($_POST['city']        ?? '')),
        'floor'       => trim((string)($_POST['floor']       ?? '')),
        'digicode'    => trim((string)($_POST['digicode']    ?? '')),
        'access_info' => trim((string)($_POST['access_info'] ?? '')),
        'notes'       => trim((string)($_POST['notes']       ?? '')),
    ];
    if ($data['lastname'] === '' || $data['phone'] === '') {
        flash('error', 'Le nom et le téléphone sont obligatoires.');
    } else {
        update_client($id, $data);
        try { saisie_apprendre(['firstname' => $data['firstname'] ?? '', 'lastname' => $data['lastname'], 'address' => $data['address'] ?? '', 'postal' => $data['postal_code'] ?? '']); } catch (Throwable $e) {}
        flash('success', 'Fiche client mise à jour.');
        redirect_to('dispatcher/client_view.php?id=' . $id);
    }
    $client = array_merge($client, $data);
}

// Note datée (historique des échanges avec le client)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_note') {
    verify_csrf();
    if (client_add_note($id, (string)($_POST['note'] ?? ''), $disp)) flash('success', 'Note ajoutée.');
    redirect_to('dispatcher/client_view.php?id='.$id.'#notes');
}

$interventions = get_client_interventions($id);
$fin = client_finance($id);
$clientNotes = client_notes($id);
$clientDevis = [];
try { devis_table(); $clientDevis = db_fetch_all('SELECT * FROM devis WHERE client_id = ? ORDER BY id DESC', [$id]); } catch (Throwable $e) {}
$categoryConfig = intervention_category_config();
$statusConfig   = intervention_status_config();

// Stats
$totalInterventions = count($interventions);
$totalAmount = 0.0;
$firstDate = null;
$lastDate  = null;
foreach ($interventions as $interv) {
    if (!empty($interv['amount_ttc'])) $totalAmount += (float)$interv['amount_ttc'];
    $d = $interv['scheduled_date'] ?? ($interv['created_at'] ? substr($interv['created_at'], 0, 10) : null);
    if ($d) {
        if ($firstDate === null || $d < $firstDate) $firstDate = $d;
        if ($lastDate  === null || $d > $lastDate)  $lastDate  = $d;
    }
}

$fullName = trim(($client['lastname'] ?? '').' '.($client['firstname'] ?? '')) ?: 'Client';
$phone    = trim((string)($client['phone'] ?? ''));
$tel      = preg_replace('/[^0-9+]/', '', $phone);
$adresse  = implode(', ', array_filter([trim((string)($client['address'] ?? '')), trim(($client['postal_code'] ?? '').' '.($client['city'] ?? ''))]));
$sous     = array_filter([($client['client_type'] ?? '') !== '' ? ucfirst((string)$client['client_type']) : '', cl_depuis($client['created_at'] ?? null), !empty($client['pennylane_customer_id']) ? 'Lié à Pennylane' : '']);
$jAttrCall = 'data-j-client="'.$id.'" data-j-name="'.e($fullName).'" data-j-sms="'.e(sms_templates_for(null)['rappel'][1]).'"';
$today = date('Y-m-d');
$ico = static fn(string $d): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
// Lignes de la fiche : seules les informations remplies s'affichent.
$infos = array_filter([
    ['Téléphone', $phone !== '' ? '<a href="tel:'.e($tel).'" '.$jAttrCall.'>'.e(cl_tel($phone)).'</a>' : ''],
    ['E-mail', !empty($client['email']) ? '<a href="mailto:'.e((string)$client['email']).'">'.e((string)$client['email']).'</a>' : ''],
    ['Adresse', $adresse !== '' ? e($adresse) : ''],
    ['Étage, bâtiment', e(trim((string)($client['floor'] ?? '')))],
    ['Digicode', e(trim((string)($client['digicode'] ?? '')))],
    ['Accès', e(trim((string)($client['access_info'] ?? '')))],
    ['Notes internes', nl2br(e(trim((string)($client['notes'] ?? ''))))],
], static fn($r) => $r[1] !== '');
?>

<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <a class="cv-back" href="<?= e(url_for('dispatcher/clients.php')) ?>"><span aria-hidden="true">‹</span> Clients</a>
  </div>
  <div class="d-topbar-actions">
    <button type="button" onclick="toggleEdit()" id="btn-edit" class="d-btn d-btn--sm">Modifier</button>
    <a href="<?= e(url_for('dispatcher/intervention_new.php?client_id='.$id)) ?>" class="d-btn d-btn--primary d-btn--sm cv-new">Nouvelle intervention</a>
  </div>
</div>

<div class="d-content cv">
  <div class="cv-grid">
    <div class="cv-side">
      <section class="cv-card cv-hero">
        <span class="cv-av" aria-hidden="true"><?= e(cl_initiales($client['lastname'] ?? '', $client['firstname'] ?? '')) ?></span>
        <h1><?= e($fullName) ?></h1>
        <?php if ($sous): ?><p><?= e(implode(' · ', $sous)) ?></p><?php endif; ?>
        <?php if ($fin['bad_payer']): ?><div class="cv-warn"><?= client_bad_payer_badge($id) ?></div><?php endif; ?>
        <div class="cv-acts">
          <a <?= $tel !== '' ? 'href="tel:'.e($tel).'" '.$jAttrCall : 'aria-disabled="true"' ?>><?= $ico('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>') ?>Appeler</a>
          <a <?= $tel !== '' ? 'href="sms:'.e($tel).'"' : 'aria-disabled="true"' ?>><?= $ico('<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/>') ?>SMS</a>
          <a <?= !empty($client['email']) ? 'href="mailto:'.e((string)$client['email']).'"' : 'aria-disabled="true"' ?>><?= $ico('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>') ?>E-mail</a>
          <a <?= $adresse !== '' ? 'href="https://www.google.com/maps/dir/?api=1&amp;destination='.e(rawurlencode($adresse)).'" target="_blank" rel="noopener"' : 'aria-disabled="true"' ?>><?= $ico('<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>') ?>Itinéraire</a>
        </div>
      </section>

      <section class="cv-card" id="fiche">
        <div id="client-view">
          <?php if (!$infos): ?><p class="cv-none">Aucune coordonnée en plus du nom.</p><?php endif; ?>
          <?php foreach ($infos as [$label, $val]): ?>
            <div class="cv-info"><span><?= e($label) ?></span><div><?= $val ?></div></div>
          <?php endforeach; ?>
        </div>
        <form method="post" id="form-edit" class="cv-form" hidden>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label><span>Nom</span><input type="text" name="lastname" data-saisie="nom" required value="<?= e($client['lastname'] ?? '') ?>"></label>
          <label><span>Prénom</span><input type="text" name="firstname" data-saisie="prenom" value="<?= e($client['firstname'] ?? '') ?>"></label>
          <label><span>Téléphone</span><input type="tel" name="phone" required value="<?= e($client['phone'] ?? '') ?>"></label>
          <label><span>E-mail</span><input type="email" name="email" value="<?= e($client['email'] ?? '') ?>"></label>
          <label class="cv-w2"><span>Adresse</span><input type="text" name="address" data-saisie="adresse" data-saisie-cp="cv-postal" value="<?= e($client['address'] ?? '') ?>"></label>
          <label><span>Code postal</span><input type="text" name="postal_code" id="cv-postal" inputmode="numeric" maxlength="5" data-cp-city="cv-city" data-cp-api="<?= e(url_for('dispatcher/api.php')) ?>" value="<?= e($client['postal_code'] ?? '') ?>"></label>
          <label><span>Ville</span><input type="text" name="city" id="cv-city" data-cp-postal="cv-postal" value="<?= e($client['city'] ?? '') ?>"></label>
          <label><span>Étage, bâtiment</span><input type="text" name="floor" value="<?= e($client['floor'] ?? '') ?>"></label>
          <label><span>Digicode</span><input type="text" name="digicode" value="<?= e($client['digicode'] ?? '') ?>"></label>
          <label class="cv-w2"><span>Accès</span><input type="text" name="access_info" value="<?= e($client['access_info'] ?? '') ?>"></label>
          <label class="cv-w2"><span>Notes internes</span><textarea name="notes" rows="3"><?= e($client['notes'] ?? '') ?></textarea></label>
          <div class="cv-w2 cv-form-b"><button type="button" onclick="toggleEdit()" class="d-btn d-btn--sm">Annuler</button><button type="submit" class="d-btn d-btn--primary d-btn--sm">Enregistrer</button></div>
        </form>
      </section>

      <section class="cv-card cv-stats" aria-label="En bref">
        <div><b><?= $totalInterventions ?></b><span>intervention<?= $totalInterventions > 1 ? 's' : '' ?></span></div>
        <div><b><?= e(money_fr((float)$fin['billed'])) ?></b><span>facturé TTC</span></div>
        <div><b><?= $lastDate ? e(date('d/m/Y', strtotime($lastDate))) : '-' ?></b><span>dernière</span></div>
      </section>
    </div>

    <div class="cv-main">
      <section class="cv-card cv-pad0" id="interventions">
        <div class="cv-h"><h2>Interventions</h2><a href="<?= e(url_for('dispatcher/intervention_new.php?client_id='.$id)) ?>">Nouvelle</a></div>
        <?php if (!$interventions): ?><p class="cv-none cv-in">Aucune intervention pour ce client.</p><?php endif; ?>
        <?php foreach ($interventions as $ivN => $iv):
          $cat = $categoryConfig[$iv['category'] ?? ''] ?? null;
          $st  = $statusConfig[$iv['status'] ?? ''] ?? ['label' => (string)($iv['status'] ?? ''), 'color' => '#8e8e93'];
        ?>
        <a class="cv-row<?= $ivN >= 8 ? ' cv-more' : '' ?>" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$iv['id'])) ?>"<?= $ivN >= 8 ? ' hidden' : '' ?>>
          <span class="cv-r1"><b><?php if (!empty($iv['urgency'])): ?><i class="cv-urg" title="Urgente"></i><?php endif; ?><?php if ($cat): ?><i class="cv-dot" style="background:<?= e($cat['color']) ?>"></i><?= e($cat['label']) ?><?php endif; ?><?= !empty($iv['type_label']) ? ($cat ? ' · ' : '').e((string)$iv['type_label']) : '' ?></b>
            <small><?= e(implode(' · ', array_filter([(string)($iv['ref'] ?? ''), ivl_date_label($iv['scheduled_date'] ?? null, $iv['scheduled_time'] ?? null, $today), (string)($iv['tech_name'] ?? '')]))) ?></small></span>
          <span class="cv-r2"><span class="cv-st"><i style="background:<?= e($st['color']) ?>"></i><?= e($st['label']) ?></span><?php if (!empty($iv['amount_ttc'])): ?><small><?= e(money_fr((float)$iv['amount_ttc'])) ?></small><?php endif; ?></span>
          <span class="cv-chev" aria-hidden="true">›</span>
        </a>
        <?php endforeach; ?>
        <?php if ($totalInterventions > 8): ?><button type="button" class="cv-all" onclick="document.querySelectorAll('.cv-more').forEach(function (r) { r.hidden = false; }); this.remove();">Afficher les <?= $totalInterventions - 8 ?> autres</button><?php endif; ?>
      </section>

      <div class="cv-journal"><?php $jClient = (int)$id; $jIv = null; $jQuote = null; $jName = $fullName; $jSms = sms_templates_for(null)['rappel'][1]; require __DIR__.'/partials/journal_card.php'; ?></div>

      <section class="cv-card" id="notes">
        <div class="cv-h cv-h-in"><h2>Notes</h2></div>
        <form method="post" class="cv-note">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_note">
          <textarea name="note" rows="2" required placeholder="Ajouter une note : appel, promesse de paiement, préférence…" aria-label="Nouvelle note"></textarea>
          <button type="submit" class="d-btn d-btn--sm">Ajouter</button>
        </form>
        <?php foreach ($clientNotes as $n): ?>
          <div class="cv-n"><p><?= nl2br(e((string)$n['body'])) ?></p><small><?= e(date('d/m/Y à H:i', strtotime((string)$n['created_at']))) ?> · <?= e((string)$n['author_name']) ?></small></div>
        <?php endforeach; ?>
      </section>

      <section class="cv-card" id="finances">
        <div class="cv-h cv-h-in"><h2>Paiements</h2><?= client_bad_payer_badge($id, false) ?></div>
        <div class="cv-money">
          <?php foreach ([['Facturé', $fin['billed'], ''], ['Encaissé', $fin['paid'], ''], ['Reste dû', $fin['due'], $fin['due'] > 0 ? 'red' : ''], ['En retard', $fin['late_amount'], $fin['late_amount'] > 0 ? 'red' : '']] as [$l, $v, $cls]): ?>
            <div class="<?= $cls ?>"><b><?= e(money_fr((float)$v)) ?></b><span><?= e($l) ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php if ($fin['bad_payer']): ?><p class="cv-alert">À surveiller : <?= e(implode(', ', $fin['bad_reasons'])) ?>. Demandez un acompte ou un paiement sur place avant d'intervenir.</p><?php endif; ?>
        <?php if (!$fin['invoices']): ?><p class="cv-none">Aucune facture pour ce client.</p><?php endif; ?>
        <?php foreach (array_slice($fin['invoices'], 0, 15) as $in): $open = in_array($in['status'], ['envoyee', 'validee'], true); ?>
          <a class="cv-row cv-row-in" href="<?= e(url_for('dispatcher/factures.php?id='.(int)$in['id'])) ?>">
            <span class="cv-r1"><b>Facture <?= e((string)($in['number'] ?: 'sans numéro')) ?></b><small><?= e(date('d/m/Y', strtotime((string)($in['issue_date'] ?: $in['created_at'])))) ?></small></span>
            <span class="cv-r2"><span><?= e(money_fr((float)$in['total_ttc'])) ?></span><small><?= $open && (float)($in['remaining_ttc'] ?? $in['total_ttc']) > 0 ? 'reste '.e(money_fr((float)($in['remaining_ttc'] ?? $in['total_ttc']))) : '' ?></small><?= invoice_badge($in) ?></span>
            <span class="cv-chev" aria-hidden="true">›</span>
          </a>
        <?php endforeach; ?>
      </section>

      <?php
      $docs = [];
      foreach ($clientDevis as $dv) {
          $docs[] = ['date' => $dv['created_at'], 'label' => 'Devis '.$dv['number'], 'sub' => money_fr((float)$dv['total_ttc']).' TTC', 'badge' => devis_badge((string)$dv['status']), 'url' => url_for('dispatcher/devis_pdf.php?id='.(int)$dv['id'])];
          if (!empty($dv['signed_pdf_path'])) $docs[] = ['date' => $dv['signed_at'], 'label' => 'Devis '.$dv['number'].' signé', 'sub' => '', 'badge' => '', 'url' => url_for('dispatcher/devis_pdf.php?signed=1&id='.(int)$dv['id'])];
      }
      foreach ($fin['invoices'] as $in) if (!empty($in['number'])) $docs[] = ['date' => $in['issue_date'] ?: $in['created_at'], 'label' => 'Facture '.$in['number'], 'sub' => '', 'badge' => '', 'url' => url_for('dispatcher/factures.php?id='.(int)$in['id'])];
      foreach ($interventions as $ivx) if (in_array($ivx['status'] ?? '', wf_field_done(), true)) $docs[] = ['date' => $ivx['tech_completed_at'] ?? $ivx['created_at'], 'label' => 'Rapport '.($ivx['ref'] ?? ''), 'sub' => '', 'badge' => '', 'url' => url_for('dispatcher/rapport_pdf.php?id='.(int)$ivx['id'])];
      usort($docs, static fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
      ?>
      <section class="cv-card cv-pad0" id="documents">
        <div class="cv-h"><h2>Documents</h2><span class="cv-count"><?= count($docs) ?></span></div>
        <?php if (!$docs): ?><p class="cv-none cv-in">Aucun document.</p><?php endif; ?>
        <?php foreach (array_slice($docs, 0, 30) as $doc): ?>
          <a class="cv-row" href="<?= e($doc['url']) ?>" target="_blank" rel="noopener">
            <span class="cv-r1"><b><?= e($doc['label']) ?></b><small><?= e(implode(' · ', array_filter([$doc['date'] ? date('d/m/Y', strtotime((string)$doc['date'])) : '', $doc['sub']]))) ?></small></span>
            <span class="cv-r2"><?= $doc['badge'] ?></span>
            <span class="cv-chev" aria-hidden="true">›</span>
          </a>
        <?php endforeach; ?>
      </section>
    </div>
  </div>
</div>

<script>
function toggleEdit() {
  var view = document.getElementById('client-view'), form = document.getElementById('form-edit'), btn = document.getElementById('btn-edit');
  var edit = form.hidden;
  form.hidden = !edit; view.hidden = edit; btn.textContent = edit ? 'Annuler' : 'Modifier';
  if (edit) { document.getElementById('fiche').scrollIntoView({ block: 'start', behavior: 'smooth' }); form.querySelector('input[name="lastname"]').focus(); }
}
</script>

<style>
.cv { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; --l-in: #fff; --l-inb: #d2d2d7; --l-link: #0066cc; max-width: 1200px; }
.cv-back { color: #0066cc; text-decoration: none; font-size: .95rem; font-weight: 500; white-space: nowrap; } .cv-back span { font-size: 1.3rem; line-height: 0; vertical-align: -.08em; margin-right: .1rem; }
.cv-grid { display: grid; grid-template-columns: minmax(0, 340px) minmax(0, 1fr); gap: 1.25rem; align-items: start; }
.cv-side, .cv-main { display: flex; flex-direction: column; gap: 1rem; min-width: 0; }
.cv-card { background: var(--l-card); border-radius: 14px; padding: 1rem 1.1rem; color: var(--l-t1); }
.cv-pad0 { padding: 0; overflow: hidden; }
.cv-hero { text-align: center; padding: 1.4rem 1.1rem 1.1rem; }
.cv-av { width: 84px; height: 84px; margin: 0 auto .7rem; border-radius: 50%; background: linear-gradient(#a6acb9, #858994); color: #fff; font-size: 1.9rem; font-weight: 500; display: flex; align-items: center; justify-content: center; letter-spacing: .02em; }
.cv-hero h1 { font-size: 1.45rem; font-weight: 600; margin: 0; letter-spacing: -.01em; }
.cv-hero p { margin: .25rem 0 0; font-size: .84rem; color: var(--l-t2); }
.cv-warn { margin-top: .5rem; }
.cv-acts { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin-top: 1.1rem; }
.cv-acts a { display: flex; flex-direction: column; align-items: center; gap: .3rem; padding: .6rem .2rem .5rem; border-radius: 12px; background: var(--l-fill); color: var(--l-link); font-size: .74rem; font-weight: 500; text-decoration: none; }
.cv-acts a svg { width: 21px; height: 21px; }
.cv-acts a:hover { background: rgba(118,118,128,.18); }
.cv-acts a[aria-disabled] { color: var(--l-t3); opacity: .55; pointer-events: none; }
.cv-info { padding: .6rem 0; border-top: .5px solid var(--l-sep); }
.cv-info:first-child { border-top: none; padding-top: 0; } .cv-info:last-child { padding-bottom: 0; }
.cv-info > span { display: block; font-size: .76rem; color: var(--l-t2); margin-bottom: .1rem; }
.cv-info > div { font-size: .92rem; word-break: break-word; } .cv-info a { color: var(--l-link); text-decoration: none; }
.cv-form { display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
.cv-form[hidden], #client-view[hidden] { display: none; }
.cv-form label { display: flex; flex-direction: column; gap: .3rem; font-size: .76rem; font-weight: 500; color: var(--l-t2); min-width: 0; }
.cv-form input, .cv-form textarea, .cv-note textarea { border: .5px solid var(--l-inb); border-radius: 10px; padding: .55rem .65rem; font: inherit; font-size: .92rem; background: var(--l-in); color: var(--l-t1); min-width: 0; }
.cv-form input:focus, .cv-form textarea:focus, .cv-note textarea:focus { outline: none; border-color: #0071e3; box-shadow: 0 0 0 3px rgba(0,113,227,.2); }
.cv-w2 { grid-column: 1 / -1; } .cv-form-b { display: flex; justify-content: flex-end; gap: .5rem; }
.cv-stats { display: grid; grid-template-columns: repeat(3, 1fr); padding: .85rem .5rem; text-align: center; }
.cv-stats div + div { border-left: .5px solid var(--l-sep); }
.cv-stats b { display: block; font-size: 1.05rem; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap; } .cv-stats span { font-size: .74rem; color: var(--l-t2); }
.cv-h { display: flex; align-items: center; justify-content: space-between; gap: .6rem; padding: .85rem 1.1rem .5rem; }
.cv-h-in { padding: 0 0 .6rem; }
.cv-h h2 { font-size: 1.02rem; font-weight: 600; margin: 0; }
.cv-h a { color: var(--l-link); text-decoration: none; font-size: .88rem; font-weight: 500; }
.cv-count { font-size: .84rem; color: var(--l-t2); }
.cv-none { margin: 0; font-size: .88rem; color: var(--l-t2); } .cv-in { padding: .2rem 1.1rem 1rem; }
.cv-row { display: grid; grid-template-columns: minmax(0, 1fr) auto 12px; gap: .8rem; align-items: center; padding: .65rem 1.1rem; border-top: .5px solid var(--l-sep); color: var(--l-t1); text-decoration: none; font-size: .88rem; }
.cv-h + .cv-row { border-top: .5px solid var(--l-sep); }
.cv-row:hover { background: var(--l-hover); }
.cv-row:focus-visible { outline: 2px solid #0071e3; outline-offset: -2px; }
.cv-row-in { margin: 0 -1.1rem; }
.cv-r1 { min-width: 0; } .cv-r1 b { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cv-r1 small { display: block; font-size: .78rem; color: var(--l-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: .05rem; }
.cv-r2 { display: flex; flex-direction: column; align-items: flex-end; gap: .15rem; text-align: right; white-space: nowrap; } .cv-r2 small { font-size: .76rem; color: var(--l-t2); }
.cv-st { display: inline-flex; align-items: center; gap: .4rem; } .cv-st i { width: 8px; height: 8px; border-radius: 50%; }
.cv-dot { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: .4rem; vertical-align: .05em; }
.cv-urg { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #ff3b30; margin-right: .4rem; vertical-align: .05em; }
.cv-chev { color: #c7c7cc; font-size: 1.2rem; line-height: 1; }
.cv-row[hidden] { display: none; }
.cv-all { display: block; width: 100%; border: none; border-top: .5px solid var(--l-sep); background: none; padding: .75rem; color: var(--l-link); font: inherit; font-size: .9rem; font-weight: 500; cursor: pointer; }
.cv-all:hover { background: var(--l-hover); }
.cv-note { display: flex; gap: .5rem; align-items: flex-start; margin-bottom: .4rem; } .cv-note textarea { flex: 1; resize: vertical; }
.cv-n { padding: .6rem 0; border-top: .5px solid var(--l-sep); } .cv-n:first-of-type { border-top: none; }
.cv-n p { margin: 0; font-size: .9rem; } .cv-n small { display: block; font-size: .74rem; color: var(--l-t3); margin-top: .15rem; }
.cv-money { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin-bottom: .8rem; }
.cv-money div { background: var(--l-fill); border-radius: 10px; padding: .55rem .7rem; } .cv-money b { display: block; font-size: 1rem; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; } .cv-money span { font-size: .74rem; color: var(--l-t2); }
.cv-money .red b { color: #d70015; }
.cv-alert { margin: 0 0 .8rem; font-size: .86rem; color: #a4000f; }
.cv-journal .d-card { border-radius: 14px; }
@media (max-width: 980px) { .cv-grid { grid-template-columns: 1fr; } }
@media (max-width: 768px) {
  .cv-new { display: none; }
  .cv-money { grid-template-columns: 1fr 1fr; }
  .cv-form { grid-template-columns: 1fr; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .cv { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; --l-in: #2c2c2e; --l-inb: #3a3a3c; --l-link: #2997ff; }
  body.d-body:has(.cv) { --d-card: #1c1c1e; --d-card-2: #2c2c2e; --d-border: #38383a; --d-border-2: #48484a; --d-t1: #f5f5f7; --d-t2: #98989d; --d-t3: #8e8e93; }
  body.d-body:has(.cv), body.d-body:has(.cv) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.cv) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.cv) .cv-back { color: #2997ff; }
  body.d-body:has(.cv) .d-topbar .d-btn:not(.d-btn--primary) { background: #2c2c2e; color: #f5f5f7; border-color: #3a3a3c; }
  body.d-body:has(.cv) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.cv) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.cv) .m-tab { color: #8e8e93; } body.d-body:has(.cv) .m-tab.on { color: #F5933B; }
  .cv-av { background: linear-gradient(#6e6e73, #545458); } .cv-chev { color: #48484a; } .cv-money .red b { color: #ff6961; } .cv-alert { color: #ff6961; }
  .cv .d-btn:not(.d-btn--primary) { background: #2c2c2e; color: #f5f5f7; border-color: #3a3a3c; }
  .cv .jc-rem { background: rgba(255,159,10,.18); color: #ffb340; } .cv .jc-rem.ok { background: rgba(48,209,88,.18); color: #30d158; }
}
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
