<?php
declare(strict_types=1);
$pageTitle   = "Aujourd'hui";
$dispSection = 'dashboard';
require __DIR__.'/partials/header.php';

// ─── Données ────────────────────────────────────────────────
$today    = date('Y-m-d');
$kpis     = dispatcher_kpis();
$todayIvs = all_interventions(['date' => $today]);
$statusCfg = intervention_status_config();

$closed = wf_closed();

// À planifier : tout ce qui n'a pas encore de technicien ou de date.
$toPlan = array_values(array_filter(all_interventions(), static function (array $iv) use ($closed): bool {
    if (in_array($iv['status'] ?? '', $closed, true)) return false;
    return empty($iv['technician_id']) || empty($iv['scheduled_date']) || in_array($iv['status'] ?? '', ['nouveau', 'a_assigner', 'confirmé'], true);
}));

try {
    $techs = db_fetch_all("SELECT id, name FROM technicians WHERE status = 'actif' ORDER BY name");
} catch (Throwable $e) { $techs = []; }

// Interventions du jour rangées par technicien (0 = non assigné).
$byTech = [];
foreach ($todayIvs as $iv) {
    if (($iv['status'] ?? '') === 'annulé') continue;
    $byTech[(int)($iv['technician_id'] ?? 0)][] = $iv;
}

$inProgress = count(array_filter($todayIvs, static fn($i) => in_array($i['status'] ?? '', ['en_route', 'sur_place'], true)));

// ─── Aide à l'affichage ─────────────────────────────────────
function fr_long_date(string $ymd): string {
    $j = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
    $m = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $t = strtotime($ymd);
    return ucfirst($j[(int)date('w', $t)]).' '.(int)date('j', $t).' '.$m[(int)date('n', $t)].' '.date('Y', $t);
}
function client_name(array $iv): string {
    $n = trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? ''));
    return $n !== '' ? $n : 'Client inconnu';
}
function minutes_of(?string $t): ?int {
    if ($t === null || $t === '') return null;
    return (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2);
}

// Plage horaire du planning : 7h–19h, élargie si une intervention en sort.
$dayStart = 7 * 60; $dayEnd = 19 * 60;
foreach ($todayIvs as $iv) {
    $s = minutes_of($iv['scheduled_time'] ?? null);
    if ($s === null) continue;
    $dayStart = min($dayStart, intdiv($s, 60) * 60);
    $dayEnd   = max($dayEnd, (int)ceil(($s + max(30, (int)($iv['duration_estimate'] ?? 60))) / 60) * 60);
}
$span = max(60, $dayEnd - $dayStart);
$nowMin = (int)date('G') * 60 + (int)date('i');

$viewUrl = static fn(array $iv): string => url_for('dispatcher/intervention_view.php?id='.(int)$iv['id']);

