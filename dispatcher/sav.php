<?php
declare(strict_types=1);
/**
 * Fiches SAV (includes/sav.php) : liste, correction et ajout. Les techniciens les lisent dans
 * l'onglet SAV de leur application. Chaque valeur garde sa source (notice et page).
 */
$pageTitle   = 'Fiches SAV';
$listFilter  = ['items' => '.sv-row', 'groups' => '.none'];
$dispSection = 'sav';
$mobileDark  = true;   // sombre automatique sur téléphone
require __DIR__.'/partials/header.php';

$slug = (string)($_GET['f'] ?? '');
$isNew = isset($_GET['nouvelle']);
$isAppris = isset($_GET['appris']);   // codes défaut appris sur le terrain (includes/fault_learned.php)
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
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <?php if ($fiche || $isNew || $isAppris): ?><a class="sv-back" href="<?= e(url_for('dispatcher/sav.php')) ?>"><span aria-hidden="true">‹</span> Fiches</a><?php endif; ?>
    <div>
      <div class="d-topbar-title"><?= $isAppris ? 'Codes appris' : ($fiche || $isNew ? ($fiche ? 'Modifier la fiche' : 'Nouvelle fiche') : 'Fiches SAV') ?></div>
      <?php if (!$fiche && !$isNew && !$isAppris): ?><div class="d-topbar-sub sv-sub">Réglages et codes défaut vus par les techniciens</div><?php endif; ?>
    </div>
  </div>
  <div class="d-topbar-actions">
    <?php if (!$fiche && !$isNew && !$isAppris): ?>
      <a class="d-btn d-btn--sm" href="<?= e(url_for('dispatcher/sav.php?appris=1')) ?>">Codes appris</a>
      <a class="d-btn d-btn--primary d-btn--sm" href="<?= e(url_for('dispatcher/sav.php?nouvelle=1')) ?>">Nouvelle<span class="sv-long"> fiche</span></a>
    <?php endif; ?>
  </div>
</div>
<div class="d-content">

