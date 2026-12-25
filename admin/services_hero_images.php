<?php
$adminSection = 'services_hero_images';
require __DIR__ . '/partials/header.php';

$services = [
    'electricite'   => ['label' => 'Électricité',       'icon' => '⚡'],
    'plomberie'     => ['label' => 'Plomberie',          'icon' => '💧'],
    'chauffage'     => ['label' => 'Chauffage & PAC',    'icon' => '🔥'],
    'climatisation' => ['label' => 'Climatisation & CVC','icon' => '❄️'],
    'vmc'           => ['label' => 'VMC & Ventilation',  'icon' => '🌬️'],
    'portail'       => ['label' => 'Portail & Visiophone','icon' => '🚪'],
    'automatisme'   => ['label' => 'Automatismes & Électroménager','icon' => '🤖'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $deja = uploaded_photos(500);
    $n = 0; $refus = [];
    foreach ($services as $sk => $svc) {
        $img = upload_image_field('hero_'.$sk, 'services');
        if ($img && !str_ends_with($img, '.svg')) {
            set_setting('svc_'.$sk.'_hero_image', $img); $n++;
        } elseif (($r = upload_refus_raison('hero_'.$sk)) !== '') {
            $refus[] = $svc['label'].' : '.$r;
        } elseif (($pick = (string)($_POST['pick_'.$sk] ?? '')) !== '' && in_array($pick, $deja, true)) {
            // Photo déjà envoyée sur le site, choisie dans la liste
            set_setting('svc_'.$sk.'_hero_image', $pick); $n++;
        }
        if (!empty($_POST['clear_'.$sk])) {
            set_setting('svc_'.$sk.'_hero_image', ''); $n++;
        }
    }

    // Plus de « enregistré » quand rien n'a changé : la raison du refus est affichée.
    if ($refus) flash('error', 'Photo non enregistrée — '.implode(' ', $refus));
    if ($n || !$refus) flash('success', $n ? 'Images enregistrées ('.$n.' modification'.($n > 1 ? 's' : '').').' : 'Aucune modification.');
    redirect_to('admin/services_hero_images.php');
}
?>
<div class="admin-page-toolbar">
  <div>
    <div class="admin-breadcrumb">Pages services</div>
    <h1 class="admin-page-title">Images hero — Services</h1>
    <p class="admin-page-subtitle">Envoyez une photo de fond pour chaque métier (intervention, appareil, technicien). Elle s'affiche en haut de la page du métier <strong>et de toutes ses pages ville</strong> (ex. /intervention/dole/chauffagiste). Un filtre bleu marine avec une lueur orange est appliqué automatiquement pour que le texte reste lisible.</p>
  </div>
</div>

<style>
.hp-pick{margin-top:.9rem;}
.hp-pick summary{cursor:pointer;font-size:.85rem;font-weight:600;color:#F07B1D;}
.hp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:.5rem;margin-top:.75rem;}
.hp-opt{position:relative;display:block;border:2px solid transparent;border-radius:10px;overflow:hidden;cursor:pointer;aspect-ratio:4/3;}
.hp-opt input{position:absolute;opacity:0;}
.hp-opt img{width:100%;height:100%;object-fit:cover;display:block;}
.hp-opt:has(input:checked){border-color:#F07B1D;box-shadow:0 0 0 2px rgba(240,123,29,.35);}
</style>
<?php $photos = uploaded_photos(); ?>
<form method="post" enctype="multipart/form-data" class="admin-stack">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

<?php foreach ($services as $sk => $svc):
    $own     = setting('svc_'.$sk.'_hero_image', '');
    $current = service_hero_image($sk); // sinon la photo fournie avec le site
    $hasImg  = $current !== '' && file_exists(__DIR__.'/../'.ltrim($current, '/'));
    $isOwn   = $own !== '';
?>
<section class="admin-panel">
  <div class="admin-panel__head">
    <h2><?= e($svc['icon']) ?> <?= e($svc['label']) ?></h2>
    <p>Image de fond de la page <a href="<?= e(route_url($sk)) ?>" target="_blank">/<?= e($sk) ?></a> et de ses pages ville.</p>
  </div>
  <div class="admin-panel__body">
    <?php if ($hasImg): ?>
    <div style="margin-bottom:1rem;">
      <div style="position:relative;display:inline-block;border-radius:12px;overflow:hidden;max-width:480px;width:100%;">
        <img src="<?= e(asset_url($current)) ?>" alt="Hero <?= e($svc['label']) ?>" style="width:100%;max-height:220px;object-fit:cover;display:block;" loading="lazy">
        <div style="position:absolute;inset:0;background:radial-gradient(ellipse 60% 70% at 0% 0%,rgba(240,123,29,.16),transparent 70%),linear-gradient(148deg,rgba(4,17,59,.85) 0%,rgba(24,53,127,.78) 100%);display:flex;align-items:center;justify-content:center;">
          <span style="color:#fff;font-size:.8rem;font-weight:600;letter-spacing:.05em;opacity:.8;">Aperçu avec overlay</span>
        </div>
      </div>
      <div style="margin-top:.5rem;font-size:.78rem;color:var(--t2,#7B92CC);"><?= $isOwn ? 'Image actuelle : '.e(basename($current)) : 'Photo fournie avec le site — envoyez une image pour la remplacer' ?></div>
    </div>
    <?php else: ?>
    <div style="margin-bottom:1rem;padding:1.25rem;background:rgba(255,255,255,.03);border:1px dashed rgba(255,255,255,.12);border-radius:12px;text-align:center;color:rgba(255,255,255,.3);font-size:.85rem;">
      Aucune image — le hero s'affiche en dégradé marine
    </div>
    <?php endif; ?>

    <div class="admin-form-grid admin-form-grid--2">
      <label class="admin-field">
        <span>Nouvelle image (JPG, PNG, WebP)</span>
        <input type="file" name="hero_<?= e($sk) ?>" accept=".jpg,.jpeg,.png,.webp">
      </label>
      <?php if ($hasImg && $isOwn): ?>
      <label class="admin-field" style="justify-content:flex-end;padding-top:1.5rem;">
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.85rem;color:#f87171;">
          <input type="checkbox" name="clear_<?= e($sk) ?>" value="1">
          Supprimer l'image actuelle
        </label>
      </label>
      <?php endif; ?>
    </div>
    <p style="font-size:.75rem;color:rgba(255,255,255,.3);margin-top:.25rem;">Taille recommandée : 1920×600 px minimum. Poids maximum accepté par le serveur : <?= e((string)ini_get('upload_max_filesize')) ?>.</p>
    <?php if ($photos): ?>
    <details class="hp-pick">
      <summary>Ou choisir une photo déjà envoyée sur le site (<?= count($photos) ?>)</summary>
      <div class="hp-grid">
        <?php foreach ($photos as $ph): ?>
        <label class="hp-opt<?= $ph === $own ? ' is-on' : '' ?>">
          <input type="radio" name="pick_<?= e($sk) ?>" value="<?= e($ph) ?>"<?= $ph === $own ? ' checked' : '' ?>>
          <img src="<?= e(asset_url($ph)) ?>" alt="" loading="lazy">
        </label>
        <?php endforeach; ?>
      </div>
    </details>
    <?php endif; ?>
  </div>
</section>
<?php endforeach; ?>

<div class="admin-savebar">
  <button class="admin-btn admin-btn--primary" type="submit">Enregistrer les images</button>
</div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>