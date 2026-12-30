<?php
declare(strict_types=1);
/**
 * Absences et astreintes des techniciens (livraison 39) : qui est absent ou d'astreinte aujourd'hui,
 * les périodes à venir, ajout et suppression. Un technicien absent n'est plus proposé pour une
 * intervention sur ces créneaux ; sa colonne du planning du jour est grisée.
 */
$pageTitle   = 'Absences et astreintes';
$dispSection = 'absences';
require_once __DIR__.'/../includes/bootstrap.php';
$disp = require_dispatcher_auth();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $act = (string)($_POST['action'] ?? '');
    if ($act === 'add') {
        $in = $_POST;
        if (!empty($_POST['full_day'])) { $in['time_from'] = ''; $in['time_to'] = ''; }
        [$ok, $err] = absence_add($in, (string)$disp['name']);
        flash($ok ? 'success' : 'error', $ok ? 'Enregistré : le planning et les suggestions en tiennent compte.' : (string)$err);
    } elseif ($act === 'delete') {
        absence_delete((int)($_POST['id'] ?? 0));
        flash('success', 'Supprimé.');
    }
    redirect_to('dispatcher/absences.php');
}

require __DIR__.'/partials/header.php';
$today = date('Y-m-d');
try { $techs = db_fetch_all("SELECT id, name FROM technicians WHERE status = 'actif' ORDER BY name"); } catch (Throwable $e) { $techs = []; }
$kinds = absence_kinds();
$rows = absence_list($today, date('Y-m-d', strtotime('+120 days')));
$todayRows = array_values(array_filter($rows, static fn($a) => $a['date_from'] <= $today && $a['date_to'] >= $today));
$fmtD = static function (string $d): string {
    $j = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    return $j[(int)date('w', strtotime($d))].' '.date('d/m', strtotime($d));
};
$period = static function (array $a) use ($fmtD): string {
    $p = $a['date_from'] === $a['date_to'] ? $fmtD((string)$a['date_from']) : 'du '.$fmtD((string)$a['date_from']).' au '.$fmtD((string)$a['date_to']);
    return $p.(!empty($a['time_from']) ? ', '.substr((string)$a['time_from'], 0, 5).'–'.substr((string)$a['time_to'], 0, 5) : ($a['kind'] === 'astreinte' ? ', 24 h' : ', journée entière'));
};
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Absences et astreintes</div><div class="d-topbar-sub">Congés, maladie, formation, garde</div></div>
  </div>
  <div class="d-topbar-actions"><a href="<?= e(url_for('dispatcher/jour.php')) ?>" class="d-btn d-btn--secondary d-btn--sm">Planning du jour</a></div>
</div>

