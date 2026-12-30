<?php
declare(strict_types=1);
/**
 * Fiches SAV (includes/sav.php) : liste, correction et ajout. Les techniciens les lisent dans
 * l'onglet SAV de leur application. Chaque valeur garde sa source (notice et page).
 */
$pageTitle   = 'Fiches SAV';
$listFilter  = ['items' => '.sav-row', 'groups' => '.none'];
$dispSection = 'sav';
require __DIR__.'/partials/header.php';

$slug = (string)($_GET['f'] ?? '');
$isNew = isset($_GET['nouvelle']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Codes appris sur le terrain : masquer (ou réafficher) un retour faux.
    if (isset($_POST['learned_id'])) {
        fault_learned_table();
        db_execute('UPDATE fault_learned SET hidden = ? WHERE id = ?', [!empty($_POST['hide']) ? 1 : 0, (int)$_POST['learned_id']]);
        flash('success', !empty($_POST['hide']) ? 'Retour masqué : il n\'est plus montré aux techniciens ni donné à l\'IA.' : 'Retour réaffiché.');
        redirect_to('dispatcher/sav.php?appris=1');
    }
    $saved = sav_save((string)($_POST['slug'] ?? ''), $_POST, (string)($disp['name'] ?? 'Dispatcher'));
    if ($saved === null) {
        flash('error', 'La marque et le modèle sont obligatoires.');
        redirect_to('dispatcher/sav.php'.($slug !== '' ? '?f='.rawurlencode($slug) : '?nouvelle=1'));
    }
    flash('success', 'Fiche enregistrée : les techniciens la voient tout de suite.');
    redirect_to('dispatcher/sav.php?f='.rawurlencode($saved));
}
$fiche = $slug !== '' ? sav_get($slug) : null;
?>
<div class="d-topbar">
  <div>
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Fiches SAV</div>
      <div class="d-topbar-sub">Notices, pressions de gaz, combustion, codes défaut — vues par les techniciens dans leur onglet SAV</div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <?php if ($fiche || $isNew || isset($_GET['appris'])): ?><a class="d-btn d-btn--sm" href="<?= e(url_for('dispatcher/sav.php')) ?>">← Toutes les fiches</a><?php endif; ?>
    <a class="d-btn d-btn--sm" href="<?= e(url_for('dispatcher/sav.php?appris=1')) ?>">Codes appris</a>
    <a class="d-btn d-btn--primary d-btn--sm" href="<?= e(url_for('dispatcher/sav.php?nouvelle=1')) ?>">+ Nouvelle fiche</a>
  </div>
</div>
<div class="d-content">
  <?php if ($m = flash('success')): ?><div class="d-flash"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="d-flash" style="background:#fef2f2;border-color:#fecaca;color:#991b1b;"><?= e($m) ?></div><?php endif; ?>

