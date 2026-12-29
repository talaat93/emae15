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
    elseif (!in_array((string)$_POST['category'], newiv_trades(), true)) $errors[] = 'Corps de métier inconnu.';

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
        $level         = array_key_exists((string)($_POST['level'] ?? ''), newiv_levels()) ? (string)$_POST['level'] : 'normale';
        $levelFields   = newiv_level_fields($level);
        $quoteAccepted = !empty($_POST['quote_accepted']) ? 1 : 0;
        $techId        = (int)($_POST['technician_id'] ?? 0);
        $tech2Id       = (int)($_POST['technician2_id'] ?? 0);
        // Un seul technicien choisi, dans la 2e case : il devient le principal.
        if ($techId <= 0 && $tech2Id > 0) { $techId = $tech2Id; $tech2Id = 0; }
        if ($tech2Id === $techId) $tech2Id = 0;
        $amountHt      = trim((string)($_POST['amount_ht'] ?? ''));
        $announced     = !empty($_POST['price_announced']);
        $agreed        = !empty($_POST['client_agreed']);
        [$vatFields, $clientType] = disp_vat_values();
        // Estimation : codes et quantités du formulaire, prix et TVA calculés ici à partir de la grille.
        $estLines = newiv_estimate_lines((array)($_POST['est_code'] ?? []), (array)($_POST['est_qty'] ?? []), price_grid_map());
        $est = $estLines ? qual_estimate($estLines, iv_vat_rate($vatFields, ['client_type' => $clientType ?? ''])) : null;
        if ($amountHt === '' && $est && (float)$est['total_ht'] > 0) $amountHt = (string)$est['total_ht'];

        $data = [
            'client_id'          => $clientId,
            'dispatcher_id'      => (int)$disp['id'],
            'technician_id'      => $techId ?: null,
            'scheduled_date'     => trim((string)($_POST['scheduled_date']     ?? '')),
            'scheduled_time'     => trim((string)($_POST['scheduled_time']     ?? '')),
            'duration_estimate'  => (int)($_POST['duration_estimate']          ?? 60),
            'urgency'            => $levelFields['urgency'],
            'priority'           => $levelFields['priority'],
            'category'           => trim((string)($_POST['category']           ?? '')),
            'type_label'         => (function() {
                $custom = trim((string)($_POST['type_label_custom'] ?? ''));
                $sel    = trim((string)($_POST['type_label'] ?? ''));
                $precise = $custom !== '' ? $custom : (($sel !== '' && $sel !== '__autre__') ? $sel : '');
                return newiv_type_label((string)($_POST['request_kind'] ?? ''), (string)($_POST['installation_type'] ?? ''), $precise);
            })(),
            'installation_type'  => trim((string)($_POST['installation_type']  ?? '')),
            'fault_reported'     => trim((string)($_POST['fault_reported']     ?? '')),
            'description'        => trim((string)($_POST['description']        ?? '')),
            'materials_needed'   => trim((string)($_POST['materials_json'] ?? $_POST['materials_needed'] ?? '')),
            'notes_admin'        => newiv_notes((string)($_POST['notes_admin'] ?? ''), $level, $announced, $agreed, $est, 'money_fr'),
            'quote_accepted'     => $quoteAccepted,
            'amount_ht'          => $amountHt !== '' ? $amountHt : null,
            'payment_method'     => trim((string)($_POST['payment_method']     ?? '')),
            'status'             => 'a_assigner',
            'latitude'           => trim((string)($_POST['latitude']           ?? '')),
            'longitude'          => trim((string)($_POST['longitude']          ?? '')),
        ];

        $ivId = create_intervention($data);
        update_intervention($ivId, $vatFields + ['price_announced' => $announced ? 1 : 0, 'client_agreed' => $agreed ? 1 : 0]);
        if ($clientType !== null) db_execute('UPDATE clients SET client_type = ? WHERE id = ?', [$clientType, $clientId]);
        if (($pr = disp_photo_request_value()) !== null) update_intervention($ivId, ['photos_required' => $pr]);
        log_intervention_history($ivId, null, 'a_assigner', 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Création de l\'intervention');

        /* Si technicien assigné → statut assigné */
        if ($techId > 0) {
            update_intervention($ivId, ['status' => 'assigné']);
            log_intervention_history($ivId, 'a_assigner', 'assigné', 'dispatcher', (int)$disp['id'], (string)$disp['name'], 'Technicien assigné à la création');

            notify_intervention_assigned($ivId, !empty($_POST['notify_client']));
        }

        /* 2e technicien : renfort, et un rapport chacun réuni dans le même rapport PDF */
        if ($techId > 0 && $tech2Id > 0) {
            update_intervention($ivId, ['report_mode' => 'chacun']);
            $r2 = team_add($ivId, $tech2Id, $disp);
            if (!$r2['ok']) flash('error', '2e technicien non ajouté : '.$r2['error']);
        }

        // Le site retient ce qui est nouveau (rue, nom, marque, modèle, panne) pour la prochaine fois.
        try {
            $cl = get_client_by_id($clientId) ?? [];
            saisie_apprendre(['firstname' => (string)($cl['firstname'] ?? ''), 'lastname' => (string)($cl['lastname'] ?? ''),
                'address' => (string)($cl['address'] ?? ''), 'postal' => (string)($cl['postal_code'] ?? ''),
                'category' => $data['category'], 'famille' => (string)($_POST['ref_famille'] ?? ''), 'installation' => $data['installation_type'], 'fault' => $data['fault_reported']]);
        } catch (Throwable $e) { error_log('[EMAE saisie] '.$e->getMessage()); }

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
// Grille tarifaire pour l'étape 3 : codes et libellés seulement (les montants sont calculés par le serveur).
$gridRows = array_map(static fn($r) => ['code' => (string)$r['code'], 'label' => (string)$r['label'], 'cat' => (string)$r['category']], price_grid_rows(true));
$estPosted = [];
foreach ((array)($post['est_code'] ?? []) as $k => $c) if (trim((string)$c) !== '') $estPosted[] = ['code' => (string)$c, 'qty' => (string)($post['est_qty'][$k] ?? '1')];
?>

<!-- TOPBAR -->
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div class="d-topbar-title">Nouvelle intervention</div>
  </div>
  <a href="<?= e(url_for('dispatcher/interventions.php')) ?>" class="d-btn d-btn--secondary d-btn--sm">← Retour</a>
</div>

<div class="d-content ni-page">

<?php if (!empty($errors)): ?>
  <div class="d-flash d-flash--error" style="margin-bottom:1.25rem;">
    <?= implode(' • ', array_map('e', $errors)) ?>
  </div>
<?php endif; ?>

<nav class="ni-steps" aria-label="Étapes">
  <?php foreach ([1 => 'Client', 2 => 'Qualification', 3 => 'Tarif', 4 => 'Planification'] as $sn => $sl): ?>
    <a href="#etape-<?= $sn ?>" class="ni-stepnav" data-go="<?= $sn ?>"><span class="ni-num"><?= $sn ?></span><span class="ni-stepl"><?= e($sl) ?></span></a>
  <?php endforeach; ?>
  <div class="ni-progress" aria-hidden="true"><div id="ni-progress-bar"></div></div>
</nav>
<div id="ni-draft" class="ni-draft" hidden></div>