<?php if ($isAppris):
  fault_learned_table();
  try {
      $learned = db_fetch_all('SELECT f.*, i.ref, i.tech_diagnostic, i.tech_report, t.name AS tech_name FROM fault_learned f
          JOIN interventions i ON i.id = f.intervention_id LEFT JOIN technicians t ON t.id = i.technician_id ORDER BY f.code, f.created_at DESC LIMIT 500');
  } catch (Throwable $e) { $learned = []; }
?>
  <div class="d-card">
    <div class="d-card-head"><div class="d-card-title">Codes défaut appris sur le terrain</div></div>
    <div class="d-card-body" style="font-size:.85rem;color:var(--d-t2);">Chaque rapport « panne résolue » ou « dépannage provisoire » sur une panne à code est retenu. Les techniciens le voient (« Déjà résolu par l'équipe ») quand le code revient sur le même appareil ou la même marque, et l'IA s'en sert pour expliquer le défaut. Masquez un retour faux.</div>
    <div style="overflow-x:auto;"><table class="d-table" style="min-width:640px;">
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
    </table></div>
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
        <div class="d-field"><label for="f-ma">Marque</label><input id="f-ma" name="marque" required value="<?= $v('marque') ?>"></div>
        <div class="d-field"><label for="f-mo">Modèle</label><input id="f-mo" name="modele" required value="<?= $v('modele') ?>"></div>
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
        <div class="d-field"><label for="f-codes">Codes défaut <span style="font-weight:400;color:var(--d-t2);">: <code>code | signification | page</code></span></label>
          <textarea id="f-codes" name="codes" rows="10" style="font-family:ui-monospace,monospace;font-size:.82rem;"><?= e(sav_rows_text($c['codes'])) ?></textarea></div>
        <div class="d-field"><label for="f-ent">Notice d'entretien, une étape par ligne <span style="font-weight:400;color:var(--d-t2);">: <code>étape | page</code></span></label>
          <textarea id="f-ent" name="entretien" rows="10" style="font-family:ui-monospace,monospace;font-size:.82rem;"><?= e(sav_rows_text($c['entretien'])) ?></textarea></div>
      </div>
      <div class="d-grid-2">
        <div class="d-field"><label for="f-entp">Page du chapitre entretien dans la notice</label><input id="f-entp" name="entretien_page" type="number" min="0" value="<?= $c['entretien_page'] ?: '' ?>" placeholder="ex. 29"><div style="font-size:.76rem;color:var(--d-t2);margin-top:.2rem;">Le bouton du technicien ouvre le PDF à cette page.</div></div>
        <div class="d-field"><label for="f-ents">Sécurité avant l'entretien</label><textarea id="f-ents" name="entretien_securite" rows="2"><?= e($c['entretien_securite']) ?></textarea></div>
      </div>
      <div class="d-field"><label for="f-rq">À savoir</label><textarea id="f-rq" name="remarque" rows="2"><?= e($c['remarque']) ?></textarea></div>
      <div class="d-note-warn">N'écrivez que des valeurs lues dans la notice du fabricant, avec la page. Les techniciens s'en servent pour régler le gaz et la combustion.</div>
      <button type="submit" class="d-btn d-btn--primary">Enregistrer la fiche</button>
    </div>
  </form>
<?php else:
  $fiches = sav_all(); ?>
  <div class="sv-list">
    <?php foreach ($fiches as $f): $todo = $f['statut'] === 'a_completer'; ?>
      <a class="sv-row" href="<?= e(url_for('dispatcher/sav.php?f='.rawurlencode((string)$f['slug']))) ?>">
        <span class="sv-n"><b><?= e(sav_nom($f)) ?></b><small><?= e((string)$f['categorie']) ?></small></span>
        <span class="sv-src"><?= e(mb_strimwidth((string)$f['source_titre'], 0, 90, '…')) ?></span>
        <span class="sv-st<?= $todo ? ' todo' : '' ?>"><i></i><?= $todo ? 'À compléter' : 'Complète' ?></span>
        <span class="sv-chev" aria-hidden="true">›</span>
      </a>
    <?php endforeach; ?>
    <?php if (!$fiches): ?><div class="sv-empty">Aucune fiche.</div><?php endif; ?>
  </div>
<?php endif; ?>
</div>
<style>
.sv-back { color: #0066cc; text-decoration: none; font-size: .95rem; font-weight: 500; white-space: nowrap; } .sv-back span { font-size: 1.3rem; line-height: 0; vertical-align: -.08em; }
.sv-list { background: var(--d-card); border-radius: 14px; overflow: hidden; max-width: 1100px; }
.sv-row { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1.6fr) auto 12px; gap: 1rem; align-items: center; padding: .7rem 1.1rem; border-top: .5px solid var(--d-border); color: var(--d-t1); text-decoration: none; font-size: .88rem; }
.sv-row:first-child { border-top: none; } .sv-row:hover { background: var(--d-card-2); }
.sv-n { min-width: 0; } .sv-n b { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .sv-n small { font-size: .78rem; color: var(--d-t2); }
.sv-src { font-size: .8rem; color: var(--d-t2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
.sv-st { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; font-size: .84rem; } .sv-st i { width: 8px; height: 8px; border-radius: 50%; background: #248a3d; } .sv-st.todo i { background: #ff9500; }
.sv-chev { color: #c7c7cc; font-size: 1.2rem; line-height: 1; }
.sv-empty { padding: 2rem; text-align: center; color: var(--d-t2); }
@media (max-width: 768px) { .sv-row { grid-template-columns: minmax(0, 1fr) auto 12px; padding: .7rem .9rem; } .sv-src, .sv-sub, .sv-long { display: none; } .d-topbar-actions { flex-wrap: nowrap; } .d-topbar-title { white-space: nowrap; } }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
