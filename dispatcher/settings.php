<?php
declare(strict_types=1);
$pageTitle   = 'Réglages';
$dispSection = 'settings';
$mobileDark  = true;   // sombre automatique sur téléphone
require __DIR__.'/partials/header.php';

$tabs = [
    'notifications' => 'Notifications',
    'claude'        => 'Claude',
    'aide'          => 'Aide (Claude Code)',
    'pennylane'     => 'Pennylane',
    'yousign'       => 'Yousign',
];
if (dispatcher_can_finance($disp)) $tabs['qonto'] = 'Qonto';   // la banque : comptes avec accès aux finances seulement
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? (string)$_GET['tab'] : 'notifications';

$labels = [
    'Technicien' => [
        'notif_tech_push'  => ['Notification sur son téléphone', 'Nouvelle intervention attribuée, nouveau rappel. Le technicien doit avoir installé l\'application et accepté les notifications.'],
        'notif_tech_email' => ['E-mail', 'Même information, par e-mail.'],
        'notif_tech_sms'   => ['SMS', 'Même information, par SMS (payant, via le compte OVH).'],
    ],
    'Client' => [
        'notif_client_email'   => ['E-mail', 'Confirmation de la date et du technicien dès qu\'ils sont fixés.'],
        'notif_client_sms'     => ['SMS', 'Même confirmation par SMS (via le compte OVH).'],
        'notif_client_enroute' => ['« Votre technicien est en route »', 'Envoyé quand le technicien appuie sur « Je pars ».'],
    ],
];