<div class="ni-layout">
<form method="post" id="form-new-interv" class="ni-main" autocomplete="off">
  <input type="hidden" name="csrf_token"  value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="client_id"   id="inp-client-id" value="<?= e($post['client_id'] ?? '') ?>">
  <input type="hidden" name="latitude"    id="inp-lat"       value="<?= e($post['latitude']  ?? '') ?>">
  <input type="hidden" name="longitude"   id="inp-lng"       value="<?= e($post['longitude'] ?? '') ?>">

  <!-- ═══════════════════════════════════════════
       SECTION 1 — CLIENT
  ══════════════════════════════════════════════ -->
  <section class="d-card d-form-section ni-step" id="etape-1" data-step="1">
    <div class="d-card-head">
      <div class="d-card-title"><span class="ni-num">1</span> Client</div>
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

      <?php $ctSel = (string)($post['client_type'] ?? ($preClient['client_type'] ?? '')); ?>
      <div class="ni-field-k">Type de client</div>
      <div class="ni-chips" role="radiogroup" aria-label="Type de client" style="margin-bottom:1rem;">
        <?php foreach (['particulier' => 'Particulier', 'professionnel' => 'Professionnel (société, agence, syndic)'] as $ck => $cl): ?>
          <label class="ni-chip"><input type="radio" name="client_type" value="<?= e($ck) ?>" <?= $ctSel === $ck ? 'checked' : '' ?>><span><?= e($cl) ?></span></label>
        <?php endforeach; ?>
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
        <div id="client-history" class="ni-history" hidden></div>
      </div>

      <!-- Nouveau client -->
      <div id="block-new" style="display:<?= $clientMode === 'new' ? 'block' : 'none' ?>;">
        <div class="d-form-section-title">Informations du nouveau client</div>
        <div class="d-grid-2">
          <div class="d-field">
            <label class="req" for="new-phone">Téléphone</label>
            <div class="ni-phone">
              <input type="tel" name="new_phone" id="new-phone" value="<?= e($post['new_phone'] ?? '') ?>" placeholder="06 12 34 56 78" autocomplete="off">
              <button type="button" class="d-btn d-btn--secondary d-btn--sm" id="btn-paste-phone" title="Coller le numéro copié (iPhone : Récents, appui long sur le numéro, Copier)">Coller le numéro</button>
            </div>
            <div id="phone-known" class="ni-known" hidden></div>
          </div>
          <div class="d-field">
            <label>Email</label>
            <input type="email" name="new_email" value="<?= e($post['new_email'] ?? '') ?>" placeholder="jean.dupont@mail.com">
          </div>
        </div>
        <div class="d-grid-2">
          <div class="d-field">
            <label class="req">Nom</label>
            <input type="text" name="new_lastname" data-saisie="nom" value="<?= e($post['new_lastname'] ?? '') ?>" placeholder="Dupont">
          </div>
          <div class="d-field">
            <label>Prénom</label>
            <input type="text" name="new_firstname" data-saisie="prenom" value="<?= e($post['new_firstname'] ?? '') ?>" placeholder="Jean">
          </div>
        </div>
        <div class="d-field" id="field-address">
          <label>Adresse</label>
          <input type="text" name="new_address" id="new-address" data-saisie="adresse" data-saisie-cp="new-postal-code" value="<?= e($post['new_address'] ?? '') ?>" placeholder="12 rue de la Paix">
        </div>
        <div class="d-grid-2">
          <div class="d-field">
            <label>Code postal</label>
            <input type="text" name="new_postal_code" id="new-postal-code" inputmode="numeric" maxlength="5" data-cp-city="new-city" data-cp-api="<?= e(url_for('dispatcher/api.php')) ?>" value="<?= e($post['new_postal_code'] ?? '') ?>" placeholder="75001">
          </div>
          <div class="d-field">
            <label>Ville</label>
            <input type="text" name="new_city" id="new-city" data-cp-postal="new-postal-code" value="<?= e($post['new_city'] ?? '') ?>" placeholder="Paris">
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
  </section>

  <!-- ═══════════════════════════════════════════
       ÉTAPE 2 — QUALIFICATION : métier, type de demande, appareil, symptômes, priorité
  ══════════════════════════════════════════════ -->
  <section class="d-card d-form-section ni-step" id="etape-2" data-step="2">
    <div class="d-card-head"><div class="d-card-title"><span class="ni-num">2</span> Qualification de l'appel</div></div>
    <div class="d-card-body">
      <?php $catSel = (string)($post['category'] ?? ''); ?>
      <div class="ni-field-k">Corps de métier <span class="req-star">*</span></div>
      <?php $trades = array_intersect_key($catsCfg, array_flip(newiv_trades())); ?>
      <div class="ni-trades" role="radiogroup" aria-label="Corps de métier">
        <?php foreach ($trades as $ck => $cv): ?>
          <button type="button" class="ni-trade<?= $catSel === $ck ? ' on' : '' ?>" data-cat="<?= e($ck) ?>" role="radio" aria-checked="<?= $catSel === $ck ? 'true' : 'false' ?>">
            <img src="<?= e(asset_url('assets/img/metiers/'.$ck.'.png')) ?>" alt="" width="56" height="56" loading="lazy">
            <span><?= e($cv['label']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <select name="category" id="category-select" class="ni-hidden" tabindex="-1" aria-hidden="true">
        <option value=""></option>
        <?php foreach ($trades as $ck => $cv): ?><option value="<?= e($ck) ?>" <?= $catSel === $ck ? 'selected' : '' ?>><?= e($cv['label']) ?></option><?php endforeach; ?>
      </select>

      <?php $kindSel = (string)($post['request_kind'] ?? 'depannage'); ?>
      <div class="ni-field-k">Type de demande</div>
      <div class="ni-chips" role="radiogroup" aria-label="Type de demande">
        <?php foreach (newiv_request_kinds() as $kk => $kl): ?>
          <label class="ni-chip"><input type="radio" name="request_kind" value="<?= e($kk) ?>" <?= $kindSel === $kk ? 'checked' : '' ?>><span><?= e($kl) ?></span></label>
        <?php endforeach; ?>
      </div>

      <div class="ni-field-k">Équipement et symptômes</div>
      <?= ref_picker_html(['cat' => 'category-select', 'install' => 'f-installation', 'fault' => 'f-fault', 'fault_mode' => 'append']) ?>
      <input type="hidden" id="f-installation" name="installation_type" value="<?= e($post['installation_type'] ?? '') ?>">
      <div class="d-field">
        <label for="f-fault">Panne et informations complémentaires</label>
        <textarea id="f-fault" name="fault_reported" rows="3" placeholder="Cliquez sur les symptômes ci-dessus, puis ajoutez : code erreur, depuis quand, circonstances…"><?= e($post['fault_reported'] ?? '') ?></textarea>
      </div>

        <div class="d-field">
          <label for="type_label_select">Intitulé précis <small style="font-weight:400;color:var(--d-t3);">(liste selon la famille choisie ; sinon « type de demande — appareil »)</small></label>
          <div style="display:flex;gap:.5rem;align-items:flex-start;">
            <div style="flex:1;">
              <select name="type_label" id="type_label_select" class="d-input">
                <option value="">— Automatique —</option>
                <?php if (!empty($post['type_label']) && $post['type_label'] !== '__autre__'): ?><option value="<?= e($post['type_label']) ?>" selected><?= e($post['type_label']) ?></option><?php endif; ?>
              </select>
              <input type="text" name="type_label_custom" id="type_label_custom" class="d-input" placeholder="Saisir un intitulé…" style="display:none;margin-top:.35rem;" value="">
            </div>
            <button type="button" class="d-btn d-btn--ghost" id="btn-add-type-preset" style="flex-shrink:0;padding:.55rem .9rem;" title="Ajouter cet intitulé aux listes prédéfinies">＋</button>
          </div>
        </div>

      <?php $lvSel = (string)($post['level'] ?? 'normale'); ?>
      <div class="ni-field-k">Priorité</div>
      <div class="ni-levels" role="radiogroup" aria-label="Priorité">
        <?php foreach (newiv_levels() as $lk => [$ll, $ld]): ?>
          <label class="ni-level ni-level--<?= e($lk) ?>"><input type="radio" name="level" value="<?= e($lk) ?>" <?= $lvSel === $lk ? 'checked' : '' ?>>
            <span><b><?= e($ll) ?></b><small><?= e($ld) ?></small></span></label>
        <?php endforeach; ?>
      </div>

      <div id="ni-photos" style="margin-top:1rem;">
        <?= disp_photo_request_field(array_map('strval', (array)($post['photos_required'] ?? []))) ?>
        <div class="ni-photo-note" id="ni-photo-note" hidden></div>
      </div>

      <div class="ni-auto" id="ni-auto" aria-live="polite">
        <div class="ni-auto-k">Résumé automatique</div>
        <div class="ni-auto-t" id="ni-auto-t">Choisissez le métier et le type de demande.</div>
        <div class="ni-auto-s" id="ni-auto-s"></div>
      </div>

      <details class="ni-more">
        <summary>Plus d'options : matériel prévu</summary>
        <div class="d-form-section-title">Matériel prévu</div>
        <div id="materials-container"></div>
        <button type="button" onclick="addMaterialRow()" class="d-btn d-btn--ghost d-btn--sm" style="margin-bottom:.75rem;">Ajouter un matériau</button>
        <input type="hidden" name="materials_json" id="materials_json" value="<?= e($post['materials_json'] ?? '[]') ?>">
      </details>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════
       ÉTAPE 3 — TARIF ET ACCORD DU CLIENT
  ══════════════════════════════════════════════ -->
  <section class="d-card d-form-section ni-step" id="etape-3" data-step="3">
    <div class="d-card-head"><div class="d-card-title"><span class="ni-num">3</span> Tarif et accord du client</div></div>
    <div class="d-card-body">
      <div class="ni-field-k">Prestations prévues <small>(grille Tarifs ; le prix est calculé par le site)</small></div>
      <div id="est-rows" class="ni-est-rows"></div>
      <button type="button" class="d-btn d-btn--ghost d-btn--sm" id="est-add">+ Ajouter une prestation</button>
      <div class="ni-est" id="ni-est" aria-live="polite">
        <div class="ni-est-k">Estimation</div>
        <div class="ni-est-v" id="ni-est-v">Aucune prestation choisie.</div>
        <div class="ni-est-n" id="ni-est-n"></div>
      </div>

      <?php $rate = (string)($post['vat_rate'] ?? ''); ?>
      <div class="d-grid-2">
        <div class="d-field">
          <label for="f-vat">TVA</label>
          <select name="vat_rate" id="f-vat">
            <?php foreach (['' => 'Automatique (10 % ou 20 %)', '10' => '10 % — rénovation, logement de plus de 2 ans', '20' => '20 %', '5.5' => '5,5 % — rénovation énergétique'] as $rv => $rl): ?>
              <option value="<?= e($rv) ?>" <?= $rate === (string)$rv ? 'selected' : '' ?>><?= e($rl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <label class="ni-check" style="align-self:end;margin-bottom:.9rem;">
          <input type="checkbox" name="housing_over_2y" id="f-housing" value="1" <?= !empty($post['housing_over_2y']) ? 'checked' : '' ?>>
          <span>Logement de plus de 2 ans (certifié par le client)</span>
        </label>
      </div>

      <div class="ni-agree">
        <label class="ni-check"><input type="checkbox" name="price_announced" id="f-announced" value="1" <?= !empty($post['price_announced']) ? 'checked' : '' ?>><span><b>Tarif annoncé au client</b></span></label>
        <label class="ni-check"><input type="checkbox" name="client_agreed" id="f-agreed" value="1" <?= !empty($post['client_agreed']) ? 'checked' : '' ?>><span><b>Accord du client pour l'intervention</b></span></label>
        <label class="ni-check"><input type="checkbox" name="quote_accepted" value="1" <?= !empty($post['quote_accepted']) ? 'checked' : '' ?>><span>Devis signé et accepté</span></label>
      </div>

      <?php $pmSel = (string)($post['payment_method'] ?? ''); ?>
      <div class="ni-field-k">Moyen de paiement prévu</div>
      <div class="ni-chips" role="radiogroup" aria-label="Moyen de paiement">
        <?php foreach (['' => 'À définir', 'carte' => 'Carte bancaire', 'espèces' => 'Espèces', 'virement' => 'Virement', 'chèque' => 'Chèque'] as $pv => $pl): ?>
          <label class="ni-chip"><input type="radio" name="payment_method" value="<?= e($pv) ?>" <?= $pmSel === (string)$pv ? 'checked' : '' ?>><span><?= e($pl) ?></span></label>
        <?php endforeach; ?>
      </div>

      <div class="d-grid-2" style="margin-top:.9rem;">
        <div class="d-field">
          <label for="f-amount">Montant HT convenu (facultatif)</label>
          <input type="number" name="amount_ht" id="f-amount" value="<?= e($post['amount_ht'] ?? '') ?>" step="0.01" min="0" placeholder="Sinon : total de l'estimation">
        </div>
      </div>
      <div class="d-field">
        <label for="f-notes">Notes internes (non visibles par le client)</label>
        <textarea name="notes_admin" id="f-notes" placeholder="Informations confidentielles, consignes particulières…" style="min-height:70px;"><?= e($post['notes_admin'] ?? '') ?></textarea>
      </div>
    </div>
  </section>

  <!-- ═══════════════════════════════════════════
       SECTION 2 — PLANIFICATION : techniciens, puis planning de la semaine
  ══════════════════════════════════════════════ -->
  <section class="d-card d-form-section ni-step" id="etape-4" data-step="4">
    <div class="d-card-head">
      <div class="d-card-title"><span class="ni-num">4</span> Planification et technicien</div>
    </div>
    <div class="d-card-body">
      <?php $t1Sel = (int)($post['technician_id'] ?? 0); $t2Sel = (int)($post['technician2_id'] ?? 0); ?>
      <div class="ni-field-k">Techniciens conseillés <small id="tech-cards-why">selon le métier, la distance, la charge du jour et le créneau</small></div>
      <div id="tech-cards" class="ni-techs"><div class="ni-empty">Choisissez le métier à l'étape 2 pour voir les techniciens conseillés.</div></div>
      <div class="d-grid-2">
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
      <label class="ni-check">
        <input type="checkbox" name="notify_client" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($post['notify_client'])) ? 'checked' : '' ?>>
        <span>Prévenir le client du rendez-vous (e-mail ou SMS, selon les réglages des notifications) dès qu'un technicien et une date sont fixés</span>
      </label>
    </div>
  </section>

  <div class="d-savebar">
    <a href="<?= e(url_for('dispatcher/interventions.php')) ?>" class="d-btn d-btn--secondary">Annuler</a>
    <button type="submit" class="d-btn d-btn--primary d-btn--lg">Créer l'intervention</button>
  </div>
</form>

<aside class="ni-side" aria-label="Résumé de l'intervention">
  <div class="ni-sum">
    <div class="ni-sum-h">Résumé</div>
    <dl>
      <dt>Client</dt><dd id="sum-client">—</dd>
      <dt>Demande</dt><dd id="sum-what">—</dd>
      <dt>Priorité</dt><dd id="sum-level">—</dd>
      <dt>Tarif estimé</dt><dd id="sum-price">—</dd>
      <dt>Technicien</dt><dd id="sum-tech">Non assigné</dd>
      <dt>Créneau</dt><dd id="sum-slot">À planifier</dd>
    </dl>
    <button type="submit" form="form-new-interv" class="d-btn d-btn--primary" style="width:100%;justify-content:center;">Créer l'intervention</button>
  </div>
</aside>
</div>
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
              return '<div class="client-result" data-id="'+c.id+'" data-name="'+encodeURIComponent(name)+'" data-phone="'+encodeURIComponent(c.phone||'')+'" data-addr="'+encodeURIComponent(addr)+'" data-type="'+encodeURIComponent(c.client_type||'')+'" data-street="'+encodeURIComponent(c.address||'')+'" data-postal="'+encodeURIComponent(c.postal_code||'')+'" data-city="'+encodeURIComponent(c.city||'')+'" style="padding:.65rem 1rem;cursor:pointer;border-bottom:1px solid var(--d-border);font-size:.87rem;">'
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
                if (window.niClientChosen) window.niClientChosen(id, {
                  name: name, type: decodeURIComponent(this.dataset.type || ''),
                  address: decodeURIComponent(this.dataset.street || ''), postal: decodeURIComponent(this.dataset.postal || ''), city: decodeURIComponent(this.dataset.city || '')
                });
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
      if (window.niClientChosen) window.niClientChosen(0, null);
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

  // Intitulés précis : ceux de la famille choisie d'abord, puis ceux des autres familles du métier,
  // puis ceux ajoutés dans « Listes prédéfinies ».
  var presetCache = {};
  function loadTypePresets(cat) {
    if (!typeLabelSelect) return;
    var keep = typeLabelSelect.value;
    function draw(presets) {
      var R = window.EMAE_REF || { intitule: {} }, fam = window.EMAE_FAM || '', I = R.intitule || {};
      typeLabelSelect.innerHTML = '<option value="">— Automatique (type de demande — appareil) —</option>';
      var groups = [], seen = {};
      if (fam && I[cat + '|' + fam]) groups.push([fam, I[cat + '|' + fam]]);
      Object.keys(I).forEach(function (k) { if (cat && k.indexOf(cat + '|') === 0 && k !== cat + '|' + fam) groups.push([k.split('|')[1], I[k]]); });
      if (presets.length) groups.push(['Listes prédéfinies', presets]);
      groups.forEach(function (g) {
        var og = document.createElement('optgroup'); og.label = g[0];
        g[1].forEach(function (l) { if (seen[l]) return; seen[l] = 1; var o = document.createElement('option'); o.value = o.textContent = l; og.appendChild(o); });
        if (og.children.length) typeLabelSelect.appendChild(og);
      });
      if (keep && keep !== '__autre__' && !seen[keep]) { var k = document.createElement('option'); k.value = k.textContent = keep; typeLabelSelect.appendChild(k); }
      var otherOpt = document.createElement('option'); otherOpt.value = '__autre__'; otherOpt.textContent = 'Autre… (écrire)';
      typeLabelSelect.appendChild(otherOpt);
      typeLabelSelect.value = keep && keep !== '__autre__' ? keep : '';
      if (window.emaeSelectRecherche) window.emaeSelectRecherche(typeLabelSelect);
    }
    if (!cat) { draw([]); return; }
    if (presetCache[cat]) { draw(presetCache[cat]); return; }
    fetch(apiBase + '?action=get_presets&type=intervention_type&category=' + encodeURIComponent(cat))
      .then(function (r) { return r.json(); })
      .then(function (data) { presetCache[cat] = Array.isArray(data) ? data.map(function (p) { return p.label; }) : []; draw(presetCache[cat]); })
      .catch(function () { draw([]); });
  }
  // Famille choisie dans le sélecteur d'appareil : la liste suit.
  document.addEventListener('refchange', function (e) {
    var d = e.detail || {};
    if (window.EMAE_FAM !== d.fam) { window.EMAE_FAM = d.fam; if (categorySelect) loadTypePresets(categorySelect.value); }
  });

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

<script src="<?= e(asset_url('assets/js/suggest.js')) ?>"></script>
<style>
/* Style épuré (façon Apple), limité à cette page. */
.ni-page { background:#f5f5f7; font-family:-apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Inter', system-ui, sans-serif; color:#1d1d1f; }
.ni-page .d-card { border:none; border-radius:20px; box-shadow:0 1px 2px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.04); }
.ni-page .d-card-head { border-bottom:none; padding-bottom:0; }
.ni-page .d-card-title { font-size:1.15rem; font-weight:700; letter-spacing:-.01em; color:#1d1d1f; }
.ni-page input:not([type=checkbox]):not([type=radio]), .ni-page select, .ni-page textarea { border-radius:10px; border-color:#d2d2d7; background:#fff; }
.ni-page input:focus, .ni-page select:focus, .ni-page textarea:focus { border-color:#0a84ff; box-shadow:0 0 0 3px rgba(10,132,255,.18); outline:none; }
.ni-page .d-field label, .ni-page .ni-field-k { color:#6e6e73; font-weight:600; text-transform:none; letter-spacing:0; }
.ni-page .ni-num { background:#1d1d1f; }
.ni-page .ni-steps { background:rgba(245,245,247,.85); backdrop-filter:saturate(180%) blur(16px); -webkit-backdrop-filter:saturate(180%) blur(16px); }
.ni-page .ni-stepnav { border:none; background:transparent; color:#6e6e73; }
.ni-page .ni-stepnav.current { background:#fff; color:#1d1d1f; box-shadow:0 1px 3px rgba(0,0,0,.08); }
.ni-page .ni-progress div { background:#1d1d1f; }
.ni-page .ni-chip span { background:#f5f5f7; border-color:transparent; }
.ni-page .ni-chip input:checked + span { background:#1d1d1f; border-color:#1d1d1f; }
.ni-page .ni-level span { border:1px solid #e5e5ea; border-left-width:4px; border-radius:14px; }
.ni-page .ni-auto, .ni-page .ni-est { background:#f5f5f7; border-radius:14px; }
.ni-page .ni-sum { border:none; border-radius:20px; box-shadow:0 1px 2px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.06); }
.ni-page .d-btn--primary { border-radius:999px; }
.ni-page .cm-switch { background:#f5f5f7; border:none; border-radius:12px; }
.ni-page .cm-opt input:checked + span { background:#fff; color:#1d1d1f; box-shadow:0 1px 3px rgba(0,0,0,.1); }
.ni-hidden { position:absolute !important; width:1px; height:1px; opacity:0; pointer-events:none; }
.ni-steps { position:sticky; top:0; z-index:20; display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; background:var(--d-bg, #f4f5f7); padding:.55rem 0 .7rem; margin-bottom:.4rem; }
.ni-stepnav { display:inline-flex; align-items:center; gap:.45rem; padding:.4rem .8rem .4rem .45rem; border-radius:99px; border:1px solid var(--d-border); background:#fff; color:var(--d-t2); font-size:.84rem; font-weight:600; text-decoration:none; }
.ni-stepnav.current { border-color:var(--d-navy, #16243f); color:var(--d-t1); }
.ni-stepnav.done .ni-num { background:#16a34a; }
.ni-num { display:inline-flex; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:var(--d-navy, #16243f); color:#fff; font-size:.78rem; font-weight:700; flex-shrink:0; }
.d-card-title .ni-num { margin-right:.35rem; }
.ni-progress { flex-basis:100%; height:4px; background:var(--d-border); border-radius:99px; overflow:hidden; }
.ni-progress div { height:100%; width:0; background:#F07B1D; transition:width .25s; }
.ni-layout { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:1.25rem; align-items:start; }
.ni-main .ni-step { margin-bottom:1.25rem; scroll-margin-top:90px; }
.ni-side { position:sticky; top:84px; }
.ni-sum { background:#fff; border:1px solid var(--d-border); border-radius:12px; padding:1rem; box-shadow:0 2px 10px rgba(16,24,40,.05); }
.ni-sum-h { font-size:.74rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:var(--d-t2); margin-bottom:.5rem; }
.ni-sum dl { margin:0 0 .9rem; }
.ni-sum dt { font-size:.72rem; color:var(--d-t3, #8c99ad); margin-top:.55rem; }
.ni-sum dd { margin:.1rem 0 0; font-size:.87rem; font-weight:600; color:var(--d-t1); overflow-wrap:anywhere; }
.ni-field-k { font-size:.78rem; font-weight:700; color:var(--d-t2); margin:.9rem 0 .45rem; }
.ni-field-k:first-child { margin-top:0; }
.ni-field-k small { font-weight:400; color:var(--d-t3, #8c99ad); }
.req-star { color:var(--d-danger); }
.ni-chips { display:flex; flex-wrap:wrap; gap:.4rem; }
.ni-chip { margin:0; cursor:pointer; }
.ni-chip input { position:absolute; opacity:0; pointer-events:none; }
.ni-chip span { display:block; padding:.45rem .85rem; border:1px solid var(--d-border); border-radius:99px; background:#fff; font-size:.85rem; font-weight:500; color:var(--d-t1); }
.ni-chip input:checked + span { background:var(--d-navy, #16243f); border-color:var(--d-navy, #16243f); color:#fff; }
.ni-chip input:focus-visible + span, .ni-level input:focus-visible + span { outline:2px solid #F07B1D; outline-offset:2px; }
.ni-trades { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:.75rem; }
.ni-trade { display:flex; flex-direction:column; align-items:center; gap:.55rem; padding:1rem .5rem .85rem; border:1px solid transparent; border-radius:18px; background:#f5f5f7; font:inherit; font-size:.86rem; font-weight:600; color:#1d1d1f; cursor:pointer; transition:transform .15s, background .15s, box-shadow .15s; }
.ni-trade img { width:56px; height:56px; border-radius:13px; box-shadow:0 4px 12px rgba(0,0,0,.12); }
.ni-trade:hover { background:#ebebf0; transform:translateY(-1px); }
.ni-trade.on { background:#fff; border-color:#1d1d1f; box-shadow:0 6px 20px rgba(0,0,0,.08); }
.ni-trade:focus-visible { outline:2px solid #0a84ff; outline-offset:2px; }
.ni-levels { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:.5rem; }
.ni-level { margin:0; cursor:pointer; }
.ni-level input { position:absolute; opacity:0; pointer-events:none; }
.ni-level span { display:flex; flex-direction:column; gap:.1rem; height:100%; padding:.65rem .8rem; border:1px solid var(--d-border); border-left-width:4px; border-radius:10px; background:#fff; }
.ni-level small { color:var(--d-t2); font-size:.76rem; }
.ni-level--normale span { border-left-color:#16a34a; } .ni-level--urgente span { border-left-color:#f59e0b; } .ni-level--critique span { border-left-color:#dc2626; }
.ni-level--normale input:checked + span { background:#f0fdf4; border-color:#16a34a; }
.ni-level--urgente input:checked + span { background:#fffbeb; border-color:#f59e0b; }
.ni-level--critique input:checked + span { background:#fef2f2; border-color:#dc2626; }
.ni-auto, .ni-est { background:var(--d-card-2, #f6f8fb); border-radius:10px; padding:.75rem .9rem; margin-top:1rem; }
.ni-auto-k, .ni-est-k { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--d-t2); }
.ni-auto-t { font-weight:700; color:var(--d-t1); margin-top:.2rem; }
.ni-auto-s, .ni-est-n { font-size:.84rem; color:var(--d-t2); margin-top:.15rem; }
.ni-est-v { font-size:1.1rem; font-weight:700; color:var(--d-t1); margin-top:.2rem; }
.ni-more { margin-top:1rem; border-top:1px solid var(--d-border); padding-top:.8rem; }
.ni-more summary { cursor:pointer; font-weight:600; font-size:.88rem; color:var(--d-t1); }
.ni-est-rows .ni-est-row { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; margin-bottom:.45rem; }
.ni-est-row select { flex:1; min-width:0; } .ni-est-row input[type=number] { width:80px; }
.ni-est-row .emae-select-recherche { flex-basis:100%; }
.ni-agree { display:flex; flex-direction:column; gap:.35rem; margin:.6rem 0 .3rem; }
.ni-check { display:flex; align-items:flex-start; gap:.55rem; cursor:pointer; font-size:.88rem; color:var(--d-t1); margin:0; text-transform:none; letter-spacing:0; font-weight:400; }
.ni-check input { width:auto; margin-top:.2rem; accent-color:#F07B1D; }
.ni-history { margin-top:.6rem; border:1px solid var(--d-border); border-radius:8px; padding:.6rem .8rem; font-size:.83rem; }
.ni-history b { display:block; font-size:.74rem; text-transform:uppercase; letter-spacing:.05em; color:var(--d-t2); margin-bottom:.3rem; }
.ni-history a { display:flex; justify-content:space-between; gap:.6rem; padding:.25rem 0; color:var(--d-t1); text-decoration:none; border-top:1px solid var(--d-border); }
.ni-history a:first-of-type { border-top:none; }
.ni-history a span:last-child { color:var(--d-t2); white-space:nowrap; }
.ni-techs { display:flex; flex-direction:column; border:1px solid #e5e5ea; border-radius:14px; overflow:hidden; margin-bottom:.9rem; max-height:300px; overflow-y:auto; background:#fff; }
.ni-tech { display:flex; align-items:center; gap:.65rem; padding:.5rem .75rem; border-top:1px solid #f0f0f3; }
.ni-tech:first-child { border-top:none; }
.ni-tech.best { background:#fffaf5; }
.ni-tech.sel, .ni-tech.sel2 { background:#f2f7ff; }
.ni-tech.off { opacity:.6; }
.ni-tech .ni-av { width:30px; height:30px; font-size:.8rem; }
.ni-tech-main { flex:1; min-width:0; display:flex; flex-direction:column; }
.ni-tech-n { font-weight:600; font-size:.88rem; color:#1d1d1f; display:flex; align-items:center; gap:.35rem; flex-wrap:wrap; }
.ni-tech-r { font-size:.74rem; color:#86868b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.ni-tech-b { display:flex; gap:.3rem; flex-shrink:0; }
.ni-av { width:34px; height:34px; border-radius:50%; background:#1d1d1f; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-weight:700; flex-shrink:0; }
.ni-badge { font-size:.68rem; font-weight:600; padding:.12rem .5rem; border-radius:99px; white-space:nowrap; }
.ni-badge.ok { background:#e8f8ee; color:#1a7f37; } .ni-badge.busy { background:#fff4e0; color:#9a5b00; } .ni-badge.best { background:#fff0e3; color:#c25a00; } .ni-badge.off { background:#f2f2f7; color:#6e6e73; }
.ni-mini { border:none; background:#1d1d1f; color:#fff; border-radius:999px; padding:.3rem .7rem; font:inherit; font-size:.76rem; font-weight:600; cursor:pointer; }
.ni-mini.ghost { background:#f2f2f7; color:#1d1d1f; }
.ni-mini:hover { opacity:.85; }
.ni-empty { font-size:.84rem; color:var(--d-t2); }
.ni-draft[hidden] { display:none; }
.ni-photo-note { font-size:.78rem; color:#166534; margin:-.3rem 0 .6rem; } .ni-photo-note[hidden] { display:none; }
.ni-phone { display:flex; gap:.5rem; } .ni-phone input { flex:1; min-width:0; } .ni-phone button { white-space:nowrap; }
.ni-known { margin-top:.45rem; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:.55rem .75rem; font-size:.84rem; color:#1e3a8a; display:flex; flex-wrap:wrap; gap:.4rem .75rem; align-items:center; }
.ni-known[hidden] { display:none; } .ni-known.tip { background:#f8fafc; border-color:var(--d-border); color:var(--d-t2); }
.ni-draft { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:.6rem .9rem; margin-bottom:1rem; font-size:.86rem; display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
@media (max-width: 1100px) { .ni-layout { grid-template-columns:minmax(0,1fr); } .ni-side { position:static; order:2; } }
@media (max-width: 640px) {
  .ni-page .ni-chip span { padding:.38rem .75rem; font-size:.82rem; }
  .ni-stepl { display:none; } .ni-stepnav { padding:.35rem; }
  .ni-levels { grid-template-columns:1fr; }
  .ni-trades { grid-template-columns:repeat(3, minmax(0,1fr)); gap:.5rem; } .ni-trade img { width:46px; height:46px; }
  .ni-tech-r { white-space:normal; }
}
</style>
<script>
/* Page en 4 étapes : choix en boutons → champs de la fiche, résumé à droite, estimation par la
   grille (calcul serveur), techniciens conseillés, brouillon gardé dans ce navigateur. */
(function () {
  var api = <?= json_encode(url_for('dispatcher/api.php')) ?>;
  var CATS = <?= json_encode(array_map(static fn($c) => $c['label'], $catsCfg), JSON_UNESCAPED_UNICODE) ?>;
  var KINDS = <?= json_encode(newiv_request_kinds(), JSON_UNESCAPED_UNICODE) ?>;
  var LEVELS = <?= json_encode(array_map(static fn($l) => $l[0], newiv_levels()), JSON_UNESCAPED_UNICODE) ?>;
  var GRID = <?= json_encode($gridRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  var EST0 = <?= json_encode($estPosted, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  var form = document.getElementById('form-new-interv');
  var $ = function (id) { return document.getElementById(id); };
  var val = function (name) { var el = form.querySelector('[name="' + name + '"]:checked') || form.querySelector('[name="' + name + '"]:not([type=radio]):not([type=checkbox])'); return el ? el.value : ''; };
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };
  var catSel = $('category-select'), fault = $('f-fault'), inst = $('f-installation');
  var t1 = $('sel-tech1'), t2 = $('sel-tech2'), dIn = $('inp-date'), tIn = $('inp-time'), durIn = $('inp-dur');
  var lat = $('inp-lat'), lng = $('inp-lng');
  var debounce = function (fn, ms) { var t; return function () { clearTimeout(t); t = setTimeout(fn, ms); }; };

  /* Métier en boutons → liste cachée (même champ qu'avant : le choix d'appareil et les symptômes suivent). */
  document.querySelectorAll('.ni-trade').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.ni-trade').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-checked', x === b ? 'true' : 'false'); });
      if (catSel.value !== b.dataset.cat) { catSel.value = b.dataset.cat; catSel.dispatchEvent(new Event('change')); }
      refresh(); techsSoon(); renderEstOptions();
    });
  });
  // Appareil effacé : l'installation enregistrée suit.
  var eqSel = document.querySelector('.ref-picker [data-r="equip"]');
  if (eqSel) eqSel.addEventListener('change', function () { if (!eqSel.value) inst.value = ''; refresh(); });
  document.querySelectorAll('.ref-picker [data-r="brand"], .ref-picker [data-r="model"]').forEach(function (x) { x.addEventListener('input', function () { setTimeout(refresh, 0); }); x.addEventListener('change', function () { setTimeout(refresh, 0); }); });

  /* Étape 3 : prestations prévues, filtrées par métier (+ communes). */
  var rowsBox = $('est-rows');
  // Le débouchage fait partie de la plomberie : ses prestations y sont proposées.
  function gridFor(cat) { return GRID.filter(function (g) { return !cat || g.cat === cat || g.cat === 'commun' || (cat === 'plomberie' && g.cat === 'debouchage'); }); }
  function addEstRow(code, qty) {
    var row = document.createElement('div'); row.className = 'ni-est-row';
    var sel = document.createElement('select'); sel.name = 'est_code[]'; sel.className = 'd-input'; sel.dataset.want = code || '';
    var q = document.createElement('input'); q.name = 'est_qty[]'; q.type = 'number'; q.min = '0.5'; q.step = '0.5'; q.value = qty || '1'; q.className = 'd-input'; q.setAttribute('aria-label', 'Quantité');
    var del = document.createElement('button'); del.type = 'button'; del.className = 'd-btn d-btn--ghost d-btn--sm'; del.textContent = '×'; del.setAttribute('aria-label', 'Retirer');
    del.onclick = function () { row.remove(); estSoon(); };
    sel.onchange = function () { estSoon(); }; q.oninput = function () { estSoon(); };
    row.appendChild(sel); row.appendChild(q); row.appendChild(del); rowsBox.appendChild(row);
    fillEst(sel);
    if (window.emaeSelectRecherche) window.emaeSelectRecherche(sel);
  }
  function fillEst(sel) {
    var want = sel.value || sel.dataset.want || '';
    sel.innerHTML = '<option value="">Choisir une prestation…</option>';
    gridFor(catSel.value).forEach(function (g) { var o = document.createElement('option'); o.value = g.code; o.textContent = g.label; if (g.code === want) o.selected = true; sel.appendChild(o); });
  }
  function renderEstOptions() { rowsBox.querySelectorAll('[name="est_code[]"]').forEach(fillEst); estSoon(); }
  $('est-add').onclick = function () { addEstRow('', '1'); };
  if (EST0.length) EST0.forEach(function (l) { addEstRow(l.code, l.qty); }); else addEstRow('', '1');

  var lastEst = null;
  var estSoon = debounce(function () {
    var fd = new FormData(); fd.append('action', 'estimate');
    rowsBox.querySelectorAll('.ni-est-row').forEach(function (r) { fd.append('code[]', r.querySelector('[name="est_code[]"]').value); fd.append('qty[]', r.querySelector('[name="est_qty[]"]').value); });
    fd.append('vat_rate', $('f-vat').value); fd.append('client_type', val('client_type'));
    if ($('f-housing').checked) fd.append('housing_over_2y', '1');
    fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      lastEst = d && d.ok && d.count ? d : null;
      $('ni-est-v').textContent = lastEst ? 'Entre ' + d.min + ' et ' + d.max + ' TTC' : 'Aucune prestation choisie.';
      var notes = [];
      if (lastEst) notes.push('Base ' + d.total_ht + ' HT selon la grille, TVA ' + d.vat + ' % ; la fourchette haute ajoute une heure de main-d\'œuvre. Prix définitif après diagnostic.');
      if (d && d.no_price && d.no_price.length) notes.push('Sans prix dans Tarifs : ' + d.no_price.join(', ') + '.');
      $('ni-est-n').textContent = notes.join(' ');
      summary();
    }).catch(function () {});
  }, 300);
  ['f-vat', 'f-housing'].forEach(function (id) { $(id).addEventListener('change', estSoon); });
  form.querySelectorAll('[name="client_type"]').forEach(function (x) { x.addEventListener('change', function () { estSoon(); summary(); }); });

  /* Étape 4 : techniciens conseillés (même calcul que l'assignation de la fiche). */
  var box = $('tech-cards');
  function techName(sel) { return sel.value ? sel.options[sel.selectedIndex].text.replace(/ \(inactif\)$/, '') : ''; }
  var techsSoon = debounce(function () {
    if (!catSel.value) { box.innerHTML = '<div class="ni-empty">Choisissez le métier à l\'étape 2 pour voir les techniciens conseillés.</div>'; return; }
    var q = '?action=suggest_techs&category=' + encodeURIComponent(catSel.value) + '&date=' + encodeURIComponent(dIn.value) + '&time=' + encodeURIComponent(tIn.value)
      + '&duration=' + encodeURIComponent(durIn.value) + '&urgency=' + (val('level') !== 'normale' ? 1 : 0) + '&lat=' + encodeURIComponent(lat.value) + '&lng=' + encodeURIComponent(lng.value);
    fetch(api + q, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
      if (!Array.isArray(list) || !list.length) { box.innerHTML = '<div class="ni-empty">Aucun technicien enregistré.</div>'; return; }
      // Une ligne par technicien : tous les actifs (le conseillé en tête), puis les inactifs.
      box.innerHTML = list.map(function (t) {
        var badge = t.inactive ? '<span class="ni-badge off">Inactif</span>' : !t.skill_ok ? '<span class="ni-badge off">Hors métier</span>' : t.busy_now ? '<span class="ni-badge busy">En intervention</span>' : '<span class="ni-badge ok">Libre</span>';
        var chosen = String(t.id) === t1.value ? ' sel' : String(t.id) === t2.value ? ' sel2' : '';
        return '<div class="ni-tech' + (t.best ? ' best' : '') + (t.inactive ? ' off' : '') + chosen + '">'
          + '<span class="ni-av">' + esc((t.name || '?').charAt(0).toUpperCase()) + '</span>'
          + '<span class="ni-tech-main"><span class="ni-tech-n">' + esc(t.name) + (t.best ? ' <span class="ni-badge best">Conseillé</span>' : '') + ' ' + badge + '</span>'
          + '<span class="ni-tech-r" title="' + esc(t.reason) + '">' + esc(t.inactive ? 'Compte inactif : à activer dans Techniciens pour lui confier des interventions.' : t.reason) + '</span></span>'
          + (t.inactive ? '' : '<span class="ni-tech-b"><button type="button" class="ni-mini" data-pick="' + t.id + '" data-slot="' + esc(t.slot || '') + '" data-date="' + esc(t.date || '') + '">' + (chosen === ' sel' ? '✓ Choisi' : 'Choisir') + '</button>'
          + '<button type="button" class="ni-mini ghost" data-pick2="' + t.id + '" title="En 2ᵉ technicien">' + (chosen === ' sel2' ? '✓ 2ᵉ' : '+ 2ᵉ') + '</button></span>')
          + '</div>';
      }).join('');
    }).catch(function () { box.innerHTML = '<div class="ni-empty">Suggestions indisponibles : choisissez dans la liste ci-dessous.</div>'; });
  }, 350);
  box.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.dataset.pick) {
      t1.value = b.dataset.pick; t1.dispatchEvent(new Event('change'));
      // Pas encore de créneau : on propose le premier créneau libre du technicien.
      if (!dIn.value && b.dataset.date && b.dataset.slot) { dIn.value = b.dataset.date; tIn.value = b.dataset.slot; dIn.dispatchEvent(new Event('change')); }
    } else if (b.dataset.pick2) {
      if (b.dataset.pick2 === t1.value) return;
      t2.value = b.dataset.pick2; t2.dispatchEvent(new Event('change'));
    }
    techsSoon(); summary();
  });
  [dIn, tIn, durIn].forEach(function (x) { x.addEventListener('change', function () { techsSoon(); summary(); }); });
  [t1, t2].forEach(function (x) { x.addEventListener('change', function () { techsSoon(); summary(); }); });

  /* Client existant choisi : type, historique, position (pour la distance des techniciens). */
  function geocode(addr, postal, city) {
    if (!addr && !city) return;
    fetch(api + '?action=geocode&address=' + encodeURIComponent(addr) + '&postal=' + encodeURIComponent(postal) + '&city=' + encodeURIComponent(city), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (d) { if (d && d.lat && d.lng) { lat.value = d.lat; lng.value = d.lng; techsSoon(); } }).catch(function () {});
  }
  function history(id) {
    var h = $('client-history');
    if (!id) { h.hidden = true; h.innerHTML = ''; return; }
    fetch(api + '?action=client_history&client_id=' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
      if (!Array.isArray(list) || !list.length) { h.innerHTML = '<b>Historique</b>Aucune intervention précédente.'; h.hidden = false; return; }
      h.innerHTML = '<b>Dernières interventions</b>' + list.map(function (r) {
        return '<a href="<?= e(url_for('dispatcher/intervention_view.php')) ?>?id=' + r.id + '" target="_blank" rel="noopener"><span>' + esc(r.date + ' · ' + r.what) + '</span><span>' + esc(r.status) + '</span></a>';
      }).join(''); h.hidden = false;
    }).catch(function () {});
  }
  window.niClientChosen = function (id, c) {
    history(id);
    if (c) {
      if (c.type) { var r = form.querySelector('[name="client_type"][value="' + c.type + '"]'); if (r) r.checked = true; }
      if (!lat.value) geocode(c.address, c.postal, c.city);
    } else { lat.value = ''; lng.value = ''; }
    summary(); estSoon();
  };
  ['new-address', 'new-postal-code', 'new-city'].forEach(function (id) {
    var el = $(id); if (el) el.addEventListener('change', function () { lat.value = ''; lng.value = ''; geocode(($('new-address') || {}).value || '', ($('new-postal-code') || {}).value || '', ($('new-city') || {}).value || ''); });
  });
  <?php if ($preClient): ?>history(<?= (int)$preClient['id'] ?>); geocode(<?= json_encode((string)($preClient['address'] ?? '')) ?>, <?= json_encode((string)($preClient['postal_code'] ?? '')) ?>, <?= json_encode((string)($preClient['city'] ?? '')) ?>);<?php endif; ?>

  /* Téléphone : coller le numéro copié (iPhone : Récents → appui long → Copier), mise en forme,
     et client reconnu s'il existe déjà. */
  var phone = $('new-phone'), known = $('phone-known');
  function fmtPhone(v) {
    var d = String(v || '').replace(/[^\d+]/g, '');
    if (d.indexOf('+33') === 0) d = '0' + d.slice(3); else if (d.indexOf('0033') === 0) d = '0' + d.slice(4); else if (/^33\d{9}$/.test(d)) d = '0' + d.slice(2);
    d = d.replace(/\D/g, '');
    return /^0\d{9}$/.test(d) ? d.replace(/(\d{2})(?=\d)/g, '$1 ') : String(v || '').trim();
  }
  function useClient(c) {
    var r = $('r-existing'); r.checked = true; r.dispatchEvent(new Event('change'));
    $('inp-client-id').value = c.id;
    $('client-selected-text').textContent = [c.name, c.address, c.phone].filter(Boolean).join('  ·  ');
    $('client-selected').style.display = 'block'; $('client-search-field').style.display = 'none';
    known.hidden = true;
    window.niClientChosen(String(c.id), { name: c.name, type: c.client_type, address: c.street, postal: c.postal, city: c.city });
  }
  var lookup = debounce(function () {
    var digits = phone.value.replace(/\D/g, '');
    if (digits.length < 9) { known.hidden = true; return; }
    fetch(api + '?action=find_client_phone&phone=' + encodeURIComponent(phone.value), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (c) {
        if (!c || !c.id) { known.hidden = true; return; }
        known.className = 'ni-known';
        known.innerHTML = '<span>Ce numéro est déjà client : <b>' + esc(c.name) + '</b>' + (c.address ? ' — ' + esc(c.address) : '') + '</span>';
        var b = document.createElement('button'); b.type = 'button'; b.className = 'd-btn d-btn--primary d-btn--sm'; b.textContent = 'Utiliser ce client';
        b.onclick = function () { useClient(c); };
        known.appendChild(b); known.hidden = false;
      }).catch(function () {});
  }, 300);
  phone.addEventListener('input', lookup);
  phone.addEventListener('blur', function () { phone.value = fmtPhone(phone.value); });
  phone.addEventListener('paste', function () { setTimeout(function () { phone.value = fmtPhone(phone.value); lookup(); }, 0); });
  $('btn-paste-phone').addEventListener('click', function () {
    function tip() {
      phone.focus(); known.className = 'ni-known tip';
      known.textContent = 'Le navigateur ne permet pas de lire le presse-papiers ici : collez avec ⌘V (Mac) ou Ctrl+V (PC) dans le champ.';
      known.hidden = false;
    }
    if (!navigator.clipboard || !navigator.clipboard.readText) { tip(); return; }
    navigator.clipboard.readText().then(function (t) {
      var v = fmtPhone(t);
      if (!/\d{6,}/.test(String(t).replace(/\D/g, ''))) { known.className = 'ni-known tip'; known.textContent = 'Le texte copié ne ressemble pas à un numéro de téléphone.'; known.hidden = false; return; }
      phone.value = v; phone.dispatchEvent(new Event('input', { bubbles: true })); lookup();
    }).catch(tip);
  });

  /* Photos demandées : cochées selon le métier et l'appareil. Une case touchée à la main n'est plus changée. */
  var PHOTO_RULES = <?= json_encode(newiv_photo_rules(), JSON_UNESCAPED_UNICODE) ?>;
  var photoBox = document.querySelector('#ni-photos .d-chips'), photoNote = $('ni-photo-note');
  var autoPhotos = [], manualPhotos = {};
  function photosFor(cat, equip) {
    for (var i = 0; i < PHOTO_RULES.length; i++) {
      var r = PHOTO_RULES[i];
      if (r[0] === cat && (!r[1] || new RegExp(r[1], 'i').test(equip))) return r[2];
    }
    return [];
  }
  function photoInput(label, create) {
    var found = null;
    photoBox.querySelectorAll('input[name="photos_required[]"]').forEach(function (x) { if (x.value === label) found = x; });
    if (found || !create) return found;
    var l = document.createElement('label'); l.className = 'd-chip'; l.dataset.auto = '1';
    var c = document.createElement('input'); c.type = 'checkbox'; c.name = 'photos_required[]'; c.value = label;
    var sp = document.createElement('span'); sp.textContent = label;
    l.appendChild(c); l.appendChild(sp); photoBox.appendChild(l);
    c.addEventListener('change', function () { manualPhotos[label] = true; });
    return c;
  }
  if (photoBox) {
    photoBox.addEventListener('change', function (e) { if (e.target && e.target.name === 'photos_required[]' && e.isTrusted) manualPhotos[e.target.value] = true; });
  }
  function updatePhotos() {
    if (!photoBox) return;
    var want = photosFor(catSel.value, inst.value || '');
    autoPhotos.forEach(function (lab) {
      if (want.indexOf(lab) !== -1 || manualPhotos[lab]) return;
      var x = photoInput(lab, false); if (!x) return;
      x.checked = false;
      if (x.parentNode.dataset.auto) x.parentNode.remove();
    });
    want.forEach(function (lab) { if (manualPhotos[lab]) return; var x = photoInput(lab, true); x.checked = true; });
    autoPhotos = want.slice();
    photoNote.textContent = want.length ? 'Cochées selon l\'intervention : ' + want.join(', ') + '. Décochez si inutile.' : '';
    photoNote.hidden = !want.length;
  }
  catSel.addEventListener('change', updatePhotos);
  if (eqSel) eqSel.addEventListener('change', function () { setTimeout(updatePhotos, 0); });
  <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>updatePhotos();<?php endif; ?>

  /* Barre de suggestions dans « Panne et informations » : pannes du métier d'abord, puis les autres, puis les précisions fréquentes. */
  var PANNES = <?= json_encode(ref_load()['panne'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
  var INFOS = <?= json_encode(newiv_info_phrases(), JSON_UNESCAPED_UNICODE) ?>;
  // Mots appris : chargés en arrière-plan pour les suggestions de panne.
  setTimeout(function () { if (window.emaeSaisieData) window.emaeSaisieData(); }, 300);
  if (window.emaeSuggest) {
    window.emaeSuggest(fault, function () {
      // Famille choisie, puis le métier, puis les autres familles du métier, puis tout le reste.
      var c = catSel.value, f = window.EMAE_FAM || '', list = [];
      var add = function (arr) { (arr || []).forEach(function (p) { if (list.indexOf(p) === -1) list.push(p); }); };
      // Pannes déjà écrites à la main sur d'anciennes fiches (les plus utilisées d'abord).
      var ap = (window.EMAE_SAISIE && window.EMAE_SAISIE.appris && window.EMAE_SAISIE.appris.appris_panne) || [];
      if (f) add(ap.filter(function (a) { return a.c === c + '|' + f; }).map(function (a) { return a.l; }));
      add(ap.filter(function (a) { return a.c === c || a.c.indexOf(c + '|') === 0; }).map(function (a) { return a.l; }));
      if (f) add(PANNES[c + '|' + f]);
      add(PANNES[c]);
      Object.keys(PANNES).forEach(function (k) { if (c && k.indexOf(c + '|') === 0) add(PANNES[k]); });
      Object.keys(PANNES).forEach(function (k) { add(PANNES[k]); });
      return list.concat(INFOS);
    });
  }

  /* Résumé de l'étape 2 et colonne de droite. */
  function clientText() {
    if (val('client_mode') === 'existing') return $('inp-client-id').value ? ($('client-selected-text').textContent.split('·')[0] || '').trim() : '';
    return [(form.querySelector('[name="new_lastname"]') || {}).value, (form.querySelector('[name="new_firstname"]') || {}).value].filter(Boolean).join(' ').trim();
  }
  function whatText() {
    var k = KINDS[val('request_kind')] || '', c = CATS[catSel.value] || '';
    var eq = (inst.value || '').split(' · ')[0];
    return [k, c].filter(Boolean).join(' — ') + (eq ? ' · ' + eq : '');
  }
  function refresh() {
    var w = whatText();
    $('ni-auto-t').textContent = catSel.value ? w : 'Choisissez le métier et le type de demande.';
    var lines = fault.value.split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
    $('ni-auto-s').textContent = [inst.value, lines.join(', ')].filter(Boolean).join(' • ') + (val('level') ? ' • Priorité ' + (LEVELS[val('level')] || '').toLowerCase() : '');
    summary();
  }
  function summary() {
    var c = clientText(); $('sum-client').textContent = c ? c + (val('client_type') === 'professionnel' ? ' (pro)' : '') : '—';
    $('sum-what').textContent = catSel.value ? whatText() : '—';
    $('sum-level').textContent = LEVELS[val('level')] || '—';
    $('sum-price').textContent = lastEst ? lastEst.min + ' – ' + lastEst.max + ' TTC' + ($('f-announced').checked ? ' · annoncé' : '') + ($('f-agreed').checked ? ' · accord' : '') : ($('f-announced').checked ? 'Annoncé' : '—');
    $('sum-tech').textContent = [techName(t1), techName(t2)].filter(Boolean).join(' + ') || 'Non assigné';
    if (dIn.value) {
      var d = new Date(dIn.value + 'T' + (tIn.value || '08:00') + ':00');
      $('sum-slot').textContent = d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) + (tIn.value ? ' à ' + tIn.value.replace(':', ' h ') : '') + ' · ' + (durIn.options[durIn.selectedIndex] || {}).text;
    } else $('sum-slot').textContent = 'À planifier';
    progress();
  }
  /* Étapes faites et étape en cours. */
  function done() {
    return {
      1: !!clientText() && (val('client_mode') === 'existing' || !!(form.querySelector('[name="new_phone"]') || {}).value),
      2: !!catSel.value,
      3: !!lastEst || $('f-announced').checked || $('f-agreed').checked,
      4: !!dIn.value || !!t1.value,
    };
  }
  function progress() {
    var d = done(), n = 0;
    document.querySelectorAll('.ni-stepnav').forEach(function (a) { var ok = !!d[a.dataset.go]; a.classList.toggle('done', ok); if (ok) n++; });
    $('ni-progress-bar').style.width = (n * 25) + '%';
  }
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) document.querySelectorAll('.ni-stepnav').forEach(function (a) { a.classList.toggle('current', a.dataset.go === e.target.dataset.step); }); });
    }, { rootMargin: '-30% 0px -60% 0px' });
    document.querySelectorAll('.ni-step').forEach(function (s) { io.observe(s); });
  }
  // Entrée dans un champ ne doit pas envoyer le formulaire par accident (seul le bouton le fait).
  form.addEventListener('keydown', function (e) {
    var t = e.target;
    if (e.key === 'Enter' && t && t.tagName === 'INPUT' && !/^(submit|button|checkbox|radio)$/.test(t.type)) e.preventDefault();
  });
  form.addEventListener('input', debounce(function () { refresh(); }, 150));
  form.addEventListener('change', function () { refresh(); });
  fault.addEventListener('input', refresh);
  form.querySelectorAll('[name="level"]').forEach(function (x) { x.addEventListener('change', techsSoon); });

  /* Brouillon : gardé dans ce navigateur pendant l'appel, effacé à la création. */
  var KEY = 'emae_nouvelle_intervention_brouillon';
  var SKIP = { csrf_token: 1 };
  function snapshot() {
    var data = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || SKIP[el.name] || el.type === 'file' || el.type === 'submit' || el.type === 'button') return;
      if (el.type === 'radio' || el.type === 'checkbox') { if (el.checked) (data[el.name] = data[el.name] || []).push(el.value); }
      else (data[el.name] = data[el.name] || []).push(el.value);
    });
    data.__sel = $('client-selected-text').textContent; data.__at = Date.now();
    return data;
  }
  function hasContent(d) { return !!((d.new_lastname || [''])[0] || (d.new_phone || [''])[0] || (d.client_id || [''])[0] || (d.category || [''])[0] || (d.fault_reported || [''])[0]); }
  var save = debounce(function () { try { var d = snapshot(); if (hasContent(d)) localStorage.setItem(KEY, JSON.stringify(d)); } catch (e) {} }, 800);
  form.addEventListener('input', save); form.addEventListener('change', save);
  form.addEventListener('submit', function () { try { localStorage.removeItem(KEY); } catch (e) {} });
  function restore(d) {
    Object.keys(d).forEach(function (name) {
      if (name.indexOf('__') === 0) return;
      var els = form.querySelectorAll('[name="' + name + '"]'), vals = d[name];
      if (name === 'est_code[]' || name === 'est_qty[]') return;
      els.forEach(function (el, i) {
        if (el.type === 'radio' || el.type === 'checkbox') el.checked = vals.indexOf(el.value) !== -1;
        else if (vals[i] !== undefined) el.value = vals[i];
      });
    });
    rowsBox.innerHTML = ''; (d['est_code[]'] || []).forEach(function (c, i) { addEstRow(c, (d['est_qty[]'] || [])[i] || '1'); }); if (!rowsBox.children.length) addEstRow('', '1');
    var mode = val('client_mode');
    $('block-existing').style.display = mode === 'existing' ? 'block' : 'none'; $('block-new').style.display = mode === 'existing' ? 'none' : 'block';
    if ((d.client_id || [''])[0]) { $('client-selected-text').textContent = d.__sel || ''; $('client-selected').style.display = 'block'; $('client-search-field').style.display = 'none'; history(d.client_id[0]); }
    document.querySelectorAll('.ni-trade').forEach(function (x) { x.classList.toggle('on', x.dataset.cat === catSel.value); });
    var savedInst = (d.installation_type || [''])[0];
    catSel.dispatchEvent(new Event('change'));
    if (savedInst) { inst.value = savedInst; var rp = document.querySelector('.ref-picker'); if (rp && rp.refRestore) rp.refRestore(); }
    if (dIn.value) dIn.dispatchEvent(new Event('change'));
    [t1, t2].forEach(function (x) { x.dispatchEvent(new Event('change')); });
    refresh(); techsSoon(); estSoon();
  }
  <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !$preClient): ?>
  try {
    var d0 = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (d0 && hasContent(d0) && Date.now() - d0.__at < 24 * 3600 * 1000) {
      var bar = $('ni-draft'), when = new Date(d0.__at);
      bar.innerHTML = '<span>Un brouillon non terminé du ' + esc(when.toLocaleDateString('fr-FR')) + ' à ' + esc(when.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })) + ' a été gardé.</span>'
        + '<button type="button" class="d-btn d-btn--primary d-btn--sm" id="draft-yes">Le reprendre</button><button type="button" class="d-btn d-btn--ghost d-btn--sm" id="draft-no">L\'effacer</button>';
      bar.hidden = false;
      $('draft-yes').onclick = function () { restore(d0); bar.hidden = true; };
      $('draft-no').onclick = function () { try { localStorage.removeItem(KEY); } catch (e) {} bar.hidden = true; };
    }
  } catch (e) {}
  <?php endif; ?>

  refresh(); techsSoon(); estSoon();
})();
</script>
<?php require __DIR__.'/partials/footer.php'; ?>
