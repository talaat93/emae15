<?php
declare(strict_types=1);
/**
 * Créneaux du site (01/01/2027) : la semaine de la page publique « Rendez-vous ». Le bureau ouvre ou
 * ferme un créneau, et note un rendez-vous pris par téléphone. Logique : includes/booking_board.php.
 */
$pageTitle   = 'Créneaux du site';
$dispSection = 'creneaux';
require_once __DIR__.'/../includes/bootstrap.php';
$disp = require_dispatcher_auth();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $act  = (string)($_POST['action'] ?? '');
    $date = (string)($_POST['date'] ?? '');
    $slot = (string)($_POST['slot'] ?? '');
    $sem  = max(0, min(12, (int)($_POST['s'] ?? 0)));
    if (in_array($act, ['ouvrir', 'fermer', 'auto'], true)) {
        $ok = booking_override_set($date, $slot, ['ouvrir' => true, 'fermer' => false, 'auto' => null][$act], (string)$disp['name']);
        $quoi = $slot === '' ? 'Journée' : 'Créneau';
        $fem  = $slot === '' ? 'e' : '';
        flash($ok ? 'success' : 'error', $ok ? $quoi.' '.['ouvrir' => 'ouvert'.$fem, 'fermer' => 'fermé'.$fem.' : le site affiche « Indisponible »', 'auto' => 'remis'.$fem.' en automatique'][$act].'.' : 'Ce créneau n\'existe pas.');
    } elseif ($act === 'noter') {
        [$ok, $err] = booking_phone_add($_POST, (string)$disp['name']);
        flash($ok ? 'success' : 'error', $ok ? 'Rendez-vous noté. Aucun message n\'est envoyé au client.' : (string)$err);
    } elseif ($act === 'annuler') {
        booking_phone_cancel((int)($_POST['id'] ?? 0));
        flash('success', 'Rendez-vous annulé : la place est libérée.');
    } elseif ($act === 'capacite') {
        growth_save('booking_capacity', (string)max(1, min(20, (int)($_POST['capacite'] ?? 1))));
        flash('success', 'Nombre de rendez-vous en même temps enregistré.');
    }
    redirect_to('dispatcher/creneaux.php?s='.$sem.(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? '#j-'.$date : ''));
}

require __DIR__.'/partials/header.php';
// Jours regroupés par semaine (lundi → dimanche).
$weeks = [];
foreach (booking_board_days() as $d) $weeks[date('o-W', strtotime($d))][] = $d;
$weeks = array_values($weeks);
$s     = max(0, min(count($weeks) - 1, (int)($_GET['s'] ?? 0)));
$days  = $weeks[$s] ?? [];
$pub   = booking_enabled() ? booking_days() : [];
$taken = booking_taken($days);
$ent   = booking_board_entries($days);
$cap   = booking_capacity();
$choix = booking_overrides();
$slots = booking_slots();
$motifs = cp_lines('rdv_reasons', booking_page_defaults()['rdv_reasons']);
$etats = ['complet' => 'Déjà réservé', 'ferme' => 'Fermé', 'ouvert' => 'Ouvert', 'non_propose' => 'Non proposé', 'a_venir' => 'Ouvert plus tard'];
$champs = static fn(string $act, string $d, string $k = ''): string => '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="'.e($act).'"><input type="hidden" name="s" value="'.$GLOBALS['s'].'"><input type="hidden" name="date" value="'.e($d).'">'.($k !== '' ? '<input type="hidden" name="slot" value="'.e($k).'">' : '');
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Créneaux du site</div><div class="d-topbar-sub">Ce que les clients peuvent réserver</div></div>
  </div>
  <div class="d-topbar-actions"><a href="<?= e(route_url('rendez-vous')) ?>" target="_blank" rel="noopener" class="d-btn d-btn--secondary d-btn--sm">Voir la page</a></div>
</div>

