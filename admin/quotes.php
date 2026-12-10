<?php
$adminSection = 'quotes'; require __DIR__ . '/partials/header.php';
// Demandes indésirables (liens d'hameçonnage) : tri des anciennes et récupération d'une erreur.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['act'] ?? '') === 'spam_scan') {
        $n = 0;
        foreach (all_quotes() as $q) {
            if ((string)$q['status'] !== 'nouveau' || ($why = quote_spam_reason($q)) === '') continue;
            quote_mark_spam((int)$q['id'], $why); $n++;
        }
        flash('success', $n ? $n.' demande(s) suspecte(s) mise(s) de côté. Vous pouvez les récupérer plus bas.' : 'Aucune demande suspecte parmi les nouvelles demandes.');
    }
    if (($_POST['act'] ?? '') === 'spam_restore' && ($id = (int)($_POST['id'] ?? 0)) > 0) {
        db_execute("UPDATE quotes SET status = 'nouveau', archived = 0, notes_admin = NULL WHERE id = ? AND status = 'spam'", [$id]);
        flash('success', 'Demande remise dans la liste.');
    }
    if (($_POST['act'] ?? '') === 'spam_purge') {
        db_execute("DELETE FROM quotes WHERE status = 'spam' AND created_at < ?", [date('Y-m-d H:i:s', time() - 30 * 86400)]);
        flash('success', 'Demandes indésirables de plus de 30 jours supprimées.');
    }
    redirect_to('admin/quotes.php#indesirables');
}
$quotes = all_quotes();
require_once __DIR__ . '/../includes/stats.php';
$suspects = count(array_filter($quotes, static fn(array $q): bool => (string)$q['status'] === 'nouveau' && quote_spam_reason($q) !== ''));
try { $spams = db_fetch_all("SELECT * FROM quotes WHERE status = 'spam' ORDER BY id DESC LIMIT 100"); } catch (Throwable $e) { $spams = []; }
$csrf = '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">';
?><div class="admin-page-toolbar"><div><div class="admin-breadcrumb">Contenus</div><h1 class="admin-page-title">Demandes de devis et de rappel</h1><p class="admin-page-subtitle">Toutes les demandes envoyées depuis le front.</p></div>
<form method="get" action="<?= e(url_for('admin/quotes_export.php')) ?>" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;">
  <select name="type" style="padding:.45rem .6rem;border:1px solid #d6dcea;border-radius:8px;" aria-label="Type de demande"><option value="">Toutes les demandes</option><option value="devis">Devis</option><option value="rappel">Rappels</option><option value="rdv">Rendez-vous</option><option value="entretien">Entretien</option></select>
  <select name="j" style="padding:.45rem .6rem;border:1px solid #d6dcea;border-radius:8px;" aria-label="Période"><option value="0">Depuis le début</option><option value="7">7 derniers jours</option><option value="30">30 derniers jours</option><option value="90">3 derniers mois</option><option value="365">12 derniers mois</option></select>
  <label style="font-size:.85rem;white-space:nowrap;"><input type="checkbox" name="archives" value="1"> avec les archivées</label>
  <button type="submit" class="admin-btn admin-btn--primary">⬇ Télécharger en CSV</button>
</form></div>
<?php if ($suspects): ?><div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem;display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
  <span>⚠️ <strong><?= $suspects ?> demande(s) suspecte(s)</strong> (lien web dans le nom ou le message, probablement de l'hameçonnage). N'ouvrez pas ces liens.</span>
  <form method="post"><?= $csrf ?><button class="admin-btn admin-btn--primary" name="act" value="spam_scan" type="submit">Mettre de côté</button></form>
</div><?php endif; ?>
<section class="admin-panel"><div class="admin-panel__head"><h2>Demandes reçues</h2></div><div class="admin-panel__body admin-table-wrap"><table class="admin-table"><thead><tr><th>Date</th><th>Type</th><th>Origine</th><th>Nom</th><th>Téléphone</th><th>Email</th><th>Ville</th><th>Service</th><th>Urgence</th><th>Message</th><th>Photos</th></tr></thead><tbody><?php foreach ($quotes as $quote): ?><tr><td><?= e((string) $quote['created_at']) ?></td><td><?= quote_type_badge($quote) ?></td><td style="font-size:.82rem;color:#445;"><?php $jr = journey_of($quote); echo $jr ? e((string)$jr['src']).'<br><span style="color:#8a9ab8;">arrivé à '.e(date('H:i', (int)$jr['t0'])).', '.e(journey_duration(max(0, (int)(end($jr['ev'])[0] ?? 0) - (int)$jr['t0']))).' avant</span>' : '<span style="color:#bbb;">—</span>'; ?></td><td><a href="<?= e(url_for('admin/dossier.php?id='.(int)$quote['id'])) ?>" style="color:#2351c5;font-weight:700;"><?= e($quote['full_name']) ?></a></td><td><?= e($quote['phone']) ?></td><td><?= e((string) $quote['email']) ?></td><td><?= e((string) $quote['city']) ?></td><td><?= e((string) $quote['service_type']) ?></td><td><?= e((string) $quote['urgency']) ?></td><td><?= e($quote['message']) ?></td><td style="white-space:nowrap;"><?= ($n = count(quote_client_photos($quote))) ? '📷 '.$n : '' ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="admin-panel" id="indesirables">
  <div class="admin-panel__head"><h2>🚫 Demandes indésirables bloquées (<?= count($spams) ?>)</h2>
    <p>Envoyées par des robots : lien web dans le nom ou le message, ou formulaire rempli en moins de 2 secondes. Aucun mail ni SMS n'est parti. N'ouvrez pas les liens. Une vraie demande bloquée par erreur ? Cliquez sur « Ce n'est pas du spam ».</p></div>
  <div class="admin-panel__body admin-table-wrap">
  <?php if (!$spams): ?><p style="color:#888;">Aucune pour le moment.</p><?php else: ?>
    <details><summary style="cursor:pointer;font-weight:700;margin-bottom:.6rem;">Afficher la liste</summary>
    <table class="admin-table"><thead><tr><th>Date</th><th>Nom</th><th>Téléphone</th><th>Email</th><th>Message</th><th>Raison</th><th></th></tr></thead><tbody>
    <?php foreach ($spams as $sp): ?><tr>
      <td style="white-space:nowrap;"><?= e(date('d/m/Y H:i', strtotime((string)$sp['created_at']))) ?></td><td><?= e(mb_strimwidth((string)$sp['full_name'], 0, 60, '…')) ?></td><td><?= e((string)$sp['phone']) ?></td><td><?= e((string)$sp['email']) ?></td>
      <td><?= e(mb_strimwidth((string)$sp['message'], 0, 120, '…')) ?></td><td style="color:#991b1b;font-size:.85rem;"><?= e((string)preg_replace('/^Bloquée automatiquement \([^)]*\) : /', '', (string)($sp['notes_admin'] ?? ''))) ?></td>
      <td><form method="post"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$sp['id'] ?>"><button class="admin-btn admin-btn--secondary" name="act" value="spam_restore" type="submit">Ce n'est pas du spam</button></form></td>
    </tr><?php endforeach; ?>
    </tbody></table>
    <form method="post" style="margin-top:.8rem;"><?= $csrf ?><button class="admin-btn admin-btn--secondary" name="act" value="spam_purge" type="submit" onclick="return confirm('Supprimer définitivement les demandes indésirables de plus de 30 jours ?');">🗑 Supprimer celles de plus de 30 jours</button></form>
    </details>
  <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>