/** Enregistre un secret saisi : vide = inchangé, case « supprimer » = effacé. */
function settings_save_secret(string $name): void
{
    if (!empty($_POST[$name.'_clear'])) { integration_store_secret($name, ''); return; }
    $v = trim((string)($_POST[$name] ?? ''));
    if ($v !== '') integration_store_secret($name, $v);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? 'save');
    $back = 'dispatcher/settings.php?tab='.$tab;

    if ($tab === 'notifications') {
        foreach ($labels as $group) {
            foreach (array_keys($group) as $k) notif_store_setting($k, !empty($_POST[$k]) ? '1' : '0');
        }
        flash('success', 'Réglages des notifications enregistrés.');
    } elseif ($tab === 'aide') {
        if ($action === 'new_token') {
            // Clé montrée une seule fois, juste après sa création ; ensuite « Configurée » seulement.
            $_SESSION['assist_token_once'] = assist_new_token();
            admin_log_safe('réglages', 'nouvelle clé de l\'assistant local', (int)$disp['id'], (string)$disp['name']);
            flash('success', 'Nouvelle clé créée. Copiez-la maintenant sur votre PC : elle ne sera plus affichée.');
        } elseif ($action === 'revoke') {
            set_integration_secret('assist_token', '');
            flash('success', 'Clé supprimée : le PC ne peut plus récupérer les questions.');
        } else {
            set_integration_setting('assist_relay_seconds', (string)max(0, min(900, (int)($_POST['assist_relay_seconds'] ?? 120))));
            set_integration_setting('assist_pc_jobs', !empty($_POST['assist_pc_jobs']) ? '1' : '0');
            flash('success', 'Réglages de l\'aide enregistrés.');
        }
    } elseif ($tab === 'claude') {
        if ($action === 'test') {
            $t = claude_test_connection();
            flash($t['ok'] ? 'success' : 'error', $t['message']);
        } else {
            settings_save_secret('claude_api_key');
            $m = (string)($_POST['claude_model'] ?? '');
            if (array_key_exists($m, claude_models())) notif_store_setting('claude_model', $m);
            admin_log_safe('réglages', 'Claude mis à jour', (int)$disp['id'], (string)$disp['name']);
            flash('success', 'Réglages Claude enregistrés.');
        }
    } elseif ($tab === 'pennylane') {
        if ($action === 'test') {
            $t = pennylane_test_connection();
            flash($t['ok'] ? 'success' : 'error', $t['message']);
            // Détail route par route, affiché une fois après la redirection (aucun secret dedans).
            $_SESSION['pennylane_test_routes'] = ['at' => date('c'), 'simulated' => $t['simulated'] ?? false, 'routes' => $t['routes'] ?? []];
        } elseif ($action === 'sync' && function_exists('pennylane_sync_run')) {
            $r = pennylane_sync_run('manuel');
            flash($r['ok'] ? 'success' : 'error', $r['message']);
        } elseif (in_array($action, ['dup_link', 'dup_ignore'], true)) {
            // Doublon douteux : le dispatcher confirme le lien ou le rejette.
            $dup = db_fetch("SELECT * FROM pennylane_duplicates WHERE id = ? AND status = 'a_verifier'", [(int)($_POST['dup_id'] ?? 0)]);
            if ($dup && $action === 'dup_link') {
                db_execute('UPDATE clients SET pennylane_customer_id = ?, pennylane_synced_at = NOW() WHERE id = ?', [$dup['pennylane_customer_id'], (int)$dup['client_id']]);
                db_execute("UPDATE pennylane_duplicates SET status = 'lie' WHERE id = ?", [(int)$dup['id']]);
                admin_log_safe('pennylane', 'client #'.(int)$dup['client_id'].' lié au client Pennylane '.$dup['pennylane_customer_id'], (int)$disp['id'], (string)$disp['name']);
                flash('success', 'Clients liés.');
            } elseif ($dup) {
                db_execute("UPDATE pennylane_duplicates SET status = 'distinct' WHERE id = ?", [(int)$dup['id']]);
                flash('success', 'Marqués comme clients différents : le client Pennylane sera importé à la prochaine synchronisation complète.');
            }
        } else {
            settings_save_secret('pennylane_api_key');
            set_integration_setting('mode_simulation', !empty($_POST['mode_simulation']) ? '1' : '0');
            set_integration_setting('facture_auto', !empty($_POST['facture_auto']) ? '1' : '0');
            $test = trim((string)($_POST['adresse_test'] ?? ''));
            if ($test !== '' && !filter_var($test, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Adresse de test invalide : elle n\'a pas été enregistrée.');
                redirect_to($back);
            }
            set_integration_setting('adresse_test', $test);
            admin_log_safe('réglages', 'Pennylane mis à jour', (int)$disp['id'], (string)$disp['name']);
            flash('success', 'Réglages Pennylane enregistrés.');
        }
    } elseif ($tab === 'qonto') {
        if ($action === 'test') {
            $t = qonto_test_connection();
            flash($t['ok'] ? 'success' : 'error', $t['message']);
        } else {
            $k = trim((string)($_POST['qonto_api_key'] ?? ''));
            if ($k !== '' && !preg_match('/^[^\s:]+:[^\s:]+$/', $k)) {
                flash('error', 'La clé doit être écrite « identifiant:clé secrète », sans espace. Rien n\'a été enregistré.');
                redirect_to($back);
            }
            settings_save_secret('qonto_api_key');
            set_integration_setting('qonto_depenses_auto', !empty($_POST['qonto_depenses_auto']) ? '1' : '0');
            admin_log_safe('réglages', 'Qonto mis à jour', (int)$disp['id'], (string)$disp['name']);
            flash('success', 'Réglages Qonto enregistrés.');
        }
    } elseif ($tab === 'yousign') {
        if ($action === 'test' && function_exists('yousign_test_connection')) {
            $t = yousign_test_connection();
            flash($t['ok'] ? 'success' : 'error', $t['message']);
        } else {
            settings_save_secret('yousign_api_key');
            settings_save_secret('yousign_webhook_secret');
            notif_store_setting('yousign_sandbox', !empty($_POST['yousign_sandbox']) ? '1' : '0');
            $seuil = (float)str_replace([',', ' '], ['.', ''], (string)($_POST['yousign_quote_threshold'] ?? '500'));
            notif_store_setting('yousign_quote_threshold', (string)max(0, $seuil));
            admin_log_safe('réglages', 'Yousign mis à jour', (int)$disp['id'], (string)$disp['name']);
            flash('success', 'Réglages Yousign enregistrés.');
        }
    }
    redirect_to($back);
}

/** Trace les changements de réglages sensibles (sans jamais la valeur). */
function admin_log_safe(string $what, string $detail, int $actorId, string $actorName): void
{
    integration_log('audit', $what.' : '.$detail, ['dispatcher' => $actorId.' '.$actorName]);
}

$smsReady = global_setting('ovh_app_key') !== '' && global_setting('ovh_service_name') !== '';
if ($tab === 'notifications') {
    try { $devices = db_fetch_all("SELECT t.name, COUNT(p.id) AS n FROM technicians t LEFT JOIN push_subscriptions p ON p.user_type = 'tech' AND p.user_id = t.id WHERE t.status = 'actif' GROUP BY t.id, t.name ORDER BY t.name"); }
    catch (Throwable $e) { push_ensure_table(); $devices = []; }
}

