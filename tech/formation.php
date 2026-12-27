<?php
declare(strict_types=1);
/**
 * Application technicien — onglet Formation (includes/formation.php).
 * Sans paramètre : les cours. ?c=cours : la lecture. ?c=cours&p=page : le contenu d'une page,
 * demandé par assets/js/formation.js.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/formation.php';
require_once __DIR__.'/_ui.php';
$tech = require_tech_auth();
header('X-Robots-Tag: noindex, nofollow');

$cours = (string)($_GET['c'] ?? '');
$catalogue = formation_catalogue();

if ($cours !== '' && isset($_GET['p'])) {
    $html = formation_page($cours, (string)$_GET['p']);
    header('Content-Type: text/html; charset=utf-8');
    if ($html === null) { http_response_code(404); exit('Page introuvable.'); }
    exit($html);
}

$pages = $cours !== '' ? formation_pages($cours) : [];
if ($cours !== '' && !$pages) { header('Location: '.url_for('tech/formation.php')); exit; }

$css = '<link rel="stylesheet" href="'.e(asset_url('assets/css/formation.css')).'?v='.(int)@filemtime(__DIR__.'/../assets/css/formation.css').'">';

if ($pages):
    [$titre] = $catalogue[$cours];
    ta_head($titre, ' class="fo-lecture"');
    echo $css;
    $cfg = [
        'cours' => $cours,
        'url'   => url_for('tech/formation.php?c='.$cours.'&p='),
        'pages' => array_map(static fn(array $p) => ['id' => $p['id'], 'titre' => $p['titre']], $pages),
        'css'   => formation_css($cours),
    ];
?>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e(url_for('tech/formation.php')) ?>" aria-label="Retour aux cours"><?= ta_icon('back') ?></a>
  <div class="grow">
    <h1><?= e($titre) ?></h1>
    <div class="sub" id="fo-titre"></div>
  </div>
</header>
<main class="fo-main">
  <div class="fo-cadre" id="fo-cadre">
    <div class="fo-scene" id="fo-scene" aria-live="polite"></div>
    <div class="fo-message" id="fo-message" hidden></div>
    <button type="button" class="fo-fermer" id="fo-fermer" aria-label="Quitter le plein écran">✕</button>
  </div>
  <div class="fo-barre">
    <button type="button" id="fo-prec" aria-label="Page précédente">←</button>
    <span id="fo-compte"></span>
    <button type="button" id="fo-plein">Plein écran</button>
    <button type="button" id="fo-suiv" class="fo-suiv" aria-label="Page suivante">→</button>
  </div>
  <p class="fo-aide">Sur téléphone, touchez « Plein écran » et tenez l'appareil à l'horizontale. Touchez le bord droit ou gauche pour changer de page.</p>
  <nav class="fo-sommaire" aria-label="Sommaire">
    <?php foreach (formation_sommaire($cours) as $l): ?>
      <?php if ($l['partie'] !== ''): ?><div class="ta-h2"><?= e($l['partie']) ?></div><?php endif; ?>
      <a href="#<?= (int)$l['n'] ?>" data-n="<?= (int)$l['n'] ?>" data-fin="<?= $l['n'] + $l['nb'] - 1 ?>"><b><?= (int)$l['n'] ?></b><span><?= e($l['titre']) ?></span></a>
    <?php endforeach; ?>
  </nav>
</main>
<script type="application/json" id="fo-cfg"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset_url('assets/js/formation.js')) ?>?v=<?= (int)@filemtime(__DIR__.'/../assets/js/formation.js') ?>"></script>
</body></html>
<?php
    exit;
endif;

ta_head('Formation — '.company_name());
echo $css;
?>
<header class="ta-top">
  <?= ta_logo() ?>
  <div class="grow">
    <h1>Formation</h1>
    <div class="sub">La chaudière gaz, de la base au dépannage</div>
  </div>
</header>
<main class="ta-main">
  <div class="fo-prudence">Cours de formation interne. Sur une installation, la notice du fabricant fait foi, et une intervention sur le gaz est réservée à une personne qualifiée.</div>
  <?php foreach ($catalogue as $slug => [$t, $resume]): $n = count(formation_pages($slug)); if (!$n) continue; ?>
    <a class="fo-item" data-cours="<?= e($slug) ?>" href="<?= e(url_for('tech/formation.php?c='.$slug)) ?>">
      <div class="grow"><b><?= e($t) ?></b><small><?= e($resume) ?></small><small class="fo-nb"><?= $n ?> pages</small></div>
      <span aria-hidden="true">→</span>
    </a>
  <?php endforeach; ?>
</main>
<?= ta_nav('formation') ?>
</body></html>
