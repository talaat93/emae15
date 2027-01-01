<?php
declare(strict_types=1);
/**
 * Planning du jour par technicien (livraison 36) : une colonne par technicien (et « Non assigné »),
 * les interventions placées à leur heure. Un appui prolongé (téléphone) ou un glisser (souris) déplace
 * une intervention : autre heure et/ou autre technicien (dispatcher/api.php?action=move_iv).
 * Un simple appui ouvre la fiche.
 */
$pageTitle   = 'Planning du jour';
$dispSection = 'calendar';
require __DIR__.'/partials/header.php';

$day = (string)($_GET['d'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !strtotime($day)) $day = date('Y-m-d');
$prev = date('Y-m-d', strtotime($day.' -1 day')); $next = date('Y-m-d', strtotime($day.' +1 day'));
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$t = strtotime($day);
$label = ucfirst($jours[(int)date('w', $t)]).' '.(int)date('j', $t).' '.$mois[(int)date('n', $t)];
$isToday = $day === date('Y-m-d');

try { $techs = db_fetch_all("SELECT id, name FROM technicians WHERE status = 'actif' ORDER BY name"); } catch (Throwable $e) { $techs = []; }
$ivs = array_values(array_filter(all_interventions(['date' => $day]), static fn($iv) => ($iv['status'] ?? '') !== 'annulé'));
$cols = []; foreach ($techs as $tc) $cols[(int)$tc['id']] = [];
$cols[0] = [];   // « Non assigné » en dernier (pour retirer une intervention d'un technicien)
foreach ($ivs as $iv) {
    $k = (int)($iv['technician_id'] ?? 0);
    if (!isset($cols[$k])) $k = 0;
    $cols[$k][] = $iv;
}
// Plage : 7 h – 20 h, élargie si besoin.
$start = 7 * 60; $end = 20 * 60;
foreach ($ivs as $iv) {
    if (empty($iv['scheduled_time'])) continue;
    $m = (int)substr((string)$iv['scheduled_time'], 0, 2) * 60 + (int)substr((string)$iv['scheduled_time'], 3, 2);
    $start = min($start, intdiv($m, 60) * 60); $end = max($end, (int)ceil(($m + max(30, (int)($iv['duration_estimate'] ?? 60))) / 60) * 60);
}
$px = 1.1; // pixels par minute
$absMap = absence_map([$day]);   // absences et astreintes du jour (includes/absences.php)
$lateIds = $isToday ? array_column(array_map(static fn($r) => ['id' => (int)$r['id']], retard_list()), 'id') : [];
$statusCfg = intervention_status_config(); $catCfg = intervention_category_config();
$fixed = array_merge(wf_closed(), ['rapport_rendu', 'a_revoir', 'rapport_verifie', 'facture_brouillon']);
$nowMin = (int)date('G') * 60 + (int)date('i');
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Planning du jour</div><div class="d-topbar-sub">Par technicien</div></div>
  </div>
  <div class="d-topbar-actions"><a href="<?= e(url_for('dispatcher/creneaux.php')) ?>" class="d-btn d-btn--secondary d-btn--sm">Créneaux</a> <a href="<?= e(url_for('dispatcher/calendar.php')) ?>" class="d-btn d-btn--secondary d-btn--sm">Semaine</a></div>
</div>

<div class="d-content pj-page">
  <div class="pj-nav">
    <a href="?d=<?= e($prev) ?>" aria-label="Jour précédent">‹</a>
    <div><b><?= e($label) ?></b><?php if (!$isToday): ?> · <a href="?d=<?= e(date('Y-m-d')) ?>">Aujourd'hui</a><?php endif; ?></div>
    <a href="?d=<?= e($next) ?>" aria-label="Jour suivant">›</a>
  </div>
  <p class="pj-help">Appui prolongé sur une intervention (ou glisser à la souris) pour la déplacer : autre heure ou autre technicien. Un simple appui ouvre la fiche.</p>

  <div class="pj-wrap" id="pj" data-date="<?= e($day) ?>" data-start="<?= $start ?>" data-px="<?= $px ?>" data-api="<?= e(url_for('dispatcher/api.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
    <div class="pj-hours" style="height:<?= (int)(($end - $start) * $px) ?>px">
      <?php for ($h = $start; $h <= $end; $h += 60): ?><span style="top:<?= (int)(($h - $start) * $px) ?>px"><?= sprintf('%02d', intdiv($h, 60)) ?>h</span><?php endfor; ?>
    </div>
    <div class="pj-cols">
      <?php foreach ($cols as $tid => $list): $name = $tid === 0 ? 'Non assigné' : (string)(array_values(array_filter($techs, static fn($x) => (int)$x['id'] === $tid))[0]['name'] ?? '');
        $abs = absence_day_status($absMap[$tid][$day] ?? []); ?>
      <div class="pj-col<?= $abs['absent'] ? ' absent' : '' ?>" data-tech="<?= (int)$tid ?>">
        <div class="pj-head"><span class="pj-av<?= $tid === 0 ? ' none' : '' ?>"><?= $tid === 0 ? '?' : e(mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8')) ?></span><span class="pj-hn"><b><?= e($name) ?></b><?php if ($abs['label'] !== ''): ?><i class="<?= $abs['absent'] || $abs['busy'] ? 'abs' : 'ast' ?>"><?= e($abs['label']) ?></i><?php endif; ?></span><small><?= count($list) ?></small></div>
        <div class="pj-lane" style="height:<?= (int)(($end - $start) * $px) ?>px;background-size:100% <?= (int)(60 * $px) ?>px">
          <?php foreach ($abs['busy'] as [$bf, $bt]): if ($bt <= $start || $bf >= $end) continue; $bf = max($bf, $start); $bt = min($bt, $end); ?><i class="pj-abs" style="top:<?= (int)(($bf - $start) * $px) ?>px;height:<?= (int)(($bt - $bf) * $px) ?>px" title="Absent"></i><?php endforeach; ?>
          <?php if ($isToday && $nowMin >= $start && $nowMin <= $end): ?><i class="pj-now" style="top:<?= (int)(($nowMin - $start) * $px) ?>px"></i><?php endif; ?>
          <?php foreach ($list as $iv):
            $hasT = !empty($iv['scheduled_time']);
            $m = $hasT ? (int)substr((string)$iv['scheduled_time'], 0, 2) * 60 + (int)substr((string)$iv['scheduled_time'], 3, 2) : $start;
            $dur = max(30, (int)($iv['duration_estimate'] ?? 60));
            $st = $statusCfg[$iv['status'] ?? ''] ?? ['label' => '', 'color' => '#8e8e93'];
            $locked = in_array((string)$iv['status'], $fixed, true);
            $client = trim(($iv['lastname'] ?? '').' '.($iv['firstname'] ?? '')) ?: 'Client'; ?>
            <a class="pj-iv<?= $locked ? ' locked' : '' ?><?= in_array((int)$iv['id'], $lateIds, true) ? ' late' : '' ?><?= !empty($iv['urgency']) ? ' urg' : '' ?><?= $hasT ? '' : ' notime' ?>" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$iv['id'])) ?>"
               data-id="<?= (int)$iv['id'] ?>" data-min="<?= $m ?>" data-dur="<?= $dur ?>" data-status="<?= e((string)$iv['status']) ?>"
               style="top:<?= (int)(($m - $start) * $px) ?>px;height:<?= (int)max(34, $dur * $px - 3) ?>px;--c:<?= e($st['color']) ?>">
              <span class="pj-t"><?= $hasT ? e(substr((string)$iv['scheduled_time'], 0, 5)) : 'Sans heure' ?> · <?= e($catCfg[$iv['category'] ?? '']['label'] ?? '') ?></span>
              <span class="pj-c"><?= e($client) ?></span>
              <span class="pj-s"><?= e(trim((string)($iv['client_city'] ?? ''))) ?><?= $st['label'] ? ' · '.e($st['label']) : '' ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="pj-toast" id="pj-toast" hidden></div>
