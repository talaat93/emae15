<?php
declare(strict_types=1);
/**
 * Formation des techniciens : suivi (pages lues, quiz, exercices), photos des vraies pièces,
 * vidéos des mesures. Contenu et règles : includes/formation.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/formation.php';
require_admin();
if (isset($_GET['photo'])) formation_media_servir('photo:'.(string)$_GET['photo']);
if (isset($_GET['video'])) formation_media_servir('video:'.(string)$_GET['video']);

$adminSection = 'formation';
require __DIR__.'/partials/header.php';
$ici = 'admin/formation.php';
$onglet = in_array($_GET['o'] ?? '', ['photos', 'videos'], true) ? (string)$_GET['o'] : 'suivi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fichier plus lourd que la limite du serveur : PHP vide tout le formulaire, jeton compris.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'Fichier trop lourd pour le serveur (maximum '.ini_get('post_max_size').'). Raccourcissez la vidéo, ou donnez plutôt un lien.');
        redirect_to($ici.'?o='.$onglet);
    }
    verify_csrf();
    $cle = (string)($_POST['cle'] ?? ''); $action = (string)($_POST['action'] ?? '');
    $err = match ($action) {
        'envoyer' => formation_media_envoyer($cle, 'fichier'),
        'lien'    => formation_media_lien($cle, trim((string)($_POST['lien'] ?? ''))),
        'retirer' => formation_media_cle_ok($cle) ? (static function () use ($cle) { formation_media_retirer($cle); return ''; })() : 'Emplacement inconnu.',
        default   => 'Action inconnue.',
    };
    flash($err === '' ? 'success' : 'error', $err === '' ? ($action === 'retirer' ? 'Retiré.' : 'Enregistré : visible tout de suite par les techniciens.') : $err);
    redirect_to($ici.'?o='.(str_starts_with($cle, 'video:') ? 'videos' : 'photos').'#'.str_replace(':', '-', $cle));
}
$med = formation_medias();
?>
<div class="admin-page-toolbar"><div>
  <div class="admin-breadcrumb">Équipe</div>
  <h1 class="admin-page-title">Formation</h1>
  <p class="admin-page-subtitle">Lien à envoyer aux techniciens : <a href="<?= e(url_for('tech/formation.php')) ?>" target="_blank"><?= e(absolute_url(url_for('tech/formation.php'))) ?></a></p>
</div></div>
<nav class="fa-onglets">
  <?php foreach (['suivi' => 'Suivi', 'photos' => 'Photos des pièces', 'videos' => 'Vidéos des mesures'] as $k => $l): ?>
    <a href="<?= e(url_for($ici.'?o='.$k)) ?>"<?= $onglet === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($onglet === 'suivi'): $quiz = formation_quiz(); $exos = formation_exercices(); $techs = all_technicians(); ?>
  <?php if (!$techs): ?><section class="admin-panel"><div class="admin-panel__body">Aucun technicien. <a href="<?= e(url_for('admin/technicians.php')) ?>">Créer le premier compte</a></div></section><?php endif; ?>
  <?php foreach ($techs as $t): $lect = formation_lectures((int)$t['id']); $res = formation_resultats((int)$t['id']); ?>
  <section class="admin-panel fa-tech">
    <div class="admin-panel__head"><h2><?= e($t['name']) ?><?= $t['status'] !== 'actif' ? ' (inactif)' : '' ?></h2></div>
    <div class="admin-panel__body">
      <?php if (!$lect && !$res): ?><p>N'a pas encore commencé.</p><?php else: ?>
      <div class="fa-defile"><table class="admin-table"><thead><tr><th>Cours</th><th>Pages lues</th><th>Quiz : meilleure note</th><th>Dernier essai</th></tr></thead><tbody>
      <?php foreach (formation_catalogue() as $slug => [$titre]): $r = $res[$slug] ?? null; ?>
        <tr><td><?= e($titre) ?></td><td><?= (int)($lect[$slug]['pct'] ?? 0) ?> %</td>
        <td><?php if (!isset($quiz[$slug])): ?>Pas de quiz<?php elseif ($r): ?><span class="fa-note <?= $r['meilleur'] >= FORMATION_SEUIL ? 'ok' : 'non' ?>"><?= $r['meilleur'] ?> % <?= $r['meilleur'] >= FORMATION_SEUIL ? 'réussi' : 'à refaire' ?></span><?php else: ?>Pas fait<?php endif; ?></td>
        <td><?= $r ? $r['dernier'].' % le '.e(date('d/m/Y', strtotime($r['date']))).' ('.$r['essais'].' essai'.($r['essais'] > 1 ? 's' : '').')' : '' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <?php $fautes = []; foreach ($quiz as $slug => [$qt, $qs]) foreach ($res[$slug]['fautes'] ?? [] as $i) if (isset($qs[$i])) $fautes[] = $qt.' : '.$qs[$i][0]; ?>
      <?php if ($fautes): ?><details><summary>Questions ratées au dernier essai (<?= count($fautes) ?>)</summary><ul><?php foreach ($fautes as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
      <?php $faits = array_filter(array_keys($exos), static fn($x) => isset($res['ex:'.$x])); ?>
      <p>Exercices de dépannage : <?= count($faits) ?> sur <?= count($exos) ?><?= $faits ? ', dont '.count(array_filter($faits, static fn($x) => $res['ex:'.$x]['meilleur'] === 100)).' sans erreur' : '' ?>.</p>
      <?php endif; ?>
    </div>
  </section>
  <?php endforeach; ?>

<?php elseif ($onglet === 'photos'): ?>
  <p class="fa-aide">Prenez la pièce de près, bien éclairée, appareil arrêté. Évitez l'adresse et le nom du client. Votre photo remplace celle de départ. La position GPS est effacée à l'envoi.</p>
  <?php foreach (['' => 'Chaudière gaz', 'ce' => 'Chauffe-eau électrique'] as $app => $nomApp): ?>
  <h2 class="fa-appareil"><?= e($nomApp) ?></h2>
  <div class="fa-grille">
  <?php foreach (formation_de(formation_pieces(), $app) as $s => $p): $m = $med['photo:'.$s] ?? null; $perso = $m && $m['fichier'] !== ''; ?>
    <section class="admin-panel" id="photo-<?= e($s) ?>"><div class="admin-panel__body">
      <h2><?= e($p['nom']) ?></h2>
      <?php if ($perso || isset($p['photo'])): ?><img src="<?= e(url_for($ici.'?photo='.$s.'&t='.strtotime((string)($m['maj'] ?? '')))) ?>" alt="" loading="lazy"><?php else: ?><div class="fa-vide">Pas encore de photo</div><?php endif; ?>
      <p><?= $perso ? 'Votre photo.' : (isset($p['photo']) ? 'Photo libre de départ.' : e($p['ou'])) ?></p>
      <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cle" value="photo:<?= e($s) ?>"><input type="hidden" name="action" value="envoyer">
        <label class="admin-field"><span>Votre photo (JPG, PNG, WebP)</span><input type="file" name="fichier" accept="image/jpeg,image/png,image/webp" required></label>
        <button class="admin-btn admin-btn--primary" type="submit">Envoyer</button></form>
      <?php if ($perso): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cle" value="photo:<?= e($s) ?>"><input type="hidden" name="action" value="retirer"><button class="fa-retirer" type="submit" onclick="return confirm('Retirer cette photo ?')">Retirer</button></form><?php endif; ?>
    </div></section>
  <?php endforeach; ?>
  </div>
  <?php endforeach; ?>

<?php else: ?>
  <p class="fa-aide">Vidéos de 30 à 60 secondes, téléphone à l'horizontale. Envoyez le fichier (maximum <?= e((string)min_ini_taille()) ?> sur ce serveur), ou collez un lien vers une vidéo « non répertoriée ».</p>
  <?php foreach (['' => 'Chaudière gaz', 'ce' => 'Chauffe-eau électrique'] as $app => $nomApp): ?>
  <h2 class="fa-appareil"><?= e($nomApp) ?></h2>
  <div class="fa-grille">
  <?php foreach (formation_de(formation_mesures(), $app) as $s => $mes): $m = $med['video:'.$s] ?? null; ?>
    <section class="admin-panel" id="video-<?= e($s) ?>"><div class="admin-panel__body">
      <h2><?= e($mes[0]) ?></h2>
      <?php if ($m && $m['fichier'] !== ''): ?><video controls preload="metadata" src="<?= e(url_for($ici.'?video='.$s.'&t='.strtotime((string)$m['maj']))) ?>"></video><?php elseif ($m): ?><p><a href="<?= e($m['lien']) ?>" target="_blank" rel="noopener">Voir la vidéo liée</a></p><?php else: ?><div class="fa-vide">Pas encore de vidéo</div><?php endif; ?>
      <p><b>À montrer :</b> <?= e($mes[7]) ?></p><p><b>Filmée avec :</b> <?= e($mes[1]) ?></p>
      <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cle" value="video:<?= e($s) ?>"><input type="hidden" name="action" value="envoyer">
        <label class="admin-field"><span>Fichier vidéo (MP4, MOV)</span><input type="file" name="fichier" accept="video/mp4,video/quicktime,video/webm" required></label>
        <button class="admin-btn admin-btn--primary" type="submit">Envoyer</button></form>
      <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cle" value="video:<?= e($s) ?>"><input type="hidden" name="action" value="lien">
        <label class="admin-field"><span>Ou un lien</span><input type="url" name="lien" placeholder="https://" required value="<?= e((string)($m['lien'] ?? '')) ?>"></label>
        <button class="admin-btn" type="submit">Enregistrer le lien</button></form>
      <?php if ($m): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="cle" value="video:<?= e($s) ?>"><input type="hidden" name="action" value="retirer"><button class="fa-retirer" type="submit" onclick="return confirm('Retirer cette vidéo ?')">Retirer</button></form><?php endif; ?>
    </div></section>
  <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php
/** Plus petite des deux limites d'envoi du serveur, telle qu'écrite dans sa configuration. */
function min_ini_taille(): string
{
    $oct = static fn(string $v): int => (int)$v * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr(trim($v), -1))] ?? 1);
    $a = (string)ini_get('upload_max_filesize'); $b = (string)ini_get('post_max_size');
    return $oct($b) > 0 && $oct($b) < $oct($a) ? $b : $a;
}
?>
<style>
.fa-onglets{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1rem}
.fa-onglets a{padding:.6rem 1rem;border-radius:10px;background:#fff;border:1px solid #dde5f3;color:#13254c;font-weight:700;text-decoration:none}
.fa-onglets a.on{background:#13254c;color:#fff}
.fa-tech{margin-bottom:1rem}.fa-tech details{margin:.8rem 0}.fa-tech summary{cursor:pointer;font-weight:700}
.fa-defile{overflow-x:auto}
.fa-note{padding:.2rem .6rem;border-radius:8px;font-weight:700;white-space:nowrap}.fa-note.ok{background:#e6fff2;color:#14653a}.fa-note.non{background:#fff3e0;color:#7a3c00}
.fa-aide{margin-bottom:1rem;max-width:70ch}
.fa-grille{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem;align-items:start}
.fa-appareil{font-size:1.2rem;margin:1.4rem 0 .8rem}
.fa-grille h2{font-size:1.02rem;margin:0 0 .6rem}.fa-grille form{margin-top:.8rem;display:grid;gap:.5rem;justify-items:start}.fa-grille input[type=file],.fa-grille input[type=url]{width:100%;max-width:100%}
.fa-grille img,.fa-grille video,.fa-vide{width:100%;height:180px;object-fit:contain;border-radius:10px;background:#eef2f9}
.fa-vide{display:flex;align-items:center;justify-content:center;border:1px dashed #b8c5de;color:#56678a;font-size:.9rem}
.fa-retirer{background:none;border:0;color:#8c2424;font-weight:700;cursor:pointer;padding:.4rem 0}
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
