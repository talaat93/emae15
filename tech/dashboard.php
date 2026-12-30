<?php
declare(strict_types=1);
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/tech_recherche.php';
require_once __DIR__.'/_ui.php';
$tech = require_tech_auth();

$techId   = (int)$tech['id'];
$techName = (string)($tech['name'] ?? 'Technicien');
$firstName = explode(' ', trim($techName))[0] ?: $techName;
$today    = date('Y-m-d');
$view     = in_array($_GET['v'] ?? '', ['next', 'done'], true) ? (string)$_GET['v'] : 'today';

$q        = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80);

$closed = wf_closed();

$mine = [];
try {
    $mine = db_fetch_all(
        "SELECT i.*, c.lastname, c.firstname, c.phone AS client_phone, c.address, c.city AS client_city,
                c.postal_code, c.floor, c.digicode
         FROM interventions i
         LEFT JOIN clients c ON c.id = i.client_id
         WHERE i.technician_id = ? OR i.id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?)
         ORDER BY COALESCE(i.scheduled_date, '9999-12-31'), COALESCE(i.scheduled_time, '23:59'), i.urgency DESC, i.id",
        [$techId, $techId]
    );
} catch (Throwable $e) { $mine = []; }

$open = array_values(array_filter($mine, static fn($i) => !in_array($i['status'] ?? '', $closed, true)));
// Aujourd'hui = prévues aujourd'hui + tout ce qui est déjà commencé ou resté en retard.
$todayList = array_values(array_filter($open, static fn($i) =>
    ($i['scheduled_date'] ?? '') === $today
    || in_array($i['status'] ?? '', ['en_route', 'sur_place'], true)
    || (!empty($i['scheduled_date']) && $i['scheduled_date'] < $today)));
// Rangées par journée : aujourd'hui, hier, avant-hier, puis les dates plus anciennes.
usort($todayList, static fn($a, $b) =>
    [day_section_key($a['scheduled_date'] ?? null, $today), (string)($a['scheduled_time'] ?? '99'), (int)$a['id']]
    <=> [day_section_key($b['scheduled_date'] ?? null, $today), (string)($b['scheduled_time'] ?? '99'), (int)$b['id']]);
$todayIds = array_column($todayList, 'id');
$nextList = array_values(array_filter($open, static fn($i) => !in_array($i['id'], $todayIds, true)));
$doneList = array_reverse(array_values(array_filter($mine, static fn($i) => in_array($i['status'] ?? '', $closed, true))));
$doneAll  = $doneList;
$doneList = array_slice($doneList, 0, 30);

// Recherche : toutes les interventions du technicien, sans tenir compte de l'onglet ouvert.
$trouves = [];
if (tr_norm($q) !== '') {
    $cats = intervention_category_config();
    $prep = static fn(array $l): array => array_map(static fn($i) => $i + ['_cat' => (string)($cats[$i['category'] ?? '']['label'] ?? '')], $l);
    $champs = ['firstname', 'lastname', 'ref', 'address', 'postal_code', 'client_city', '_cat', 'type_label', 'installation_type'];
    foreach (['Aujourd\'hui et en retard' => $todayList, 'À venir' => $nextList, 'Terminées' => $doneAll] as $titre => $l)
        $trouves[$titre] = tr_filtrer($prep($l), $q, $champs, ['client_phone']);
    try { $demandes = db_fetch_all('SELECT * FROM quotes WHERE technician_id = ? ORDER BY created_at DESC', [$techId]); }
    catch (Throwable $e) { $demandes = []; }
    $trouves['Demandes du site'] = tr_filtrer($demandes, $q, ['full_name', 'city', 'address', 'postal_code', 'service_type'], ['phone']);
}

$tasks = $view === 'today' ? get_pending_tasks_for_tech($techId) : [];

