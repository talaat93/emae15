<?php
declare(strict_types=1);
$pageTitle = 'Clients';
$dispSection = 'clients';
require __DIR__.'/partials/header.php';

// Handle POST: create client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_client') {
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
        $newId = create_client($data);
        try { saisie_apprendre(['firstname' => $data['firstname'] ?? '', 'lastname' => $data['lastname'], 'address' => $data['address'] ?? '', 'postal' => $data['postal_code'] ?? '']); } catch (Throwable $e) {}
        flash('success', 'Client créé avec succès.');
        redirect_to('dispatcher/client_view.php?id=' . $newId);
    }
}

// Recherche / liste (livraison 44 : liste façon Contacts, includes/clients_ui.php)
$q = trim((string)($_GET['q'] ?? ''));
$unpaid = !empty($_GET['impayes']);
$dueById = []; $lateById = [];
if ($unpaid) {
    $clients = clients_with_unpaid();
    foreach ($clients as $c) { $dueById[(int)$c['id']] = (float)$c['due']; $lateById[(int)$c['id']] = (int)($c['late'] ?? 0); }
} else {
    // Recherche rapide : identité, téléphone, ville… et numéro de facture, de devis ou d'intervention.
    $clients = $q !== '' ? clients_quick_search($q) : all_clients_list(300);
    try {
        foreach (db_fetch_all("SELECT client_id, SUM(COALESCE(remaining_ttc, total_ttc)) AS due FROM invoices
            WHERE status IN ('envoyee','validee') AND client_id IS NOT NULL GROUP BY client_id") as $r) $dueById[(int)$r['client_id']] = (float)$r['due'];
    } catch (Throwable $e) {}
}
// Nombre d'interventions de chaque client, en une seule requête.
$ivCount = [];
try { foreach (db_fetch_all('SELECT client_id, COUNT(*) AS n FROM interventions WHERE client_id IS NOT NULL GROUP BY client_id') as $r) $ivCount[(int)$r['client_id']] = (int)$r['n']; } catch (Throwable $e) {}
$groupes = ($q === '' && !$unpaid) ? cl_grouper($clients) : ['' => $clients];
$showForm = !empty($_GET['new']) || !empty($_POST['show_form']);
$nb = count($clients);
$old = static fn(string $k): string => e((string)($_POST[$k] ?? ''));
?>

<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Clients</div>
      <div class="d-topbar-sub"><?= $unpaid ? $nb.' avec un reste dû' : ($q !== '' ? $nb.' résultat'.($nb > 1 ? 's' : '') : $nb.' client'.($nb > 1 ? 's' : '')) ?></div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <button type="button" onclick="toggleForm()" class="d-btn d-btn--primary d-btn--sm" id="btn-new">Nouveau</button>
  </div>
</div>

<div class="d-content cl">

  <form method="post" id="form-nouveau-client" class="cl-new"<?= $showForm ? '' : ' hidden' ?>>
    <input type="hidden" name="action" value="create_client">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="cl-new-h"><b>Nouveau client</b><button type="button" onclick="toggleForm()" class="cl-x" aria-label="Fermer">✕</button></div>
    <div class="cl-grid">
      <label><span>Nom</span><input type="text" name="lastname" data-saisie="nom" required placeholder="Obligatoire" value="<?= $old('lastname') ?>"></label>
      <label><span>Prénom</span><input type="text" name="firstname" data-saisie="prenom" value="<?= $old('firstname') ?>"></label>
      <label><span>Téléphone</span><input type="tel" name="phone" required placeholder="Obligatoire" value="<?= $old('phone') ?>"></label>
      <label><span>E-mail</span><input type="email" name="email" value="<?= $old('email') ?>"></label>
      <label class="cl-w2"><span>Adresse</span><input type="text" name="address" data-saisie="adresse" data-saisie-cp="cl-postal" value="<?= $old('address') ?>"></label>
      <label><span>Code postal</span><input type="text" name="postal_code" id="cl-postal" inputmode="numeric" maxlength="5" data-cp-city="cl-city" data-cp-api="<?= e(url_for('dispatcher/api.php')) ?>" value="<?= $old('postal_code') ?>"></label>
      <label><span>Ville</span><input type="text" name="city" id="cl-city" data-cp-postal="cl-postal" value="<?= $old('city') ?>"></label>
      <label><span>Étage, bâtiment</span><input type="text" name="floor" value="<?= $old('floor') ?>"></label>
      <label><span>Digicode</span><input type="text" name="digicode" value="<?= $old('digicode') ?>"></label>
      <label class="cl-w2"><span>Accès</span><input type="text" name="access_info" placeholder="Gardien, interphone, parking…" value="<?= $old('access_info') ?>"></label>
      <label class="cl-w4"><span>Notes internes</span><textarea name="notes" rows="2"><?= $old('notes') ?></textarea></label>
    </div>
    <div class="cl-new-b"><button type="button" onclick="toggleForm()" class="d-btn d-btn--sm">Annuler</button><button type="submit" class="d-btn d-btn--primary d-btn--sm">Créer le client</button></div>
  </form>

  <div class="cl-bar">
    <form method="get" class="cl-search" role="search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, téléphone, ville, facture…" aria-label="Rechercher un client" enterkeyhint="search" autocomplete="off">
    </form>
    <nav class="cl-seg" aria-label="Affichage">
      <a href="<?= e(url_for('dispatcher/clients.php')) ?>"<?= !$unpaid ? ' class="on" aria-current="true"' : '' ?>>Tous</a>
      <a href="<?= e(url_for('dispatcher/clients.php?impayes=1')) ?>"<?= $unpaid ? ' class="on" aria-current="true"' : '' ?>>Impayés</a>
    </nav>
  </div>

  <?php if (!$clients): ?>
    <div class="cl-list"><div class="cl-empty"><b><?= $q !== '' ? 'Aucun client trouvé' : ($unpaid ? 'Aucun impayé' : 'Aucun client') ?></b>
      <?php if ($q !== ''): ?><span>Essayez un autre nom, un numéro ou une ville.</span><?php elseif (!$unpaid): ?><button type="button" onclick="toggleForm()" class="d-btn d-btn--primary d-btn--sm">Créer le premier client</button><?php endif; ?></div></div>
  <?php else: ?>
    <?php foreach ($groupes as $lettre => $rows): ?>
      <?php if ($lettre !== ''): ?><h2 class="cl-l" id="lettre-<?= e($lettre === '#' ? 'autre' : $lettre) ?>"><?= e($lettre) ?></h2><?php endif; ?>
      <div class="cl-list">
        <?php foreach ($rows as $c):
          $cid = (int)$c['id']; $due = (float)($dueById[$cid] ?? 0); $n = $ivCount[$cid] ?? 0;
          $name = trim(($c['lastname'] ?? '').' '.($c['firstname'] ?? '')) ?: 'Sans nom';
          $city = trim((string)($c['city'] ?? ''));
        ?>
        <a class="cl-row" href="<?= e(url_for('dispatcher/client_view.php?id='.$cid)) ?>">
          <span class="cl-av" aria-hidden="true"><?= e(cl_initiales($c['lastname'] ?? '', $c['firstname'] ?? '')) ?></span>
          <span class="cl-n"><b><?= e($name) ?></b><small><?= e(implode(' · ', array_filter([$city, cl_tel($c['phone'] ?? '')]))) ?></small></span>
          <span class="cl-p"><?= e(cl_tel($c['phone'] ?? '')) ?></span>
          <span class="cl-v"><?= e($city) ?></span>
          <span class="cl-i"><?= $n ? $n.' intervention'.($n > 1 ? 's' : '') : '' ?></span>
          <span class="cl-d"><?php if ($due > 0): ?><b><?= e(money_fr($due)) ?></b><small><?= !empty($lateById[$cid]) ? 'en retard' : 'à payer' ?></small><?php endif; ?></span>
          <span class="cl-chev" aria-hidden="true">›</span>
        </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$unpaid && $q === '' && $nb >= 300): ?><p class="cl-foot">Les 300 premiers clients sont affichés. Cherchez un nom pour trouver les autres.</p><?php endif; ?>
  <?php endif; ?>
</div>

<style>
.cl { --l-card: #fff; --l-t1: #1d1d1f; --l-t2: #6e6e73; --l-t3: #86868b; --l-sep: #e8e8ed; --l-fill: rgba(118,118,128,.12); --l-hover: #f5f5f7; --l-in: #fff; --l-inb: #d2d2d7; max-width: 1100px; }
.cl-bar { display: flex; gap: .6rem; margin-bottom: 1rem; }
.cl-search { flex: 1; display: flex; align-items: center; gap: .45rem; background: var(--l-fill); border-radius: 10px; padding: 0 .7rem; color: var(--l-t3); min-width: 0; }
.cl-search svg { width: 16px; height: 16px; flex-shrink: 0; }
.cl-search input { flex: 1; min-width: 0; border: none; background: none; outline: none; font: inherit; font-size: .95rem; color: var(--l-t1); padding: .55rem 0; }
.cl-search:focus-within { box-shadow: 0 0 0 3px rgba(0,113,227,.25); }
.cl-seg { display: flex; background: var(--l-fill); border-radius: 9px; padding: 2px; flex-shrink: 0; }
.cl-seg a { padding: .38rem .9rem; border-radius: 7px; font-size: .86rem; font-weight: 500; color: var(--l-t1); text-decoration: none; display: flex; align-items: center; }
.cl-seg a.on { background: var(--l-card); box-shadow: 0 1px 3px rgba(0,0,0,.12); }
.cl-l { font-size: .8rem; font-weight: 600; color: var(--l-t2); margin: 1rem 0 .35rem .3rem; }
.cl-l:first-of-type { margin-top: 0; }
.cl-list { background: var(--l-card); border-radius: 14px; overflow: hidden; }
.cl-row { display: grid; grid-template-columns: 36px minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, .9fr) minmax(0, .8fr) 12px; gap: .9rem; align-items: center; padding: .6rem 1rem; color: var(--l-t1); text-decoration: none; font-size: .88rem; border-top: .5px solid var(--l-sep); }
.cl-row:first-child { border-top: none; }
.cl-row:hover { background: var(--l-hover); }
.cl-row:focus-visible { outline: 2px solid #0071e3; outline-offset: -2px; }
.cl-row > span { min-width: 0; }
.cl-av { width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(#a6acb9, #858994); color: #fff; font-size: .8rem; font-weight: 600; display: flex; align-items: center; justify-content: center; letter-spacing: .02em; }
.cl-n b { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cl-n small { display: none; }
.cl-p, .cl-v, .cl-i { color: var(--l-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cl-p { font-variant-numeric: tabular-nums; }
.cl-d { text-align: right; } .cl-d b { display: block; color: #d70015; font-weight: 600; white-space: nowrap; } .cl-d small { font-size: .74rem; color: var(--l-t2); }
.cl-chev { color: #c7c7cc; font-size: 1.2rem; line-height: 1; justify-self: end; }
.cl-empty { padding: 2.5rem 1rem; text-align: center; color: var(--l-t2); display: flex; flex-direction: column; align-items: center; gap: .5rem; } .cl-empty b { color: var(--l-t1); font-size: 1rem; } .cl-empty span { font-size: .88rem; }
.cl-foot { font-size: .8rem; color: var(--l-t2); text-align: center; margin: 1rem 0 0; }
.cl-new { background: var(--l-card); border-radius: 14px; padding: 1rem 1.1rem 1.1rem; margin-bottom: 1rem; }
.cl-new[hidden] { display: none; }
.cl-new-h { display: flex; align-items: center; justify-content: space-between; margin-bottom: .8rem; } .cl-new-h b { font-size: 1.05rem; color: var(--l-t1); }
.cl-x { width: 28px; height: 28px; border-radius: 50%; border: none; background: var(--l-fill); color: var(--l-t2); cursor: pointer; font-size: .75rem; }
.cl-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; }
.cl-grid label { display: flex; flex-direction: column; gap: .3rem; font-size: .78rem; font-weight: 500; color: var(--l-t2); }
.cl-grid input, .cl-grid textarea { border: .5px solid var(--l-inb); border-radius: 10px; padding: .55rem .65rem; font: inherit; font-size: .92rem; background: var(--l-in); color: var(--l-t1); min-width: 0; }
.cl-grid input:focus, .cl-grid textarea:focus { outline: none; border-color: #0071e3; box-shadow: 0 0 0 3px rgba(0,113,227,.2); }
.cl-w2 { grid-column: span 2; } .cl-w4 { grid-column: 1 / -1; }
.cl-new-b { display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1rem; }
@media (max-width: 1000px) { .cl-row { grid-template-columns: 36px minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, .8fr) 12px; } .cl-i { display: none; } }
@media (max-width: 768px) {
  .cl-bar { flex-direction: column; } .cl-seg { align-self: stretch; } .cl-seg a { flex: 1; justify-content: center; }
  .cl-row { grid-template-columns: 40px minmax(0, 1fr) auto 12px; padding: .6rem .9rem; gap: .75rem; }
  .cl-av { width: 40px; height: 40px; }
  .cl-n small { display: block; font-size: .8rem; color: var(--l-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .cl-p, .cl-v, .cl-i { display: none; }
  .cl-grid { grid-template-columns: 1fr 1fr; } .cl-grid label:nth-child(-n+4), .cl-w2 { grid-column: 1 / -1; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .cl { --l-card: #1c1c1e; --l-t1: #f5f5f7; --l-t2: #98989d; --l-t3: #8e8e93; --l-sep: #38383a; --l-fill: rgba(118,118,128,.24); --l-hover: #2c2c2e; --l-in: #2c2c2e; --l-inb: #3a3a3c; }
  body.d-body:has(.cl), body.d-body:has(.cl) .d-main { background: #000; color-scheme: dark; }
  body.d-body:has(.cl) .d-topbar { background: rgba(0,0,0,.8); border-bottom-color: #38383a; } body.d-body:has(.cl) .d-topbar-title { color: #f5f5f7; } body.d-body:has(.cl) .d-topbar-sub { color: #98989d; }
  body.d-body:has(.cl) .rg-tb { background: #1c1c1e !important; color: #f5f5f7 !important; }
  body.d-body:has(.cl) .m-tabbar { background: rgba(22,22,24,.92); border-top-color: rgba(255,255,255,.12); } body.d-body:has(.cl) .m-tab { color: #8e8e93; } body.d-body:has(.cl) .m-tab.on { color: #F5933B; }
  .cl-seg a.on { background: #636366; box-shadow: none; } .cl-chev { color: #48484a; } .cl-d b { color: #ff6961; }
  .cl-av { background: linear-gradient(#6e6e73, #545458); }
}
</style>

<script>
function toggleForm() {
  var f = document.getElementById('form-nouveau-client');
  f.hidden = !f.hidden;
  if (!f.hidden) { f.scrollIntoView({ block: 'start', behavior: 'smooth' }); f.querySelector('input[name="lastname"]').focus(); }
}
</script>

<?php require __DIR__.'/partials/footer.php'; ?>