/** Ligne « statut de la clé » + champ de saisie masqué. */
function settings_secret_field(string $name, string $label, string $placeholder, string $help = ''): string
{
    $cur = integration_secret($name);
    $inConfig = is_string(app_config()['secrets'][$name] ?? null) && trim((string)app_config()['secrets'][$name]) !== '';
    $h = '<div class="d-field"><label for="f-'.e($name).'">'.e($label).'</label>';
    if ($cur !== '') {
        // Le secret n'est jamais réaffiché, même partiellement : seulement « configurée ».
        $h .= '<div style="font-size:.84rem;margin-bottom:.35rem;color:var(--d-success);">Configurée'
            . ($inConfig ? ' — définie dans config.local.php' : '').'</div>';
    } else {
        $h .= '<div style="font-size:.84rem;margin-bottom:.35rem;color:var(--d-warning);">Non configurée : mode SIMULATION</div>';
    }
    if (!$inConfig) {
        $h .= '<input type="password" id="f-'.e($name).'" name="'.e($name).'" autocomplete="off" placeholder="'.e($cur !== '' ? 'Laisser vide pour ne pas changer' : $placeholder).'">';
        if ($cur !== '') $h .= '<label style="display:flex;gap:.4rem;align-items:center;margin-top:.4rem;font-weight:400;"><input type="checkbox" name="'.e($name).'_clear" value="1" style="width:auto;"> Supprimer cette clé</label>';
    }
    if ($help !== '') $h .= '<div style="font-size:.8rem;color:var(--d-t2);margin-top:.3rem;">'.$help.'</div>';
    return $h.'</div>';
}
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div>
      <div class="d-topbar-title">Réglages</div>
      <div class="d-topbar-sub">Notifications et services connectés</div>
    </div>
  </div>
</div>

