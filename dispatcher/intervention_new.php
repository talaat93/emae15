<?php
declare(strict_types=1);
$pageTitle   = 'Nouvelle intervention';
$dispSection = 'intervention_new';
// Planning de la semaine (même bibliothèque que la page Calendrier).
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/locales/fr.global.min.js"></script>';
require __DIR__.'/partials/header.php';

/* ─────────────────────────────────────────────────────
   POST — Création
───────────────────────────────────────────────────── */
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Vérifié avant tout : un client ne doit pas être créé si le formulaire est refusé.
    if (trim((string)($_POST['category'] ?? '')) === '') $errors[] = 'Choisissez la catégorie de l\'intervention.';

    $clientMode = trim((string)($_POST['client_mode'] ?? 'new'));

    /* ── Client ── */
    $clientId = (int)($_POST['client_id'] ?? 0);

    if ($clientMode === 'new') {
        $newLastname = trim((string)($_POST['new_lastname'] ?? ''));
        $newPhone    = trim((string)($_POST['new_phone']    ?? ''));
        if ($newLastname === '') $errors[] = 'Le nom du client est requis.';
        if ($newPhone    === '') $errors[] = 'Le téléphone du client est requis.';

        if (empty($errors)) {
            $clientId = create_client([
                'lastname'    => $newLastname,
                'firstname'   => trim((string)($_POST['new_firstname']   ?? '')),
                'phone'       => $newPhone,
                'email'       => trim((string)($_POST['new_email']       ?? '')),
                'address'     => trim((string)($_POST['new_address']     ?? '')),
                'postal_code' => trim((string)($_POST['new_postal_code'] ?? '')),
                'city'        => trim((string)($_POST['new_city']        ?? '')),
                'floor'       => trim((string)($_POST['new_floor']       ?? '')),
                'digicode'    => trim((string)($_POST['new_digicode']    ?? '')),
                'access_info' => trim((string)($_POST['new_access_info'] ?? '')),
                'notes'       => '',
            ]);
        }
    } elseif ($clientId <= 0) {
        $errors[] = 'Veuillez sélectionner ou créer un client.';
    }

    /* ── Création intervention ── */
    if (empty($errors)) {
        $urgencyVal    = !empty($_POST['urgency']) ? 1 : 0;
        $quoteAccepted = !empty($_POST['quote_accepted']) ? 1 : 0;
        $techId        = (int)($_POST['technician_id'] ?? 0);
        $tech2Id       = (int)($_POST['technician2_id'] ?? 0);
        // Un seul technicien choisi, dans la 2e case : il devient le principal.
        if ($techId <= 0 && $tech2Id > 0) { $techId = $tech2Id; $tech2Id = 0; }
        if ($tech2Id === $techId) $tech2Id = 0;
        $amountHt      = trim((string)($_POST['amount_ht'] ?? ''));

        $data = [
            'client_id'          => $clientId,
            'dispatcher_id'      => (int)$disp['id'],
            'technician_id'      => $techId ?: null,
            'scheduled_date'     => trim((string)($_POST['scheduled_date']     ?? '')),
            'scheduled_time'     => trim((string)($_POST['scheduled_time']     ?? '')),
            'duration_estimate'  => (int)($_POST['duration_estimate']          ?? 60),
            'urgency'            => $urgencyVal,
            'priority'           => trim((string)($_POST['priority']           ?? 'normale')),
            'category'           => trim((string)($_POST['category']           ?? '')),
            'type_label'         => (function() {
                $custom = trim((string)($_POST['type_label_custom'] ?? ''));
                $sel    = trim((string)($_POST['type_label'] ?? ''));
                if ($custom !== '') return $custom;
                return ($sel !== '' && $sel !== '__autre__') ? $sel : '';
            })(),
            'installation_type'  => trim((string)($_POST['installation_type']  ?? '')),
            'fault_reported'     => trim((string)($_POST['fault_reported']     ?? '')),
            'description'        => trim((string)($_POST['description']        ?? '')),
            'materials_needed'   => trim((string)($_POST['materials_json'] ?? $_POST['materials_needed'] ?? '')),
            'notes_admin'        => trim((string)($_POST['notes_admin']        ?? '')),
            'quote_accepted'     => $quoteAccepted,
            'amount_ht'          => $amountHt !== '' ? $amountHt : null,
            'payment_method'     => trim((string)($_POST['payment_method']     ?? '')),
            'status'             => 'a_assigner',
            'latitude'           => trim((string)($_POST['latitude']           ?? '')),
            'longitude'          => trim((string)($_POST['longitude']          ?? '')),
        ];

        $ivId = create_intervention($data);
        [$vatFields, $clientType] = disp_vat_values();
        update_intervention($ivId, $vatFields);
        if ($clientType !== null) db_execute('UPDATE clients SET client_type = ? WHERE id = ?', [$clientType, $clientId]);
        if (($pr = disp_photo_request_value()) !== null) update_intervention($ivId, ['photos_required' => $pr]);
        log_intervention_history($ivId, null, 'a_assigner', 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Création de l\'intervention');

        /* Si technicien assigné → statut assigné */
        if ($techId > 0) {
            update_intervention($ivId, ['status' => 'assigné']);
            log_intervention_history($ivId, 'a_assigner', 'assigné', 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Technicien assigné à la création');

            notify_intervention_assigned($ivId);
        }

        /* 2e technicien : renfort, et un rapport chacun réuni dans le même rapport PDF */
        if ($techId > 0 && $tech2Id > 0) {
            update_intervention($ivId, ['report_mode' => 'chacun']);
            $r2 = team_add($ivId, $tech2Id, $disp);
            if (!$r2['ok']) flash('error', '2e technicien non ajouté : '.$r2['error']);
        }

        flash('success', 'Intervention créée avec succès.');
        redirect_to('dispatcher/intervention_view.php?id='.$ivId);
    }
}

