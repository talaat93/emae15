<?php
declare(strict_types=1);
/** Profil d'assignation des techniciens : métiers, point de départ, capacité et horaires. */
$pageTitle   = 'Techniciens';
$listFilter  = ['items' => '.tp-grid > form.tp-card', 'groups' => '.none'];
$dispSection = 'techniciens';
$mobileDark  = true;   // sombre automatique sur téléphone
require __DIR__.'/partials/header.php';

$catsCfg = intervention_category_config();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $t = $id > 0 ? db_fetch('SELECT * FROM technicians WHERE id = ?', [$id]) : null;
    if ($t) {
        $skills = array_values(array_intersect(array_keys($catsCfg), (array)($_POST['skills'] ?? [])));
        $addr = mb_substr(trim((string)($_POST['base_address'] ?? '')), 0, 255);
        $lat = $t['base_lat']; $lng = $t['base_lng'];
        $geoMsg = '';
        if ($addr === '') { $lat = $lng = null; }
        elseif ($addr !== (string)$t['base_address'] || !geo_valid($lat, $lng)) {
            $g = geocode_address($addr);
            if ($g['lat'] !== null) { $lat = $g['lat']; $lng = $g['lng']; }
            else { $lat = $lng = null; $geoMsg = ' Adresse non localisée : vérifiez-la (la distance ne pourra pas être calculée).'; }
        }
        $time = static fn($v, $d) => preg_match('/^\d{1,2}:\d{2}$/', (string)$v) ? $v.':00' : $d;
        db_execute('UPDATE technicians SET skills = ?, base_address = ?, base_lat = ?, base_lng = ?, max_per_day = ?, work_start = ?, work_end = ? WHERE id = ?', [
            $skills ? implode(',', $skills) : null, $addr !== '' ? $addr : null, $lat, $lng,
            max(1, min(20, (int)($_POST['max_per_day'] ?? 6))),
            $time($_POST['work_start'] ?? '', '08:00:00'), $time($_POST['work_end'] ?? '', '18:00:00'), $id,
        ]);
        integration_log('audit', 'profil technicien modifié #'.$id, ['dispatcher' => (int)$disp['id']]);
        flash($geoMsg ? 'error' : 'success', 'Profil de '.$t['name'].' enregistré.'.$geoMsg);
    }
    redirect_to('dispatcher/techniciens.php');
}

$techs = assign_technicians();
$csrf = csrf_token();
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Techniciens</div>
      <div class="d-topbar-sub"><?= count($techs) ?> actif<?= count($techs) > 1 ? 's' : '' ?></div>
    </div>
  </div>
  <div class="d-topbar-actions"><a href="<?= e(url_for('dispatcher/absences.php')) ?>" class="d-btn d-btn--sm">Absences et astreintes</a></div>
</div>
<div class="d-content tp">
  <p class="tp-help">Métiers, point de départ et horaires servent à proposer le bon technicien. Sans métier coché, il est considéré comme polyvalent. Les comptes se créent dans l'administration.</p>
  <?php if (!$techs): ?><div class="tp-card tp-empty">Aucun technicien actif.</div><?php endif; ?>
  <div class="tp-grid">
  <?php foreach ($techs as $t): $sk = tech_skills($t); $loc = geo_valid($t['base_lat'], $t['base_lng']); $tid = (int)$t['id']; ?>
    <form method="post" class="tp-card">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= $tid ?>">
      <div class="tp-head">
        <span class="tp-av" aria-hidden="true"><?= e(cl_initiales((string)$t['name'])) ?></span>
        <div><b><?= e($t['name']) ?></b><?php if (!empty($t['phone'])): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$t['phone'])) ?>"><?= e(cl_tel((string)$t['phone'])) ?></a><?php endif; ?></div>
      </div>
      <fieldset class="tp-f"><legend>Métiers</legend>
        <div class="d-chips">
          <?php foreach ($catsCfg as $ck => $cc): ?>
            <label class="d-chip"><input type="checkbox" name="skills[]" value="<?= e($ck) ?>" <?= in_array($ck, $sk, true) ? 'checked' : '' ?>><span><?= e($cc['label']) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <label class="tp-f" for="ba<?= $tid ?>"><span>Point de départ</span>
        <input id="ba<?= $tid ?>" name="base_address" value="<?= e((string)$t['base_address']) ?>" placeholder="Adresse d'où il part le matin">
        <small class="<?= $loc ? 'ok' : '' ?>"><?= $loc ? 'Adresse localisée' : 'Pas encore localisée' ?></small>
      </label>
      <div class="tp-3">
        <label for="mx<?= $tid ?>"><span>Par jour</span><input id="mx<?= $tid ?>" name="max_per_day" type="number" min="1" max="20" value="<?= (int)$t['max_per_day'] ?>"></label>
        <label for="ws<?= $tid ?>"><span>Début</span><input id="ws<?= $tid ?>" name="work_start" type="time" value="<?= e(substr((string)$t['work_start'], 0, 5)) ?>"></label>
        <label for="we<?= $tid ?>"><span>Fin</span><input id="we<?= $tid ?>" name="work_end" type="time" value="<?= e(substr((string)$t['work_end'], 0, 5)) ?>"></label>
      </div>
      <div class="tp-b"><button type="submit" class="d-btn d-btn--sm d-btn--primary">Enregistrer</button></div>
    </form>
  <?php endforeach; ?>
  </div>
</div>
<style>
.tp { max-width: 1200px; }
.tp-help { margin: 0 0 1rem; font-size: .86rem; color: var(--d-t2); max-width: 70ch; }
.tp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1rem; }
.tp-card { background: var(--d-card); border-radius: 14px; padding: 1rem 1.1rem; display: flex; flex-direction: column; gap: .85rem; }
.tp-empty { color: var(--d-t2); }
.tp-head { display: flex; align-items: center; gap: .75rem; }
.tp-av { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(#a6acb9, #858994); color: #fff; font-weight: 600; font-size: .9rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.tp-head b { display: block; font-size: 1rem; font-weight: 600; color: var(--d-t1); } .tp-head a { font-size: .84rem; color: #0066cc; text-decoration: none; }
.tp-f { border: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: .35rem; min-width: 0; }
.tp-f legend, .tp-f > span, .tp-3 span { font-size: .78rem; font-weight: 500; color: var(--d-t2); padding: 0; margin-bottom: .35rem; }
.tp-f > span, .tp-3 span { margin-bottom: 0; }
.tp-f input, .tp-3 input { border: .5px solid var(--d-border-2); border-radius: 10px; padding: .5rem .6rem; font: inherit; font-size: .9rem; background: #fff; color: var(--d-t1); min-width: 0; width: 100%; }
.tp-f small { font-size: .76rem; color: var(--d-t3); } .tp-f small.ok { color: var(--d-success); } .tp-f small.ok::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .35rem; vertical-align: .08em; }
.tp-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .6rem; } .tp-3 label { display: flex; flex-direction: column; gap: .3rem; min-width: 0; }
.tp-b { display: flex; justify-content: flex-end; }
@media (max-width: 500px) { .tp-grid { grid-template-columns: 1fr; } .tp-3 { grid-template-columns: 64px minmax(0, 1fr) minmax(0, 1fr); } .tp-3 input { padding: .5rem .45rem; } }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