<div class="d-content">
  <nav class="st-tabs" aria-label="Rubriques">
    <?php foreach ($tabs as $k => $l): ?>
      <a href="?tab=<?= e($k) ?>"<?= $k === $tab ? ' class="on" aria-current="page"' : '' ?>><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>
  <style>
  .st-tabs { display: flex; gap: .4rem; overflow-x: auto; margin-bottom: 1.1rem; scrollbar-width: none; } .st-tabs::-webkit-scrollbar { display: none; }
  .st-tabs a { padding: .38rem .85rem; border-radius: 99px; background: rgba(118,118,128,.12); color: var(--d-t1); font-size: .86rem; font-weight: 500; text-decoration: none; white-space: nowrap; }
  .st-tabs a.on { background: #1d1d1f; color: #fff; }
  </style>

<?php if ($tab === 'notifications'): ?>
  <?php if (!$smsReady): ?>
    <div class="d-flash d-flash--error">Aucun compte SMS OVH n'est configuré : les SMS ne partiront pas. Configurez-le dans l'administration (rubrique SMS).</div>
  <?php endif; ?>
  <div class="d-grid-2" style="align-items:start;">
    <form method="post" class="d-card">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <?php foreach ($labels as $group => $items): ?>
        <div class="d-card-head"><div class="d-card-title"><?= e($group) ?></div></div>
        <div class="d-card-body">
          <?php foreach ($items as $k => [$l, $help]): ?>
            <label style="display:flex;gap:.75rem;align-items:flex-start;padding:.45rem 0;cursor:pointer;">
              <input type="checkbox" name="<?= e($k) ?>" value="1" <?= notif_enabled($k) ? 'checked' : '' ?> style="margin-top:.25rem;width:18px;height:18px;accent-color:var(--d-orange);">
              <span><span style="font-weight:600;"><?= e($l) ?></span><br><span style="font-size:.82rem;color:var(--d-t2);"><?= e($help) ?></span></span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <div class="d-card-body" style="border-top:1px solid var(--d-border);">
        <button type="submit" class="d-btn d-btn--primary">Enregistrer</button>
      </div>
    </form>
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Téléphones des techniciens</div></div>
      <div class="d-card-body">
        <?php if (!$devices): ?><div class="d-empty" style="padding:1rem;">Aucun technicien actif.</div><?php endif; ?>
        <?php foreach ($devices as $d): ?>
          <div class="d-info-row">
            <span><?= e($d['name']) ?></span>
            <span class="d-info-value" style="color:<?= (int)$d['n'] > 0 ? 'var(--d-success)' : 'var(--d-t3)' ?>;"><?= (int)$d['n'] > 0 ? 'Notifications actives' : 'Pas encore activées' ?></span>
          </div>
        <?php endforeach; ?>
        <p style="font-size:.82rem;color:var(--d-t2);margin-top:.9rem;">
          Pour les activer, le technicien ouvre son espace sur son téléphone, installe l'application
          (sur iPhone : Partager → « Sur l'écran d'accueil ») puis touche « Activer les notifications ».
        </p>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'aide'):
  $tokOnce = $_SESSION['assist_token_once'] ?? null; unset($_SESSION['assist_token_once']);
  $lastPoll = assist_last_poll();
  $relay = assist_relay_seconds(); ?>
  <div class="d-grid-2" style="align-items:start;">
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Assistant sur votre PC (Claude Code)</div></div>
      <div class="d-card-body" style="font-size:.88rem;line-height:1.6;">
        <p style="margin:0 0 .6rem;"><b>État :</b>
          <?php if ($lastPoll !== null && time() - $lastPoll < 120): ?><span style="color:var(--d-success);font-weight:600;">connecté</span> (dernier passage il y a <?= time() - $lastPoll ?> s)
          <?php elseif ($lastPoll !== null): ?><span style="color:var(--d-warning);font-weight:600;">pas de nouvelles depuis le <?= e(date('d/m à H:i', $lastPoll)) ?></span>
          <?php else: ?><span style="color:var(--d-t3);">jamais connecté</span><?php endif; ?></p>
        <p style="margin:0 0 .6rem;"><b>Clé du PC :</b> <?= integration_secret('assist_token') !== '' ? '<span style="color:var(--d-success);">Configurée</span>' : '<span style="color:var(--d-warning);">Aucune</span>' ?></p>
        <?php if ($tokOnce): ?>
          <div class="d-note-warn" style="margin-bottom:.7rem;">
            <div style="font-weight:600;margin-bottom:.3rem;">Votre nouvelle clé (affichée une seule fois) :</div>
            <input readonly value="<?= e($tokOnce) ?>" onclick="this.select()" style="width:100%;font-family:ui-monospace,monospace;font-size:.8rem;">
            <div style="font-size:.8rem;color:var(--d-t2);margin-top:.3rem;">Collez-la dans le fichier <code>cle.txt</code> du dossier de l'assistant sur votre PC. Ne l'envoyez à personne, ni par message, ni par e-mail.</div>
          </div>
        <?php endif; ?>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
          <form method="post" onsubmit="return <?= integration_secret('assist_token') !== '' ? "confirm('Créer une nouvelle clé ? L\\'ancienne ne fonctionnera plus.')" : 'true' ?>;"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="new_token"><button type="submit" class="d-btn d-btn--primary d-btn--sm"><?= integration_secret('assist_token') !== '' ? 'Créer une nouvelle clé' : 'Créer la clé du PC' ?></button></form>
          <?php if (integration_secret('assist_token') !== ''): ?><form method="post" onsubmit="return confirm('Supprimer la clé ? Le PC ne pourra plus répondre.');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="revoke"><button type="submit" class="d-btn d-btn--sm">Supprimer la clé</button></form><?php endif; ?>
        </div>
        <form method="post" style="margin-top:1rem;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <label for="f-relay" style="font-weight:600;">Relais si le PC ne répond pas</label>
          <select id="f-relay" name="assist_relay_seconds" style="display:block;margin:.3rem 0 .5rem;">
            <?php foreach ([60 => 'après 1 minute', 120 => 'après 2 minutes (conseillé)', 300 => 'après 5 minutes', 0 => 'jamais : le bureau est prévenu après 5 minutes'] as $sec => $lab): ?>
              <option value="<?= $sec ?>" <?= $relay === $sec ? 'selected' : '' ?>><?= e($lab) ?></option>
            <?php endforeach; ?>
          </select>
          <div style="font-size:.8rem;color:var(--d-t2);margin-bottom:.5rem;">Le relais répond avec la clé API Claude (onglet Claude)<?= claude_is_configured() ? '' : ' — <b>aucune clé configurée</b> : sans elle, le bureau est prévenu' ?>.</div>
          <label style="display:flex;gap:.5rem;align-items:flex-start;margin:.2rem 0 .3rem;font-weight:600;">
            <input type="checkbox" name="assist_pc_jobs" value="1" <?= pc_jobs_setting() ? 'checked' : '' ?> style="margin-top:.25rem;">
            <span>Confier aussi au PC la correction et la relecture des rapports</span>
          </label>
          <div style="font-size:.8rem;color:var(--d-t2);margin-bottom:.5rem;">Économise la clé API : le PC reçoit le texte du rapport (sans photos ni coordonnées du client). S'il ne répond pas en 3 minutes, la clé API prend le relais.
            <?php $pcLast = pc_jobs_last_poll(); ?>
            <?= $pcLast !== null && time() - $pcLast < 120 ? '<span style="color:var(--d-success);">Le PC est à jour et prend ces travaux.</span>' : ($lastPoll !== null ? '<b>Le script du PC est ancien</b> : redemandez à votre Claude Code d\'installer la dernière version du LISEZMOI.' : '') ?></div>
          <button type="submit" class="d-btn d-btn--sm">Enregistrer</button>
        </form>
      </div>
    </div>
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Installer l'assistant sur votre PC</div></div>
      <div class="d-card-body" style="font-size:.86rem;line-height:1.6;">
        <ol style="margin:0 0 .6rem 1.1rem;padding:0;">
          <li>Créez la clé du PC (bouton à gauche) et gardez-la sous la main.</li>
          <li>Ouvrez votre Claude Code local et demandez-lui : <i>« Installe l'assistant d'aide EMAE en suivant le fichier outils/aide-locale/LISEZMOI.md du dépôt talaat93/emae15 »</i>.</li>
          <li>Collez la clé dans <code>cle.txt</code> quand il vous le demande, puis laissez la fenêtre ouverte (ou installez le lancement automatique proposé).</li>
          <li>L'état passe à « connecté » ci-contre. Faites un essai depuis une fiche : « Besoin d'aide ? ».</li>
        </ol>
        <p style="margin:.4rem 0 0;"><b>Sécurité :</b> votre PC va chercher les questions sur le site (aucun port à ouvrir chez vous) et Claude Code répond <b>sans aucun outil</b> : il ne peut rien exécuter ni modifier sur votre ordinateur. Les questions ne contiennent ni nom, ni téléphone, ni adresse du client.</p>
        <p style="margin:.4rem 0 0;">Adresse utilisée par le PC : <code><?= e(notif_abs_url('api/assist.php')) ?></code></p>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'claude'): ?>
  <div class="d-grid-2" style="align-items:start;">
    <form method="post" class="d-card">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="d-card-head"><div class="d-card-title">Assistant Claude</div></div>
      <div class="d-card-body">
        <?= settings_secret_field('claude_api_key', 'Clé API Anthropic', 'sk-ant-…', 'Créée sur console.anthropic.com. Elle est aussi utilisée par le chatbot du site.') ?>
        <div class="d-field">
          <label for="f-model">Modèle</label>
          <select id="f-model" name="claude_model">
            <?php foreach (claude_models() as $id => $l): ?><option value="<?= e($id) ?>" <?= claude_model() === $id ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;gap:.5rem;">
          <button type="submit" class="d-btn d-btn--primary">Enregistrer</button>
          <button type="submit" name="action" value="test" class="d-btn">Tester la connexion</button>
        </div>
      </div>
    </form>
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Ce que fait Claude</div></div>
      <div class="d-card-body" style="font-size:.88rem;line-height:1.6;">
        <p>Claude <b>assiste</b>, il ne décide jamais seul :</p>
        <ul style="margin:.5rem 0 .5rem 1.1rem;">
          <li>il guide la qualification des appels (une question à la fois) ;</li>
          <li>il relit les rapports des techniciens et signale les incohérences ;</li>
          <li>il propose les lignes de facture, recalculées ensuite à partir de la grille tarifaire.</li>
        </ul>
        <p>Aucune facture ne part sans votre validation. Sans clé, tout fonctionne en <b>mode simulation</b> (réponses d'exemple) ou avec un questionnaire classique.</p>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'qonto'): ?>
  <div class="d-grid-2" style="align-items:start;">
    <form method="post" class="d-card">
      <?= csrf_field() ?>
      <div class="d-card-head"><div class="d-card-title">Qonto</div></div>
      <div class="d-card-body">
        <?= str_replace(' : mode SIMULATION', '', settings_secret_field('qonto_api_key', 'Clé Qonto', 'identifiant:clé secrète', 'Dans Qonto, partie Intégrations, clé API : copiez l\'identifiant et la clé secrète, séparés par deux-points.')) ?>
        <label style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:1rem;cursor:pointer;">
          <input type="checkbox" name="qonto_depenses_auto" value="1" <?= integration_setting('qonto_depenses_auto', '0') === '1' ? 'checked' : '' ?> style="width:auto;margin-top:.2rem;">
          <span><b>Envoyer les tickets carte tout seuls</b><br><span style="font-size:.82rem;color:var(--d-t2);">Décoché : le bouton « Envoyer dans Qonto » de chaque dépense fait l'envoi un par un, pour essayer.</span></span>
        </label>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
          <button type="submit" class="d-btn d-btn--primary">Enregistrer</button>
          <button type="submit" name="action" value="test" class="d-btn">Tester la connexion</button>
        </div>
      </div>
    </form>
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Ce que fait le site dans Qonto</div></div>
      <div class="d-card-body" style="font-size:.88rem;line-height:1.6;">
        <ul style="margin:0 0 .5rem 1.1rem;">
          <li>Il cherche le paiement carte du même montant, à une date proche.</li>
          <li>S'il n'y en a qu'un sans justificatif, il y ajoute le ticket du technicien.</li>
          <li>Il vérifie que Qonto a bien lu la TVA, et vous prévient sinon.</li>
        </ul>
        <p>Au moindre doute, il n'ajoute rien et la dépense attend dans <a href="<?= e(url_for('dispatcher/depenses.php?vue=qonto')) ?>">Qonto à regarder</a>. Il ne fait <b>aucun virement</b> et ne supprime rien.</p>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'pennylane'): ?>
  <?php $lastSync = json_decode(integration_setting('pennylane_last_sync', ''), true); ?>
  <div class="d-grid-2" style="align-items:start;">
    <form method="post" class="d-card">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="d-card-head"><div class="d-card-title">Pennylane</div></div>
      <div class="d-card-body">
        <?= settings_secret_field('pennylane_api_key', 'Jeton d\'API Pennylane', 'Jeton de l\'entreprise', 'Pennylane → Paramètres → Connectivité → Développeurs → Générer un jeton. Droits nécessaires : clients, produits, factures clients (lecture et écriture), pièces jointes.') ?>
        <?php $simOn = integration_setting('mode_simulation', integration_setting('pennylane_simulation', '0')) === '1'; ?>
        <label style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:1rem;cursor:pointer;">
          <input type="checkbox" name="mode_simulation" value="1" <?= $simOn ? 'checked' : '' ?> style="width:auto;margin-top:.2rem;">
          <span><b>Mode simulation</b><br><span style="font-size:.82rem;color:var(--d-t2);">Aucune requête n'est envoyée à Pennylane ; les données affichées sont fictives et marquées « SIMULATION ». Les relances ne partent pas chez le client. Automatique tant qu'aucun jeton n'est saisi.</span></span>
        </label>
        <label style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:1rem;cursor:pointer;">
          <input type="checkbox" name="facture_auto" value="1" <?= review_invoice_auto() ? 'checked' : '' ?> style="width:auto;margin-top:.2rem;">
          <span><b>Facture automatique</b><br><span style="font-size:.82rem;color:var(--d-t2);">Quand la relecture trouve un rapport complet avec des prestations, le brouillon de facture est préparé tout de suite et envoyé en brouillon dans Pennylane. Décoché : le rapport attend votre validation, avec ou sans facture. Rien n'est jamais envoyé au client sans votre validation.</span></span>
        </label>
        <div class="d-field">
          <label for="f-adresse-test">Adresse de test (mode simulation)</label>
          <input id="f-adresse-test" type="email" name="adresse_test" value="<?= e(integration_setting('adresse_test', '')) ?>" placeholder="vous@exemple.fr">
          <div style="font-size:.8rem;color:var(--d-t2);margin-top:.25rem;">En simulation, les relances sont envoyées à cette adresse au lieu du client. Vide : elles ne partent pas.</div>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
          <button type="submit" class="d-btn d-btn--primary">Enregistrer</button>
          <button type="submit" name="action" value="test" class="d-btn">Tester la connexion</button>
          <?php if (function_exists('pennylane_sync_run')): ?>
            <button type="submit" name="action" value="sync" class="d-btn">Synchroniser maintenant</button>
          <?php endif; ?>
        </div>
      </div>
    </form>
    <div>
    <?php
    $plTok = integration_secret_configured('pennylane_api_key');
    $plSim = pennylane_simulated();
    $plTest = $_SESSION['pennylane_test_routes'] ?? null;
    unset($_SESSION['pennylane_test_routes']);
    ?>
    <div class="d-card" style="margin-bottom:1rem;">
      <div class="d-card-head"><div class="d-card-title">État de la connexion</div></div>
      <div class="d-card-body" style="font-size:.88rem;">
        <div class="d-info-row"><span class="d-info-label">Jeton Pennylane</span><span class="d-info-value" style="color:<?= $plTok ? 'var(--d-success)' : 'var(--d-warning)' ?>;font-weight:600;"><?= $plTok ? 'Configuré' : 'Non configuré' ?></span></div>
        <div class="d-info-row"><span class="d-info-label">Mode simulation</span><span class="d-info-value" style="font-weight:600;color:<?= $plSim ? '#b45309' : 'var(--d-success)' ?>;"><?= $plSim ? 'Activé — aucune requête réelle' : 'Désactivé — données réelles' ?></span></div>
        <?php if ($plTest): ?>
          <div class="d-label" style="margin-top:.8rem;">Test du <?= e(date('d/m/Y H:i', strtotime((string)$plTest['at']))) ?></div>
          <table class="d-table" style="font-size:.84rem;">
            <tbody>
            <?php foreach ($plTest['routes'] as $rt): $col = ['accessible' => '#15803d', 'refusée' => '#b91c1c', 'erreur' => '#b45309', 'simulation' => '#475569'][$rt['etat']] ?? '#475569'; ?>
              <tr><td><?= e((string)$rt['label']) ?><div style="font-size:.74rem;color:var(--d-t3);">GET <?= e((string)$rt['path']) ?></div></td>
                <td style="text-align:right;font-weight:600;color:<?= $col ?>;"><?= e(ucfirst((string)$rt['etat'])) ?><?= $rt['etat'] !== 'simulation' && $rt['http'] ? ' <span style="font-weight:400;color:var(--d-t3);">('.(int)$rt['http'].')</span>' : '' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php if (array_filter($plTest['routes'], static fn($r) => $r['etat'] === 'refusée')): ?>
            <div style="font-size:.8rem;color:var(--d-danger);margin-top:.4rem;">Une route « refusée » signifie qu'il manque le droit correspondant sur le jeton : régénérez-le dans Pennylane en cochant ce droit.</div>
          <?php endif; ?>
        <?php else: ?>
          <div style="font-size:.8rem;color:var(--d-t2);margin-top:.6rem;">« Tester la connexion » vérifie chaque droit du jeton (lecture seule, sans effet sur la comptabilité).</div>
        <?php endif; ?>
      </div>
    </div>
    <?php $plLogs = integration_log_recent('pennylane', 8); if ($plLogs): ?>
    <div class="d-card" style="margin-bottom:1rem;">
      <div class="d-card-head"><div class="d-card-title">Journal récent</div></div>
      <div class="d-card-body" style="font-size:.8rem;">
        <?php foreach ($plLogs as $lg): ?>
          <div style="padding:.25rem 0;border-bottom:1px solid var(--d-border);"><span style="color:var(--d-t3);"><?= e(date('d/m H:i', strtotime((string)$lg['created_at']))) ?></span> <?= e((string)$lg['action']) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <div class="d-card">
      <div class="d-card-head"><div class="d-card-title">Dernière synchronisation</div></div>
      <div class="d-card-body" style="font-size:.88rem;">
        <?php if (!$lastSync): ?>
          <p style="color:var(--d-t2);">Aucune synchronisation pour l'instant.</p>
        <?php else: ?>
          <div class="d-info-row"><span class="d-info-label">Date</span><span class="d-info-value"><?= e(date('d/m/Y H:i', strtotime((string)$lastSync['at']))) ?></span></div>
          <div class="d-info-row"><span class="d-info-label">Résultat</span><span class="d-info-value"><?= e((string)$lastSync['message']) ?></span></div>
        <?php endif; ?>
        <?php
        try {
            $plStats = db_fetch("SELECT (SELECT COUNT(*) FROM clients WHERE pennylane_customer_id IS NOT NULL AND pennylane_customer_id <> '') AS c,
                (SELECT COUNT(*) FROM invoices WHERE pennylane_id IS NOT NULL) AS f, (SELECT COUNT(*) FROM price_grid WHERE pennylane_product_id IS NOT NULL) AS p");
        } catch (Throwable $e) { $plStats = null; }
        if ($plStats): ?>
          <div class="d-info-row"><span class="d-info-label">Clients liés</span><span class="d-info-value"><?= (int)$plStats['c'] ?></span></div>
          <div class="d-info-row"><span class="d-info-label">Factures en cache</span><span class="d-info-value"><?= (int)$plStats['f'] ?></span></div>
          <div class="d-info-row"><span class="d-info-label">Produits de la grille</span><span class="d-info-value"><?= (int)$plStats['p'] ?></span></div>
        <?php endif; ?>
        <p style="color:var(--d-t2);margin-top:.8rem;">La synchronisation automatique tourne toutes les 15 minutes via une tâche cron (voir la documentation d'installation).</p>
      </div>
    </div>
    </div>
  </div>
  <?php try { $dups = db_fetch_all("SELECT d.*, c.lastname, c.firstname, c.phone, c.email, c.city FROM pennylane_duplicates d JOIN clients c ON c.id = d.client_id WHERE d.status = 'a_verifier' ORDER BY d.id LIMIT 50"); } catch (Throwable $e) { $dups = []; } ?>
  <?php if ($dups): ?>
  <div class="d-card" style="margin-top:1.1rem;">
    <div class="d-card-head"><div class="d-card-title">Doublons possibles à vérifier (<?= count($dups) ?>)</div></div>
    <table class="d-table" style="font-size:.86rem;">
      <thead><tr><th>Client EMAE</th><th>Client Pennylane</th><th>Raison</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($dups as $d): $pd = json_decode((string)$d['data'], true) ?: []; ?>
        <tr>
          <td><b><?= e(trim($d['lastname'].' '.$d['firstname'])) ?></b><div style="color:var(--d-t2);"><?= e(implode(' · ', array_filter([(string)$d['phone'], (string)$d['email'], (string)$d['city']]))) ?></div></td>
          <td><b><?= e((string)($pd['name'] ?? '')) ?></b><div style="color:var(--d-t2);"><?= e(implode(' · ', array_filter([(string)($pd['phone'] ?? ''), (string)($pd['email'] ?? ''), (string)($pd['city'] ?? '')]))) ?></div></td>
          <td><?= e((string)$d['reason']) ?></td>
          <td style="white-space:nowrap;">
            <form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="dup_id" value="<?= (int)$d['id'] ?>">
              <button type="submit" name="action" value="dup_link" class="d-btn d-btn--sm d-btn--primary">Même client : lier</button>
              <button type="submit" name="action" value="dup_ignore" class="d-btn d-btn--sm">Clients différents</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

<?php else: ?>
  <form method="post" class="d-card" style="max-width:720px;">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="d-card-head"><div class="d-card-title">Yousign — signature électronique</div></div>
    <div class="d-card-body">
      <?= settings_secret_field('yousign_api_key', 'Clé API Yousign', 'Clé API', 'Yousign → Paramètres → Développeurs → Clés API.') ?>
      <?= settings_secret_field('yousign_webhook_secret', 'Secret du webhook Yousign', 'Secret de signature du webhook', 'Affiché par Yousign à la création du webhook ; il sert à vérifier que les notifications viennent bien de Yousign.') ?>
      <label style="display:flex;gap:.5rem;align-items:flex-start;margin-bottom:1rem;cursor:pointer;">
        <input type="checkbox" name="yousign_sandbox" value="1" <?= integration_setting('yousign_sandbox', '1') === '1' ? 'checked' : '' ?> style="width:auto;margin-top:.2rem;">
        <span><b>Environnement de test (sandbox)</b><br><span style="font-size:.82rem;color:var(--d-t2);">Les signatures n'ont pas de valeur légale. À décocher pour la production, avec une clé de production.</span></span>
      </label>
      <div class="d-field" style="max-width:260px;">
        <label for="f-seuil">Signature à distance obligatoire au-delà de (€ TTC)</label>
        <input id="f-seuil" type="text" inputmode="decimal" name="yousign_quote_threshold" value="<?= e(integration_setting('yousign_quote_threshold', '500')) ?>">
      </div>
      <div style="display:flex;gap:.5rem;">
        <button type="submit" class="d-btn d-btn--primary">Enregistrer</button>
        <?php if (function_exists('yousign_test_connection')): ?>
          <button type="submit" name="action" value="test" class="d-btn">Tester la connexion</button>
        <?php endif; ?>
      </div>
      <div style="margin-top:1rem;padding:.75rem .9rem;background:var(--d-card-2);border-radius:8px;font-size:.84rem;line-height:1.55;">
        <b>Webhook à déclarer dans Yousign</b> (Paramètres → Webhooks) :<br>
        URL : <code><?= e(notif_abs_url('api/yousign_webhook.php')) ?></code><br>
        Événements : toutes les notifications de <i>signature_request</i> (au minimum done, declined, expired, canceled).<br>
        Copiez ensuite le secret affiché par Yousign dans le champ « Secret du webhook » ci-dessus. Sans webhook, la tâche cron relit aussi les devis en attente toutes les 15 minutes.
      </div>
    </div>
  </form>
<?php endif; ?>
</div>
<?php require __DIR__.'/partials/footer.php'; ?>
