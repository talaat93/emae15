<?php
declare(strict_types=1);
/**
 * Application technicien — changement du mot de passe.
 * Obligatoire après une réinitialisation par l'admin (require_tech_auth y renvoie
 * tant que ce n'est pas fait). Le nouveau mot de passe coupe les autres sessions
 * du technicien ; ce téléphone reste connecté.
 */
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/_ui.php';
$tech   = require_tech_auth();
$force  = tech_must_change_password($tech);
$error  = '';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string)($_POST['current'] ?? '');
    $pw      = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');
    if (!password_verify($current, (string)$tech['password_hash'])) {
        $error = 'Mot de passe actuel incorrect.';
    } elseif (($error = tech_password_error($pw, $confirm)) === '' && password_verify($pw, (string)$tech['password_hash'])) {
        $error = 'Choisissez un mot de passe différent de l\'actuel.';
    }
    if ($error === '') {
        $id = (int)$tech['id'];
        db_execute('UPDATE technicians SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?',
            [password_hash($pw, PASSWORD_DEFAULT), $id]);
        tech_revoke_sessions($id);   // les autres téléphones sont déconnectés
        $tech = db_fetch('SELECT * FROM technicians WHERE id = ?', [$id]);
        tech_session_open($tech);    // celui-ci reste connecté
        tech_remember_issue($tech);
        tech_history_log($id, 'mot_de_passe_tech', [], ['name' => 'Technicien : '.$tech['name'], 'is_tech' => true]);
        flash('success', 'Mot de passe changé.');
        header('Location: '.url_for('tech/dashboard.php'));
        exit;
    }
}

ta_head('Mot de passe — '.company_name());
?>
<header class="ta-top">
  <?php if (!$force): ?><a class="ta-icon-btn" href="<?= e(url_for('tech/dashboard.php')) ?>" aria-label="Retour"><?= ta_icon('back') ?></a><?php endif; ?>
  <div class="grow"><h1>Mot de passe</h1></div>
</header>
<main class="ta-main">
  <?php if ($force): ?>
    <div class="ta-flash err">Votre mot de passe a été réinitialisé par le bureau. Choisissez-en un nouveau pour continuer.</div>
  <?php endif; ?>
  <?php if ($error !== ''): ?><div class="ta-flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="ta-card" autocomplete="off">
    <div class="ta-card-b">
      <?= csrf_field() ?>
      <div class="ta-field">
        <label for="pw-cur"><?= $force ? 'Mot de passe provisoire' : 'Mot de passe actuel' ?></label>
        <input id="pw-cur" class="ta-input" type="password" name="current" required autocomplete="current-password">
      </div>
      <div class="ta-field">
        <label for="pw-new">Nouveau mot de passe (<?= TECH_PASSWORD_MIN ?> caractères minimum)</label>
        <input id="pw-new" class="ta-input" type="password" name="password" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password">
      </div>
      <div class="ta-field">
        <label for="pw-conf">Confirmer le nouveau mot de passe</label>
        <input id="pw-conf" class="ta-input" type="password" name="password_confirm" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password">
      </div>
      <button class="ta-btn primary" type="submit" style="width:100%;">Enregistrer</button>
    </div>
  </form>
  <p class="ta-muted" style="text-align:center;font-size:.82rem;">Vos autres téléphones seront déconnectés. <a href="<?= e(url_for('tech/logout.php')) ?>">Se déconnecter</a></p>
</main>
</body></html>
