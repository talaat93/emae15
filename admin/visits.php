<?php
/**
 * Parcours des visiteurs : chaque visite du site (anonyme), d'où elle vient,
 * ce qui a été vu et cliqué, et la page où le visiteur est parti sans nous contacter.
 * Données : table site_visits, alimentée par visit_add() (includes/stats.php).
 */
$adminSection = 'visits';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../includes/stats.php';

// Période : 1, 7, 30 ou 90 jours, hier, ou dates exactes « du / au » (visit_period()).
$period = visit_period($_GET, time(), VISIT_KEEP_DAYS);
$labels = visit_outcome_labels();
$filter = isset($labels[$_GET['f'] ?? '']) ? (string)$_GET['f'] : '';
try {
    $visits = db_fetch_all('SELECT * FROM site_visits WHERE started_at >= ? AND started_at < ? ORDER BY started_at DESC LIMIT 5000',
        [$period['from'].' 00:00:00', date('Y-m-d', strtotime($period['to'].' +1 day')).' 00:00:00']);
} catch (Throwable $e) { $visits = []; }
// Robots qui testent le site (adresses inventées, pages introuvables) : écartés de tous les chiffres.
$nbAll = count($visits);
$visits = array_values(array_filter($visits, static fn(array $v): bool => !visit_is_robot($v)));
$nbRobots = $nbAll - count($visits);

$contact = static fn(array $v): bool => in_array($v['outcome'], ['demande', 'appel', 'whatsapp'], true);
$total = count($visits);
$byOutcome = array_fill_keys(array_keys($labels), 0);
$bounce = 0;
$pages = []; $sources = []; $entries = [];
foreach ($visits as $v) {
    $byOutcome[$v['outcome']] = ($byOutcome[$v['outcome']] ?? 0) + 1;
    $ok = $contact($v);
    if ((int)$v['pages'] <= 1 && !$ok) $bounce++;
    // Pages vues pendant la visite (une fois par visite), et page de sortie sans contact.
    $seen = [];
    foreach ((array)json_decode((string)$v['events'], true) as $ev) {
        if (($ev[1] ?? '') === 'page') $seen[(string)$ev[2]] = true;
    }
    foreach (array_keys($seen) as $p) { $pages[$p] ??= ['vues' => 0, 'sorties' => 0, 'contacts' => 0]; $pages[$p]['vues']++; if ($ok) $pages[$p]['contacts']++; }
    if (!$ok && $v['exit_page'] !== '') { $pages[$v['exit_page']] ??= ['vues' => 0, 'sorties' => 0, 'contacts' => 0]; $pages[$v['exit_page']]['sorties']++; }
    $s = (string)$v['source'];
    $sources[$s] ??= [0, 0]; $sources[$s][0]++; if ($ok) $sources[$s][1]++;
    $e = (string)$v['entry_page'];
    if ($e !== '') { $entries[$e] ??= [0, 0]; $entries[$e][0]++; if ($ok) $entries[$e][1]++; }
}
// Regroupement par personne : même cookie anonyme « emae_v », OU même empreinte du jour (navigateur
// qui ne garde pas les cookies). Deux visites qui partagent l'un ou l'autre vont sur la même ligne.
$rank = ['demande' => 5, 'appel' => 4, 'whatsapp' => 3, 'abandon' => 2, 'rien' => 1];
$groupOf = visit_group_keys($visits);
$people = [];
foreach ($visits as $v) {
    $k = $groupOf[(int)$v['id']];
    $people[$k] ??= ['visits' => [], 'best' => 'rien', 'pages' => 0, 'last' => '', 'quotes' => []];
    $P = &$people[$k];
    $P['visits'][] = $v;
    $P['pages'] += (int)$v['pages'];
    if ($rank[$v['outcome']] > $rank[$P['best']]) $P['best'] = $v['outcome'];
    if ((string)$v['last_at'] > $P['last']) $P['last'] = (string)$v['last_at'];
    if (!empty($v['quote_id'])) $P['quotes'][] = (int)$v['quote_id'];
    unset($P);
}
foreach ($people as &$P) { usort($P['visits'], static fn($a, $b) => strcmp((string)$a['started_at'], (string)$b['started_at'])); } unset($P);
uasort($people, static fn($a, $b) => strcmp($b['last'], $a['last']));
$nbPeople = count($people);
$pByOutcome = array_fill_keys(array_keys($labels), 0);
$pBounce = 0;
foreach ($people as $P) {
    $pByOutcome[$P['best']]++;
    if (count($P['visits']) === 1 && $P['pages'] <= 1 && in_array($P['best'], ['rien', 'abandon'], true)) $pBounce++;
}
$pct = static fn(int $a, int $b): string => $b > 0 ? round($a / $b * 100).' %' : '—';
$kpi = static fn(string $label, string $value, string $sub = ''): string =>
    '<div style="background:#fff;border:1px solid #e3e8f2;border-radius:12px;padding:1rem 1.1rem;"><div style="font-size:.78rem;color:#6b7a99;text-transform:uppercase;letter-spacing:.05em;">'.e($label).'</div><div style="font-size:1.7rem;font-weight:800;color:#16243f;margin:.2rem 0;">'.e($value).'</div><div style="font-size:.8rem;color:#6b7a99;">'.e($sub).'</div></div>';