// ─── Accueil sur téléphone (application) ────────────────────
$catCfg = intervention_category_config();
try { $mQuotes = qual_pending_quotes(20); } catch (Throwable $e) { $mQuotes = []; }
$mRem = journal_reminders(false, 30);   // clients « à rappeler » (journal d'appels)
$mRetard = retard_list();               // aujourd'hui : technicien pas parti / pas arrivé à l'heure
$mAstreinte = astreinte_names($today, (int)date('G') * 60 + (int)date('i'));
$mAbsents = array_values(array_unique(array_map(static fn($a) => (string)$a['tech_name'], array_filter(absence_list($today, $today), static fn($a) => $a['kind'] !== 'astreinte' && empty($a['time_from'])))));
$mSmsRappel = sms_templates_for(null)['rappel'][1];
$mRemLine = static function (array $r): string {
    $t = strtotime((string)$r['remind_at']); $d = date('Y-m-d', $t);
    $j = $d === date('Y-m-d') ? 'Aujourd\'hui' : ($d === date('Y-m-d', strtotime('+1 day')) ? 'Demain' : date('d/m', $t));
    return $j.' à '.date('H\hi', $t);
};
// En retard : date passée et travail de terrain pas encore fait.
$fieldOpen = ['nouveau', 'a_assigner', 'confirmé', 'assigné', 'en_route', 'sur_place'];
$mLate = array_values(array_filter(all_interventions(), static fn(array $iv) => !empty($iv['scheduled_date']) && (string)$iv['scheduled_date'] < $today && in_array($iv['status'] ?? '', $fieldOpen, true)));
usort($mLate, static fn($a, $b) => strcmp((string)$b['scheduled_date'], (string)$a['scheduled_date']));
$mToday = array_values(array_filter($todayIvs, static fn($iv) => ($iv['status'] ?? '') !== 'annulé'));
usort($mToday, static fn($a, $b) => strcmp((string)($a['scheduled_time'] ?: '99'), (string)($b['scheduled_time'] ?: '99')));
$mAgo = static function (string $dt): string {
    $d = (int)floor((strtotime(date('Y-m-d')) - strtotime(substr($dt, 0, 10))) / 86400);
    return $d <= 0 ? 'Reçue aujourd\'hui' : ($d === 1 ? 'Reçue hier' : 'En attente depuis '.$d.' jours');
};
$mHm = static fn(?string $t): string => $t ? str_replace(':', 'h', substr($t, 0, 5)) : 'Sans heure';
$mIc = static fn(string $d): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
?>
<section class="m-home" aria-label="Accueil">
  <header class="m-hero">
    <div><div class="m-hero-t">EMAE · Dispatch</div><div class="m-hero-d"><?= e(fr_long_date($today)) ?></div></div>
    <button type="button" class="m-hero-b" data-recherche-ouvrir aria-label="Rechercher"><?= $mIc('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>') ?></button>
    <a class="m-hero-b" href="<?= e(url_for('dispatcher/notifications.php')) ?>" aria-label="Notifications<?= $notifCount ? ' : '.(int)$notifCount.' non lues' : '' ?>">
      <?= $mIc('<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>') ?><?php if ($notifCount): ?><b><?= (int)$notifCount ?></b><?php endif; ?>
    </a>
  </header>
  <?php if ($mAstreinte || $mAbsents): ?>
  <a class="m-team" href="<?= e(url_for('dispatcher/absences.php')) ?>">
    <?php if ($mAstreinte): ?><span class="ast">Astreinte : <?= e(implode(', ', $mAstreinte)) ?></span><?php endif; ?>
    <?php if ($mAbsents): ?><span class="abs">Absent<?= count($mAbsents) > 1 ? 's' : '' ?> : <?= e(implode(', ', $mAbsents)) ?></span><?php endif; ?>
  </a>
  <?php endif; ?>
  <a class="m-call" href="<?= e(url_for('dispatcher/qualify.php')) ?>"><?= $mIc('<path d="M15.5 3.5 20 8M20 3.5 15.5 8"/><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>') ?>Qualifier un nouvel appel</a>

  <h2 class="m-h">À traiter en priorité</h2>
  <div class="m-tiles">
    <a class="m-tile c-orange" href="<?= $mRem ? '#m-rappels' : '#m-demandes' ?>"><span class="m-n"><?= count($mQuotes) + count($mRem) ?></span><span class="m-l">Clients à rappeler</span><?= $mIc('<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>') ?></a>
    <a class="m-tile c-blue" href="<?= e(url_for('dispatcher/interventions.php?vue=a_planifier')) ?>"><span class="m-n"><?= count($toPlan) ?></span><span class="m-l">À planifier</span><?= $mIc('<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4M12 13v5M9.5 15.5h5"/>') ?></a>
    <a class="m-tile c-red" href="#m-retard"><span class="m-n"><?= count($mLate) + count($mRetard) ?></span><span class="m-l">En retard</span><?= $mIc('<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/>') ?></a>
    <a class="m-tile c-teal" href="<?= e(url_for('dispatcher/map.php')) ?>"><span class="m-n"><?= (int)$inProgress ?></span><span class="m-l">En cours</span><?= $mIc('<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>') ?></a>
  </div>

  <div class="m-hrow"><h2 class="m-h">Suivi des interventions</h2><span>Aujourd'hui</span></div>
  <div class="m-list">
    <?php if (!$mToday): ?><div class="m-empty">Aucune intervention prévue aujourd'hui.</div><?php endif; ?>
    <?php foreach ($mToday as $iv): $st = $statusCfg[$iv['status'] ?? ''] ?? ['label' => (string)($iv['status'] ?? ''), 'color' => '#8e8e93'];
      $wait = ($iv['tech_response'] ?? '') === 'en_attente' && in_array($iv['status'] ?? '', ['assigné'], true); ?>
      <a class="m-row" href="<?= e($viewUrl($iv)) ?>">
        <span class="m-row-top"><b><?= e($mHm($iv['scheduled_time'] ?? null)) ?> · <?= e($catCfg[$iv['category'] ?? '']['label'] ?? 'Intervention') ?></b>
          <span class="m-badge" style="--c:<?= e($wait ? '#F07B1D' : $st['color']) ?>"><?= e($wait ? 'À accepter' : $st['label']) ?></span></span>
        <span class="m-row-n"><?= e(client_name($iv)) ?><?= !empty($iv['urgency']) ? ' <i class="m-urg">Urgent</i>' : '' ?></span>
        <span class="m-row-m"><?= $mIc('<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>') ?><?= e(trim((string)($iv['client_city'] ?? '')) ?: 'Ville non renseignée') ?><?= !empty($iv['tech_name']) ? ' · '.e((string)$iv['tech_name']) : ' · <em>sans technicien</em>' ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($mLate || $mRetard): ?>
  <h2 class="m-h" id="m-retard">En retard</h2>
  <div class="m-list">
    <?php foreach ($mRetard as $iv): ?>
      <a class="m-row" href="<?= e($viewUrl($iv)) ?>">
        <span class="m-row-top"><b><?= e($mHm($iv['scheduled_time'] ?? null)) ?> · <?= e($catCfg[$iv['category'] ?? '']['label'] ?? 'Intervention') ?></b><span class="m-badge" style="--c:#ff3b30">+<?= (int)$iv['retard']['min'] ?> min</span></span>
        <span class="m-row-n"><?= e(client_name($iv)) ?></span>
        <span class="m-row-m"><?= e(($iv['tech_name'] ? $iv['tech_name'].' : ' : '').preg_replace('/ — .*$/u', '', (string)$iv['retard']['text'])) ?></span>
      </a>
    <?php endforeach; ?>
    <?php foreach (array_slice($mLate, 0, 15) as $iv): $st = $statusCfg[$iv['status'] ?? ''] ?? ['label' => '', 'color' => '#8e8e93']; ?>
      <a class="m-row" href="<?= e($viewUrl($iv)) ?>">
        <span class="m-row-top"><b><?= e(date('d/m', strtotime((string)$iv['scheduled_date']))) ?> · <?= e($catCfg[$iv['category'] ?? '']['label'] ?? 'Intervention') ?></b><span class="m-badge" style="--c:<?= e($st['color']) ?>"><?= e($st['label']) ?></span></span>
        <span class="m-row-n"><?= e(client_name($iv)) ?></span>
        <span class="m-row-m"><?= $mIc('<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>') ?><?= e(trim((string)($iv['client_city'] ?? '')) ?: 'Ville non renseignée') ?><?= !empty($iv['tech_name']) ? ' · '.e((string)$iv['tech_name']) : '' ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($mRem): ?>
  <h2 class="m-h" id="m-rappels">À rappeler</h2>
  <div class="m-list">
    <?php foreach ($mRem as $r): $who = journal_who($r); $late = strtotime((string)$r['remind_at']) <= time(); ?>
      <div class="m-row m-req" data-j-row>
        <a class="m-req-txt" href="<?= e($who['url']) ?>" style="text-decoration:none;color:inherit"><b class="m-row-n"><?= e($who['name']) ?></b>
          <span class="m-row-m"><?= e(trim((string)($r['note'] ?? '')) !== '' ? mb_strimwidth((string)$r['note'], 0, 70, '…') : (journal_outcomes()[$r['outcome']] ?? 'À rappeler')) ?></span>
          <span class="m-ago<?= $late ? ' old' : '' ?>"><?= e($mRemLine($r)) ?></span></a>
        <?php if ($who['tel'] !== ''): ?><a class="m-ic-btn" href="tel:<?= e($who['tel']) ?>" data-j-client="<?= (int)($r['client_id'] ?? 0) ?>" data-j-iv="<?= (int)($r['intervention_id'] ?? 0) ?>" data-j-quote="<?= (int)($r['quote_id'] ?? 0) ?>" data-j-name="<?= e($who['name']) ?>" data-j-sms="<?= e($mSmsRappel) ?>" aria-label="Appeler <?= e($who['name']) ?>"><?= $mIc('<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>') ?></a><?php endif; ?>
        <button type="button" class="m-q-btn m-done" data-j-done="<?= (int)$r['id'] ?>">Fait</button>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h2 class="m-h" id="m-demandes">Demandes clients</h2>
  <div class="m-list">
    <?php if (!$mQuotes): ?><div class="m-empty">Aucune demande en attente.</div><?php endif; ?>
    <?php foreach ($mQuotes as $q): $ti = in_array((string)($q['request_type'] ?? ''), ['rappel', 'devis', 'rdv', 'entretien'], true) ? quote_type_info((string)$q['request_type'])[4] : 'Demande';
      $ago = $mAgo((string)$q['created_at']); $old = !str_starts_with($ago, 'Reçue'); $tel = preg_replace('/[^\d+]/', '', (string)($q['phone'] ?? '')); ?>
      <div class="m-row m-req">
        <span class="m-req-txt"><b class="m-row-n"><?= e((string)$q['full_name']) ?></b>
          <span class="m-row-m"><?= e(trim((string)$q['service_type']) ?: 'Service non précisé') ?> · <?= e(trim((string)preg_replace('/^[^\p{L}]+/u', '', strip_tags((string)$ti)))) ?></span>
          <span class="m-ago<?= $old ? ' old' : '' ?>"><?= e($ago) ?></span></span>
        <?php if ($tel !== ''): ?><a class="m-ic-btn" href="tel:<?= e($tel) ?>" data-j-quote="<?= (int)$q['id'] ?>" data-j-name="<?= e((string)$q['full_name']) ?>" data-j-sms="<?= e($mSmsRappel) ?>" aria-label="Appeler <?= e((string)$q['full_name']) ?>"><?= $mIc('<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>') ?></a><?php endif; ?>
        <a class="m-q-btn" href="<?= e(url_for('dispatcher/qualify.php?quote='.(int)$q['id'])) ?>">Qualifier</a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<style>