// Demandes directes issues du formulaire de devis (ancien circuit).
$quoteMissions = [];
if ($view === 'today') {
    try {
        $quoteMissions = db_fetch_all(
            "SELECT * FROM quotes WHERE technician_id = ? AND archived = 0 AND status <> 'terminé' ORDER BY created_at DESC LIMIT 20",
            [$techId]
        );
    } catch (Throwable $e) { $quoteMissions = []; }
}

/** Prochaine étape proposée sur la carte. */
function ta_next_step(array $iv): ?array
{
    global $techId;
    if ((int)($iv['technician_id'] ?? 0) !== (int)$techId) {
        // En renfort : le technicien principal pilote les statuts ; rapport seulement si demandé.
        return report_mode($iv) === 'chacun' && team_report_open((string)($iv['status'] ?? '')) ? ['report', 'Mon rapport', 'doc'] : null;
    }
    if (($iv['tech_response'] ?? '') === 'en_attente' && in_array($iv['status'] ?? '', ['assigné', 'a_assigner', 'nouveau', 'confirmé'], true)) {
        return ['respond', 'Accepter ou refuser', 'check'];
    }
    return match ($iv['status'] ?? '') {
        'nouveau', 'a_assigner', 'confirmé', 'assigné' => ['en_route', 'Je pars', 'car'],
        'a_revoir'  => ['report', 'Compléter', 'doc'],
        'en_route'  => ['sur_place', 'Je suis arrivé', 'arrive'],
        'sur_place' => ['report', 'Rapport', 'doc'],
        default     => null,
    };
}

function ta_job_card(array $iv, string $today, bool $showDate): void
{
    global $view, $q;
    $id     = (int)$iv['id'];
    $url    = url_for('tech/disp_intervention.php?id='.$id);
    $name   = trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? '')) ?: 'Client';
    $addr   = ta_address($iv['address'] ?? '', $iv['postal_code'] ?? '', $iv['client_city'] ?? '');
    $status = (string)($iv['status'] ?? '');
    $cat    = intervention_category_config()[$iv['category'] ?? '']['label'] ?? '';
    $what   = trim($cat.($cat && !empty($iv['type_label']) ? ' · ' : '').($iv['type_label'] ?? ''));
    $time   = !empty($iv['scheduled_time']) ? substr((string)$iv['scheduled_time'], 0, 5) : '—';
    $step   = ta_next_step($iv);
    $late   = $step !== null && !empty($iv['scheduled_date']) && $iv['scheduled_date'] < $today;
    $cls    = 'ta-job'.(!empty($iv['urgency']) ? ' is-urgent' : '').(in_array($status, ['en_route', 'sur_place'], true) ? ' is-now' : '');
    ?>
    <div class="<?= $cls ?>">
      <a class="ta-job-time" href="<?= e($url) ?>">
        <?php if ($showDate && !empty($iv['scheduled_date'])): ?>
          <small><?= e(date('d/m', strtotime($iv['scheduled_date']))) ?></small>
        <?php endif; ?>
        <b><?= e($time) ?></b>
        <small><?= e(ta_duration((int)($iv['duration_estimate'] ?? 0))) ?></small>
      </a>
      <div class="ta-job-body">
        <a href="<?= e($url) ?>" style="display:block;">
          <div class="ta-job-top">
            <div class="ta-job-name"><?= e($name) ?></div>
            <?= ta_pill($status) ?>
          </div>
          <?php if ($what !== ''): ?><div class="ta-job-what"><?= e($what) ?></div><?php endif; ?>
          <?php if (($cr = created_label($iv['created_at'] ?? null, time())) !== ''): ?><div class="ta-job-created"><?= e($cr) ?></div><?php endif; ?>
          <?php if ((int)($iv['technician_id'] ?? 0) !== (int)$GLOBALS['techId']): ?><div style="margin-top:.3rem;"><span class="ta-urgent" style="background:#eef2ff;color:#3730a3;">Renfort</span></div><?php endif; ?>
          <?php if (!empty($iv['urgency']) || $late): ?>
            <div style="margin-top:.35rem;display:flex;gap:.35rem;">
              <?php if (!empty($iv['urgency'])): ?><span class="ta-urgent">Urgent</span><?php endif; ?>
              <?php if ($late): ?><span class="ta-urgent" style="background:var(--amber-lt);color:#8a5300;">Prévue le <?= e(date('d/m', strtotime($iv['scheduled_date']))) ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <?php if ($addr !== ''): ?><div class="ta-job-addr"><?= ta_icon('pin') ?><span><?= e($addr) ?></span></div><?php endif; ?>
        </a>
        <?php if ($step): ?>
        <div class="ta-job-actions">
          <?php if (!empty($iv['client_phone'])): ?>
            <a class="ta-btn sq" href="<?= e(ta_tel($iv['client_phone'])) ?>" aria-label="Appeler le client"><?= ta_icon('phone') ?></a>
          <?php endif; ?>
          <?php if ($addr !== ''): ?>
            <a class="ta-btn sq waze" href="<?= e(ta_waze_url($addr)) ?>" target="_blank" rel="noopener" aria-label="Ouvrir dans Waze"><?= ta_icon('waze') ?></a>
          <?php endif; ?>
          <?php if ($step[0] === 'respond'): ?>
            <a class="ta-btn ok grow" href="<?= e($url.'#reponse') ?>"><?= ta_icon($step[2]) ?><?= e($step[1]) ?></a>
          <?php elseif ($step[0] === 'report'): ?>
            <a class="ta-btn primary grow" href="<?= e($url.'#rapport') ?>"><?= ta_icon($step[2]) ?><?= e($step[1]) ?></a>
          <?php else: ?>
            <form method="post" action="<?= e($url) ?>" style="flex:1;display:flex;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="status" value="<?= e($step[0]) ?>">
              <input type="hidden" name="back" value="list">
              <input type="hidden" name="back_v" value="<?= e($view) ?>">
              <input type="hidden" name="back_q" value="<?= e($q) ?>">
              <button type="submit" class="ta-btn <?= $step[0] === 'en_route' ? 'dark' : 'primary' ?> grow"><?= ta_icon($step[2]) ?><?= e($step[1]) ?></button>
            </form>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
}