$link = static function (array $over) use ($period, $filter): string {
    $q = array_merge(['f' => $filter], isset($over['j']) || isset($over['p']) ? [] : $period['query'], $over);
    return url_for('admin/visits.php?'.http_build_query(array_filter($q, static fn($x) => $x !== '' && $x !== null)));
};
?>
<div class="admin-page-toolbar">
  <div>
    <div class="admin-breadcrumb">Croissance</div>
    <h1 class="admin-page-title">Parcours des visiteurs</h1>
    <p class="admin-page-subtitle">Chaque visite du site, d'où elle vient, ce qui a été regardé et cliqué, et la page où le visiteur est parti. Anonyme : ni nom, ni numéro, ni adresse IP. Gardé <?= VISIT_KEEP_DAYS ?> jours.</p>
  </div>
</div>
<div style="display:flex;gap:.6rem 1rem;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #e3e8f2;border-radius:12px;padding:.7rem .9rem;margin-bottom:1rem;">
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
      <?php foreach (['1' => ['Aujourd\'hui', ['j' => 1]], 'hier' => ['Hier', ['p' => 'hier']], '7' => ['7 jours', ['j' => 7]], '30' => ['30 jours', ['j' => 30]], '90' => ['3 mois', ['j' => 90]]] as $k => [$lab, $q]): ?>
      <a class="admin-btn <?= $period['key'] === (string)$k ? 'admin-btn--primary' : 'admin-btn--secondary' ?>" href="<?= e($link($q)) ?>"><?= e($lab) ?></a>
      <?php endforeach; ?>
    </div>
    <form method="get" action="<?= e(url_for('admin/visits.php')) ?>" style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;font-size:.85rem;color:#4b5875;">
      <?php if ($filter !== ''): ?><input type="hidden" name="f" value="<?= e($filter) ?>"><?php endif; ?>
      <label for="f-du">Du</label>
      <input id="f-du" type="date" name="du" value="<?= e($period['from']) ?>" min="<?= e(date('Y-m-d', time() - (VISIT_KEEP_DAYS - 1) * 86400)) ?>" max="<?= e(date('Y-m-d')) ?>" style="padding:.35rem .5rem;border:1px solid #d5dbe7;border-radius:8px;">
      <label for="f-au">au</label>
      <input id="f-au" type="date" name="au" value="<?= e($period['to']) ?>" min="<?= e(date('Y-m-d', time() - (VISIT_KEEP_DAYS - 1) * 86400)) ?>" max="<?= e(date('Y-m-d')) ?>" style="padding:.35rem .5rem;border:1px solid #d5dbe7;border-radius:8px;">
      <button type="submit" class="admin-btn <?= $period['key'] === 'exacte' ? 'admin-btn--primary' : 'admin-btn--secondary' ?>">Voir cette période</button>
    </form>
    <div style="font-size:.8rem;color:#6b7a99;">Période affichée : <b><?= e($period['label']) ?></b></div>
  </div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;margin-bottom:1.25rem;">
  <?= $kpi('Visiteurs', (string)$nbPeople, $total.' visite(s) — vos passages et les robots exclus'.($nbRobots ? ' ('.$nbRobots.' visite(s) de robots écartée(s))' : '')) ?>
  <?= $kpi('Ont envoyé une demande', $pct($pByOutcome['demande'], $nbPeople), $pByOutcome['demande'].' visiteur(s)') ?>
  <?= $kpi('Ont cliqué sur le numéro', $pct($pByOutcome['appel'], $nbPeople), $pByOutcome['appel'].' visiteur(s), sans demande') ?>
  <?= $kpi('Formulaire abandonné', (string)$pByOutcome['abandon'], 'visiteur(s) qui ont commencé à écrire sans envoyer') ?>
  <?= $kpi('Partis dès la 1re page', $pct($pBounce, $nbPeople), $pBounce.' visiteur(s) sans contact') ?>
