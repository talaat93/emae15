<?php
declare(strict_types=1);
/**
 * Application technicien — onglet SAV : fiches techniques par appareil (includes/sav.php).
 * Sans paramètre : liste avec recherche. ?f=slug : une fiche. ?iv=ID : retour vers l'intervention.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/formation.php';
require_once __DIR__.'/_ui.php';
$tech = require_tech_auth();

$slug = (string)($_GET['f'] ?? '');
$ivId = (int)($_GET['iv'] ?? 0);
$fiche = $slug !== '' ? sav_get($slug) : null;
$back = $ivId > 0 ? url_for('tech/disp_intervention.php?id='.$ivId) : ($fiche ? url_for('tech/sav.php') : url_for('tech/dashboard.php'));

$extraCss = '<style>
.sav-item { display:flex; align-items:center; gap:.75rem; padding:.8rem 1rem; background:var(--card); border:1px solid var(--line); border-radius:var(--r); margin-bottom:.5rem; color:inherit; text-decoration:none; }
.sav-item b { display:block; font-size:.95rem; }
.sav-item small { color:var(--t3); font-size:.8rem; }
.sav-item .grow { flex:1; min-width:0; }
.sav-tag { font-size:.7rem; font-weight:700; border-radius:20px; padding:.15rem .55rem; background:#fff3e0; color:#9a4b00; white-space:nowrap; }
.sav-rappel { background:#fff8e6; border:1px solid #f3d38a; color:#6d4a00; border-radius:var(--r); padding:.7rem .85rem; font-size:.84rem; margin-bottom:.8rem; }
.sav-l { display:grid; grid-template-columns: 1fr auto; gap:.15rem .8rem; padding:.55rem 0; border-bottom:1px solid #f0f2f5; font-size:.9rem; }
.sav-l:last-child { border-bottom:0; }
.sav-l .lib { color:var(--t2); }
.sav-l .val { font-weight:600; text-align:right; }
.sav-l .pg { grid-column: 1 / -1; font-size:.72rem; color:var(--t3); }
.sav-l.long .val { grid-column: 1 / -1; text-align:left; font-weight:500; }
.sav-code { display:flex; gap:.7rem; padding:.5rem 0; border-bottom:1px solid #f0f2f5; font-size:.88rem; }
.sav-code:last-child { border-bottom:0; }
.sav-code b { min-width:4.2rem; font-family:ui-monospace,monospace; color:var(--p); }
.sav-cours { display:block; color:var(--blue); font-weight:600; font-size:.82rem; padding:.3rem 0; }
.sav-etapes { margin:0; padding-left:1.3rem; font-size:.9rem; }
.sav-etapes li { padding:.35rem 0; border-bottom:1px solid #f0f2f5; }
.sav-etapes li:last-child { border-bottom:0; }
.sav-src { font-size:.8rem; color:var(--t2); word-break:break-word; }
.sav-src a { color:var(--blue); font-weight:600; }
</style>';

if ($fiche):
    $c = sav_contenu($fiche);
    ta_head('SAV — '.sav_nom($fiche));
    echo $extraCss;
    $pg = static fn(string $p) => $p === '' ? '' : (preg_match('/^\d/', $p) ? 'Notice p. '.$p : $p);
?>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e($back) ?>" aria-label="Retour"><?= ta_icon('back') ?></a>
  <div class="grow">
    <h1><?= e(sav_nom($fiche)) ?></h1>
    <div class="sub"><?= e($fiche['categorie']) ?></div>
  </div>
</header>
<main class="ta-main">
  <div class="sav-rappel"><?= e(sav_rappel()) ?></div>
  <?php if ($fiche['statut'] === 'a_completer'): ?>
    <div class="ta-empty"><b>Fiche à compléter</b>La notice professionnelle de cet appareil n'est pas encore relevée. Consultez la notice livrée avec l'appareil ou demandez au bureau. Vous pouvez aussi utiliser « Besoin d'aide ? » depuis votre intervention.</div>
  <?php endif; ?>
  <?php if ($c['modeles'] !== ''): ?>
    <div class="ta-card"><div class="ta-card-b"><div class="ta-muted" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.05em;font-weight:700;">Modèles</div><div style="font-size:.9rem;margin-top:.2rem;"><?= e($c['modeles']) ?></div></div></div>
  <?php endif; ?>
  <?php foreach ($c['sections'] as $s): ?>
    <div class="ta-card">
      <div class="ta-card-h"><h3><?= e((string)($s['titre'] ?? '')) ?></h3></div>
      <div class="ta-card-b" style="padding-top:.3rem;padding-bottom:.3rem;">
        <?php foreach ((array)($s['lignes'] ?? []) as $l): ?>
          <div class="sav-l<?= mb_strlen((string)($l[1] ?? '')) > 26 ? ' long' : '' ?>"><span class="lib"><?= e((string)($l[0] ?? '')) ?></span><span class="val"><?= e((string)($l[1] ?? '')) ?></span><?php if (($l[2] ?? '') !== ''): ?><span class="pg"><?= e($pg((string)$l[2])) ?></span><?php endif; ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if ($c['entretien']): $lienEnt = sav_lien_entretien($fiche); ?>
    <div class="ta-card" id="entretien">
      <div class="ta-card-h"><h3>Notice d'entretien</h3><?php if ($c['entretien_page'] > 0): ?><span class="ta-muted" style="font-size:.78rem;">notice p. <?= (int)$c['entretien_page'] ?></span><?php endif; ?></div>
      <div class="ta-card-b" style="padding-top:.5rem;padding-bottom:.5rem;">
        <?php if ($c['entretien_securite'] !== ''): ?><div class="sav-rappel" style="margin-bottom:.6rem;"><?= e($c['entretien_securite']) ?></div><?php endif; ?>
        <ol class="sav-etapes">
        <?php foreach ($c['entretien'] as $k): ?>
          <li><?= e((string)($k[0] ?? '')) ?><?php if (($k[1] ?? '') !== ''): ?> <span class="ta-muted" style="font-size:.72rem;">(<?= e($pg((string)$k[1])) ?>)</span><?php endif; ?></li>
        <?php endforeach; ?>
        </ol>
        <?php if ($lienEnt !== ''): ?><a class="ta-sav-btn" href="<?= e($lienEnt) ?>" target="_blank" rel="noopener"><?= ta_icon('doc') ?><span>Ouvrir la notice à la page de l'entretien</span></a><?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($c['codes']): ?>
    <div class="ta-card">
      <div class="ta-card-h"><h3>Codes défaut</h3></div>
      <div class="ta-card-b" style="padding-top:.3rem;padding-bottom:.3rem;">
        <?php foreach ($c['codes'] as $k): ?>
          <div class="sav-code"><b><?= e((string)($k[0] ?? '')) ?></b><span><?= e((string)($k[1] ?? '')) ?><?php if (($k[2] ?? '') !== ''): ?> <span class="ta-muted" style="font-size:.72rem;">(<?= e($pg((string)$k[2])) ?>)</span><?php endif; ?><?php
            // Renvoi vers la panne expliquée dans la formation (chaudières gaz).
            if (str_contains((string)$fiche['categorie'], 'gaz')) foreach (array_slice(formation_pannes_du_code((string)($k[1] ?? '')), 0, 2) as $p):
              ?><a class="sav-cours" href="<?= e(url_for('tech/formation.php?v=pannes&x='.$p.($ivId > 0 ? '&iv='.$ivId : ''))) ?>">Panne : <?= e((string)(formation_panne('', $p)['titre'] ?? '')) ?></a><?php endforeach; ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
  <?php if ($c['remarque'] !== ''): ?><div class="ta-note"><b>À savoir</b><?= e($c['remarque']) ?></div><?php endif; ?>
  <?php if ($fiche['source_titre'] !== '' || $fiche['source_url'] !== ''): ?>
    <div class="ta-card" style="margin-top:.8rem;"><div class="ta-card-b sav-src">
      <b>Source :</b> <?= e($fiche['source_titre']) ?>
      <?php if ($fiche['source_url'] !== ''): ?><br><a href="<?= e($fiche['source_url']) ?>" target="_blank" rel="noopener">Ouvrir la notice (PDF)</a><?php endif; ?>
    </div></div>
  <?php endif; ?>
</main>
<?= ta_nav('sav') ?>
</body></html>
<?php
    exit;
endif;

// Liste : recherche par marque ou modèle (assets/js/filtre.js).
$fiches = sav_all();
ta_head('SAV — '.company_name(), ' data-filtre data-filtre-items=".sav-item" data-filtre-groupes=".sav-groupe" data-filtre-cible=".ta-main"');
echo $extraCss;
?>
<header class="ta-top">
  <?= ta_logo() ?>
  <div class="grow">
    <h1>SAV</h1>
    <div class="sub">Notices, pressions, combustion, codes défaut</div>
  </div>
</header>
<main class="ta-main">
  <a class="sav-item" style="border-color:var(--p);" href="<?= e(url_for('tech/formation.php?v=pannes')) ?>"><?= ta_icon('tool') ?><div class="grow"><b>Trouver une panne</b><small>Par symptôme : chaudière gaz, condensation, fioul, chauffe-eau</small></div></a>
  <?php if (!$fiches): ?><div class="ta-empty"><b>Aucune fiche</b>Les fiches SAV apparaîtront ici.</div><?php endif; ?>
  <?php
  $groupes = [];
  foreach ($fiches as $f) $groupes[$f['categorie']][] = $f;
  foreach ($groupes as $cat => $list): ?>
    <div class="sav-groupe">
      <div class="ta-h2"><?= e($cat) ?> <span><?= count($list) ?></span></div>
      <?php foreach ($list as $f): ?>
        <a class="sav-item" href="<?= e(url_for('tech/sav.php?f='.rawurlencode((string)$f['slug']))) ?>">
          <div class="grow"><b><?= e(sav_nom($f)) ?></b><small><?= e((string)sav_contenu($f)['modeles']) ?></small></div>
          <?php if ($f['statut'] === 'a_completer'): ?><span class="sav-tag">À compléter</span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</main>
<?= ta_nav('sav') ?>
</body></html>