/** Carte d'une demande du site (ancien circuit). */
function ta_quote_card(array $dem): void
{
    $quand = !empty($dem['intervention_date']) ? date('d/m H:i', strtotime($dem['intervention_date'])) : '';
    ?>
    <a class="ta-job" href="<?= e(url_for('tech/intervention.php?id='.(int)$dem['id'])) ?>">
      <div class="ta-job-body" style="padding-left:.9rem;">
        <div class="ta-job-top">
          <div class="ta-job-name"><?= e($dem['full_name'] ?? '—') ?></div>
          <span class="ta-pill"><?= e(ucfirst((string)($dem['status'] ?? 'nouveau'))) ?></span>
        </div>
        <div class="ta-job-what"><?= e(trim(($dem['service_type'] ?? '').($quand ? ' · '.$quand : ''), ' ·')) ?></div>
        <?php if (!empty($dem['city'])): ?><div class="ta-job-addr"><?= ta_icon('pin') ?><span><?= e($dem['city']) ?></span></div><?php endif; ?>
      </div>
    </a>
    <?php
}

/** Résultats de la recherche, rangés par onglet. */
function ta_resultats(array $trouves, string $q, string $today): void
{
    $total = array_sum(array_map('count', $trouves));
    if (!$total) {
        echo '<div class="ta-empty"><b>Aucune intervention trouvée</b>Rien ne correspond à « '.e($q).' » dans vos interventions. Essayez une partie du nom, la ville ou le téléphone.</div>';
        return;
    }
    foreach ($trouves as $titre => $l) {
        if (!$l) continue;
        echo '<div class="ta-h2">'.e($titre).' <span>'.count($l).'</span></div>';
        foreach (array_slice($l, 0, 60) as $x) $titre === 'Demandes du site' ? ta_quote_card($x) : ta_job_card($x, $today, true);
        if (count($l) > 60) echo '<p class="ta-muted">Les 60 premières sont affichées. Précisez la recherche.</p>';
    }
}