<?php if (isset($_GET['appris'])):
  fault_learned_table();
  try {
      $learned = db_fetch_all('SELECT f.*, i.ref, i.tech_diagnostic, i.tech_report, t.name AS tech_name FROM fault_learned f
          JOIN interventions i ON i.id = f.intervention_id LEFT JOIN technicians t ON t.id = i.technician_id ORDER BY f.code, f.created_at DESC LIMIT 500');
  } catch (Throwable $e) { $learned = []; }
?>
  <div class="d-card">
    <div class="d-card-head"><div class="d-card-title">Codes défaut appris sur le terrain</div></div>
    <div class="d-card-body" style="font-size:.85rem;color:var(--d-t2);">Chaque rapport « panne résolue » ou « dépannage provisoire » sur une panne à code est retenu. Les techniciens le voient (« Déjà résolu par l'équipe ») quand le code revient sur le même appareil ou la même marque, et l'IA s'en sert pour expliquer le défaut. Masquez un retour faux.</div>
    <table class="d-table">
      <thead><tr><th>Code</th><th>Appareil</th><th>Cause / travaux</th><th>Intervention</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($learned as $l): ?>
        <tr style="<?= (int)$l['hidden'] ? 'opacity:.5;' : '' ?>">
          <td><b><?= e((string)$l['code']) ?></b></td>
          <td><?= e((string)($l['installation'] ?: ($l['category'] ?? ''))) ?></td>
          <td style="font-size:.8rem;max-width:460px;"><?= e(mb_strimwidth(trim((string)$l['tech_diagnostic']), 0, 140, '…')) ?><br><span style="color:var(--d-t2);"><?= e(mb_strimwidth(trim((string)$l['tech_report']), 0, 140, '…')) ?></span></td>
          <td style="font-size:.8rem;"><a href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$l['intervention_id'])) ?>"><?= e((string)($l['ref'] ?: '#'.$l['intervention_id'])) ?></a><br><?= e(date('d/m/Y', strtotime((string)$l['created_at']))) ?><?= $l['tech_name'] ? ' · '.e((string)$l['tech_name']) : '' ?><?= $l['outcome'] === 'provisoire' ? ' · provisoire' : '' ?></td>
          <td><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="learned_id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="hide" value="<?= (int)$l['hidden'] ? '0' : '1' ?>"><button class="d-btn d-btn--sm d-btn--ghost"><?= (int)$l['hidden'] ? 'Réafficher' : 'Masquer' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$learned): ?><tr><td colspan="5" class="d-empty">Aucun code appris pour l'instant : ils arrivent avec les rapports des techniciens.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
<?php elseif ($fiche || $isNew):
  $c = $fiche ? sav_contenu($fiche) : ['modeles' => '', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '', 'entretien_page' => 0, 'entretien_securite' => ''];
  $v = static fn(string $k) => e((string)($fiche[$k] ?? ''));
