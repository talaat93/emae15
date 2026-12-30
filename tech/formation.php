<?php
declare(strict_types=1);
/**
 * Application technicien — onglet Formation (includes/formation.php).
 * Sans paramètre : les cours. ?c=cours : la lecture. ?c=cours&p=page : le contenu d'une page,
 * demandé par assets/js/formation.js. ?v=quiz|pannes|pieces|mesures|entretien|exercices|codes : les autres
 * écrans (includes/formation_vues.php). ?photo= / ?video= : photos et vidéos, après connexion.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/formation.php';
require_once __DIR__.'/_ui.php';
require_once __DIR__.'/../includes/formation_vues.php';
$tech = require_tech_auth();
header('X-Robots-Tag: noindex, nofollow');

$cours = (string)($_GET['c'] ?? '');
$catalogue = formation_catalogue();

if (isset($_GET['photo'])) formation_media_servir('photo:'.(string)$_GET['photo']);
if (isset($_GET['video'])) formation_media_servir('video:'.(string)$_GET['video']);

// Suivi envoyé par le lecteur : pages lues, exercice terminé.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['suivi'])) {
    verify_csrf();
    if ($_POST['suivi'] === 'lu') formation_lu((int)$tech['id'], (string)($_POST['cours'] ?? ''), explode(',', (string)($_POST['pages'] ?? '')));
    if ($_POST['suivi'] === 'exercice' && isset(formation_exercices()[$x = (string)($_POST['x'] ?? '')])) {
        $n = count(formation_exercices()[$x][2]);
        formation_resultat_ajouter((int)$tech['id'], 'ex:'.$x, max(0, $n - max(0, (int)($_POST['erreurs'] ?? 0))), $n);
    }
    http_response_code(204); exit;
}

if ($cours !== '' && isset($_GET['p'])) {
    $html = formation_page($cours, (string)$_GET['p']);
    header('Content-Type: text/html; charset=utf-8');
    if ($html === null) { http_response_code(404); exit('Page introuvable.'); }
    exit($html);
}

$x = (string)($_GET['x'] ?? '');
switch ((string)($_GET['v'] ?? '')) {
    case 'quiz':      if (isset(formation_quiz()[$x])) { fv_quiz($tech, $x); exit; } break;
    case 'pannes':    fv_pannes($x); exit;
    case 'pieces':    fv_pieces($x); exit;
    case 'mesures':   fv_mesures($x); exit;
    case 'entretien': fv_entretien(); exit;
    case 'exercices': fv_exercices($tech, $x); exit;
    case 'codes':     fv_codes($x); exit;
}

$pages = $cours !== '' ? formation_pages($cours) : [];
if (!$pages) {
    $r = (string)($_GET['r'] ?? '');
    if (isset(formation_rubriques()[$r])) fv_rubrique($tech, $r); else fv_accueil($tech);
    exit;
}

$css = '<link rel="stylesheet" href="'.e(asset_url('assets/css/formation.css')).'?v='.(int)@filemtime(__DIR__.'/../assets/css/formation.css').'">';
[$titre] = $catalogue[$cours];
    ta_head($titre, ' class="fo-lecture"');
    echo $css;
    $exc = formation_etiquettes_pages(); // clés « cours/page » : valables aussi quand une leçon reprend la panne
    foreach ($pages as $p) if (isset($p['de'], $exc[$p['de'].'/'.$p['id']])) $exc[$cours.'/'.$p['id']] = $exc[$p['de'].'/'.$p['id']];
    $cfg = [
        'cours' => $cours,
        'url'   => url_for('tech/formation.php?c='.$cours.'&p='),
        'pages' => array_map(static fn(array $p) => ['id' => $p['id'], 'titre' => $p['titre']], $pages),
        'css'   => formation_css($cours),
        'post'  => url_for('tech/formation.php'),
        'csrf'  => csrf_token(),
        'vues'  => formation_lectures((int)$tech['id'])[$cours]['vues'] ?? [],
        'etiquettes' => formation_etiquettes(formation_appareil($cours)),
        'exceptions' => $exc,
        'codes' => formation_appareil($cours) === '' ? array_keys(formation_pannes_codes()) : [],
        'codesUrl' => fv_url('v=codes&x='),
        'quiz'  => isset(formation_quiz()[$cours]) ? fv_url('v=quiz&x='.$cours.(isset(formation_rubriques()[(string)($_GET['r'] ?? '')]) ? '&r='.$_GET['r'] : '')) : '',
    ];
?>
<header class="ta-top">
  <a class="ta-icon-btn" href="<?= e(fv_retour($cours)) ?>" aria-label="Retour aux cours"><?= ta_icon('back') ?></a>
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
  <div class="fo-suite"><a id="fo-codes" class="ta-btn" hidden>Codes défaut de cette panne</a><?php if ($cours === 'entretien' || str_ends_with($cours, '-entretien')): ?><a class="ta-btn" href="<?= e($cours !== 'entretien' ? fv_outil('v=entretien', formation_appareil($cours)) : fv_url('v=entretien'.(isset(formation_rubriques()[(string)($_GET['r'] ?? '')]) ? '&r='.$_GET['r'] : ''))) ?>">Liste à cocher</a><?php endif; ?><a id="fo-quiz" class="ta-btn primary" hidden>Passer au quiz noté</a></div>
  <p class="fo-astuce" id="fo-astuce" hidden>Touchez une étiquette soulignée pour voir la vraie pièce.</p>
  <p class="fo-aide">Sur téléphone, touchez « Plein écran » et tenez l'appareil à l'horizontale. Touchez le bord droit ou gauche pour changer de page.</p>
  <nav class="fo-sommaire" aria-label="Sommaire">
    <?php foreach (formation_sommaire($cours) as $l): ?>
      <?php if ($l['partie'] !== ''): ?><div class="ta-h2"><?= e($l['partie']) ?></div><?php endif; ?>
      <a href="#<?= (int)$l['n'] ?>" data-n="<?= (int)$l['n'] ?>" data-fin="<?= $l['n'] + $l['nb'] - 1 ?>"><b><?= (int)$l['n'] ?></b><span><?= e($l['titre']) ?></span></a>
    <?php endforeach; ?>
  </nav>
</main>
<div class="fo-voile" id="fo-voile" hidden><div class="fo-fiche-pop" role="dialog" aria-modal="true" aria-labelledby="fo-piece-nom" tabindex="-1"><div class="fo-fiche-h"><h2 id="fo-piece-nom"></h2><button type="button" id="fo-voile-x" aria-label="Fermer la fiche">✕</button></div><div class="fo-fiche" id="fo-piece"></div></div></div>
<?php foreach (formation_de(formation_pieces(), formation_appareil($cours)) as $s => $p): ?><template id="piece-<?= e($s) ?>" data-nom="<?= e($p['nom']) ?>"><?= fv_piece($s) ?></template>
<?php endforeach; ?>
<script type="application/json" id="fo-cfg"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset_url('assets/js/formation.js')) ?>?v=<?= (int)@filemtime(__DIR__.'/../assets/js/formation.js') ?>"></script>
</body></html>