<div class="d-content ab-page">
  <h2 class="ab-h">Aujourd'hui</h2>
  <div class="ab-list">
    <?php if (!$todayRows): ?><div class="ab-empty">Tout le monde est disponible, aucune astreinte saisie.</div><?php endif; ?>
    <?php foreach ($todayRows as $a): $k = $kinds[$a['kind']] ?? ['Absence', '#8e8e93', true]; ?>
      <div class="ab-row"><span class="ab-av"><?= e(mb_strtoupper(mb_substr((string)$a['tech_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
        <div class="ab-t"><b><?= e((string)$a['tech_name']) ?></b><small><?= e($period($a)) ?><?= !empty($a['note']) ? ' · '.e((string)$a['note']) : '' ?></small></div>
        <span class="ab-k" style="--c:<?= e($k[1]) ?>"><?= e($k[0]) ?></span></div>
    <?php endforeach; ?>
  </div>

  <h2 class="ab-h">Ajouter</h2>
  <form method="post" class="ab-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add">
    <div class="ab-seg" role="radiogroup" aria-label="Type">
      <?php foreach ($kinds as $kk => [$kl]): ?><label><input type="radio" name="kind" value="<?= e($kk) ?>"<?= $kk === 'conge' ? ' checked' : '' ?>><span><?= e($kl) ?></span></label><?php endforeach; ?>
    </div>
    <label class="ab-f"><span>Technicien</span><select name="technician_id" required><option value="">Choisir…</option><?php foreach ($techs as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e((string)$t['name']) ?></option><?php endforeach; ?></select></label>
    <div class="ab-2">
      <label class="ab-f"><span>Du</span><input type="date" name="date_from" value="<?= e($today) ?>" required></label>
      <label class="ab-f"><span>Au</span><input type="date" name="date_to" value="<?= e($today) ?>"></label>
    </div>
    <label class="ab-sw"><input type="checkbox" name="full_day" value="1" checked id="ab-full"><span>Journée entière</span></label>
    <div class="ab-2" id="ab-hours" hidden>
      <label class="ab-f"><span>De</span><input type="time" name="time_from" value="08:00"></label>
      <label class="ab-f"><span>À</span><input type="time" name="time_to" value="12:00"></label>
    </div>
    <label class="ab-f"><span>Note (facultatif)</span><input type="text" name="note" maxlength="255" placeholder="Ex. : rendez-vous médical, astreinte du week-end…"></label>
    <button type="submit" class="ab-ok">Enregistrer</button>
    <p class="ab-help">Astreinte de nuit : mettez par exemple de 18:00 à 08:00. Un technicien absent n'est plus proposé sur ces créneaux.</p>
  </form>

  <h2 class="ab-h">À venir (4 mois)</h2>
  <div class="ab-list">
    <?php $next = array_values(array_filter($rows, static fn($a) => $a['date_to'] >= $today)); if (!$next): ?><div class="ab-empty">Rien de prévu.</div><?php endif; ?>
    <?php foreach ($next as $a): $k = $kinds[$a['kind']] ?? ['Absence', '#8e8e93', true]; ?>
      <div class="ab-row"><span class="ab-k" style="--c:<?= e($k[1]) ?>"><?= e($k[0]) ?></span>
        <div class="ab-t"><b><?= e((string)$a['tech_name']) ?></b><small><?= e($period($a)) ?><?= !empty($a['note']) ? ' · '.e((string)$a['note']) : '' ?></small></div>
        <form method="post" onsubmit="return confirm('Supprimer cette période ?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
          <button type="submit" class="ab-del" aria-label="Supprimer">Supprimer</button></form></div>
    <?php endforeach; ?>
  </div>
</div>

<style>
.ab-page { max-width: 720px; }
.ab-h { font-size: 1.15rem; font-weight: 700; color: var(--d-t1, #1d1d1f); margin: 1.2rem .2rem .55rem; } .ab-h:first-child { margin-top: .2rem; }
.ab-list, .ab-form { background: var(--d-card, #fff); border-radius: 14px; border: .5px solid var(--d-border, #e5e5ea); overflow: hidden; }
.ab-empty { padding: .9rem 1rem; font-size: .88rem; color: var(--d-t3, #8e8e93); }
.ab-row { display: flex; align-items: center; gap: .7rem; padding: .7rem 1rem; border-top: .5px solid var(--d-border, #e5e5ea); } .ab-row:first-child { border-top: none; }
.ab-av { width: 34px; height: 34px; border-radius: 50%; background: #1d1d1f; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
.ab-t { flex: 1; min-width: 0; } .ab-t b { display: block; font-size: .95rem; } .ab-t small { display: block; font-size: .8rem; color: var(--d-t2, #6e6e73); margin-top: .1rem; }
.ab-k { font-size: .72rem; font-weight: 700; color: var(--c); background: color-mix(in srgb, var(--c) 13%, transparent); border-radius: 99px; padding: .2rem .6rem; white-space: nowrap; }
.ab-del { border: none; background: none; color: #ff3b30; font: inherit; font-size: .85rem; cursor: pointer; }
.ab-form { padding: 1rem; display: flex; flex-direction: column; gap: .75rem; }
.ab-seg { display: flex; flex-wrap: wrap; gap: .4rem; }
.ab-seg label { cursor: pointer; } .ab-seg input { position: absolute; opacity: 0; pointer-events: none; }
.ab-seg span { display: inline-block; padding: .45rem .85rem; border-radius: 99px; background: var(--d-card-2, #f2f2f7); font-size: .88rem; font-weight: 600; }
.ab-seg input:checked + span { background: #F07B1D; color: #fff; } .ab-seg input:focus-visible + span { outline: 2px solid #0a84ff; }
.ab-f { display: flex; flex-direction: column; gap: .3rem; font-size: .8rem; font-weight: 600; color: var(--d-t2, #6e6e73); }
.ab-f input, .ab-f select { border: 1px solid var(--d-border-2, #d1d1d6); border-radius: 10px; padding: .6rem .7rem; font: inherit; font-size: .95rem; color: var(--d-t1, #1d1d1f); background: var(--d-card, #fff); font-weight: 400; }
.ab-2 { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; } .ab-2[hidden] { display: none; }
.ab-sw { display: flex; align-items: center; gap: .5rem; font-size: .92rem; } .ab-sw input { width: 18px; height: 18px; accent-color: #F07B1D; }
.ab-ok { border: none; border-radius: 12px; background: #F07B1D; color: #fff; font: inherit; font-size: 1rem; font-weight: 600; padding: .8rem; cursor: pointer; }
.ab-help { font-size: .78rem; color: var(--d-t3, #8e8e93); margin: 0; }
</style>
<script>
(function () {
  var full = document.getElementById('ab-full'), hours = document.getElementById('ab-hours');
  full.addEventListener('change', function () { hours.hidden = full.checked; });
  // Astreinte : propose 18:00 → 08:00 la première fois.
  document.querySelectorAll('input[name=kind]').forEach(function (r) {
    r.addEventListener('change', function () {
      if (r.value === 'astreinte' && r.checked && full.checked) { full.checked = false; hours.hidden = false; hours.querySelector('[name=time_from]').value = '18:00'; hours.querySelector('[name=time_to]').value = '08:00'; }
    });
  });
})();
</script>
<?php require __DIR__.'/partials/footer.php'; ?>
