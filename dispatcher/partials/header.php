<?php
declare(strict_types=1);
require_once __DIR__.'/../../includes/bootstrap.php';
// Les pages traitent leurs formulaires après avoir inclus cet en-tête, puis
// redirigent : la sortie est mise en tampon pour que la redirection reste possible.
ob_start();
$disp = require_dispatcher_auth();
$dispCurrent = basename($_SERVER['PHP_SELF'] ?? '');
$dispSection = $dispSection ?? '';
function disp_is_active(array $files, string $section = ''): string {
    global $dispCurrent, $dispSection;
    if (in_array($dispCurrent, $files, true)) return 'is-active';
    if ($section !== '' && $dispSection === $section) return 'is-active';
    return '';
}
// Count urgent interventions for badge
try { $urgentCount = (int)(db_fetch("SELECT COUNT(*) AS c FROM interventions WHERE urgency=1 AND status NOT IN (".wf_sql_list(wf_closed()).")")['c']??0); } catch(Throwable $e) { $urgentCount=0; }
// Notifications du dispatcher : fins estimées dépassées vérifiées à chaque page, puis compteur.
try { disp_notif_check_eta(); } catch (Throwable $e) {}
// Risque de retard (avant l'heure, selon le trajet) ; après l'heure, retard_check() prend le relais.
try { disp_notif_check_departures(); } catch (Throwable $e) {}
// Clients « à rappeler » arrivés à l'heure : notification (vérifiée aussi par les tâches automatiques).
try { journal_check_reminders(); } catch (Throwable $e) {}
// Retards du jour (technicien pas parti ou pas arrivé à l'heure) : notification.
try { retard_check(); } catch (Throwable $e) {}
// Travaux confiés au PC du bureau restés sans réponse : relais par l'API après l'affichage de la page.
try {
    if (db_fetch("SELECT id FROM pc_jobs WHERE status IN ('en_attente', 'en_cours') AND created_at < ? LIMIT 1", [date('Y-m-d H:i:s', time() - PC_JOB_DELAY)])) {
        register_shutdown_function(static function (): void {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
            @ignore_user_abort(true);
            try { pc_jobs_process_overdue(1); } catch (Throwable $e) {}
        });
    }
} catch (Throwable $e) {}
$notifCount = disp_notif_unread_count();
try { $waitingCount = (int)(db_fetch("SELECT COUNT(*) AS c FROM interventions WHERE status IN ('nouveau','confirmé')")['c']??0); } catch(Throwable $e) { $waitingCount=0; }
$tasksBadge = dispatcher_pending_tasks_count();

/** Type de client, logement de plus de 2 ans et taux de TVA de la fiche. */
function disp_vat_fields(array $iv, ?array $client): string
{
    $type = (string)($client['client_type'] ?? '');
    $rate = ($iv['vat_rate'] ?? null) !== null && ($iv['vat_rate'] ?? '') !== '' ? (string)(float)$iv['vat_rate'] : '';
    $opt = static fn(string $v, string $l, string $cur) => '<option value="'.e($v).'"'.($v === $cur ? ' selected' : '').'>'.e($l).'</option>';
    return '<div class="d-grid-3">'
        . '<div class="d-field"><label>Type de client</label><select name="client_type">'
        . $opt('', '—', $type).$opt('particulier', 'Particulier', $type).$opt('professionnel', 'Professionnel', $type).'</select></div>'
        . '<div class="d-field"><label>TVA</label><select name="vat_rate">'
        . $opt('', 'Automatique (10 % ou 20 %)', $rate).$opt('10', '10 % — rénovation, logement de plus de 2 ans', $rate).$opt('20', '20 %', $rate).$opt('5.5', '5,5 % — rénovation énergétique', $rate).'</select></div>'
        . '<div class="d-field" style="display:flex;align-items:flex-end;"><label style="display:flex;gap:.5rem;align-items:center;font-weight:500;cursor:pointer;margin:0 0 .6rem;">'
        . '<input type="checkbox" name="housing_over_2y" value="1" style="width:auto;"'.(!empty($iv['housing_over_2y']) ? ' checked' : '').'> Logement de plus de 2 ans (certifié par le client sur le devis ou la facture)</label></div>'
        . '</div><div style="font-size:.78rem;color:var(--d-t2);margin:-.4rem 0 .8rem;">Automatique : 10 % pour un particulier dont le logement a plus de 2 ans, sinon 20 %.</div>';
}

