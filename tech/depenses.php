<?php
declare(strict_types=1);
/**
 * Application technicien — Mes dépenses (includes/expenses.php) : photo du ticket ou PDF de la
 * facture d'un achat payé avec la carte de la société, ou note de frais à se faire rembourser.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/_ui.php';
$tech = require_tech_auth();
$techId = (int)$tech['id'];
$today = date('Y-m-d');
exp_table();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'remove') {
        $ok = exp_remove($techId, $id);
        flash($ok ? 'success' : 'error', $ok ? 'Dépense supprimée.' : 'Cette dépense ne peut plus être supprimée.');
    } elseif ($action === 'save') {
        $err = $id > 0 ? exp_update($tech, $id, $_POST, $today) : exp_create($tech, $_POST, $today);
        flash($err === '' ? 'success' : 'error', $err === '' ? ($id > 0 ? 'Correction envoyée au bureau.' : 'Envoyé au bureau.') : $err);
        if ($err !== '') $_SESSION['exp_old'] = array_intersect_key(array_filter($_POST, 'is_string'), array_flip(['kind', 'amount', 'date', 'merchant', 'category', 'intervention_id', 'note', 'no_vat']))
            + ['vat' => array_filter((array)($_POST['vat'] ?? []), 'is_string'), 'no_vat' => ''];
        if ($err !== '' && $id > 0) { header('Location: '.url_for('tech/depenses.php?edit='.$id)); exit; }
    }
    header('Location: '.url_for('tech/depenses.php')); exit;
}

$edit = isset($_GET['edit']) ? exp_get((int)$_GET['edit'], $techId) : null;
if ($edit && !exp_tech_editable($edit)) $edit = null;
$linked = $edit && (string)$edit['qonto_tx'] !== '';   // déjà relié à un paiement : montant, date et carte fixes
$v = ['kind' => '', 'amount' => '', 'date' => $today, 'merchant' => '', 'category' => '', 'intervention_id' => (string)(int)($_GET['iv'] ?? 0), 'note' => '', 'vat' => [], 'no_vat' => ''];
if ($edit) $v = ['kind' => $edit['kind'], 'amount' => number_format((float)$edit['amount_ttc'], 2, ',', ''), 'date' => $edit['expense_date'], 'merchant' => $edit['merchant'],
    'category' => $edit['category'], 'intervention_id' => (string)$edit['intervention_id'], 'note' => (string)$edit['note'],
    'vat' => array_map(static fn($n) => number_format((float)$n, 2, ',', ''), exp_vat($edit)), 'no_vat' => exp_vat($edit) ? '' : '1'];
$old = $_SESSION['exp_old'] ?? null; unset($_SESSION['exp_old']);
if (is_array($old)) $v = array_merge($v, $old);

$rows = db_fetch_all('SELECT * FROM tech_expenses WHERE technician_id = ? ORDER BY (status = \'a_corriger\') DESC, expense_date DESC, id DESC LIMIT 100', [$techId]);
$due = (float)(db_fetch("SELECT COALESCE(SUM(amount_ttc), 0) AS s FROM tech_expenses WHERE technician_id = ? AND kind = 'frais' AND status IN ('a_verifier', 'a_corriger', 'valide')", [$techId])['s'] ?? 0);
$ivs = exp_interventions($techId);
$euro = static fn(mixed $n): string => number_format((float)$n, 2, ',', ' ').' €';

ta_head('Mes dépenses — '.company_name());
?>
<style>
.dp-f { padding:1rem; display:flex; flex-direction:column; gap:.95rem; }
.dp-f > label, .dp-f fieldset, .dp-2 label { display:flex; flex-direction:column; gap:.35rem; border:0; min-width:0; font-size:.86rem; font-weight:600; color:var(--t2); }
.dp-f legend { margin-bottom:.35rem; }
.dp-2 { display:grid; grid-template-columns:1fr 1fr; gap:.7rem; }
.dp-3 { display:grid; grid-template-columns:repeat(3,1fr); gap:.6rem; } .dp-3 label { display:flex; flex-direction:column; gap:.25rem; font-weight:500; }
.dp-no { display:flex; align-items:center; gap:.5rem; min-height:44px; font-weight:500; color:var(--t1); } .dp-no input { width:20px; height:20px; accent-color:var(--p); }
.dp-kind { display:grid; grid-template-columns:1fr 1fr; gap:.6rem; }
.dp-kind label { position:relative; cursor:pointer; }
.dp-kind input { position:absolute; opacity:0; }
.dp-kind span { display:block; border:2px solid var(--line); border-radius:var(--r); padding:.75rem .8rem; height:100%; color:var(--t1); font-weight:700; font-size:.95rem; }
.dp-kind small { display:block; font-weight:500; font-size:.8rem; color:var(--t2); margin-top:.15rem; line-height:1.35; }
.dp-kind input:checked + span { border-color:var(--p); background:#fff7ef; }
.dp-kind input:focus-visible + span, .dp-photo:focus-within { box-shadow:0 0 0 3px rgba(240,123,29,.3); }
.dp-photo { position:relative; border:2px dashed #b9c3d2; border-radius:var(--r); padding:1rem; text-align:center; color:var(--t1); font-weight:700; cursor:pointer; }
.dp-photo input { position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; }
.dp-photo svg { width:26px; height:26px; }
.dp-photo small { display:block; font-weight:500; color:var(--t2); }
.dp-prev { display:flex; flex-wrap:wrap; gap:.5rem; }
.dp-prev:empty { display:none; }
.dp-prev img, .dp-prev i { width:64px; height:80px; object-fit:cover; border-radius:8px; border:1px solid var(--line); font:600 .75rem/1.2 inherit; display:flex; align-items:center; justify-content:center; background:#fff; color:var(--t2); }
.dp-row { padding:.8rem 1rem; border-top:1px solid var(--line); }
.dp-row:first-child { border-top:0; }
.dp-l1 { display:flex; justify-content:space-between; gap:.6rem; font-weight:700; }
.dp-l1 span:first-child { min-width:0; overflow-wrap:anywhere; } .dp-l1 span:last-child { white-space:nowrap; }
.dp-l2 { font-size:.82rem; color:var(--t2); margin:.1rem 0 .4rem; }
.dp-msg { background:var(--red-lt); color:#991b1b; border-radius:8px; padding:.5rem .7rem; font-size:.86rem; margin:.5rem 0 0; }
.dp-act { display:flex; flex-wrap:wrap; gap:.4rem 1rem; align-items:center; margin-top:.45rem; font-size:.86rem; }
.dp-act a, .dp-act button { color:var(--blue); font:inherit; font-weight:600; background:none; border:0; padding:.35rem 0; cursor:pointer; }
.dp-act button { color:var(--red); }
</style>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e(url_for($edit ? 'tech/depenses.php' : 'tech/dashboard.php')) ?>" aria-label="Retour"><?= ta_icon('back') ?></a>
  <div class="grow"><h1><?= $edit ? 'Corriger la dépense' : 'Mes dépenses' ?></h1><div class="sub">Factures d'achat et notes de frais</div></div>
</header>
<main class="ta-main">
  <?php if ($m = flash('success')): ?><div class="ta-flash ok" role="status"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="ta-flash err" role="alert"><?= e($m) ?></div><?php endif; ?>
  <?php if ($edit && $edit['office_note']): ?><div class="ta-flash err">Message du bureau : <?= e((string)$edit['office_note']) ?></div><?php endif; ?>

  <form class="ta-card dp-f" id="dp-form" method="post" action="<?= e(url_for('tech/depenses.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <input type="hidden" name="client_token" value="">
    <?php if ($linked): ?><input type="hidden" name="kind" value="cb"><p class="ta-muted">Ticket déjà relié au paiement du <?= e(date('d/m', strtotime((string)$edit['expense_date']))) ?> : le montant et la date ne changent plus.</p>
    <?php else: ?><fieldset>
      <legend>Payé avec</legend>
      <div class="dp-kind">
        <label><input type="radio" name="kind" value="cb" required <?= $v['kind'] === 'cb' ? 'checked' : '' ?>><span>Carte société<small>J'envoie juste la facture</small></span></label>
        <label><input type="radio" name="kind" value="frais" required <?= $v['kind'] === 'frais' ? 'checked' : '' ?>><span>Mon argent<small>Note de frais à me rembourser</small></span></label>
      </div>
    </fieldset><?php endif; ?>
    <div class="dp-photo"><?= ta_icon('camera') ?><div><?= $edit ? 'Remplacer la photo' : 'Photo du ticket ou facture PDF' ?></div><small><?= $edit ? 'Facultatif : sans nouvelle photo, l\'ancienne reste' : 'Ticket entier, bien lisible. '.EXP_MAX_FILES.' fichiers au plus' ?></small>
      <input type="file" id="dp-files" name="files[]" accept="image/*,application/pdf" multiple aria-label="Photo du ticket ou facture PDF" <?= $edit ? '' : 'required' ?>></div>
    <div class="dp-prev" id="dp-prev" aria-live="polite"></div>
    <div class="dp-2">
      <label>Montant TTC (€)<input class="ta-input" name="amount" inputmode="decimal" autocomplete="off" placeholder="24,90" required pattern="[0-9  ]{1,8}([.,][0-9]{1,2})?" title="Exemple : 24,90" value="<?= e($v['amount']) ?>"<?= $linked ? ' readonly' : '' ?>></label>
      <label>Date<input class="ta-input" type="date" name="date" required max="<?= e($today) ?>" value="<?= e($v['date']) ?>"<?= $linked ? ' readonly' : '' ?>></label>
    </div>
    <fieldset>
      <legend>TVA écrite sur le ticket (€)</legend>
      <div class="dp-3"><?php foreach (exp_vat_rates() as $rate): ?><label><?= e(str_replace('.', ',', $rate)) ?> %<input class="ta-input dp-vat" name="vat[<?= e($rate) ?>]" inputmode="decimal" autocomplete="off" placeholder="0,00" value="<?= e((string)($v['vat'][$rate] ?? '')) ?>"></label><?php endforeach; ?></div>
      <label class="dp-no"><input type="checkbox" name="no_vat" id="dp-novat" value="1" <?= $v['no_vat'] ? 'checked' : '' ?>> Pas de TVA sur le ticket</label>
    </fieldset>
    <label>Magasin<input class="ta-input" name="merchant" required maxlength="120" placeholder="Leroy Merlin, Total…" value="<?= e($v['merchant']) ?>"></label>
    <label>Type<select class="ta-select" name="category" required><option value="">Choisir…</option><?php foreach (exp_categories() as $k => $l): ?><option value="<?= e($k) ?>" <?= $v['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <?php if ($ivs): ?>
    <label>Pour quel client ? (facultatif)<select class="ta-select" name="intervention_id"><option value="">Aucun</option><?php foreach ($ivs as $iv): ?><option value="<?= (int)$iv['id'] ?>" <?= (int)$v['intervention_id'] === (int)$iv['id'] ? 'selected' : '' ?>><?= e(exp_iv_label($iv)) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <label>Note (facultatif)<input class="ta-input" name="note" maxlength="500" placeholder="À quoi ça a servi" value="<?= e($v['note']) ?>"></label>
    <button class="ta-btn primary" id="dp-send"><?= $edit ? 'Envoyer la correction' : 'Envoyer au bureau' ?></button>
  </form>

  <?php if (!$edit): ?>
  <div class="ta-h2">Mes envois <?php if ($due > 0): ?><span>à me rembourser : <?= e($euro($due)) ?></span><?php endif; ?></div>
  <?php if (!$rows): ?><div class="ta-empty"><b>Rien d'envoyé pour l'instant</b>Vos factures et notes de frais apparaîtront ici, avec la réponse du bureau.</div>
  <?php else: ?><div class="ta-card">
    <?php foreach ($rows as $r): [$sl, $sc] = exp_status((string)$r['status'], (string)$r['kind']); ?>
    <div class="dp-row">
      <div class="dp-l1"><span><?= e($r['merchant']) ?></span><span><?= e($euro($r['amount_ttc'])) ?></span></div>
      <div class="dp-l2"><?= e(date('d/m/Y', strtotime((string)$r['expense_date'])).' · '.exp_kinds()[$r['kind']].' · '.(exp_categories()[$r['category']] ?? '')) ?></div>
      <span class="ta-pill" style="--dot:<?= e($sc) ?>"><?= e($sl) ?></span>
      <?php if ($r['office_note']): ?><div class="dp-msg"><?= e((string)$r['office_note']) ?></div><?php endif; ?>
      <div class="dp-act">
        <?php foreach (exp_files($r) as $n => $f): ?><a href="<?= e(url_for('tech/depense_fichier.php?id='.(int)$r['id'].'&n='.$n)) ?>" target="_blank" rel="noopener">Voir <?= str_ends_with($f, '.pdf') ? 'le PDF' : 'la photo' ?><?= $n ? ' '.($n + 1) : '' ?></a><?php endforeach; ?>
        <?php if (exp_tech_editable($r)): ?>
          <a href="<?= e(url_for('tech/depenses.php?edit='.(int)$r['id'])) ?>">Corriger</a>
          <?php if (exp_tech_removable($r)): ?><form method="post" action="<?= e(url_for('tech/depenses.php')) ?>" onsubmit="return confirm('Supprimer cette dépense ?')"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button>Supprimer</button></form><?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div><?php endif; ?>
  <?php endif; ?>
</main>
<script>
(function () {
  var f = document.getElementById('dp-form'), inp = document.getElementById('dp-files'), prev = document.getElementById('dp-prev'), btn = document.getElementById('dp-send');
  var label = btn.textContent, busy = false, sent = false, MAX = <?= EXP_MAX_FILES ?>;

  // Photo réduite sur le téléphone : l'envoi passe même avec peu de réseau (et une photo iPhone HEIC devient un JPG).
  function shrink(file) {
    if (!/^image\//.test(file.type) && !/\.(heic|heif)$/i.test(file.name)) return Promise.resolve(file);
    return new Promise(function (ok) {
      var u = URL.createObjectURL(file), img = new Image();
      img.onerror = function () { URL.revokeObjectURL(u); ok(file); };
      img.onload = function () {
        var k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.naturalWidth * k)); c.height = Math.max(1, Math.round(img.naturalHeight * k));
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(u);
        c.toBlob(function (b) { ok(b ? new File([b], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.84);
      };
      img.src = u;
    });
  }
  function show() {
    prev.innerHTML = '';
    Array.prototype.forEach.call(inp.files, function (file) {
      var el;
      if (/^image\//.test(file.type)) { el = document.createElement('img'); el.alt = file.name; el.src = URL.createObjectURL(file); }
      else { el = document.createElement('i'); el.textContent = 'PDF'; el.title = file.name; }
      prev.appendChild(el);
    });
  }
  inp.addEventListener('change', function () {
    var files = Array.prototype.slice.call(inp.files);
    if (files.length > MAX) { alert(MAX + ' fichiers au plus.'); inp.value = ''; show(); return; }
    if (!files.length) { show(); return; }
    busy = true; btn.disabled = true; btn.textContent = 'Préparation de la photo…';
    Promise.all(files.map(shrink)).then(function (out) {
      try { var dt = new DataTransfer(); out.forEach(function (x) { dt.items.add(x); }); inp.files = dt.files; } catch (e) {}
    }).then(function () { busy = false; btn.disabled = false; btn.textContent = label; show(); });
  });

  // Cocher « Pas de TVA » vide les montants ; en écrire un décoche la case.
  var no = document.getElementById('dp-novat'), vats = f.querySelectorAll('.dp-vat');
  no.addEventListener('change', function () { if (no.checked) vats.forEach(function (x) { x.value = ''; }); });
  vats.forEach(function (x) { x.addEventListener('input', function () { if (x.value.trim()) no.checked = false; }); });

  // Chaque envoi a son numéro : rejoué après une coupure, il n'est enregistré qu'une fois.
  function token() {
    var a = new Uint8Array(16); crypto.getRandomValues(a);
    f.elements.client_token.value = Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }
  token();
  document.addEventListener('submit', function (e) {
    if (e.target !== f) return;
    if (busy || sent) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    if (!no.checked && !Array.prototype.some.call(vats, function (x) { return x.value.trim(); })) {
      e.preventDefault(); e.stopImmediatePropagation(); alert('Recopiez la TVA écrite sur le ticket, ou cochez « Pas de TVA sur le ticket ».'); vats[0].focus(); return;
    }
    if (navigator.onLine === false) { setTimeout(function () { f.reset(); show(); token(); }, 0); return; }   // gardé par tech-offline.js
    sent = true; btn.textContent = 'Envoi…'; setTimeout(function () { btn.disabled = true; }, 0);
  }, true);
  window.addEventListener('pageshow', function (e) { if (e.persisted) { token(); sent = false; btn.disabled = false; btn.textContent = label; } });
})();
</script>
<?= ta_nav('depenses') ?>
</body>
</html>