</div>

<style>
.pj-page { background: #f2f2f7; }
.pj-nav { display: flex; align-items: center; justify-content: space-between; gap: .5rem; background: #fff; border-radius: 14px; padding: .55rem .75rem; margin-bottom: .5rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
.pj-nav > a { width: 38px; height: 38px; border-radius: 50%; background: #f2f2f7; color: #1d1d1f; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; text-decoration: none; }
.pj-nav b { font-size: 1.02rem; color: #1d1d1f; } .pj-nav div a { color: #F07B1D; font-weight: 600; text-decoration: none; font-size: .9rem; }
.pj-help { font-size: .8rem; color: #6e6e73; margin: .2rem .2rem .7rem; }
.pj-wrap { display: flex; background: #fff; border-radius: 16px; overflow: auto; max-height: calc(100vh - 220px); position: relative; box-shadow: 0 1px 2px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.04); -webkit-overflow-scrolling: touch; }
.pj-hours { position: sticky; left: 0; z-index: 5; flex: 0 0 44px; margin-top: 52px; background: #fff; }
.pj-hours span { position: absolute; right: 6px; transform: translateY(-50%); font-size: .7rem; color: #8e8e93; }
.pj-cols { display: flex; flex: 1; min-width: max-content; }
.pj-col { flex: 0 0 168px; border-left: .5px solid #e5e5ea; }
.pj-head { position: sticky; top: 0; z-index: 4; height: 52px; display: flex; align-items: center; gap: .45rem; padding: 0 .6rem; background: rgba(255,255,255,.95); backdrop-filter: blur(10px); border-bottom: .5px solid #e5e5ea; }
.pj-head b { font-size: .88rem; color: #1d1d1f; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } .pj-head small { font-size: .74rem; color: #8e8e93; }
.pj-av { width: 28px; height: 28px; border-radius: 50%; background: #1d1d1f; color: #fff; font-size: .78rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; } .pj-av.none { background: #c7c7cc; }
.pj-lane { position: relative; background-image: linear-gradient(to bottom, #f0f0f3 1px, transparent 1px); }
.pj-lane.drop { background-color: #fff7f0; }
.pj-now { position: absolute; left: 0; right: 0; height: 2px; background: #ff3b30; z-index: 2; }
.pj-iv { position: absolute; left: 4px; right: 4px; border-radius: 10px; padding: .3rem .45rem; background: color-mix(in srgb, var(--c) 14%, #fff); border-left: 4px solid var(--c);
  text-decoration: none; color: #1d1d1f; overflow: hidden; display: flex; flex-direction: column; gap: 1px; touch-action: pan-x pan-y; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none; z-index: 1; }
.pj-iv.urg { box-shadow: inset 0 0 0 1.5px #ff3b30; }
.pj-iv.late::after { content: 'Retard'; position: absolute; top: 4px; right: 5px; font-size: .6rem; font-weight: 700; color: #fff; background: #ff3b30; border-radius: 99px; padding: .05rem .4rem; }
.pj-hn { flex: 1; min-width: 0; display: flex; flex-direction: column; } .pj-hn b { flex: none !important; }
.pj-hn i { font-style: normal; font-size: .64rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pj-hn i.abs { color: #ff3b30; } .pj-hn i.ast { color: #0a84ff; }
.pj-col.absent .pj-lane, .pj-abs { background-image: repeating-linear-gradient(135deg, rgba(142,142,147,.16) 0 6px, transparent 6px 12px) !important; }
.pj-abs { position: absolute; left: 0; right: 0; z-index: 0; border-top: 1px dashed #c7c7cc; border-bottom: 1px dashed #c7c7cc; } .pj-iv.notime { border-left-style: dashed; } .pj-iv.locked { opacity: .75; }
.pj-iv.dragging { z-index: 20; box-shadow: 0 12px 28px rgba(0,0,0,.25); transform: scale(1.03); opacity: .95; }
.pj-t { font-size: .7rem; font-weight: 600; color: #3c3c43; } .pj-c { font-size: .84rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pj-s { font-size: .7rem; color: #6e6e73; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pj-toast { position: fixed; left: 50%; transform: translateX(-50%); bottom: calc(84px + env(safe-area-inset-bottom)); z-index: 600; background: rgba(29,29,31,.92); color: #fff; padding: .65rem 1rem; border-radius: 12px; font-size: .88rem; max-width: calc(100vw - 32px); }
.pj-toast[hidden] { display: none; } .pj-toast.err { background: #ff3b30; }
@media (max-width: 768px) { .pj-col { flex-basis: 132px; } .pj-head { padding: 0 .45rem; } .pj-head b { font-size: .82rem; } .pj-wrap { max-height: calc(100vh - 250px); } .pj-help { font-size: .76rem; } }
</style>
<script>
/* Déplacer une intervention : appui prolongé (téléphone) ou glisser (souris), au quart d'heure près. */
(function () {
  var root = document.getElementById('pj'); if (!root) return;
  var start = +root.dataset.start, px = +root.dataset.px, api = root.dataset.api, csrf = root.dataset.csrf, date = root.dataset.date;
  var toast = document.getElementById('pj-toast'), tt = null;
  function say(msg, err) { toast.textContent = msg; toast.className = 'pj-toast' + (err ? ' err' : ''); toast.hidden = false; clearTimeout(tt); tt = setTimeout(function () { toast.hidden = true; }, 3200); }
  var hm = function (m) { return String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0'); };
  root.querySelectorAll('.pj-iv').forEach(function (el) {
    el.setAttribute('draggable', 'false');
    el.addEventListener('dragstart', function (e) { e.preventDefault(); });   // pas de glisser-déposer de lien du navigateur
    if (el.classList.contains('locked')) return;
    var timer = null, drag = false, moved = false, sx = 0, sy = 0, origTop = 0, origLane = null, lane = null, grabY = 0;
    el.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      sx = e.clientX; sy = e.clientY; moved = false;
      var touch = e.pointerType !== 'mouse';
      var begin = function () {
        drag = true; el.classList.add('dragging'); origLane = el.parentNode; lane = origLane; origTop = el.offsetTop;
        grabY = e.clientY - el.getBoundingClientRect().top; el.setPointerCapture(e.pointerId);
        if (navigator.vibrate) navigator.vibrate(15);
      };
      if (touch) timer = setTimeout(begin, 280); else begin();
    });
    el.addEventListener('pointermove', function (e) {
      if (!drag) { if (timer && (Math.abs(e.clientX - sx) > 8 || Math.abs(e.clientY - sy) > 8)) { clearTimeout(timer); timer = null; } return; }
      e.preventDefault(); moved = moved || Math.abs(e.clientY - sy) > 4 || Math.abs(e.clientX - sx) > 4;
      el.style.pointerEvents = 'none';
      var under = document.elementFromPoint(e.clientX, e.clientY);
      el.style.pointerEvents = '';
      var l = under && under.closest ? under.closest('.pj-lane') : null;
      if (l && l !== lane) { lane.classList.remove('drop'); lane = l; l.appendChild(el); }
      if (lane) lane.classList.add('drop');
      var r = lane.getBoundingClientRect();
      var y = Math.max(0, Math.min(r.height - el.offsetHeight, e.clientY - r.top - grabY));
      var mins = Math.round(y / px / 15) * 15; el.style.top = (mins * px) + 'px';
      el.querySelector('.pj-t').textContent = hm(start + mins) + ' · …';
    });
    function end(e) {
      if (timer) { clearTimeout(timer); timer = null; }
      if (!drag) return;
      drag = false; el.classList.remove('dragging'); if (lane) lane.classList.remove('drop');
      if (!moved) { if (lane !== origLane) origLane.appendChild(el); el.style.top = origTop + 'px'; return; }   // simple appui : la fiche s'ouvre
      var mins = Math.round(el.offsetTop / px / 15) * 15, time = hm(start + mins), tech = lane.parentNode.dataset.tech;
      var fd = new FormData(); fd.append('action', 'move_iv'); fd.append('csrf_token', csrf); fd.append('id', el.dataset.id); fd.append('date', date); fd.append('time', time); fd.append('tech_id', tech);
      fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (d && d.ok) { say(d.message || 'Déplacée.'); setTimeout(function () { location.reload(); }, 900); }
        else { say((d && d.error) || 'Déplacement impossible.', true); origLane.appendChild(el); el.style.top = origTop + 'px'; }
      }).catch(function () { say('Pas de connexion : rien n\'a été changé.', true); origLane.appendChild(el); el.style.top = origTop + 'px'; });
      el.dataset.justDragged = '1'; setTimeout(function () { delete el.dataset.justDragged; }, 400);
    }
    // Pendant le déplacement, la page ne défile pas sous le doigt.
    el.addEventListener('touchmove', function (e) { if (drag) e.preventDefault(); }, { passive: false });
    el.addEventListener('pointerup', end); el.addEventListener('pointercancel', end);
    el.addEventListener('click', function (e) { if (el.dataset.justDragged || drag) e.preventDefault(); });
    el.addEventListener('contextmenu', function (e) { e.preventDefault(); });
  });
  // Ouverture : la colonne « maintenant » visible (aujourd'hui) ou 8 h.
  var now = root.querySelector('.pj-now'); root.scrollTop = Math.max(0, (now ? now.offsetTop : (8 * 60 - start) * px) - 80);
})();
</script>
<?php require __DIR__.'/partials/footer.php'; ?>