$techs   = all_technicians();
$catsCfg = intervention_category_config();
$statCfg = intervention_status_config();

/* Repopulate POST values after error */
$post = $_POST;
$preClient = null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Venu de la fiche d'un client (« Nouvelle intervention ») : ce client est déjà choisi.
    $preClient = ($gid = (int)($_GET['client_id'] ?? 0)) > 0 ? get_client_by_id($gid) : null;
    $post = $preClient ? ['client_mode' => 'existing', 'client_id' => (string)(int)$preClient['id']] : ['client_mode' => 'new'];
} elseif (($post['client_mode'] ?? '') === 'existing' && (int)($post['client_id'] ?? 0) > 0) {
    $preClient = get_client_by_id((int)$post['client_id']);
}
$clientMode = ($post['client_mode'] ?? 'new') === 'existing' ? 'existing' : 'new';
?>

<!-- TOPBAR -->
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div class="d-topbar-title">Nouvelle intervention</div>
    <div class="d-topbar-sub">Les champs marqués <span style="color:var(--d-danger);font-weight:700;">*</span> sont obligatoires</div>
  </div>
  <a href="<?= e(url_for('dispatcher/interventions.php')) ?>" class="d-btn d-btn--secondary d-btn--sm">← Retour</a>
</div>

<div class="d-content">

<?php if (!empty($errors)): ?>
  <div class="d-flash d-flash--error" style="margin-bottom:1.25rem;">
    <?= implode(' • ', array_map('e', $errors)) ?>
  </div>
<?php endif; ?>

