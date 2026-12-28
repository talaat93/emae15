<?php
/**
 * Comptes techniciens — réservé au compte administrateur principal.
 * Création, modification, réinitialisation du mot de passe (changement imposé à la
 * connexion suivante), désactivation / réactivation, historique. Règles et coupure
 * des sessions : includes/tech_accounts.php.
 */
$adminSection = 'technicians';
require __DIR__ . '/partials/header.php';

// Revérifié ici en plus du contrôle d'accès de l'en-tête : aucune action sans le compte principal.
if (!admin_is_super()) {
    flash('error', 'La gestion des techniciens est réservée au compte administrateur principal.');
    redirect_to('admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id     = max(0, (int)($_POST['id'] ?? 0));
    $back   = 'admin/technicians.php'.($id > 0 ? '?edit='.$id : '');
    $cible  = $id > 0 ? db_fetch('SELECT * FROM technicians WHERE id = ?', [$id]) : null;
    if ($id > 0 && !$cible) { flash('error', 'Technicien introuvable.'); redirect_to('admin/technicians.php'); }

    if ($action === 'create' || $action === 'update') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = tech_normalize_email((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 || mb_strlen($phone) > 80) {
            flash('error', 'Nom et e-mail valide requis.');
            redirect_to($back);
        }
        if (tech_email_taken($email, $id)) {
            flash('error', 'Cet e-mail est déjà utilisé par un autre technicien.');
            redirect_to($back);
        }

        if ($action === 'create') {
            $err = tech_password_error((string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
            if ($err !== '') { flash('error', $err); redirect_to('admin/technicians.php'); }
            try {
                db_execute("INSERT INTO technicians (name, email, phone, status, password_hash, must_change_password, updated_at) VALUES (?,?,?,'actif',?,1,NOW())",
                    [$name, $email, $phone, password_hash((string)$_POST['password'], PASSWORD_DEFAULT)]);
            } catch (Throwable $e) {
                flash('error', 'Cet e-mail est déjà utilisé par un autre technicien.');
                redirect_to('admin/technicians.php');
            }
            $newId = db_last_id();
            tech_history_log($newId, 'creation', ['name' => [null, $name], 'email' => [null, $email], 'phone' => [null, $phone], 'status' => [null, 'actif']]);
            admin_log('création', 'technicien', $name);
            flash('success', 'Compte de « '.$name.' » créé. Le technicien devra changer son mot de passe à la première connexion : '.url_for('tech/login.php'));
            redirect_to('admin/technicians.php?edit='.$newId);
        }

        if (!$cible) { flash('error', 'Technicien introuvable.'); redirect_to('admin/technicians.php'); }
        $changes = [];
        foreach (['name' => $name, 'email' => $email, 'phone' => $phone] as $k => $v) {
            if ((string)($cible[$k] ?? '') !== $v) $changes[$k] = [(string)($cible[$k] ?? ''), $v];
        }
        if (!$changes) { flash('success', 'Aucune modification.'); redirect_to($back); }
        try {
            db_execute('UPDATE technicians SET name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?', [$name, $email, $phone, $id]);
        } catch (Throwable $e) {
            flash('error', 'Cet e-mail est déjà utilisé par un autre technicien.');
            redirect_to($back);
        }
        tech_history_log($id, 'modification', $changes);
        admin_log('modification', 'technicien', $name.' — '.implode(', ', array_keys($changes)));
        flash('success', 'Informations de « '.$name.' » enregistrées.');
        redirect_to($back);
    }

    if (!$cible) { flash('error', 'Technicien introuvable.'); redirect_to('admin/technicians.php'); }

    if ($action === 'reset_password') {
        $err = tech_password_error((string)($_POST['password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
        if ($err !== '') { flash('error', $err); redirect_to($back); }
        db_execute('UPDATE technicians SET password_hash = ?, must_change_password = 1, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?',
            [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $id]);
        tech_revoke_sessions($id);
        tech_history_log($id, 'mot_de_passe');
        admin_log('modification', 'technicien', $cible['name'].' — mot de passe réinitialisé');
        flash('success', 'Mot de passe de « '.$cible['name'].' » réinitialisé. Il est déconnecté partout et devra le changer à sa prochaine connexion.');
        redirect_to($back);
    }

    if ($action === 'deactivate' || $action === 'reactivate') {
        $new = $action === 'deactivate' ? 'inactif' : 'actif';
        if ((string)$cible['status'] === $new) redirect_to($back);
        db_execute('UPDATE technicians SET status = ?, updated_at = NOW() WHERE id = ?', [$new, $id]);
        if ($new === 'inactif') tech_revoke_sessions($id, true);
        tech_history_log($id, $action === 'deactivate' ? 'desactivation' : 'reactivation', ['status' => [(string)$cible['status'], $new]]);
        admin_log('modification', 'technicien', $cible['name'].' — '.($new === 'inactif' ? 'désactivé' : 'réactivé'));
        flash('success', $new === 'inactif'
            ? 'Compte de « '.$cible['name'].' » désactivé : il est déconnecté de tous ses appareils.'
            : 'Compte de « '.$cible['name'].' » réactivé.');
        redirect_to($back);
    }

    if ($action === 'delete') {
        if ((string)$cible['status'] !== 'inactif') {
            flash('error', 'Désactivez d\'abord le compte avant de le supprimer.');
            redirect_to($back);
        }
        $liens = tech_linked_count($id);
        if ($liens > 0) {
            flash('error', 'Suppression impossible : des interventions sont liées à ce technicien. Le compte reste désactivé.');
            redirect_to($back);
        }
        tech_revoke_sessions($id, true);
        db_execute('DELETE FROM technicians WHERE id = ?', [$id]);
        tech_history_log($id, 'suppression', ['name' => [(string)$cible['name'], null], 'email' => [(string)$cible['email'], null]]);
        admin_log('suppression', 'technicien', (string)$cible['name']);
        flash('success', 'Compte de « '.$cible['name'].' » supprimé.');
        redirect_to('admin/technicians.php');
    }

    redirect_to('admin/technicians.php');
}

try { $techs = db_fetch_all('SELECT id, name, email, phone, status, must_change_password FROM technicians ORDER BY status = \'actif\' DESC, name'); }
catch (Throwable $e) { $techs = all_technicians(); }
$edit = null;
if (isset($_GET['edit'])) {
    try { $edit = db_fetch('SELECT * FROM technicians WHERE id = ?', [(int)$_GET['edit']]) ?: null; } catch (Throwable $e) {}
}
$linked  = $edit ? tech_linked_count((int)$edit['id']) : 0;
$history = $edit ? tech_history((int)$edit['id']) : [];
$fieldLabels = ['name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'status' => 'Statut'];
$pwHelp = TECH_PASSWORD_MIN.' caractères minimum. Il ne sera plus jamais affiché : transmettez-le vous-même au technicien, qui devra le changer à sa première connexion.';
?>
<div class="admin-page-toolbar">
  <div>
    <div class="admin-breadcrumb">Équipe</div>
    <h1 class="admin-page-title">Techniciens</h1>
    <p class="admin-page-subtitle">
      Accès portail :
      <a href="<?= e(url_for('tech/login.php')) ?>" target="_blank" style="color:#2351c5;font-weight:700;">
        <?= e(url_for('tech/login.php')) ?>
      </a><br>
      Lien de la formation à envoyer (même identifiant, même mot de passe) :
      <a href="<?= e(url_for('tech/formation.php')) ?>" target="_blank" style="color:#2351c5;font-weight:700;">
        <?= e(absolute_url(url_for('tech/formation.php'))) ?>
      </a>
    </p>
  </div>
</div>

<div class="tech-admin-grid">

<!-- Liste techniciens -->
<section class="admin-panel">
  <div class="admin-panel__head"><h2>👷 Équipe (<?= count($techs) ?>)</h2></div>
  <div class="admin-panel__body" style="padding:0;overflow-x:auto;">
    <?php if (empty($techs)): ?>
      <p style="padding:1.5rem;color:#8a9ab8;text-align:center;">Aucun technicien. Créez le premier compte ci-contre.</p>
    <?php else: ?>
    <table class="admin-table" style="font-size:.88rem;">
      <thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Statut</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($techs as $t): $actif = $t['status'] === 'actif'; ?>
        <tr<?= $edit && (int)$edit['id'] === (int)$t['id'] ? ' style="background:#f4f7ff;"' : '' ?>>
          <td><strong><?= e($t['name']) ?></strong>
            <?php if (!empty($t['must_change_password'])): ?><br><span style="font-size:.72rem;color:#9a5b00;">🔑 mot de passe à changer</span><?php endif; ?>
          </td>
          <td style="white-space:nowrap;"><?php if (!empty($t['phone'])): ?><a href="tel:<?= e(preg_replace('/\s+/', '', (string)$t['phone'])) ?>" style="color:#2351c5;"><?= e($t['phone']) ?></a><?php endif; ?></td>
          <td style="font-size:.82rem;color:#5a6a88;"><?= e($t['email']) ?></td>
          <td>
            <span style="padding:.2rem .65rem;border-radius:8px;font-size:.76rem;font-weight:700;background:<?= $actif ? '#e6fff2' : '#fff0f0' ?>;color:<?= $actif ? '#14653a' : '#8c2424' ?>;">
              <?= $actif ? 'Actif' : 'Désactivé' ?>
            </span>
          </td>
          <td style="white-space:nowrap;">
            <a href="?edit=<?= (int)$t['id'] ?>" style="padding:.3rem .7rem;border-radius:8px;background:#edf0ff;color:#1a3baa;font-weight:700;font-size:.8rem;text-decoration:none;display:inline-block;">✏️ Gérer</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</section>

<div class="admin-stack">
<?php if (!$edit): ?>
  <!-- Création -->
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <section class="admin-panel">
      <div class="admin-panel__head"><h2>➕ Nouveau technicien</h2></div>
      <div class="admin-panel__body">
        <div class="admin-form-grid admin-form-grid--2">
          <label class="admin-field"><span>Nom complet *</span><input type="text" name="name" required maxlength="120" placeholder="Prénom Nom"></label>
          <label class="admin-field"><span>Téléphone</span><input type="text" inputmode="tel" name="phone" maxlength="80" placeholder="+33612345678"></label>
        </div>
        <label class="admin-field"><span>E-mail (identifiant de connexion) *</span><input type="email" name="email" required maxlength="190"></label>
        <div class="admin-form-grid admin-form-grid--2">
          <label class="admin-field"><span>Mot de passe provisoire *</span><input type="password" name="password" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password"></label>
          <label class="admin-field"><span>Confirmer *</span><input type="password" name="password_confirm" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password"></label>
        </div>
        <p style="font-size:.8rem;color:#6b7a99;margin:.2rem 0 0;"><?= e($pwHelp) ?></p>
      </div>
    </section>
    <div class="admin-savebar"><button class="admin-btn admin-btn--primary" type="submit">➕ Créer le compte</button></div>
  </form>
<?php else: $actif = $edit['status'] === 'actif'; $eid = (int)$edit['id']; ?>
  <p style="margin:0;"><a href="admin/technicians.php" style="color:#2351c5;">← Créer un nouveau compte</a></p>

  <!-- Informations -->
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= $eid ?>">
    <section class="admin-panel">
      <div class="admin-panel__head">
        <h2>✏️ <?= e((string)$edit['name']) ?></h2>
        <p><?= $actif ? '✅ Compte actif' : '⛔ Compte désactivé' ?><?= !empty($edit['must_change_password']) ? ' · 🔑 doit changer son mot de passe' : '' ?></p>
      </div>
      <div class="admin-panel__body">
        <div class="admin-form-grid admin-form-grid--2">
          <label class="admin-field"><span>Nom complet *</span><input type="text" name="name" value="<?= e((string)$edit['name']) ?>" required maxlength="120"></label>
          <label class="admin-field"><span>Téléphone</span><input type="text" inputmode="tel" name="phone" value="<?= e((string)($edit['phone'] ?? '')) ?>" maxlength="80"></label>
        </div>
        <label class="admin-field"><span>E-mail (identifiant de connexion) *</span><input type="email" name="email" value="<?= e((string)$edit['email']) ?>" required maxlength="190"></label>
      </div>
    </section>
    <div class="admin-savebar"><button class="admin-btn admin-btn--primary" type="submit">💾 Enregistrer</button></div>
  </form>

  <!-- Mot de passe -->
  <form method="post" autocomplete="off" onsubmit="return confirm('Réinitialiser le mot de passe ? Le technicien sera déconnecté de tous ses appareils.');">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="reset_password">
    <input type="hidden" name="id" value="<?= $eid ?>">
    <section class="admin-panel">
      <div class="admin-panel__head"><h2>🔑 Réinitialiser le mot de passe</h2></div>
      <div class="admin-panel__body">
        <div class="admin-form-grid admin-form-grid--2">
          <label class="admin-field"><span>Nouveau mot de passe provisoire</span><input type="password" name="password" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password"></label>
          <label class="admin-field"><span>Confirmer</span><input type="password" name="password_confirm" required minlength="<?= TECH_PASSWORD_MIN ?>" autocomplete="new-password"></label>
        </div>
        <p style="font-size:.8rem;color:#6b7a99;margin:.2rem 0 .8rem;"><?= e($pwHelp) ?></p>
        <button class="admin-btn" type="submit">🔑 Réinitialiser</button>
      </div>
    </section>
  </form>

  <!-- Statut -->
  <section class="admin-panel">
    <div class="admin-panel__head"><h2><?= $actif ? '⛔ Désactiver le compte' : '✅ Réactiver le compte' ?></h2></div>
    <div class="admin-panel__body">
      <?php if ($actif): ?>
        <p style="font-size:.85rem;color:#5a6a88;margin-top:0;">Le technicien ne pourra plus se connecter et sera déconnecté immédiatement de tous ses appareils. Ses interventions et rapports sont conservés.</p>
        <form method="post" onsubmit="return confirm('Désactiver le compte de <?= e(addslashes((string)$edit['name'])) ?> ? Il sera déconnecté de tous ses appareils.');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="deactivate">
          <input type="hidden" name="id" value="<?= $eid ?>">
          <button class="admin-btn" type="submit" style="background:#fff0f0;color:#8c2424;">⛔ Désactiver</button>
        </form>
      <?php else: ?>
        <form method="post" onsubmit="return confirm('Réactiver le compte de <?= e(addslashes((string)$edit['name'])) ?> ?');" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="reactivate">
          <input type="hidden" name="id" value="<?= $eid ?>">
          <button class="admin-btn" type="submit">✅ Réactiver</button>
        </form>
        <?php if ($linked === 0): ?>
          <form method="post" onsubmit="return confirm('Supprimer définitivement le compte de <?= e(addslashes((string)$edit['name'])) ?> ? Cette action est irréversible.');" style="display:inline;margin-left:.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $eid ?>">
            <button class="admin-btn" type="submit" style="background:#fff0f0;color:#8c2424;">🗑️ Supprimer définitivement</button>
          </form>
        <?php else: ?>
          <p style="font-size:.82rem;color:#6b7a99;margin:.7rem 0 0;">Suppression définitive impossible : des interventions sont liées à ce technicien. Le compte reste désactivé et son historique est conservé.</p>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>

  <!-- Historique -->
  <section class="admin-panel">
    <div class="admin-panel__head"><h2>📜 Historique</h2></div>
    <div class="admin-panel__body" style="padding:0;">
      <?php if (!$history): ?>
        <p style="padding:1rem 1.25rem;color:#8a9ab8;margin:0;">Aucune modification enregistrée depuis la mise en place de l'historique.</p>
      <?php else: ?>
      <table class="admin-table" style="font-size:.82rem;">
        <thead><tr><th>Quand</th><th>Qui</th><th>Quoi</th></tr></thead>
        <tbody>
          <?php foreach ($history as $h): $ch = json_decode((string)($h['changes'] ?? ''), true); ?>
          <tr>
            <td style="white-space:nowrap;"><?= e(date('d/m/Y H:i', strtotime((string)$h['created_at']))) ?></td>
            <td><?= e((string)$h['admin_name']) ?></td>
            <td>
              <strong><?= e(tech_history_label((string)$h['action'])) ?></strong>
              <?php if (is_array($ch) && $h['action'] === 'modification'): foreach ($ch as $k => $v): if (!isset($fieldLabels[$k]) || !is_array($v)) continue; ?>
                <br><span style="color:#5a6a88;"><?= e($fieldLabels[$k]) ?> : <?= e((string)($v[0] ?? '') !== '' ? (string)$v[0] : '—') ?> → <?= e((string)($v[1] ?? '') !== '' ? (string)$v[1] : '—') ?></span>
              <?php endforeach; endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>
</div>

</div>
<style>
.tech-admin-grid { display:grid; grid-template-columns:1.2fr 1fr; gap:1.25rem; align-items:start; }
@media (max-width: 960px) { .tech-admin-grid { grid-template-columns:1fr; } }
</style>
<?php require __DIR__ . '/partials/footer.php'; ?>