<div class="d-content cr-page">
  <?php if (!booking_enabled()): ?><p class="cr-warn">La prise de rendez-vous est désactivée sur le site : les clients ne voient aucun créneau.</p><?php endif; ?>

  <form method="post" class="cr-cap"><?= $champs('capacite', '') ?>
    <label for="cr-cap">Rendez-vous possibles en même temps</label>
    <input id="cr-cap" type="number" name="capacite" min="1" max="20" inputmode="numeric" value="<?= $cap ?>" required>
    <button type="submit">Enregistrer</button>
    <small>Un créneau s'affiche « Déjà réservé » sur le site quand ce nombre est atteint.</small>
  </form>

  <nav class="cr-nav" aria-label="Semaine">
    <?php if ($s > 0): ?><a href="?s=<?= $s - 1 ?>" aria-label="Semaine précédente">‹</a><?php else: ?><span></span><?php endif; ?>
    <b><?php if ($days): ?>Du <?= e(date('d/m', strtotime($days[0]))) ?> au <?= e(date('d/m', strtotime(end($days)))) ?><?php endif; ?></b>
    <?php if ($s < count($weeks) - 1): ?><a href="?s=<?= $s + 1 ?>" aria-label="Semaine suivante">›</a><?php else: ?><span></span><?php endif; ?>
  </nav>

  <div class="cr-days">
  <?php foreach ($days as $d):
      $open = booking_day_slots($d); $publie = in_array($d, $pub, true);
      $fermes = array_filter($choix[$d] ?? [], static fn(bool $o): bool => !$o); $toutFerme = count($fermes) >= count($slots); ?>
    <section class="cr-day" id="j-<?= e($d) ?>">
      <header><h2><?= e(ucfirst(booking_day_label($d))) ?></h2>
        <form method="post"><?= $champs($toutFerme ? 'auto' : 'fermer', $d) ?><button type="submit" class="cr-link"><?= $toutFerme ? 'Rouvrir la journée' : 'Fermer la journée' ?></button></form></header>
      <?php if (!$publie): ?><p class="cr-info">Pas encore sur le site.</p><?php endif; ?>
      <?php if (!empty($ent['sans_heure'][$d])): $n = $ent['sans_heure'][$d]; ?>
        <p class="cr-info"><a href="<?= e(url_for('dispatcher/jour.php?d='.$d)) ?>"><?= $n ?> intervention<?= $n > 1 ? 's' : '' ?> sans heure</a> : donnez une heure pour qu'elle<?= $n > 1 ? 's comptent' : ' compte' ?> sur le site.</p><?php endif; ?>
      <?php foreach ($ent['a_fixer'][$d] ?? [] as $r): ?>
        <p class="cr-info"><a href="<?= e(url_for('dispatcher/qualify.php?quote='.$r['id'])) ?>"><?= e($r['nom']) ?></a> a demandé <?= e($r['label'] !== '' ? $r['label'] : 'ce jour') ?> : fixez une heure pour que son rendez-vous compte sur le site.</p><?php endforeach; ?>
      <?php foreach ($slots as $k => $label):
          $n = (int)($taken[$d.'|'.$k] ?? 0); $c = $choix[$d][$k] ?? null;
          $etat = booking_board_state($n, $cap, $c, isset($open[$k]), $publie); ?>
      <div class="cr-slot is-<?= e($etat) ?>">
        <div class="cr-line"><b><?= e($label) ?></b><span class="cr-tag"><?= e($etats[$etat]) ?></span>
          <?php if ($n > 0): ?><span class="cr-n"><?= $n ?> sur <?= $cap ?></span><?php endif; ?></div>
        <?php foreach ($ent['slots'][$d.'|'.$k] ?? [] as $r): ?>
        <div class="cr-rdv">
          <div><a class="cr-nom" href="<?= e(url_for($r['type'] === 'intervention' ? 'dispatcher/intervention_view.php?id='.$r['id'] : 'dispatcher/qualify.php?quote='.$r['id'])) ?>"><?= e($r['nom']) ?></a>
            <small><?= e(['planning' => 'Planning', BOOKING_PHONE_SOURCE => 'Téléphone'][$r['source']] ?? 'Site') ?><?= $r['detail'] !== '' ? ' · '.e($r['detail']) : '' ?></small></div>
          <?php if ($r['tel'] !== ''): ?><a class="cr-link" href="tel:<?= e((string)preg_replace('/[^0-9+]/', '', $r['tel'])) ?>">Appeler</a><?php endif; ?>
          <?php if ($r['source'] === BOOKING_PHONE_SOURCE): ?><form method="post" onsubmit="return confirm('Annuler ce rendez-vous ?');"><?= $champs('annuler', $d) ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button type="submit" class="cr-link cr-red">Annuler</button></form><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <div class="cr-acts">
          <?php $ouvert = isset($open[$k]); ?>
          <form method="post"><?= $champs($ouvert ? 'fermer' : 'ouvrir', $d, (string)$k) ?><button type="submit" class="cr-btn"><?= $ouvert ? 'Fermer' : 'Ouvrir' ?></button></form>
          <details><summary class="cr-btn">Noter un rendez-vous</summary>
            <form method="post" class="cr-form"><?= $champs('noter', $d, (string)$k) ?>
              <label>Nom du client<input type="text" name="full_name" maxlength="190" autocomplete="off" required></label>
              <label>Téléphone<input type="tel" name="phone" maxlength="40" autocomplete="off" required></label>
              <label>Motif<select name="reason"><?php foreach ($motifs as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select></label>
              <button type="submit" class="cr-ok">Enregistrer</button>
            </form></details>
          <?php if ($c !== null): ?><form method="post"><?= $champs('auto', $d, (string)$k) ?><button type="submit" class="cr-link">Automatique</button></form><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <p class="cr-help">Sans choix de votre part, le site ouvre peu de créneaux les jours proches, puis de plus en plus. « Non proposé » est caché aux clients. « Fermé » s'affiche en gris, « Indisponible ». « Déjà réservé » vient uniquement de vrais rendez-vous : demandes du site, appels notés ici et interventions du planning.</p>
</div>

<style>
.cr-page { max-width: 1240px; }
.cr-warn { background: #fff4e5; color: #7a3d00; border-radius: 12px; padding: .8rem 1rem; margin: 0 0 1rem; font-size: .92rem; }
.cr-cap { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; background: var(--d-card, #fff); border: .5px solid var(--d-border, #e5e5ea); border-radius: 14px; padding: .8rem 1rem; }
.cr-cap label { font-weight: 600; font-size: .95rem; flex: 1 1 200px; }
.cr-cap input[type=number] { width: 72px; min-height: 44px; text-align: center; border: 1px solid var(--d-border-2, #d1d1d6); border-radius: 10px; font: inherit; font-size: 16px; background: var(--d-card, #fff); color: var(--d-t1, #1d1d1f); }
.cr-cap button, .cr-ok { border: none; border-radius: 10px; background: #F07B1D; color: #fff; font: inherit; font-weight: 600; min-height: 44px; padding: 0 1rem; cursor: pointer; }
.cr-cap small { flex-basis: 100%; color: var(--d-t2, #6e6e73); font-size: .82rem; }
.cr-nav { display: grid; grid-template-columns: 44px 1fr 44px; align-items: center; text-align: center; margin: 1rem 0; }
.cr-nav a { font-size: 1.7rem; line-height: 44px; color: #c4580a; text-decoration: none; }
.cr-days { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); align-items: start; }
.cr-day { background: var(--d-card, #fff); border: .5px solid var(--d-border, #e5e5ea); border-radius: 16px; overflow: hidden; scroll-margin-top: 80px; }
.cr-day header { display: flex; align-items: center; justify-content: space-between; gap: .6rem; padding: .7rem 1rem; }
.cr-day h2 { font-size: 1.05rem; font-weight: 700; margin: 0; color: var(--d-t1, #1d1d1f); }
.cr-info { margin: 0; padding: 0 1rem .6rem; font-size: .84rem; color: var(--d-t2, #6e6e73); } .cr-info a { color: #c4580a; }
.cr-slot { border-top: .5px solid var(--d-border, #e5e5ea); padding: .7rem 1rem; }
.cr-line { display: flex; align-items: center; gap: .6rem; font-size: 1rem; } .cr-line b { white-space: nowrap; }
.cr-tag { font-size: .76rem; font-weight: 700; border-radius: 99px; padding: .15rem .6rem; background: var(--d-card-2, #f2f2f7); color: var(--d-t2, #5f6167); }
.is-ouvert .cr-tag { background: #e3f6e8; color: #17692f; }
.is-complet .cr-tag { background: #1d1d1f; color: #fff; }
.is-ferme .cr-tag { background: #fde8e6; color: #a3261b; }
.cr-n { font-size: .82rem; color: var(--d-t2, #6e6e73); margin-left: auto; }
.cr-rdv { display: flex; align-items: center; gap: .7rem; margin-top: .5rem; padding: .5rem .7rem; border-radius: 10px; background: var(--d-card-2, #f2f2f7); }
.cr-rdv > div { flex: 1; min-width: 0; } .cr-nom { font-weight: 600; color: var(--d-t1, #1d1d1f); text-decoration: none; overflow-wrap: anywhere; } .cr-rdv small { display: block; font-size: .8rem; color: var(--d-t2, #6e6e73); }
.cr-acts { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: .55rem; } .cr-acts form, .cr-day header form, .cr-rdv form { margin: 0; }
.cr-btn { display: inline-flex; align-items: center; min-height: 40px; padding: 0 .9rem; border: 1px solid var(--d-border-2, #d1d1d6); border-radius: 99px; background: none; color: var(--d-t1, #1d1d1f); font: inherit; font-size: .88rem; font-weight: 600; cursor: pointer; list-style: none; }
.cr-btn::-webkit-details-marker { display: none; }
.cr-acts details[open] { flex-basis: 100%; order: 3; }
.cr-link { border: none; background: none; padding: .5rem 0; color: #c4580a; font: inherit; font-size: .86rem; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
.cr-red { color: #c9271a; }
.cr-form { display: grid; gap: .6rem; padding-top: .7rem; }
.cr-form label { display: grid; gap: .25rem; font-size: .82rem; font-weight: 600; color: var(--d-t2, #6e6e73); }
.cr-form input:not([type=hidden]), .cr-form select { width: 100%; min-height: 46px; border: 1px solid var(--d-border-2, #d1d1d6); border-radius: 10px; padding: 0 .7rem; font: inherit; font-size: 16px; font-weight: 400; color: var(--d-t1, #1d1d1f); background: var(--d-card, #fff); }
.cr-page :is(a, button, summary, input, select):focus-visible { outline: 2px solid #0a84ff; outline-offset: 2px; }
.cr-help { font-size: .84rem; color: var(--d-t2, #6e6e73); max-width: 70ch; margin: 1rem .2rem; }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