?>
  <form method="post" class="d-card">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="slug" value="<?= $v('slug') ?>">
    <div class="d-card-head"><div class="d-card-title"><?= $fiche ? e($fiche['marque'].' '.$fiche['modele']) : 'Nouvelle fiche' ?></div>
      <?php if ($fiche): ?><span style="font-size:.76rem;color:var(--d-t2);">Modifiée le <?= e(date('d/m/Y à H:i', strtotime((string)$fiche['updated_at']))) ?><?= !empty($fiche['updated_by']) ? ' · '.e((string)$fiche['updated_by']) : '' ?> · <a href="<?= e(url_for('tech/sav.php?f='.rawurlencode((string)$fiche['slug']))) ?>" target="_blank">Voir comme le technicien</a></span><?php endif; ?>
    </div>
    <div class="d-card-body">
      <div class="d-grid-2">
        <div class="d-field"><label for="f-cat">Type d'appareil</label><input id="f-cat" name="categorie" value="<?= $v('categorie') ?>" placeholder="Chaudière gaz, Pompe à chaleur air/eau…"></div>
        <div class="d-field"><label for="f-st">État</label><select id="f-st" name="statut"><option value="complete" <?= ($fiche['statut'] ?? '') !== 'a_completer' ? 'selected' : '' ?>>Complète</option><option value="a_completer" <?= ($fiche['statut'] ?? '') === 'a_completer' ? 'selected' : '' ?>>À compléter</option></select></div>
        <div class="d-field"><label for="f-ma">Marque *</label><input id="f-ma" name="marque" required value="<?= $v('marque') ?>"></div>
        <div class="d-field"><label for="f-mo">Modèle *</label><input id="f-mo" name="modele" required value="<?= $v('modele') ?>"></div>
      </div>
      <div class="d-field"><label for="f-mods">Modèles couverts</label><input id="f-mods" name="modeles" value="<?= e($c['modeles']) ?>"></div>
      <div class="d-grid-2">
        <div class="d-field"><label for="f-src">Source (titre et référence de la notice)</label><input id="f-src" name="source_titre" value="<?= $v('source_titre') ?>"></div>
        <div class="d-field"><label for="f-url">Lien vers la notice (PDF)</label><input id="f-url" name="source_url" type="url" value="<?= $v('source_url') ?>" placeholder="https://…"></div>
      </div>
      <div class="d-field"><label for="f-sec">Valeurs</label>
        <div style="font-size:.78rem;color:var(--d-t2);margin-bottom:.3rem;">Une ligne par valeur : <code>libellé | valeur | page</code>. Une ligne qui commence par <code>##</code> crée un bloc (ex. <code>## Gaz</code>).</div>
        <textarea id="f-sec" name="sections" rows="16" style="font-family:ui-monospace,monospace;font-size:.82rem;"><?= e(sav_sections_text($c['sections'])) ?></textarea></div>
      <div class="d-grid-2">
        <div class="d-field"><label for="f-codes">Codes défaut <span style="font-weight:400;color:var(--d-t2);">— <code>code | signification | page</code></span></label>
          <textarea id="f-codes" name="codes" rows="10" style="font-family:ui-monospace,monospace;font-size:.82rem;"><?= e(sav_rows_text($c['codes'])) ?></textarea></div>
        <div class="d-field"><label for="f-ent">Notice d'entretien, une étape par ligne <span style="font-weight:400;color:var(--d-t2);">— <code>étape | page</code></span></label>
          <textarea id="f-ent" name="entretien" rows="10" style="font-family:ui-monospace,monospace;font-size:.82rem;"><?= e(sav_rows_text($c['entretien'])) ?></textarea></div>
      </div>
      <div class="d-grid-2">
        <div class="d-field"><label for="f-entp">Page du chapitre entretien dans la notice</label><input id="f-entp" name="entretien_page" type="number" min="0" value="<?= $c['entretien_page'] ?: '' ?>" placeholder="ex. 29"><div style="font-size:.76rem;color:var(--d-t2);margin-top:.2rem;">Le bouton du technicien ouvre le PDF à cette page.</div></div>
        <div class="d-field"><label for="f-ents">Sécurité avant l'entretien</label><textarea id="f-ents" name="entretien_securite" rows="2"><?= e($c['entretien_securite']) ?></textarea></div>
      </div>
      <div class="d-field"><label for="f-rq">À savoir</label><textarea id="f-rq" name="remarque" rows="2"><?= e($c['remarque']) ?></textarea></div>
      <div style="font-size:.8rem;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.6rem .8rem;margin-bottom:.8rem;">N'écrivez que des valeurs lues dans la notice du fabricant, avec la page. Les techniciens s'en servent pour régler le gaz et la combustion.</div>
      <button type="submit" class="d-btn d-btn--primary">Enregistrer la fiche</button>
    </div>
  </form>
<?php else:
  $fiches = sav_all(); ?>
  <div class="d-card">
    <table class="d-table">
      <thead><tr><th>Appareil</th><th>Type</th><th>État</th><th>Source</th></tr></thead>
      <tbody>
      <?php foreach ($fiches as $f): ?>
        <tr class="sav-row" style="cursor:pointer;" onclick="location.href='<?= e(url_for('dispatcher/sav.php?f='.rawurlencode((string)$f['slug']))) ?>'">
          <td><a href="<?= e(url_for('dispatcher/sav.php?f='.rawurlencode((string)$f['slug']))) ?>" style="font-weight:600;"><?= e(sav_nom($f)) ?></a></td>
          <td><?= e((string)$f['categorie']) ?></td>
          <td><?= $f['statut'] === 'a_completer' ? '<span style="color:#b45309;font-weight:600;">À compléter</span>' : '<span style="color:var(--d-success);font-weight:600;">Complète</span>' ?></td>
          <td style="font-size:.8rem;color:var(--d-t2);max-width:420px;"><?= e(mb_strimwidth((string)$f['source_titre'], 0, 110, '…')) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$fiches): ?><tr><td colspan="4" class="d-empty">Aucune fiche.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__.'/partials/footer.php'; ?>