/* Accueil de l'application sur téléphone (façon iPhone, clair ou sombre selon le téléphone). */
.m-home { display: none; }
@media (max-width: 768px) {
  body.d-body:has(.m-home) .d-topbar, .dash-desktop { display: none !important; }
  .m-home { display: block; --bg: #f2f2f7; --card: #fff; --t1: #1d1d1f; --t2: #6e6e73; --sep: #e5e5ea; --tile: #fff;
    padding: calc(12px + env(safe-area-inset-top)) 16px 20px; font-family: -apple-system, BlinkMacSystemFont, 'SF Pro Text', 'Inter', system-ui, sans-serif; color: var(--t1); }
  body.d-body:has(.m-home), body.d-body:has(.m-home) .d-main { background: var(--m-bg, #f2f2f7); }
  .m-hero { display: flex; align-items: center; justify-content: space-between; background: #16243f; color: #fff; border-radius: 18px; padding: 16px 18px; }
  .m-hero-t { font-size: 1.45rem; font-weight: 700; letter-spacing: -.02em; } .m-hero-d { font-size: .85rem; color: rgba(255,255,255,.72); margin-top: 2px; }
  .m-hero > div:first-child { flex: 1; } button.m-hero-b { border: none; background: none; cursor: pointer; }
  .m-hero-b { position: relative; color: #fff; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; }
  .m-hero-b svg { width: 25px; height: 25px; }
  .m-hero-b b { position: absolute; top: 2px; right: 0; min-width: 18px; height: 18px; border-radius: 9px; background: #ff3b30; font-size: .66rem; line-height: 18px; text-align: center; padding: 0 4px; }
  .m-call { display: flex; align-items: center; justify-content: center; gap: .55rem; margin: 12px 0 6px; padding: 15px; border-radius: 14px; background: #F07B1D;
    color: #fff; font-weight: 600; font-size: 1.02rem; text-decoration: none; box-shadow: 0 6px 18px rgba(240,123,29,.3); }
  .m-call svg { width: 22px; height: 22px; } .m-call:active { transform: scale(.985); }
  .m-h { font-size: 1.18rem; font-weight: 700; letter-spacing: -.01em; margin: 22px 2px 10px; color: var(--t1); scroll-margin-top: 16px; }
  .m-hrow { display: flex; align-items: baseline; justify-content: space-between; } .m-hrow span { color: var(--t2); font-size: .9rem; }
  .m-tiles { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .m-tile { position: relative; display: flex; flex-direction: column; gap: 4px; padding: 14px; border-radius: 16px; background: var(--tile); text-decoration: none;
    border: .5px solid var(--sep); }
  .m-tile svg { position: absolute; top: 14px; right: 14px; width: 22px; height: 22px; }
  .m-n { font-size: 2rem; font-weight: 700; line-height: 1.05; letter-spacing: -.02em; } .m-l { font-size: .9rem; color: var(--t1); }
  .c-orange .m-n, .c-orange svg { color: #F07B1D; } .c-blue .m-n, .c-blue svg { color: #0a84ff; }
  .c-red .m-n, .c-red svg { color: #ff3b30; } .c-teal .m-n, .c-teal svg { color: #30b0c7; }
  .m-list { background: var(--card); border-radius: 16px; overflow: hidden; border: .5px solid var(--sep); }
  .m-row { display: flex; flex-direction: column; gap: 4px; padding: 13px 15px; border-top: .5px solid var(--sep); text-decoration: none; color: var(--t1); }
  .m-row:first-child { border-top: none; } a.m-row:active { background: var(--sep); }
  .m-row-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; } .m-row-top b { font-size: 1rem; font-weight: 600; }
  .m-badge { font-size: .74rem; font-weight: 600; padding: .2rem .6rem; border-radius: 99px; color: var(--c); background: color-mix(in srgb, var(--c) 15%, transparent); white-space: nowrap; }
  .m-row-n { font-size: 1.02rem; font-weight: 600; } .m-urg { font-style: normal; font-size: .7rem; color: #ff3b30; font-weight: 700; margin-left: .3rem; }
  .m-row-m { display: flex; align-items: center; gap: .3rem; font-size: .85rem; color: var(--t2); } .m-row-m svg { width: 15px; height: 15px; flex-shrink: 0; }
  .m-row-m em { font-style: normal; color: #F07B1D; }
  .m-req { flex-direction: row; align-items: center; gap: .6rem; } .m-req-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
  .m-ago { font-size: .82rem; color: #F07B1D; } .m-ago.old { color: #ff3b30; }
  .m-ic-btn { width: 40px; height: 40px; border-radius: 12px; border: .5px solid var(--sep); display: flex; align-items: center; justify-content: center; color: #F07B1D; flex-shrink: 0; }
  .m-ic-btn svg { width: 20px; height: 20px; }
  .m-q-btn { padding: .6rem .9rem; border-radius: 12px; background: #F07B1D; color: #fff; font-weight: 600; font-size: .9rem; text-decoration: none; flex-shrink: 0; }
  button.m-q-btn { border: none; font-family: inherit; cursor: pointer; } .m-q-btn.m-done { background: #34c759; }
  .m-team { display: flex; flex-wrap: wrap; gap: 6px; margin: -4px 0 12px; text-decoration: none; }
  .m-team span { font-size: .78rem; font-weight: 600; border-radius: 99px; padding: .3rem .7rem; }
  .m-team .ast { color: #0a84ff; background: rgba(10,132,255,.12); } .m-team .abs { color: #8e8e93; background: rgba(142,142,147,.16); }
  .m-empty { padding: 16px; color: var(--t2); font-size: .9rem; }
}
@media (max-width: 768px) and (prefers-color-scheme: dark) {
  .m-home { --bg: #000; --card: #1c1c1e; --t1: #f5f5f7; --t2: #98989d; --sep: #38383a; --tile: #1c1c1e; }
  body.d-body:has(.m-home), body.d-body:has(.m-home) .d-main { --m-bg: #000; background: #000; color-scheme: dark; }
  .m-hero { background: #1c2b4a; }
}
</style>
<style>
.dash-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.25rem; }
.dash-alert { display:flex; gap:.6rem; flex-wrap:wrap; margin-bottom:1.25rem; }
.dash-alert a { display:inline-flex; align-items:center; gap:.4rem; padding:.45rem .8rem; border-radius:8px; font-size:.84rem; font-weight:600; text-decoration:none; }
.dash-alert .is-red { background:#fef2f2; color:#b91c1c; border:1px solid #f5c2c2; }
.dash-alert .is-amber { background:#fffbeb; color:#92400e; border:1px solid #f6dfa4; }
.dash-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:1.25rem; }

/* Planning du jour */
.plan { overflow-x:auto; }
.plan-inner { min-width:720px; }
.plan-head, .plan-row { display:grid; grid-template-columns:170px 1fr; }
.plan-head { border-bottom:1px solid var(--d-border); background:var(--d-card-2); }
.plan-hours { position:relative; height:30px; }
.plan-hours span { position:absolute; top:7px; font-size:.72rem; color:var(--d-t3); transform:translateX(-50%); }
.plan-row { border-bottom:1px solid var(--d-border); min-height:58px; }
.plan-row:last-child { border-bottom:none; }
.plan-who { padding:.65rem 1rem; display:flex; align-items:center; gap:.6rem; border-right:1px solid var(--d-border); }
.plan-who .av { width:28px; height:28px; border-radius:50%; background:#e8edf5; color:var(--d-navy); font-size:.75rem; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.plan-who .nm { font-size:.85rem; font-weight:600; color:var(--d-t1); line-height:1.2; }
.plan-who .ct { font-size:.74rem; color:var(--d-t3); }
.plan-lane { position:relative; background-image:linear-gradient(to right, var(--d-border) 1px, transparent 1px); background-size:var(--hour) 100%; }
.plan-who .eta { font-size:.72rem; font-weight:600; color:#0e7490; line-height:1.25; margin-top:2px; }
.plan-who .eta.is-late { color:#b45309; }
.plan-now { position:absolute; top:0; bottom:0; width:2px; background:var(--d-orange); z-index:2; }
.plan-job { position:absolute; top:8px; bottom:8px; border-radius:6px; padding:.25rem .5rem; overflow:hidden; text-decoration:none; background:#fff; border:1px solid var(--d-border-2); border-left-width:4px; z-index:1; min-width:36px; }
.plan-job:hover { box-shadow:0 2px 8px rgba(16,24,40,.12); z-index:3; }
.plan-job .t { font-size:.7rem; color:var(--d-t2); white-space:nowrap; }
.plan-job .c { font-size:.78rem; font-weight:600; color:var(--d-t1); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.plan-job.is-urgent { background:#fef2f2; border-color:#f5c2c2; }
.plan-untimed { padding:.5rem 1rem .75rem; display:flex; gap:.4rem; flex-wrap:wrap; border-top:1px dashed var(--d-border); }
.plan-untimed a { font-size:.78rem; text-decoration:none; color:var(--d-t1); background:var(--d-card-2); border:1px solid var(--d-border); border-radius:6px; padding:.2rem .5rem; }
.plan-legend { display:flex; gap:1rem; flex-wrap:wrap; font-size:.76rem; color:var(--d-t2); }
.plan-legend i { display:inline-block; width:9px; height:9px; border-radius:2px; margin-right:.3rem; vertical-align:-1px; }

/* À planifier */
.todo-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(290px,1fr)); }
.todo-item { display:block; padding:.75rem 1.1rem; border-bottom:1px solid var(--d-border); border-right:1px solid var(--d-border); text-decoration:none; color:inherit; }
.todo-item:hover { background:var(--d-card-2); }
.todo-top { display:flex; justify-content:space-between; gap:.5rem; align-items:center; }
.todo-name { font-size:.88rem; font-weight:600; color:var(--d-t1); }
.todo-meta { font-size:.78rem; color:var(--d-t2); margin-top:.2rem; display:flex; gap:.6rem; flex-wrap:wrap; }
.todo-miss { color:var(--d-warning); }
.tag-urgent { font-size:.7rem; font-weight:700; color:#b91c1c; background:#fef2f2; border-radius:4px; padding:.05rem .4rem; }

@media (max-width:768px) { .d-topbar { flex-wrap:wrap; } .hide-sm { display:none !important; } }
@media (max-width:768px) { .dash-kpis { grid-template-columns:repeat(2,1fr); } }
</style>

<div class="d-topbar dash-desktop">
  <div>
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Aujourd'hui</div>
      <div class="d-topbar-sub"><?= e(fr_long_date($today)) ?></div>
    </div>
  </div>
  <div class="d-topbar-actions">
    <a href="<?= e(url_for('dispatcher/calendar.php')) ?>" class="d-btn d-btn--sm hide-sm">Planning</a>
    <a href="<?= e(url_for('dispatcher/intervention_new.php')) ?>" class="d-btn d-btn--sm hide-sm">+ Saisie manuelle</a>
    <a href="<?= e(url_for('dispatcher/qualify.php')) ?>" class="d-btn d-btn--primary d-btn--sm">Qualifier un appel</a>
  </div>
</div>

<div class="d-content dash-desktop">

  <div class="dash-kpis">
    <a class="kpi-card orange" href="#a-planifier">
      <div class="kpi-value"><?= count($toPlan) ?></div>
      <div class="kpi-label">À planifier</div>
    </a>
    <a class="kpi-card blue" href="<?= e(url_for('dispatcher/interventions.php?date_from='.$today.'&date_to='.$today)) ?>">
      <div class="kpi-value"><?= (int)$kpis['today_total'] ?></div>
      <div class="kpi-label">Prévues aujourd'hui</div>
    </a>
    <a class="kpi-card cyan" href="<?= e(url_for('dispatcher/map.php')) ?>">
      <div class="kpi-value"><?= (int)$kpis['in_progress'] ?></div>
      <div class="kpi-label">En cours sur le terrain</div>
    </a>
    <div class="kpi-card green">
      <div class="kpi-value"><?= (int)$kpis['done_today'] ?></div>
      <div class="kpi-label">Terminées aujourd'hui</div>
    </div>
  </div>

  <?php
  try {
      $refusedIvs = db_fetch_all("SELECT i.id, i.tech_refusal_reason, c.lastname, c.firstname FROM interventions i LEFT JOIN clients c ON c.id = i.client_id
          WHERE i.tech_response = 'refusee' AND i.technician_id IS NULL AND i.status = 'a_assigner' ORDER BY i.tech_response_at DESC LIMIT 5");
  } catch (Throwable $e) { $refusedIvs = []; }
  ?>
  <?php if ($refusedIvs): ?>
  <div class="dash-alert">
    <?php foreach ($refusedIvs as $r): ?>
      <a class="is-red" href="<?= e(url_for('dispatcher/intervention_view.php?id='.(int)$r['id'].'#assigner')) ?>">Refusée par le technicien — <?= e(trim($r['firstname'].' '.$r['lastname'])) ?> : <?= e((string)$r['tech_refusal_reason']) ?> · réassigner</a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($kpis['urgent'] > 0 || $kpis['late'] > 0): ?>
  <div class="dash-alert">
    <?php if ($kpis['urgent'] > 0): ?>
      <a class="is-red" href="<?= e(url_for('dispatcher/interventions.php?urgency=1')) ?>"><?= (int)$kpis['urgent'] ?> intervention<?= $kpis['urgent'] > 1 ? 's' : '' ?> urgente<?= $kpis['urgent'] > 1 ? 's' : '' ?> en cours de traitement</a>
    <?php endif; ?>
    <?php if ($kpis['late'] > 0): ?>
      <a class="is-amber" href="<?= e(url_for('dispatcher/interventions.php')) ?>"><?= (int)$kpis['late'] ?> intervention<?= $kpis['late'] > 1 ? 's' : '' ?> en retard (date dépassée, non terminée)</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="dash-grid">

    <!-- Planning du jour -->
    <div class="d-card">
      <div class="d-card-head">
        <div class="d-card-title">Planning du jour</div>
        <div class="plan-legend">
          <?php foreach (['a_assigner', 'assigné', 'en_route', 'sur_place', 'rapport_rendu'] as $st): ?>
            <span><i style="background:<?= e($statusCfg[$st]['color']) ?>"></i><?= e($statusCfg[$st]['label']) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="plan">
        <div class="plan-inner" style="--hour:calc(100% / <?= $span / 60 ?>);">
          <div class="plan-head">
            <div></div>
            <div class="plan-hours">
              <?php for ($m = $dayStart + 60; $m < $dayEnd; $m += 60): ?>
                <span style="left:<?= round(($m - $dayStart) / $span * 100, 3) ?>%"><?= intdiv($m, 60) ?>h</span>
              <?php endfor; ?>
            </div>
          </div>
          <?php
          $lanes = [];
          foreach ($techs as $t) $lanes[(int)$t['id']] = (string)$t['name'];
          foreach (array_keys($byTech) as $tid) if ($tid > 0 && !isset($lanes[$tid])) $lanes[$tid] = (string)($byTech[$tid][0]['tech_name'] ?? 'Technicien');
          if (!empty($byTech[0])) $lanes[0] = 'Non assigné';
          ?>
          <?php if (empty($lanes)): ?>
            <div class="d-empty">Aucun technicien actif. Ajoutez-en depuis l'administration.</div>
          <?php endif; ?>
          <?php foreach ($lanes as $tid => $tname): $jobs = $byTech[$tid] ?? []; $untimed = []; ?>
          <div class="plan-row">
            <div class="plan-who">
              <div class="av"><?= $tid === 0 ? '?' : e(mb_strtoupper(mb_substr($tname, 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
              <div>
                <div class="nm"><?= e($tname) ?></div>
                <div class="ct"><?= count($jobs) ?> intervention<?= count($jobs) > 1 ? 's' : '' ?></div>
                <?php foreach ($jobs as $j): if ($eta = eta_status($j, time())): ?>
                  <div class="eta<?= $eta['late'] ? ' is-late' : '' ?>" title="Estimation donnée par le technicien à <?= e(eta_hm(strtotime((string)$j['tech_eta_at']))) ?>"><?= e(ucfirst($eta['text'])) ?></div>
                <?php endif; endforeach; ?>
              </div>
            </div>
            <div class="plan-lane">
              <?php if ($nowMin > $dayStart && $nowMin < $dayEnd): ?>
                <div class="plan-now" style="left:<?= round(($nowMin - $dayStart) / $span * 100, 3) ?>%"></div>
              <?php endif; ?>
              <?php foreach ($jobs as $iv):
                $s = minutes_of($iv['scheduled_time'] ?? null);
                if ($s === null) { $untimed[] = $iv; continue; }
                $d = max(30, (int)($iv['duration_estimate'] ?? 60));
                // Technicien sur place : la barre s'arrête à sa fin estimée.
                if (($be = eta_busy_end($iv, time())) !== null && $be > $s) $d = max(30, $be - $s);
                $col = $statusCfg[$iv['status'] ?? '']['color'] ?? '#8c99ad';
              ?>
                <a class="plan-job<?= !empty($iv['urgency']) ? ' is-urgent' : '' ?>" href="<?= e($viewUrl($iv)) ?>"
                   style="left:<?= round(($s - $dayStart) / $span * 100, 3) ?>%;width:<?= round($d / $span * 100, 3) ?>%;border-left-color:<?= e($col) ?>;"
                   title="<?= e(substr((string)$iv['scheduled_time'], 0, 5).' · '.client_name($iv).' · '.($iv['type_label'] ?? '').' · '.($statusCfg[$iv['status'] ?? '']['label'] ?? '')) ?>">
                  <div class="t"><?= e(substr((string)$iv['scheduled_time'], 0, 5)) ?> · <?= e($iv['client_city'] ?? '') ?></div>
                  <div class="c"><?= e(client_name($iv)) ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if ($untimed): ?>
            <div class="plan-untimed">
              <span style="font-size:.76rem;color:var(--d-t3);">Sans heure :</span>
              <?php foreach ($untimed as $iv): ?><a href="<?= e($viewUrl($iv)) ?>"><?= e(client_name($iv)) ?></a><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <?php if ($mRem): ?>
    <!-- Clients à rappeler (journal d'appels) -->
    <div class="d-card" id="a-rappeler">
      <div class="d-card-head"><div class="d-card-title">À rappeler</div><span style="font-size:.78rem;color:var(--d-t2);"><?= count($mRem) ?> rappel<?= count($mRem) > 1 ? 's' : '' ?></span></div>
      <table class="d-table"><tbody>
      <?php foreach ($mRem as $r): $who = journal_who($r); $late = strtotime((string)$r['remind_at']) <= time(); ?>
        <tr data-j-row>
          <td><b><a href="<?= e($who['url']) ?>" style="color:inherit;text-decoration:none;"><?= e($who['name']) ?></a></b>
            <?php if ($who['tel'] !== ''): ?> · <a href="tel:<?= e($who['tel']) ?>" data-j-client="<?= (int)($r['client_id'] ?? 0) ?>" data-j-iv="<?= (int)($r['intervention_id'] ?? 0) ?>" data-j-quote="<?= (int)($r['quote_id'] ?? 0) ?>" data-j-name="<?= e($who['name']) ?>" data-j-sms="<?= e($mSmsRappel) ?>"><?= e($who['tel']) ?></a><?php endif; ?>
            <div style="font-size:.8rem;color:<?= $late ? '#dc2626' : 'var(--d-t2)' ?>;"><?= e($mRemLine($r)) ?><?= !empty($r['note']) ? ' · '.e(mb_strimwidth((string)$r['note'], 0, 90, '…')) : '' ?></div></td>
          <td style="text-align:right;"><button type="button" class="d-btn d-btn--sm" data-j-done="<?= (int)$r['id'] ?>">Fait</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <?php endif; ?>

    <?php $siteQuotes = qual_pending_quotes(6); if ($siteQuotes): ?>
    <!-- Demandes du site à qualifier -->
    <div class="d-card" id="demandes-site">
      <div class="d-card-head">
        <div class="d-card-title">Demandes du site à rappeler</div>
        <a href="<?= e(url_for('dispatcher/qualify.php')) ?>" class="d-btn d-btn--ghost d-btn--sm">Tout voir</a>
      </div>
      <table class="d-table"><tbody>
      <?php foreach ($siteQuotes as $q): ?>
        <tr>
          <td><?= quote_type_badge($q) ?> <b><?= e($q['full_name']) ?></b> · <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$q['phone'])) ?>" data-j-quote="<?= (int)$q['id'] ?>" data-j-name="<?= e((string)$q['full_name']) ?>" data-j-sms="<?= e($mSmsRappel) ?>"><?= e($q['phone']) ?></a>
            <div style="font-size:.8rem;color:var(--d-t2);"><?= e(trim((string)$q['service_type']) ?: 'Service non précisé') ?><?= $q['city'] ? ' · '.e((string)$q['city']) : '' ?> · reçue le <?= e(date('d/m à H:i', strtotime((string)$q['created_at']))) ?><?= ($nbPh = count(quote_client_photos($q))) ? ' · '.$nbPh.' photo'.($nbPh > 1 ? 's' : '') : '' ?></div></td>
          <td style="text-align:right;"><a class="d-btn d-btn--sm d-btn--primary" href="<?= e(url_for('dispatcher/qualify.php?quote='.(int)$q['id'])) ?>">Qualifier</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    </div>
    <?php endif; ?>

    <!-- À planifier -->
    <div class="d-card" id="a-planifier">
      <div class="d-card-head">
        <div class="d-card-title">À planifier</div>
        <a href="<?= e(url_for('dispatcher/interventions.php')) ?>" class="d-btn d-btn--ghost d-btn--sm">Tout voir</a>
      </div>
      <?php if (empty($toPlan)): ?>
        <div class="d-empty">Tout est planifié.</div>
      <?php else: ?>
        <div class="todo-list">
        <?php foreach (array_slice($toPlan, 0, 12) as $iv):
          $miss = [];
          if (empty($iv['technician_id']))  $miss[] = 'technicien';
          if (empty($iv['scheduled_date'])) $miss[] = 'date';
        ?>
        <a class="todo-item" href="<?= e($viewUrl($iv)) ?>">
          <div class="todo-top">
            <span class="todo-name"><?= e(client_name($iv)) ?></span>
            <?php if (!empty($iv['urgency'])): ?><span class="tag-urgent">Urgent</span><?php endif; ?>
          </div>
          <div class="todo-meta">
            <?= intervention_category_badge((string)($iv['category'] ?? '')) ?>
            <?php if (!empty($iv['client_city'])): ?><span><?= e($iv['client_city']) ?></span><?php endif; ?>
            <?php if (!empty($iv['scheduled_date'])): ?><span><?= e(date('d/m', strtotime($iv['scheduled_date']))) ?></span><?php endif; ?>
            <?php if ($miss): ?><span class="todo-miss">Sans <?= e(implode(' ni ', $miss)) ?></span><?php endif; ?>
          </div>
        </a>
        <?php endforeach; ?>
        </div>
        <?php if (count($toPlan) > 12): ?>
          <div style="padding:.6rem 1.1rem;font-size:.8rem;color:var(--d-t2);">+ <?= count($toPlan) - 12 ?> autre(s)</div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

  </div>
</div>

<script>
// Actualisation discrète toutes les 5 minutes (sauf si l'onglet est caché).
setInterval(function () { if (!document.hidden) location.reload(); }, 300000);
</script>
<?php require __DIR__.'/partials/footer.php'; ?>