<form method="post" id="form-new-interv" autocomplete="off">
  <input type="hidden" name="csrf_token"  value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="client_id"   id="inp-client-id" value="<?= e($post['client_id'] ?? '') ?>">
  <input type="hidden" name="latitude"    id="inp-lat"       value="<?= e($post['latitude']  ?? '') ?>">
  <input type="hidden" name="longitude"   id="inp-lng"       value="<?= e($post['longitude'] ?? '') ?>">

  <!-- ═══════════════════════════════════════════
       SECTION 1 — CLIENT
  ══════════════════════════════════════════════ -->
  <div class="d-card d-form-section" style="margin-bottom:1.25rem;">
    <div class="d-card-head">
      <div class="d-card-title">Client</div>
    </div>
    <div class="d-card-body">
      <!-- Nouveau client d'abord ; « Client existant » pour retrouver un client déjà enregistré. -->
      <div class="cm-switch" role="radiogroup" aria-label="Client">
        <label class="cm-opt">
          <input type="radio" name="client_mode" value="new" id="r-new" <?= $clientMode === 'new' ? 'checked' : '' ?>>
          <span>Nouveau client</span>
        </label>
        <label class="cm-opt">
          <input type="radio" name="client_mode" value="existing" id="r-existing" <?= $clientMode === 'existing' ? 'checked' : '' ?>>
          <span>Client existant</span>
        </label>
      </div>

      <!-- Client existant -->
      <div id="block-existing" style="display:<?= $clientMode === 'existing' ? 'block' : 'none' ?>;">
        <div class="d-field" style="position:relative;<?= $preClient ? 'display:none;' : '' ?>" id="client-search-field">
          <label for="client-search" class="req">Client : nom, prénom, téléphone, adresse ou ville</label>
          <input type="text" id="client-search" placeholder="Commencez à taper…" autocomplete="off">
          <div id="client-dropdown" style="display:none;position:absolute;left:0;right:0;top:100%;z-index:50;background:#fff;border:1px solid var(--d-border);border-radius:8px;max-height:320px;overflow-y:auto;margin-top:2px;box-shadow:0 8px 24px rgba(16,24,40,.12);"></div>
        </div>
        <?php $preText = $preClient ? trim(implode(' · ', array_filter([trim(($preClient['lastname'] ?? '').' '.($preClient['firstname'] ?? '')), trim(($preClient['address'] ?? '').' '.($preClient['postal_code'] ?? '').' '.($preClient['city'] ?? '')), (string)($preClient['phone'] ?? '')]))) : ''; ?>
        <div id="client-selected" style="display:<?= $preClient ? 'block' : 'none' ?>;background:rgba(240,123,29,.08);border:1px solid rgba(240,123,29,.2);border-radius:8px;padding:.85rem 1rem;font-size:.88rem;color:var(--d-t1);margin-top:.25rem;">
          <span id="client-selected-text"><?= e($preText) ?></span>
          <button type="button" id="client-clear" style="margin-left:1rem;background:transparent;border:none;color:var(--d-t2);cursor:pointer;font-size:.8rem;">Changer</button>
        </div>
      </div>

      <!-- Nouveau client -->
      <div id="block-new" style="display:<?= $clientMode === 'new' ? 'block' : 'none' ?>;">
        <div class="d-form-section-title">Informations du nouveau client</div>
        <div class="d-grid-2">
          <div class="d-field">
            <label class="req">Nom</label>
            <input type="text" name="new_lastname" value="<?= e($post['new_lastname'] ?? '') ?>" placeholder="Dupont">
          </div>
          <div class="d-field">
            <label>Prénom</label>
            <input type="text" name="new_firstname" value="<?= e($post['new_firstname'] ?? '') ?>" placeholder="Jean">
          </div>
        </div>
        <div class="d-grid-2">
          <div class="d-field">
            <label class="req">Téléphone</label>
            <input type="tel" name="new_phone" value="<?= e($post['new_phone'] ?? '') ?>" placeholder="06 12 34 56 78">
          </div>
          <div class="d-field">
            <label>Email</label>
            <input type="email" name="new_email" value="<?= e($post['new_email'] ?? '') ?>" placeholder="jean.dupont@mail.com">
          </div>
        </div>
        <div class="d-field" id="field-address">
          <label>Adresse</label>
          <input type="text" name="new_address" id="new-address" value="<?= e($post['new_address'] ?? '') ?>" placeholder="12 rue de la Paix">
        </div>
        <div class="d-grid-2">
          <div class="d-field">
            <label>Code postal</label>
            <input type="text" name="new_postal_code" id="new-postal-code" value="<?= e($post['new_postal_code'] ?? '') ?>" placeholder="75001">
          </div>
          <div class="d-field">
            <label>Ville</label>
            <input type="text" name="new_city" id="new-city" value="<?= e($post['new_city'] ?? '') ?>" placeholder="Paris">
          </div>
        </div>
        <div class="d-grid-2">
          <div class="d-field">
            <label>Étage / Bâtiment</label>
            <input type="text" name="new_floor" value="<?= e($post['new_floor'] ?? '') ?>" placeholder="3ème étage, Bât. B">
          </div>
          <div class="d-field">
            <label>Digicode</label>
            <input type="text" name="new_digicode" value="<?= e($post['new_digicode'] ?? '') ?>" placeholder="A1234">
          </div>
        </div>
        <div class="d-field">
          <label>Informations d'accès</label>
          <textarea name="new_access_info" placeholder="Interphone, gardien, clé chez voisin…"><?= e($post['new_access_info'] ?? '') ?></textarea>
        </div>
        <button type="button" id="btn-geocode" class="d-btn d-btn--secondary d-btn--sm">
          Géolocaliser l'adresse
        </button>
        <span id="geocode-result" style="margin-left:.75rem;font-size:.8rem;color:var(--d-t2);"></span>
      </div>

    </div>
  </div>

  <!-- ═══════════════════════════════════════════
       SECTION 2 — PLANIFICATION : techniciens, puis planning de la semaine
  ══════════════════════════════════════════════ -->
  <div class="d-card d-form-section" style="margin-bottom:1.25rem;">
    <div class="d-card-head">
      <div class="d-card-title">Planification</div>
    </div>
    <div class="d-card-body">
      <?php $t1Sel = (int)($post['technician_id'] ?? 0); $t2Sel = (int)($post['technician2_id'] ?? 0); ?>
      <div class="d-grid-3">
        <div class="d-field">
          <label for="sel-tech1">Technicien</label>
          <select name="technician_id" id="sel-tech1">
            <option value="">Non assigné</option>
            <?php foreach ($techs as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= $t1Sel === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?><?= $t['status'] !== 'actif' ? ' (inactif)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-field">
          <label for="sel-tech2">2<sup>e</sup> technicien (facultatif)</label>
          <select name="technician2_id" id="sel-tech2">
            <option value="">Aucun</option>
            <?php foreach ($techs as $t): if ($t['status'] !== 'actif') continue; ?>
              <option value="<?= (int)$t['id'] ?>" <?= $t2Sel === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-field">
          <label>Priorité</label>
          <select name="priority">
            <?php $prioSel = $post['priority'] ?? 'normale';
            foreach (['basse'=>'Basse','normale'=>'Normale','haute'=>'Haute','urgente'=>'Urgente'] as $pv => $pl): ?>
              <option value="<?= e($pv) ?>" <?= $prioSel === $pv ? 'selected' : '' ?>><?= e($pl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <p id="tech2-note" class="pl-note" style="display:<?= $t2Sel ? 'block' : 'none' ?>;">Deux techniciens : chacun rédige son rapport depuis son application, et les deux sont réunis dans le même rapport. Le premier fait aussi les photos, les prestations, la signature et le paiement.</p>

      <div class="pl-head">
        <div class="pl-title">Placer l'intervention</div>
        <div class="pl-hint" id="pl-hint">Cliquez sur un créneau (ou glissez sur plusieurs) ; déplacez ou allongez ensuite le bloc orange. <span id="pl-filter"></span></div>
      </div>
      <div id="pl-cal" class="pl-cal"></div>
      <noscript><p class="pl-note">Le planning a besoin de JavaScript : utilisez les champs ci-dessous.</p></noscript>

      <div class="d-grid-3" style="margin-top:.9rem;">
        <div class="d-field">
          <label for="inp-date">Date planifiée</label>
          <input type="date" name="scheduled_date" id="inp-date" value="<?= e($post['scheduled_date'] ?? '') ?>">
        </div>
        <div class="d-field">
          <label for="inp-time">Heure</label>
          <input type="time" name="scheduled_time" id="inp-time" step="900" value="<?= e($post['scheduled_time'] ?? '') ?>">
        </div>
        <div class="d-field">
          <label for="inp-dur">Durée estimée</label>
          <select name="duration_estimate" id="inp-dur">
            <?php $durSel = (int)($post['duration_estimate'] ?? 60);
            $durOpts = [30=>'30 min', 60=>'1 heure', 90=>'1h30', 120=>'2 heures', 180=>'3 heures', 240=>'Demi-journée (4h)', 480=>'Journée complète (8h)'];
            if (!isset($durOpts[$durSel]) && $durSel > 0) { $durOpts[$durSel] = intdiv($durSel, 60).'h'.($durSel % 60 ? sprintf('%02d', $durSel % 60) : ''); ksort($durOpts); }
            foreach ($durOpts as $dv => $dl): ?>
              <option value="<?= $dv ?>" <?= $durSel === $dv ? 'selected' : '' ?>><?= e($dl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <label style="display:inline-flex;align-items:center;gap:.6rem;cursor:pointer;font-size:.9rem;color:var(--d-t1);">
        <input type="checkbox" name="urgency" value="1" <?= !empty($post['urgency']) ? 'checked' : '' ?> style="width:auto;accent-color:#ef4444;">
        Urgence
      </label>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════
       SECTION 3 — TECHNIQUE
  ══════════════════════════════════════════════ -->
  <div class="d-card d-form-section" style="margin-bottom:1.25rem;">
    <div class="d-card-head">
      <div class="d-card-title">Technique</div>
    </div>
    <div class="d-card-body">
      <div class="d-grid-2">
        <div class="d-field">
          <label class="req">Catégorie</label>
          <select name="category" id="category-select" required>
            <option value="">Choisir une catégorie</option>
            <?php $catSel = $post['category'] ?? '';
            foreach ($catsCfg as $ck => $cv): ?>
              <option value="<?= e($ck) ?>" <?= $catSel === $ck ? 'selected' : '' ?>>
                <?= e($cv['icon'].' '.$cv['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:.5rem;align-items:flex-end;">
          <div class="d-field" style="flex:1;margin-bottom:0;">
            <label>Type d'intervention</label>
            <select name="type_label" id="type_label_select" class="d-input">
              <option value="">— Choisir —</option>
              <?php if (!empty($post['type_label'])): ?>
                <option value="<?= e($post['type_label']) ?>" selected><?= e($post['type_label']) ?></option>
              <?php endif; ?>
            </select>
            <input type="text" name="type_label_custom" id="type_label_custom" class="d-input"
                   placeholder="Saisir un type personnalisé…"
                   style="display:none;margin-top:.35rem;"
                   value="">
          </div>
          <button type="button" class="d-btn d-btn--ghost" id="btn-add-type-preset"
                  style="margin-bottom:0;flex-shrink:0;padding:.55rem .9rem;" title="Ajouter ce type aux presets">＋</button>
        </div>
      </div>
      <?= ref_picker_html(['cat' => 'category-select', 'install' => 'f-installation', 'fault' => 'f-fault', 'fault_mode' => 'append']) ?>
      <div class="d-field">
        <label>Type d'installation</label>
        <input type="text" id="f-installation" name="installation_type" value="<?= e($post['installation_type'] ?? '') ?>"
               placeholder="Rempli par les choix ci-dessus, ou à écrire">
      </div>
      <div class="d-field">
        <label>Panne signalée</label>
        <textarea id="f-fault" name="fault_reported" placeholder="Description de la panne signalée par le client…"><?= e($post['fault_reported'] ?? '') ?></textarea>
      </div>
      <div class="d-field">
        <label>Description détaillée</label>
        <textarea name="description" placeholder="Informations complémentaires, contexte, historique…"><?= e($post['description'] ?? '') ?></textarea>
      </div>
      <?= disp_photo_request_field(array_map('strval', (array)($post['photos_required'] ?? []))) ?>
      <!-- Matériaux prévus -->
      <div class="d-form-section-title">Matériaux prévus</div>
      <div id="materials-container"></div>
      <button type="button" onclick="addMaterialRow()" class="d-btn d-btn--ghost d-btn--sm" style="margin-bottom:.75rem;">Ajouter un matériau</button>
      <input type="hidden" name="materials_json" id="materials_json" value="<?= e($post['materials_json'] ?? '[]') ?>">
      <!-- Champ texte libre pour compatibilité -->
      <div class="d-field" style="display:none;">
        <textarea name="materials_needed" id="materials_needed_hidden"><?= e($post['materials_needed'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <!-- ═══════════════════════════════════════════
       SECTION 4 — FINANCIER
  ══════════════════════════════════════════════ -->
  <div class="d-card d-form-section" style="margin-bottom:1.25rem;">
    <div class="d-card-head">
      <div class="d-card-title">Financier</div>
    </div>
    <div class="d-card-body">
      <?= disp_vat_fields(['housing_over_2y' => !empty($post['housing_over_2y']), 'vat_rate' => $post['vat_rate'] ?? null], ['client_type' => $post['client_type'] ?? '']) ?>
      <div class="d-grid-3">
        <div class="d-field">
          <label>Montant HT (€)</label>
          <input type="number" name="amount_ht" value="<?= e($post['amount_ht'] ?? '') ?>"
                 step="0.01" min="0" placeholder="0.00">
        </div>
        <div class="d-field">
          <label>Moyen de paiement</label>
          <select name="payment_method">
            <?php $pmSel = $post['payment_method'] ?? '';
            foreach ([''=>'À définir','carte'=>'Carte bancaire','espèces'=>'Espèces',
                      'virement'=>'Virement','chèque'=>'Chèque'] as $pv => $pl): ?>
              <option value="<?= e($pv) ?>" <?= $pmSel === $pv ? 'selected' : '' ?>><?= e($pl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="d-field" style="display:flex;align-items:center;gap:.65rem;padding-top:1.8rem;">
          <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;text-transform:none;letter-spacing:0;font-size:.9rem;color:var(--d-t1);margin-bottom:0;">
            <input type="checkbox" name="quote_accepted" value="1"
                   <?= !empty($post['quote_accepted']) ? 'checked' : '' ?>
                   style="width:auto;accent-color:#22c55e;">
            Devis accepté
          </label>
        </div>
      </div>
      <div class="d-field">
        <label>Notes internes (dispatcher)</label>
        <textarea name="notes_admin" placeholder="Notes confidentielles, instructions spéciales…" style="min-height:70px;"><?= e($post['notes_admin'] ?? '') ?></textarea>
      </div>
    </div>
  </div>

  <!-- SAVEBAR -->
  <div class="d-savebar">
    <a href="<?= e(url_for('dispatcher/interventions.php')) ?>" class="d-btn d-btn--secondary">Annuler</a>
    <button type="submit" class="d-btn d-btn--primary d-btn--lg">Créer l'intervention</button>
  </div>

</form>
</div><!-- /.d-content -->

<script>
(function(){
  /* ── Bascule mode client ── */
  var rExisting = document.getElementById('r-existing');
  var rNew      = document.getElementById('r-new');
  var bExisting = document.getElementById('block-existing');
  var bNew      = document.getElementById('block-new');

  function toggleClientMode(){
    var isNew = rNew && rNew.checked;
    if(bExisting) bExisting.style.display = isNew ? 'none' : 'block';
    if(bNew)      bNew.style.display      = isNew ? 'block' : 'none';
    if(!isNew && searchInput && !clientIdInp.value) setTimeout(function(){ searchInput.focus(); }, 0);
  }
  if(rExisting) rExisting.addEventListener('change', toggleClientMode);
  if(rNew)      rNew.addEventListener('change', toggleClientMode);

  /* ── Recherche client AJAX ── */
  var searchInput  = document.getElementById('client-search');
  var dropdown     = document.getElementById('client-dropdown');
  var clientIdInp  = document.getElementById('inp-client-id');
  var selectedBox  = document.getElementById('client-selected');
  var selectedText = document.getElementById('client-selected-text');
  var clearBtn     = document.getElementById('client-clear');

  var searchTimer;
  var apiBase = <?= json_encode(url_for('dispatcher/api.php')) ?>;

  if(searchInput){
    searchInput.addEventListener('input', function(){
      var val = this.value.trim();
      clearTimeout(searchTimer);
      if(val.length < 2){ dropdown.style.display='none'; return; }
      searchTimer = setTimeout(function(){
        fetch(apiBase + '?action=search_clients&q=' + encodeURIComponent(val))
          .then(function(r){ return r.json(); })
          .then(function(data){
            if(!Array.isArray(data) || data.length === 0){
              dropdown.innerHTML = '<div style="padding:.75rem 1rem;color:var(--d-t2);font-size:.85rem;">Aucun résultat</div>';
              dropdown.style.display = 'block';
              return;
            }
            dropdown.innerHTML = data.map(function(c){
              var name = ((c.lastname||'') + ' ' + (c.firstname||'')).trim() || c.name || 'Client';
              var addr = [c.address, [c.postal_code, c.city].filter(Boolean).join(' ')].filter(Boolean).join(', ');
              var line2 = [c.phone, c.email].filter(Boolean).join(' · ');
              return '<div class="client-result" data-id="'+c.id+'" data-name="'+encodeURIComponent(name)+'" data-phone="'+encodeURIComponent(c.phone||'')+'" data-addr="'+encodeURIComponent(addr)+'" style="padding:.65rem 1rem;cursor:pointer;border-bottom:1px solid var(--d-border);font-size:.87rem;">'
                + '<div style="font-weight:600;color:var(--d-t1);">'+escHtml(name)+'</div>'
                + (addr ? '<div style="font-size:.8rem;color:var(--d-t1);">'+escHtml(addr)+'</div>' : '')
                + (line2 ? '<div style="font-size:.77rem;color:var(--d-t2);">'+escHtml(line2)+'</div>' : '')
                + '</div>';
            }).join('');
            dropdown.querySelectorAll('.client-result').forEach(function(el){
              el.addEventListener('mouseenter', function(){ this.style.background='var(--d-border)'; });
              el.addEventListener('mouseleave', function(){ this.style.background=''; });
              el.addEventListener('click', function(){
                var id   = this.dataset.id;
                var name = decodeURIComponent(this.dataset.name);
                var ph   = decodeURIComponent(this.dataset.phone);
                clientIdInp.value = id;
                var ad   = decodeURIComponent(this.dataset.addr || '');
                selectedText.textContent = [name, ph, ad].filter(Boolean).join('  ·  ');
                selectedBox.style.display  = 'block';
                document.getElementById('client-search-field').style.display = 'none';
                dropdown.style.display     = 'none';
              });
            });
            dropdown.style.display = 'block';
          })
          .catch(function(){ dropdown.style.display='none'; });
      }, 300);
    });

    document.addEventListener('click', function(e){
      if(!searchInput.contains(e.target) && !dropdown.contains(e.target)){
        dropdown.style.display='none';
      }
    });
  }

  if(clearBtn){
    clearBtn.addEventListener('click', function(){
      clientIdInp.value          = '';
      selectedBox.style.display  = 'none';
      document.getElementById('client-search-field').style.display = 'block';
      searchInput.value          = '';
      searchInput.focus();
    });
  }

  /* ── Géocodage ── */
  var btnGeo     = document.getElementById('btn-geocode');
  var geoResult  = document.getElementById('geocode-result');
  var inpLat     = document.getElementById('inp-lat');
  var inpLng     = document.getElementById('inp-lng');

  if(btnGeo){
    btnGeo.addEventListener('click', function(){
      var addr   = (document.getElementById('new-address')     || {}).value || '';
      var postal = (document.getElementById('new-postal-code') || {}).value || '';
      var city   = (document.getElementById('new-city')        || {}).value || '';
      if(!addr && !city){ geoResult.textContent='Remplissez l\'adresse ou la ville.'; return; }
      geoResult.textContent = 'Géolocalisation…';
      btnGeo.disabled = true;
      fetch(apiBase + '?action=geocode&address=' + encodeURIComponent(addr) + '&postal=' + encodeURIComponent(postal) + '&city=' + encodeURIComponent(city))
        .then(function(r){ return r.json(); })
        .then(function(d){
          if(d.lat && d.lng){
            inpLat.value       = d.lat;
            inpLng.value       = d.lng;
            geoResult.textContent = 'Lat: '+d.lat+', Lng: '+d.lng;
            geoResult.style.color = '#22c55e';
          } else {
            geoResult.textContent = 'Adresse introuvable.';
            geoResult.style.color = '#f59e0b';
          }
        })
        .catch(function(){ geoResult.textContent = 'Erreur de géolocalisation.'; })
        .finally(function(){ btnGeo.disabled = false; });
    });
  }

  function escHtml(s){
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  /* ── Presets — type d'intervention ── */
  var categorySelect   = document.getElementById('category-select');
  var typeLabelSelect  = document.getElementById('type_label_select');
  var typeLabelCustom  = document.getElementById('type_label_custom');
  var btnAddType       = document.getElementById('btn-add-type-preset');

  function loadTypePresets(cat) {
    if (!typeLabelSelect) return;
    typeLabelSelect.innerHTML = '<option value="">— Chargement… —</option>';
    if (!cat) {
      typeLabelSelect.innerHTML = '<option value="">— Choisir la catégorie d\'abord —</option>';
      return;
    }
    fetch(apiBase + '?action=get_presets&type=intervention_type&category=' + encodeURIComponent(cat))
      .then(function(r){ return r.json(); })
      .then(function(data){
        typeLabelSelect.innerHTML = '<option value="">— Choisir —</option>';
        if (Array.isArray(data) && data.length > 0) {
          data.forEach(function(p){
            var opt = document.createElement('option');
            opt.value = p.label;
            opt.textContent = p.label;
            typeLabelSelect.appendChild(opt);
          });
        }
        var otherOpt = document.createElement('option');
        otherOpt.value = '__autre__';
        otherOpt.textContent = 'Autre…';
        typeLabelSelect.appendChild(otherOpt);
      })
      .catch(function(){
        typeLabelSelect.innerHTML = '<option value="">— Erreur chargement —</option>';
      });
  }

  if (categorySelect) {
    categorySelect.addEventListener('change', function(){
      loadTypePresets(this.value);
      typeLabelCustom.style.display = 'none';
      typeLabelCustom.value = '';
    });
    // Charge au démarrage si catégorie déjà sélectionnée
    if (categorySelect.value) loadTypePresets(categorySelect.value);
  }

  if (typeLabelSelect) {
    typeLabelSelect.addEventListener('change', function(){
      if (this.value === '__autre__') {
        typeLabelCustom.style.display = 'block';
        typeLabelCustom.focus();
      } else {
        typeLabelCustom.style.display = 'none';
        typeLabelCustom.value = '';
      }
    });
  }

  if (btnAddType) {
    btnAddType.addEventListener('click', function(){
      var cat   = categorySelect ? categorySelect.value : '';
      var label = typeLabelCustom && typeLabelCustom.style.display !== 'none'
                    ? typeLabelCustom.value.trim()
                    : (typeLabelSelect ? typeLabelSelect.value : '');
      if (!label || label === '__autre__') {
        alert('Saisissez ou choisissez un type d\'intervention à ajouter.');
        return;
      }
      var fd = new FormData();
      fd.append('action', 'save_preset');
      fd.append('type', 'intervention_type');
      fd.append('label', label);
      fd.append('category', cat);
      fetch(apiBase, { method:'POST', body:fd })
        .then(function(r){ return r.json(); })
        .then(function(d){
          if (d.success) {
            alert('Preset "'+label+'" ajouté.');
            if (cat) loadTypePresets(cat);
          }
        });
    });
  }

  /* ── Matériaux dynamiques ── */
  var materialsContainer = document.getElementById('materials-container');
  var materialsJsonInp   = document.getElementById('materials_json');
  var materialPresets    = [];
  var materialRows       = [];

  // Charger les presets matériaux
  fetch(apiBase + '?action=get_presets&type=material')
    .then(function(r){ return r.json(); })
    .then(function(data){ if (Array.isArray(data)) materialPresets = data; })
    .catch(function(){});

  function renderMaterialRows() {
    if (!materialsContainer) return;
    materialsContainer.innerHTML = '';
    materialRows.forEach(function(row, idx){
      var div = document.createElement('div');
      div.style.cssText = 'display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;flex-wrap:wrap;';
      // Sélect matériau
      var sel = document.createElement('select');
      sel.className = 'd-input';
      sel.style.flex = '2';
      sel.innerHTML = '<option value="">— Choisir —</option>';
      var groups = {};
      materialPresets.forEach(function(p){
        var g = p.group || 'Général';
        if (!groups[g]) { groups[g] = document.createElement('optgroup'); groups[g].label = g; sel.appendChild(groups[g]); }
        var opt = document.createElement('option');
        opt.value = p.label;
        opt.textContent = p.label;
        if (p.label === row.name) opt.selected = true;
        groups[g].appendChild(opt);
      });
      var otherOpt2 = document.createElement('option');
      otherOpt2.value = '__autre__';
      otherOpt2.textContent = 'Autre…';
      if (row.name && !materialPresets.find(function(p){ return p.label===row.name; })) {
        otherOpt2.selected = true;
      }
      sel.appendChild(otherOpt2);
      sel.addEventListener('change', function(){
        if (this.value !== '__autre__') {
          materialRows[idx].name = this.value;
          customInput.style.display = 'none';
          customInput.value = '';
        } else {
          customInput.style.display = 'block';
        }
        syncMaterialsJson();
      });
      // Custom input
      var customInput = document.createElement('input');
      customInput.type = 'text';
      customInput.className = 'd-input';
      customInput.placeholder = 'Nom du matériau';
      customInput.style.flex = '2';
      customInput.value = '';
      // Si le nom actuel n'est pas dans les presets, afficher le champ
      var isCustom = row.name && !materialPresets.find(function(p){ return p.label===row.name; });
      customInput.style.display = isCustom ? 'block' : 'none';
      if (isCustom) customInput.value = row.name;
      customInput.addEventListener('input', function(){
        materialRows[idx].name = this.value;
        syncMaterialsJson();
      });
      // Quantité
      var qtyInput = document.createElement('input');
      qtyInput.type = 'number';
      qtyInput.className = 'd-input';
      qtyInput.min = '0';
      qtyInput.step = '0.1';
      qtyInput.placeholder = 'Qté';
      qtyInput.style.width = '80px';
      qtyInput.value = row.qty || '';
      qtyInput.addEventListener('input', function(){
        materialRows[idx].qty = this.value;
        syncMaterialsJson();
      });
      // Unité
      var unitSel = document.createElement('select');
      unitSel.className = 'd-input';
      unitSel.style.width = '90px';
      ['pièce','m','ml','kg','L','boîte'].forEach(function(u){
        var o = document.createElement('option');
        o.value = u; o.textContent = u;
        if (u === row.unit) o.selected = true;
        unitSel.appendChild(o);
      });
      unitSel.addEventListener('change', function(){
        materialRows[idx].unit = this.value;
        syncMaterialsJson();
      });
      // Supprimer
      var delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.textContent = '×';
      delBtn.className = 'd-btn d-btn--ghost d-btn--sm';
      delBtn.style.cssText = 'color:#ef4444;flex-shrink:0;';
      delBtn.addEventListener('click', function(){
        materialRows.splice(idx, 1);
        renderMaterialRows();
        syncMaterialsJson();
      });
      div.appendChild(sel);
      div.appendChild(customInput);
      div.appendChild(qtyInput);
      div.appendChild(unitSel);
      div.appendChild(delBtn);
      materialsContainer.appendChild(div);
    });
  }

  function syncMaterialsJson() {
    if (!materialsJsonInp) return;
    var arr = materialRows.filter(function(r){ return r.name; });
    materialsJsonInp.value = JSON.stringify(arr);
  }

  window.addMaterialRow = function() {
    // Si les presets ne sont pas encore chargés, on attend 300ms et réessaie
    materialRows.push({ name:'', qty:'1', unit:'pièce' });
    renderMaterialRows();
    syncMaterialsJson();
  };

  // Restaurer les lignes si repopulation après erreur
  (function(){
    var existing = materialsJsonInp ? materialsJsonInp.value : '[]';
    try {
      var parsed = JSON.parse(existing);
      if (Array.isArray(parsed) && parsed.length > 0) {
        materialRows = parsed;
        // Attendre que les presets soient chargés
        setTimeout(renderMaterialRows, 400);
      }
    } catch(e){}
  })();

  /* ── Validation formulaire ── */
  var form = document.getElementById('form-new-interv');
  if(form){
    form.addEventListener('submit', function(e){
      var mode = document.querySelector('input[name="client_mode"]:checked');
      if(mode && mode.value === 'existing'){
        if(!clientIdInp.value || clientIdInp.value === '0'){
          e.preventDefault();
          alert('Veuillez sélectionner un client existant ou choisir "Nouveau client".');
        }
      }
    });
  }
})();
</script>

<style>
.cm-switch { display:inline-flex; background:var(--d-card-2); border:1px solid var(--d-border); border-radius:10px; padding:3px; margin-bottom:1.1rem; }
.cm-opt { display:block; cursor:pointer; margin:0; }
.cm-opt input { position:absolute; opacity:0; pointer-events:none; }
.cm-opt span { display:block; padding:.5rem 1.1rem; border-radius:8px; font-size:.88rem; font-weight:600; color:var(--d-t2); }
.cm-opt input:checked + span { background:#F07B1D; color:#fff; }
.cm-opt input:focus-visible + span { outline:2px solid #F07B1D; outline-offset:2px; }
.pl-note { font-size:.8rem; color:var(--d-t2); background:rgba(240,123,29,.07); border-radius:8px; padding:.55rem .75rem; margin:.1rem 0 .9rem; }
.pl-head { display:flex; flex-wrap:wrap; align-items:baseline; justify-content:space-between; gap:.25rem .75rem; margin:.4rem 0 .5rem; }
.pl-title { font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--d-t2); }
.pl-hint { font-size:.78rem; color:var(--d-t2); }
.pl-cal { border:1px solid var(--d-border); border-radius:10px; padding:.5rem; background:#fff; }
.pl-cal .fc { font-family:inherit; font-size:.78rem; }
.pl-cal .fc .fc-toolbar-title { font-size:1rem; font-weight:700; }
.pl-cal .fc .fc-button { background:var(--d-card-2); border:1px solid var(--d-border); color:var(--d-t1); font-size:.76rem; font-weight:600; }
.pl-cal .fc .fc-button-primary:not(:disabled).fc-button-active { background:var(--d-navy); border-color:var(--d-navy); color:#fff; }
.pl-cal .fc-event.pl-busy { background:#e5e7eb !important; border:none !important; color:#374151 !important; cursor:default; }
.pl-cal .fc-event.pl-busy .fc-event-main { color:#374151; }
.pl-cal .fc-event.pl-new { background:#F07B1D !important; border:none !important; box-shadow:0 2px 8px rgba(240,123,29,.45); }
.pl-cal .fc-timegrid-col.fc-day-today { background:rgba(238,125,26,.05) !important; }
@media (max-width: 900px) { .pl-cal { padding:.3rem; } .pl-cal .fc .fc-toolbar { flex-wrap:wrap; gap:.4rem; } }
</style>
<script>
/* Planning de la semaine : on clique sur un créneau pour placer l'intervention, on la déplace
   ou l'allonge à la souris ; la date, l'heure et la durée se remplissent toutes seules. Les
   interventions déjà prévues apparaissent en gris (celles des techniciens choisis seulement). */
(function () {
  var el = document.getElementById('pl-cal');
  if (!el || typeof FullCalendar === 'undefined') { if (el) el.style.display = 'none'; return; }
  var dIn = document.getElementById('inp-date'), tIn = document.getElementById('inp-time'), durIn = document.getElementById('inp-dur');
  var t1 = document.getElementById('sel-tech1'), t2 = document.getElementById('sel-tech2');
  var note = document.getElementById('tech2-note'), filt = document.getElementById('pl-filter');
  var api = <?= json_encode(url_for('dispatcher/api.php')) ?>;
  var phone = window.matchMedia('(max-width: 900px)').matches;
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var ymd = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var hm = function (d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()); };
  var newEv = null;

  function chosen() { return [t1.value, t2.value].filter(Boolean).map(Number); }
  function durLabel(m) { return m % 60 ? Math.floor(m / 60) + 'h' + pad(m % 60) : (m / 60) + (m === 60 ? ' heure' : ' heures'); }
  function setDur(m) {
    m = Math.max(30, Math.round(m / 30) * 30);
    if (!durIn.querySelector('option[value="' + m + '"]')) {
      var o = document.createElement('option'); o.value = m; o.textContent = durLabel(m);
      var after = Array.prototype.find.call(durIn.options, function (x) { return Number(x.value) > m; });
      durIn.insertBefore(o, after || null);
    }
    durIn.value = String(m);
  }
  function fromInputs() {
    if (!dIn.value) return null;
    var s = new Date(dIn.value + 'T' + (tIn.value || '08:00') + ':00');
    if (isNaN(s)) return null;
    return { start: s, end: new Date(s.getTime() + (Number(durIn.value) || 60) * 60000) };
  }
  function place(start, end, fromCal) {
    if (newEv) newEv.remove();
    newEv = cal.addEvent({ id: 'nouvelle', title: 'Nouvelle intervention', start: start, end: end, classNames: ['pl-new'], editable: true, durationEditable: true });
    if (fromCal) { dIn.value = ymd(start); tIn.value = hm(start); setDur((end - start) / 60000); }
  }
  function syncFromEvent(ev) { dIn.value = ymd(ev.start); tIn.value = hm(ev.start); setDur(((ev.end || new Date(ev.start.getTime() + 3600000)) - ev.start) / 60000); }

  var cal = new FullCalendar.Calendar(el, {
    locale: 'fr', initialView: phone ? 'timeGridDay' : 'timeGridWeek', height: phone ? 560 : 640,
    headerToolbar: { left: 'prev,next today', center: 'title', right: phone ? '' : 'timeGridWeek,timeGridDay' },
    firstDay: 1, hiddenDays: phone ? [] : [0], dayHeaderFormat: phone ? { weekday: 'long', day: 'numeric', month: 'long' } : { weekday: 'short', day: '2-digit', month: '2-digit' }, allDaySlot: false, nowIndicator: true,
    slotDuration: '00:30:00', slotMinTime: '07:00:00', slotMaxTime: '20:00:00', scrollTime: '08:00:00',
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false }, slotLabelFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    selectable: true, selectMirror: true, unselectAuto: true, eventOverlap: true, selectOverlap: true,
    selectLongPressDelay: 250, eventLongPressDelay: 250,
    select: function (info) {
      var end = info.end;
      if ((end - info.start) <= 30 * 60000) end = new Date(info.start.getTime() + (Number(durIn.value) || 60) * 60000);
      place(info.start, end, true); cal.unselect();
    },
    eventDrop: function (info) { if (info.event.id === 'nouvelle') syncFromEvent(info.event); else info.revert(); },
    eventResize: function (info) { if (info.event.id === 'nouvelle') syncFromEvent(info.event); else info.revert(); },
    eventDidMount: function (info) { var p = info.event.extendedProps || {}; if (p.client) info.el.title = [p.client, p.technician].filter(Boolean).join(' · '); },
    events: function (info, ok, ko) {
      fetch(api + '?action=calendar_events&start=' + info.startStr.substring(0, 10) + '&end=' + info.endStr.substring(0, 10), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!Array.isArray(data)) return ko('Erreur');
          var ids = chosen();
          ok(data.filter(function (e) {
            if (!ids.length) return true;
            var t = (e.extendedProps && e.extendedProps.tech_ids) || [];
            return t.some(function (x) { return ids.indexOf(Number(x)) !== -1; });
          }).map(function (e) {
            var p = e.extendedProps || {};
            return { id: 'iv' + e.id, title: (p.technician ? p.technician + ' · ' : '') + (p.client || 'Intervention'), start: e.start, end: e.end,
                     classNames: ['pl-busy'], editable: false, extendedProps: p };
          }));
        }).catch(ko);
    }
  });
  cal.render();
  var init = fromInputs();
  if (init) { cal.gotoDate(init.start); place(init.start, init.end, false); }

  [dIn, tIn, durIn].forEach(function (x) { x.addEventListener('change', function () {
    var r = fromInputs(); if (!r) { if (newEv) { newEv.remove(); newEv = null; } return; }
    place(r.start, r.end, false); cal.gotoDate(r.start);
  }); });
  function onTech() {
    if (t2.value && t2.value === t1.value) t2.value = '';
    Array.prototype.forEach.call(t2.options, function (o) { o.disabled = !!o.value && o.value === t1.value; });
    note.style.display = t2.value ? 'block' : 'none';
    var names = [t1, t2].filter(function (s) { return s.value; }).map(function (s) { return s.options[s.selectedIndex].text.replace(/ \(inactif\)$/, ''); });
    filt.textContent = names.length ? 'En gris : les interventions de ' + names.join(' et ') + '.' : 'En gris : toutes les interventions prévues.';
    cal.refetchEvents();
  }
  t1.addEventListener('change', onTech); t2.addEventListener('change', onTech); onTech();
})();
</script>

<?php require __DIR__.'/partials/footer.php'; ?>