// Pendant la frappe (assets/js/tech-recherche.js), seuls les résultats sont renvoyés.
if (isset($_GET['fragment'])) { ta_resultats($trouves, $q, $today); exit; }

ta_head('Ma journée — '.company_name(), ' data-position="liste"');
?>
<header class="ta-top">
  <?= ta_logo() ?>
  <div class="grow">
    <h1><?= $view === 'today' ? 'Bonjour '.e($firstName) : ($view === 'next' ? 'À venir' : 'Terminées') ?></h1>
    <div class="sub"><?= $view === 'today' ? e(ta_fr_date($today)) : e($techName) ?></div>
  </div>
  <a class="ta-icon-btn" href="<?= e(url_for('tech/logout.php')) ?>" aria-label="Déconnexion" title="Déconnexion"><?= ta_icon('logout') ?></a>
</header>

<main class="ta-main">
  <?php if ($m = flash('success')): ?><div class="ta-flash ok"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="ta-flash err"><?= e($m) ?></div><?php endif; ?>

  <?= ta_install_card() ?>
  <?php $posRow = pos_get((int)$tech['id']); $posConsent = $posRow['consent'] ?? null; ?>
  <?php if ($view === 'today' && $posConsent === null): ?>
  <section class="ta-pos">
    <b>Partager ma position avec le bureau ?</b>
    <p>Le bureau voit où vous êtes pendant que l'application est ouverte, pour vous confier l'intervention la plus proche. Seule la dernière position est gardée. Vous pouvez arrêter quand vous voulez.</p>
    <div class="ta-pos-b">
      <form method="post" action="<?= e(url_for('tech/position.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="consent"><input type="hidden" name="on" value="1"><input type="hidden" name="back" value="1"><button type="submit" class="ta-btn ta-btn-primary">Partager</button></form>
      <form method="post" action="<?= e(url_for('tech/position.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="consent"><input type="hidden" name="on" value="0"><input type="hidden" name="back" value="1"><button type="submit" class="ta-btn">Non merci</button></form>
    </div>
  </section>
  <style>.ta-pos { background: #fff; border: 1px solid var(--line, #e5e7eb); border-radius: 14px; padding: .9rem 1rem; margin-bottom: .9rem; } .ta-pos b { font-size: .98rem; } .ta-pos p { font-size: .84rem; color: var(--t2, #64748b); margin: .35rem 0 .7rem; line-height: 1.45; } .ta-pos-b { display: flex; gap: .5rem; } .ta-pos-b form { flex: 1; } .ta-pos-b .ta-btn { width: 100%; }</style>
  <?php endif; ?>
  <form class="ta-recherche" id="ta-recherche" role="search" method="get" action="<?= e(url_for('tech/dashboard.php')) ?>">
    <?php if ($view !== 'today'): ?><input type="hidden" name="v" value="<?= e($view) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Chercher dans toutes mes interventions" aria-label="Chercher un client dans toutes mes interventions" autocomplete="off" enterkeyhint="search">
  </form>
  <div id="ta-resultats" aria-live="polite"<?= $trouves ? '' : ' hidden' ?>><?php if ($trouves) ta_resultats($trouves, $q, $today); ?></div>
  <div id="ta-liste"<?= $trouves ? ' hidden' : '' ?>>
  <?php if ($view === 'today'): ?>

    <div class="ta-h2">Mes interventions <span><?= count($todayList) ?></span></div>
    <?php if (!$todayList): ?>
      <div class="ta-empty"><b>Rien de prévu aujourd'hui</b>Les nouvelles interventions apparaîtront ici dès que le dispatcher vous les attribue.</div>
    <?php endif; ?>
    <?php
    $lastSection = null;
    foreach ($todayList as $iv):
      $section = day_section_label($iv['scheduled_date'] ?? null, $today);
      if ($section !== $lastSection):
        $lastSection = $section; ?>
        <div class="ta-day"><?= e($section) ?></div>
      <?php endif;
      ta_job_card($iv, $today, false);
    endforeach; ?>

    <?php if ($tasks): ?>
      <div class="ta-h2">Rappels du dispatcher <span><?= count($tasks) ?></span></div>
      <?php foreach ($tasks as $tk): ?>
        <div class="ta-task">
          <form method="post" action="<?= e(url_for('tech/tasks_action.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="complete">
            <input type="hidden" name="task_id" value="<?= (int)$tk['id'] ?>">
            <button type="submit" class="ta-check" aria-label="Marquer comme fait" title="Marquer comme fait"><?= ta_icon('check') ?></button>
          </form>
          <div class="grow">
            <b><?= e($tk['title']) ?><?php if (!empty($tk['urgent'])): ?> <span class="ta-urgent">Urgent</span><?php endif; ?></b>
            <?php if (!empty($tk['description'])): ?><small><?= e($tk['description']) ?></small><br><?php endif; ?>
            <?php if (!empty($tk['due_date'])): ?>
              <small>Pour le <?= e(date('d/m', strtotime($tk['due_date']))) ?><?= !empty($tk['due_time']) ? ' à '.e(substr((string)$tk['due_time'], 0, 5)) : '' ?></small>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($quoteMissions): ?>
      <div class="ta-h2">Demandes du site <span><?= count($quoteMissions) ?></span></div>
      <?php foreach ($quoteMissions as $dem) ta_quote_card($dem); ?>
    <?php endif; ?>

  <?php elseif ($view === 'next'): ?>

    <?php if (!$nextList): ?>
      <div class="ta-empty"><b>Aucune intervention à venir</b>Votre planning des prochains jours est vide pour l'instant.</div>
    <?php endif; ?>
    <?php
    $lastDay = null;
    foreach ($nextList as $iv):
      $day = $iv['scheduled_date'] ?? '';
      if ($day !== $lastDay):
        $lastDay = $day; ?>
        <div class="ta-h2"><?= $day ? e(ta_fr_date($day)) : 'Date à confirmer' ?></div>
      <?php endif;
      ta_job_card($iv, $today, false);
    endforeach; ?>

  <?php else: ?>

    <?php if (!$doneList): ?>
      <div class="ta-empty"><b>Aucune intervention terminée</b>Vos rapports apparaîtront ici.</div>
    <?php endif; ?>
    <?php foreach ($doneList as $iv) ta_job_card($iv, $today, true); ?>
    <?php if (count($doneAll) > count($doneList)): ?><p class="ta-muted">Les <?= count($doneList) ?> dernières sur <?= count($doneAll) ?>. Pour une plus ancienne, cherchez le client en haut de la page.</p><?php endif; ?>

  <?php endif; ?>
  </div>
  <?php if ($posConsent !== null): ?>
  <form class="ta-pos-line" method="post" action="<?= e(url_for('tech/position.php')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="consent"><input type="hidden" name="back" value="1">
    <input type="hidden" name="on" value="<?= (int)$posConsent === 1 ? '0' : '1' ?>">
    <span><?= (int)$posConsent === 1 ? 'Position partagée avec le bureau (application ouverte).' : 'Position non partagée.' ?></span>
    <button type="submit"><?= (int)$posConsent === 1 ? 'Arrêter' : 'Partager' ?></button>
  </form>
  <style>.ta-pos-line { display: flex; align-items: center; justify-content: center; gap: .5rem; flex-wrap: wrap; margin: 1.2rem 0 .4rem; font-size: .78rem; color: var(--t2, #64748b); } .ta-pos-line button { border: none; background: none; color: var(--p, #ee7d1a); font: inherit; font-weight: 700; cursor: pointer; padding: .2rem; }</style>
  <?php endif; ?>
</main>
<script src="<?= e(asset_url('assets/js/tech-recherche.js')) ?>?v=<?= (int)@filemtime(__DIR__.'/../assets/js/tech-recherche.js') ?>" defer></script>

<?= ta_nav($view, count($todayList)) ?>
</body>
</html>