</div>
<?php $ckA = stats_event_total_range('ck_accepte', $period['from'], $period['to']); $ckR = stats_event_total_range('ck_refuse', $period['from'], $period['to']); $ckC = stats_event_total_range('ck_choix', $period['from'], $period['to']);
$ckNone = max(0, $nbPeople - $ckA - $ckR - $ckC); ?>
<section class="admin-panel">
  <div class="admin-panel__head"><h2>🍪 Réponses au bandeau cookies</h2><p>Plus de « Tout accepter » = plus de données complètes pour Google Ads. Les visiteurs qui refusent ou ne répondent pas envoient seulement des signaux anonymes à Google.</p></div>
  <div class="admin-panel__body" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;">
    <?= $kpi('Ont accepté', $pct($ckA, $nbPeople), $ckA.' visiteur(s)') ?>
    <?= $kpi('Ont refusé', $pct($ckR, $nbPeople), $ckR.' visiteur(s)') ?>
    <?= $kpi('Choix personnalisé', $pct($ckC, $nbPeople), $ckC.' visiteur(s)') ?>
    <?= $kpi('Sans réponse (environ)', $pct($ckNone, $nbPeople), 'n\'ont pas touché au bandeau') ?>
  </div>
</section>
<?php if (!$total): ?>
<p style="color:#6b7a99;">Aucune visite enregistrée sur la période. Le suivi a commencé le 10/12/2026 ; vos propres visites quand vous êtes connecté à l'admin ne sont pas comptées.</p>
<?php endif; ?>

<section class="admin-panel">
  <div class="admin-panel__head"><h2>🚪 Pages où les visiteurs partent sans vous contacter</h2>
    <p>« Sorties » : visites terminées sur cette page sans demande, ni clic sur le numéro, ni WhatsApp. Un taux de sortie élevé sur une page importante signale un frein (texte, prix, formulaire, lenteur…).</p></div>
  <div class="admin-panel__body admin-table-wrap">
    <table class="admin-table"><thead><tr><th>Page</th><th>Visites qui l'ont vue</th><th>Sorties sans contact</th><th>Taux de sortie</th><th>Visites avec contact</th></tr></thead><tbody>
    <?php uasort($pages, static fn($a, $b) => $b['sorties'] <=> $a['sorties'] ?: $b['vues'] <=> $a['vues']);
    if (!$pages): ?><tr><td colspan="5" style="color:#888;">Rien sur la période.</td></tr><?php endif;
    foreach (array_slice($pages, 0, 25, true) as $p => $n): $taux = $n['vues'] ? $n['sorties'] / $n['vues'] : 0; ?>
      <tr><td><?= e((string)$p) ?></td><td><?= $n['vues'] ?></td><td><strong><?= $n['sorties'] ?></strong></td>
        <td><span style="font-weight:700;color:<?= $taux >= .6 ? '#b91c1c' : ($taux >= .4 ? '#b45309' : '#166534') ?>;"><?= $pct($n['sorties'], $n['vues']) ?></span></td>
        <td><?= $n['contacts'] ?> (<?= $pct($n['contacts'], $n['vues']) ?>)</td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</section>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:1rem;">
<?php foreach (['📣 Provenance des visites' => [$sources, 'Provenance'], '🛬 Pages d\'arrivée' => [$entries, 'Page']] as $title => [$rows, $col]): ?>
<section class="admin-panel">
  <div class="admin-panel__head"><h2><?= e($title) ?></h2></div>
  <div class="admin-panel__body admin-table-wrap">
    <table class="admin-table"><thead><tr><th><?= e($col) ?></th><th>Visites</th><th>Avec contact</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="3" style="color:#888;">Rien sur la période.</td></tr><?php endif;
    uasort($rows, static fn($a, $b) => $b[0] <=> $a[0]);
    foreach (array_slice($rows, 0, 15, true) as $k => [$n, $c]): ?>
      <tr><td><?= e((string)$k) ?></td><td><?= $n ?></td><td><?= $c ?> (<?= $pct($c, $n) ?>)</td></tr>
    <?php endforeach; ?>
    </tbody></table>
  </div>