/** Lecture des champs ci-dessus : [champs intervention, type de client]. */
function disp_vat_values(): array
{
    $rate = (string)($_POST['vat_rate'] ?? '');
    $type = in_array($_POST['client_type'] ?? '', ['particulier', 'professionnel'], true) ? (string)$_POST['client_type'] : null;
    return [[
        'housing_over_2y' => !empty($_POST['housing_over_2y']) ? 1 : 0,
        'vat_rate'        => in_array($rate, ['5.5', '10', '20'], true) ? (float)$rate : null,
    ], $type];
}

/** Choix des photos à demander au technicien (cases à cocher + saisie libre). */
function disp_photo_request_field(array $selected): string
{
    // Sans doublon : une même photo listée deux fois dans « Listes prédéfinies » n'apparaît qu'une fois.
    $presets = array_values(array_unique(array_map(static fn($p) => trim((string)$p['label']), get_presets('photo_type'))));
    $others  = array_values(array_diff($selected, $presets));
    $h = '<div class="d-field"><label>Photos à demander au technicien</label><div class="d-chips">';
    foreach ($presets as $p) {
        $h .= '<label class="d-chip"><input type="checkbox" name="photos_required[]" value="'.e($p).'"'.(in_array($p, $selected, true) ? ' checked' : '').'><span>'.e($p).'</span></label>';
    }
    $h .= '</div><input type="text" name="photos_required_other" value="'.e(implode(', ', $others)).'" placeholder="Autres photos, séparées par des virgules (ex. : compteur, plaque chaudière)" style="margin-top:.5rem;">'
        . '<div style="font-size:.78rem;color:var(--d-t2);margin-top:.3rem;">Le technicien ne pourra pas clôturer sans ces photos.</div></div>';
    return $h;
}

/** Lecture du champ ci-dessus : JSON prêt à enregistrer (null si aucune photo demandée). */
function disp_photo_request_value(): ?string
{
    $list = array_map('trim', (array)($_POST['photos_required'] ?? []));
    foreach (explode(',', (string)($_POST['photos_required_other'] ?? '')) as $o) $list[] = trim($o);
    $list = array_values(array_unique(array_filter($list, static fn($v) => $v !== '' && mb_strlen($v) <= 120)));
    return $list ? json_encode($list, JSON_UNESCAPED_UNICODE) : null;
}
?><!DOCTYPE html>
<html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title><?= e($pageTitle ?? 'Dispatcher') ?> — <?= e(company_name()) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset_url('assets/img/dispatch-favicon-32.png')) ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= e(asset_url('assets/img/dispatch-icon-192.png')) ?>">
<link rel="stylesheet" href="<?= e(asset_url('assets/css/dispatcher.css')) ?>">
<?php /* Application à installer (iPhone, Android, ordinateur) et notifications push du bureau. */ ?>
<link rel="manifest" href="<?= e(url_for('dispatcher/manifest.php')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset_url('assets/img/dispatch-apple-touch-icon.png')) ?>">
<meta name="theme-color" content="#16243f">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="EMAE Dispatch">
<script>window.DA_CFG = <?= json_encode(['swUrl' => url_for('dispatcher/sw.js'), 'scope' => url_for('dispatcher/'), 'pushUrl' => url_for('dispatcher/push.php'), 'csrf' => csrf_token()], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset_url('assets/js/disp-app.js')) ?>" defer></script>
<?= $extraHead ?? '' ?>
</head>
<?php
// Recherche dans la liste (assets/js/filtre.js) : une page l'active avec $listFilter = true,
// ou un tableau ['items' => sélecteur des éléments, 'groups' => blocs à masquer s'ils sont vides].
$lf = $listFilter ?? false;
$lfAttr = $lf ? ' data-filtre'.(is_array($lf) && !empty($lf['items']) ? ' data-filtre-items="'.e($lf['items']).'"' : '').(is_array($lf) && !empty($lf['groups']) ? ' data-filtre-groupes="'.e($lf['groups']).'"' : '') : '';
?>
<body class="d-body<?= !empty($mobileDark) ? ' m-sombre' : '' ?>"<?= $lfAttr ?> data-recherche-api="<?= e(url_for('dispatcher/api.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
<div class="da-install" id="da-install" hidden role="dialog" aria-label="Application EMAE Dispatch">
  <div data-kind="push" hidden>
    <b>Soyez prévenu en direct</b>
    <span>Activez les notifications : nouvelle demande, intervention refusée, rapport à valider.</span>
    <div class="da-install-actions"><button type="button" class="da-btn primary" onclick="daEnablePush(this)">Activer</button><button type="button" class="da-btn" onclick="daHideInstall()">Plus tard</button></div>
  </div>
  <div data-kind="android" hidden>
    <b>Installez l'application EMAE Dispatch</b>
    <span>Une icône sur l'écran d'accueil ou le bureau, en plein écran, avec les notifications.</span>
    <div class="da-install-actions"><button type="button" class="da-btn primary" onclick="daInstall()">Installer</button><button type="button" class="da-btn" onclick="daHideInstall()">Plus tard</button></div>
  </div>
  <div data-kind="ios" hidden>
    <b>Installez l'application sur votre iPhone</b>
    <span>Touchez <b>Partager</b> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;vertical-align:-3px" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/></svg> puis <b>Sur l'écran d'accueil</b>. Ouvrez ensuite EMAE Dispatch depuis l'icône pour activer les notifications.</span>
    <div class="da-install-actions"><button type="button" class="da-btn" onclick="daHideInstall()">J'ai compris</button></div>
  </div>
</div>
<style>
.da-install { position:fixed; right:16px; bottom:16px; z-index:1000; width:min(360px, calc(100vw - 32px)); background:rgba(255,255,255,.96); backdrop-filter:saturate(180%) blur(16px); -webkit-backdrop-filter:saturate(180%) blur(16px); border:1px solid #e5e5ea; border-radius:18px; box-shadow:0 12px 40px rgba(0,0,0,.16); padding:1rem 1.1rem; font-size:.88rem; color:#1d1d1f; }
.da-install[hidden], .da-install [hidden] { display:none; }
.da-install b { display:block; font-size:.95rem; margin-bottom:.25rem; }
.da-install span { color:#6e6e73; line-height:1.45; } .da-install span b { display:inline; font-size:inherit; color:#1d1d1f; }
.da-install-actions { display:flex; gap:.5rem; margin-top:.75rem; }
.da-btn { border:none; border-radius:999px; padding:.5rem 1rem; font:inherit; font-weight:600; cursor:pointer; background:#f2f2f7; color:#1d1d1f; }
.da-btn.primary { background:#1d1d1f; color:#fff; }
@media (max-width: 640px) { .da-install { left:16px; right:16px; bottom:calc(16px + env(safe-area-inset-bottom)); width:auto; } }
</style>
<div class="d-shell">
<!-- SIDEBAR -->
<aside class="d-sidebar" id="d-sidebar">
  <div class="d-sidebar-brand">
    <a href="<?= e(url_for('dispatcher/index.php')) ?>"><img src="<?= e(asset_url('assets/img/logo-emae-fonce.png')) ?>" alt="<?= e(company_name()) ?>" class="d-logo"></a>
  </div>
  <div class="d-sidebar-cta">
    <a class="d-btn d-btn--primary" href="<?= e(url_for('dispatcher/qualify.php')) ?>">Qualifier un appel</a>
    <a class="d-btn d-btn--secondary d-btn--sm" style="margin-top:.4rem;" href="<?= e(url_for('dispatcher/intervention_new.php')) ?>">Saisie manuelle</a>
    <button type="button" class="d-search-btn" data-recherche-ouvrir aria-label="Rechercher (⌘K ou Ctrl+K)">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <span>Rechercher…</span><kbd>⌘K</kbd>
    </button>
  </div>
  <nav class="d-nav">
    <a class="d-nav-item <?= disp_is_active(['index.php'],'dashboard') ?>" href="<?= e(url_for('dispatcher/index.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg></span> Aujourd'hui<?php if($urgentCount>0):?><span class="d-nav-badge red" title="Urgences"><?= $urgentCount ?></span><?php endif;?>
    </a>
    <a class="d-nav-item <?= disp_is_active(['notifications.php'],'notifications') ?>" href="<?= e(url_for('dispatcher/notifications.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg></span> Notifications<?php if ($notifCount > 0): ?><span class="d-nav-badge red" title="Non lues"><?= $notifCount ?></span><?php endif; ?>
    </a>
    <a class="d-nav-item <?= disp_is_active(['interventions.php','intervention_view.php','intervention_new.php'],'interventions') ?>" href="<?= e(url_for('dispatcher/interventions.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></svg></span> Interventions<?php if($waitingCount>0):?><span class="d-nav-badge" title="À traiter"><?= $waitingCount ?></span><?php endif;?>
    </a>
    <a class="d-nav-item <?= disp_is_active(['creneaux.php'],'creneaux') ?>" href="<?= e(url_for('dispatcher/creneaux.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4M8.5 15.5l2.5 2.5 4.5-4.5"/></svg></span> Créneaux du site
    </a>
    <a class="d-nav-item <?= disp_is_active(['calendar.php'],'calendar') ?>" href="<?= e(url_for('dispatcher/calendar.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/></svg></span> Planning
    </a>
    <a class="d-nav-item <?= disp_is_active(['map.php'],'map') ?>" href="<?= e(url_for('dispatcher/map.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4 3 6.5v13.5l6-2.5 6 2.5 6-2.5V4l-6 2.5z"/><path d="M9 4v13.5M15 6.5V20"/></svg></span> Carte
    </a>
    <a class="d-nav-item <?= disp_is_active(['clients.php','client_view.php'],'clients') ?>" href="<?= e(url_for('dispatcher/clients.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.3 3.3-5.5 6.5-5.5s5.9 2.2 6.5 5.5"/><path d="M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c1.8.8 3.1 2.7 3.5 5.2"/></svg></span> Clients
    </a>
    <a class="d-nav-item <?= disp_is_active(['tasks.php'],'tasks') ?>" href="<?= e(url_for('dispatcher/tasks.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="m8 12 3 3 5-6"/></svg></span> Tâches<?php if ($tasksBadge > 0): ?><span class="d-nav-badge"><?= $tasksBadge ?></span><?php endif; ?>
    </a>
    <?php try { $invBadge = (int)(db_fetch("SELECT COUNT(*) AS n FROM invoices WHERE status = 'brouillon'")['n'] ?? 0); } catch (Throwable $e) { $invBadge = 0; } ?>
    <a class="d-nav-item <?= disp_is_active(['tableau.php'],'tableau') ?>" href="<?= e(url_for('dispatcher/tableau.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-7"/></svg></span> Tableau de bord
    </a>
    <a class="d-nav-item <?= disp_is_active(['factures.php'],'factures') ?>" href="<?= e(url_for('dispatcher/factures.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h9l4 4v14l-2.5-1.5L14 21l-2.5-1.5L9 21l-2.5-1.5L4 21V5a2 2 0 0 1 2-2z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg></span> Factures<?php if ($invBadge > 0): ?><span class="d-nav-badge" title="À valider"><?= $invBadge ?></span><?php endif; ?>
    </a>
    <?php $expBadge = exp_pending_count(); ?>
    <a class="d-nav-item <?= disp_is_active(['depenses.php'],'depenses') ?>" href="<?= e(url_for('dispatcher/depenses.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-2-1.3L14 21l-2-1.3L10 21l-2-1.3L6 21z"/><path d="M9 8h6M9 12h6"/></svg></span> Dépenses<?php if ($expBadge > 0): ?><span class="d-nav-badge" title="À vérifier"><?= $expBadge ?></span><?php endif; ?>
    </a>
    <?php if (dispatcher_can_finance($disp)): ?>
    <a class="d-nav-item <?= disp_is_active(['finances.php'],'finances') ?>" href="<?= e(url_for('dispatcher/finances.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span> Finances
    </a>
    <a class="d-nav-item <?= disp_is_active(['pilotage.php'],'pilotage') ?>" href="<?= e(url_for('dispatcher/pilotage.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 12 18 6"/><circle cx="12" cy="12" r="1.5"/></svg></span> Pilotage
    </a>
    <?php endif; ?>
    <div class="d-nav-group">Réglages</div>
    <a class="d-nav-item <?= disp_is_active(['techniciens.php'],'techniciens') ?>" href="<?= e(url_for('dispatcher/techniciens.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg></span> Techniciens
    </a>
    <a class="d-nav-item <?= disp_is_active(['stock.php'],'stock') ?>" href="<?= e(url_for('dispatcher/stock.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/></svg></span> Stock véhicules
    </a>
    <a class="d-nav-item <?= disp_is_active(['absences.php'],'absences') ?>" href="<?= e(url_for('dispatcher/absences.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4M9 14l6 5M15 14l-6 5"/></svg></span> Absences et astreintes
    </a>
    <a class="d-nav-item <?= disp_is_active(['tarifs.php'],'tarifs') ?>" href="<?= e(url_for('dispatcher/tarifs.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg></span> Tarifs
    </a>
    <a class="d-nav-item <?= disp_is_active(['sav.php'],'sav') ?>" href="<?= e(url_for('dispatcher/sav.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.2L3.6 17.2a1.9 1.9 0 0 0 2.7 2.7l5.7-5.7a4 4 0 0 0 5.2-5.4l-2.5 2.5-2.3-.4-.4-2.3z"/></svg></span> Fiches SAV
    </a>
    <a class="d-nav-item <?= disp_is_active(['presets.php'],'presets') ?>" href="<?= e(url_for('dispatcher/presets.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></span> Listes prédéfinies
    </a>
    <a class="d-nav-item <?= disp_is_active(['settings.php'],'settings') ?>" href="<?= e(url_for('dispatcher/settings.php')) ?>">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg></span> Réglages
    </a>
    <a class="d-nav-item" href="<?= e(url_for('')) ?>" target="_blank" rel="noopener">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span> Voir le site
    </a>
    <a class="d-nav-item" href="#" id="da-app-link" onclick="if (window.daShowInstall) { daShowInstall(); } return false;">
      <span class="nav-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/></svg></span> Installer l'application
    </a>
  </nav>
  <div class="d-sidebar-user">
    <div class="avatar"><?= e(mb_strtoupper(mb_substr((string)($disp['name']??'?'),0,1,'UTF-8'),'UTF-8')) ?></div>
    <div>
      <div class="user-name"><?= e($disp['name']) ?></div>
      <div class="user-role">Dispatcher</div>
    </div>
    <a class="user-out" href="<?= e(url_for('dispatcher/logout.php')) ?>" title="Déconnexion" aria-label="Déconnexion"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></a>
  </div>
</aside>
<?php
// ── Application sur téléphone : barre d'onglets en bas (façon iPhone) et feuille « Plus ». ──
$mIco = static fn(string $d): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
$mTabs = [
    ['index.php', 'dashboard', 'Accueil', '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>', 0],
    ['qualify.php', 'qualify', 'Demandes', '<path d="M4 13h4l2 3h4l2-3h4"/><path d="M5.5 5h13L21 13v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"/>', $waitingCount],
    ['jour.php', 'calendar', 'Planning', '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/>', 0],
    ['techniciens.php', 'techniciens', 'Équipe', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.4 3.4-5.5 6.5-5.5s5.7 2.1 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18.5 14.8c1.6.8 2.7 2.6 3 5.2"/>', 0],
];
$mMore = [
    ['interventions.php', 'Interventions', '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>'],
    ['intervention_new.php', 'Saisie manuelle', '<path d="M12 5v14M5 12h14"/>'],
    ['creneaux.php', 'Créneaux du site', '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4M8.5 15.5l2.5 2.5 4.5-4.5"/>'],
    ['notifications.php', 'Notifications'.($notifCount ? ' ('.$notifCount.')' : ''), '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>'],
    ['tableau.php', 'Tableau de bord', '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-7"/>'],
    ['map.php', 'Carte', '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2z"/><path d="M9 4v14M15 6v14"/>'],
    ['clients.php', 'Clients', '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.3-6 8-6s7 2 8 6"/>'],
    ['tasks.php', 'Tâches'.($tasksBadge ? ' ('.$tasksBadge.')' : ''), '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="m8 12 3 3 5-6"/>'],
    ['factures.php', 'Factures', '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/>'],
    ['depenses.php', 'Dépenses'.($expBadge ? ' ('.$expBadge.')' : ''), '<path d="M6 3h12v18l-2-1.3L14 21l-2-1.3L10 21l-2-1.3L6 21z"/><path d="M9 8h6M9 12h6"/>'],
    ['absences.php', 'Absences et astreintes', '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4M9 14l6 5M15 14l-6 5"/>'],
    ['tarifs.php', 'Tarifs', '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
    ['stock.php', 'Stock véhicules', '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>'],
    ['sav.php', 'Fiches SAV', '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>'],
    ['presets.php', 'Listes prédéfinies', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 4.6V4.5a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>'],
    ['settings.php', 'Réglages', '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>'],
];
if (dispatcher_can_finance($disp)) array_splice($mMore, 9, 0, [['finances.php', 'Finances', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'], ['pilotage.php', 'Pilotage', '<path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 12 18 6"/>']]);
?>
<nav class="m-tabbar" aria-label="Navigation principale">
  <?php foreach ($mTabs as [$mf, $ms, $ml, $mi, $mb]): $on = disp_is_active([$mf], $ms) !== ''; ?>
    <a class="m-tab<?= $on ? ' on' : '' ?>" href="<?= e(url_for('dispatcher/'.$mf)) ?>"<?= $on ? ' aria-current="page"' : '' ?>>
      <span class="m-tab-ico"><?= $mIco($mi) ?><?php if ($mb): ?><b class="m-tab-badge"><?= (int)$mb ?></b><?php endif; ?></span><span class="m-tab-l"><?= e($ml) ?></span>
    </a>
  <?php endforeach; ?>
  <button type="button" class="m-tab" onclick="document.getElementById('m-more').hidden = false;" aria-haspopup="dialog">
    <span class="m-tab-ico"><?= $mIco('<path d="M4 7h16M4 12h16M4 17h16"/>') ?><?php if ($notifCount): ?><b class="m-tab-badge"><?= (int)$notifCount ?></b><?php endif; ?></span><span class="m-tab-l">Plus</span>
  </button>
</nav>
<div class="m-more" id="m-more" hidden role="dialog" aria-label="Plus" onclick="if (event.target === this) this.hidden = true;">
  <div class="m-sheet">
    <div class="m-sheet-grab" aria-hidden="true"></div>
    <div class="m-sheet-user"><span class="m-av"><?= e(mb_strtoupper(mb_substr((string)($disp['name'] ?? '?'), 0, 1, 'UTF-8'), 'UTF-8')) ?></span><span><b><?= e((string)($disp['name'] ?? '')) ?></b><small>Dispatcher</small></span>
      <button type="button" class="m-sheet-x" onclick="document.getElementById('m-more').hidden = true;" aria-label="Fermer">✕</button></div>
    <button type="button" class="m-search" data-recherche-ouvrir onclick="document.getElementById('m-more').hidden = true;">
      <?= $mIco('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>') ?><span>Client, téléphone, adresse, n° d'intervention…</span>
    </button>
    <div class="m-group">
      <?php foreach ($mMore as [$mf, $ml, $mi]): ?>
        <a href="<?= e(url_for('dispatcher/'.$mf)) ?>"><span class="m-gi"><?= $mIco($mi) ?></span><span><?= e($ml) ?></span><span class="m-chev" aria-hidden="true">›</span></a>
      <?php endforeach; ?>
    </div>
    <div class="m-group">
      <a href="#" onclick="document.getElementById('m-more').hidden = true; if (window.daShowInstall) daShowInstall(); return false;"><span class="m-gi"><?= $mIco('<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>') ?></span><span>Installer l'application</span><span class="m-chev" aria-hidden="true">›</span></a>
      <a href="<?= e(url_for('')) ?>" target="_blank" rel="noopener"><span class="m-gi"><?= $mIco('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>') ?></span><span>Voir le site</span><span class="m-chev" aria-hidden="true">›</span></a>
      <a href="<?= e(url_for('dispatcher/logout.php')) ?>" class="m-danger"><span class="m-gi"><?= $mIco('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?></span><span>Déconnexion</span></a>
    </div>
  </div>
</div>
<!-- MAIN -->
<div class="d-main">
<?php if($m=flash('success')):?><div class="d-flash d-flash--success" style="margin:1rem 1.75rem 0;"><?=e($m)?></div><?php endif;?>
<?php if($m=flash('error')):?><div class="d-flash d-flash--error" style="margin:1rem 1.75rem 0;"><?=e($m)?></div><?php endif;?>