</section>
<?php endforeach; ?>
</div>

<section class="admin-panel" id="visites">
  <div class="admin-panel__head"><h2>👥 Visiteurs un par un</h2>
    <p>Une ligne par personne, même si elle est venue plusieurs fois. Cliquez sur une ligne pour voir chacune de ses visites. Pour retrouver un appelant : comparez l'heure du « clic sur le numéro » avec l'heure de l'appel reçu sur votre téléphone.</p></div>
  <div class="admin-panel__body">
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.8rem;">
      <a class="admin-btn <?= $filter === '' ? 'admin-btn--primary' : 'admin-btn--secondary' ?>" href="<?= e($link(['f' => ''])) ?>">Tous (<?= $nbPeople ?>)</a>
      <?php foreach ($labels as $k => [$lab]): ?>
      <a class="admin-btn <?= $filter === $k ? 'admin-btn--primary' : 'admin-btn--secondary' ?>" href="<?= e($link(['f' => $k])) ?>"><?= e($lab) ?> (<?= (int)$pByOutcome[$k] ?>)</a>
      <?php endforeach; ?>
    </div>
    <?php $list = array_slice(array_filter($people, static fn($P) => $filter === '' || $P['best'] === $filter), 0, 150, true);
    if (!$list): ?><p style="color:#888;">Aucun visiteur.</p><?php endif;
    foreach ($list as $P):
      [$lab, $col, $bg] = $labels[$P['best']];
      $first = $P['visits'][0]; $lastV = end($P['visits']);
      $callAt = [];
      foreach ($P['visits'] as $v) foreach ((array)json_decode((string)$v['events'], true) as $x) if (($x[1] ?? '') === 'appel') $callAt[] = date('d/m H:i', (int)$x[0]);
      $nv = count($P['visits']); ?>
    <details style="border:1px solid #e3e8f2;border-radius:10px;margin-bottom:.4rem;background:#fff;">
      <summary style="cursor:pointer;padding:.6rem .8rem;display:flex;gap:.8rem;flex-wrap:wrap;align-items:center;font-size:.88rem;">
        <strong style="min-width:7.5rem;"><?= e(date('d/m H:i', strtotime($P['last']))) ?></strong>
        <span style="padding:.12rem .5rem;border-radius:6px;background:<?= $bg ?>;color:<?= $col ?>;font-weight:700;font-size:.78rem;"><?= e($lab) ?><?= $callAt ? ' le '.e(implode(', ', array_unique($callAt))) : '' ?></span>
        <span><?= e((string)$first['source']) ?><?= $first['campaign'] !== '' ? ' — '.e((string)$first['campaign']) : '' ?></span>
        <span style="color:#6b7a99;"><?= e((string)$first['device']) ?> · <?= $nv ?> visite<?= $nv > 1 ? 's' : '' ?> · <?= (int)$P['pages'] ?> page(s)</span>
        <?php if (in_array($P['best'], ['rien', 'abandon'], true)): ?><span style="color:#6b7a99;">parti sur <strong><?= e((string)$lastV['exit_page']) ?></strong></span><?php endif; ?>
        <?php foreach (array_unique($P['quotes']) as $qid): ?><a href="<?= e(url_for('admin/dossier.php?id='.$qid)) ?>" style="color:#2351c5;font-weight:700;">Demande n° <?= $qid ?></a><?php endforeach; ?>
      </summary>
      <div style="padding:.2rem .9rem .8rem;">
      <?php foreach ($P['visits'] as $n => $v): [$vl] = $labels[$v['outcome']] ?? $labels['rien'];
        $dur = max(0, strtotime((string)$v['last_at']) - strtotime((string)$v['started_at'])); ?>
        <div style="margin:.6rem 0 .3rem;font-weight:700;font-size:.86rem;color:#16243f;">Visite <?= $n + 1 ?> — <?= e(date('d/m/Y H:i', strtotime((string)$v['started_at']))) ?> · <?= e((string)$v['source']) ?> · <?= (int)$v['pages'] ?> page(s) · <?= e(journey_duration($dur)) ?> · <?= e($vl) ?></div>
        <?= journey_timeline_html((array)json_decode((string)$v['events'], true)) ?>
      <?php endforeach; ?>
      </div>
    </details>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
