<?php
declare(strict_types=1);
/**
 * Stock des véhicules (includes/vehicle_stock.php) :
 *  - « Par technicien » : quantités et minimums de son véhicule, réassort, inventaire, mouvements ;
 *  - « Catalogue » : les articles suivis (nom = celui choisi par le technicien dans son rapport).
 */
$pageTitle   = 'Stock des véhicules';
$dispSection = 'stock';
$mobileDark  = true;
require __DIR__.'/partials/header.php';
stock_tables();

$num = static function (mixed $v): ?float { $v = trim(str_replace([',', ' '], ['.', ''], (string)$v)); return $v === '' ? null : (float)$v; };
$actor = 'bureau : '.(string)($disp['name'] ?? 'dispatcher');
$techs = [];
try { $techs = db_fetch_all("SELECT id, name FROM technicians WHERE status = 'actif' ORDER BY name"); } catch (Throwable $e) {}
$tab = ($_GET['vue'] ?? '') === 'catalogue' ? 'catalogue' : 'tech';
$techId = (int)($_GET['tech'] ?? ($techs[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'item_save') {
        $id = (int)($_POST['id'] ?? 0);
        $name = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($_POST['name'] ?? ''))), 0, 190);
        if ($name === '') { flash('error', 'Le nom est obligatoire.'); redirect_to('dispatcher/stock.php?vue=catalogue'); }
        $vals = [$name, mb_substr(trim((string)($_POST['ref'] ?? '')), 0, 80) ?: null, in_array($_POST['unit'] ?? '', ['pièce', 'm', 'ml', 'kg', 'L', 'boîte'], true) ? (string)$_POST['unit'] : 'pièce',
                 mb_substr(trim((string)($_POST['category'] ?? '')), 0, 40) ?: null, $num($_POST['cost_ht'] ?? ''), max(0.0, (float)$num($_POST['default_min'] ?? '0')), !empty($_POST['active']) || !$id ? 1 : 0];
        if ($id > 0) db_execute('UPDATE stock_items SET name = ?, ref = ?, unit = ?, category = ?, cost_ht = ?, default_min = ?, active = ? WHERE id = ?', array_merge($vals, [$id]));
        else db_execute('INSERT INTO stock_items (name, ref, unit, category, cost_ht, default_min, active) VALUES (?,?,?,?,?,?,?)', $vals);
        flash('success', $id ? 'Article enregistré.' : 'Article ajouté : vous pouvez le mettre dans les véhicules (onglet Par technicien).');
        redirect_to('dispatcher/stock.php?vue=catalogue');
    }
    if ($action === 'tech_save' && $techId > 0) {
        $n = 0;
        $ids = array_unique(array_map('intval', array_merge(array_keys((array)($_POST['qty'] ?? [])), array_keys((array)($_POST['min'] ?? [])), array_keys((array)($_POST['add'] ?? [])))));
        foreach ($ids as $itemId) {
            if ($itemId <= 0) continue;
            $add = $num($_POST['add'][$itemId] ?? '');
            $q = $num($_POST['qty'][$itemId] ?? ''); $min = $num($_POST['min'][$itemId] ?? '');
            $cur = db_fetch('SELECT qty, min_qty FROM vehicle_stock WHERE technician_id = ? AND item_id = ?', [$techId, $itemId]);
            if ($add !== null && $add > 0) { stock_adjust($techId, $itemId, $add, 'reassort', null, $actor); $n++; continue; }
            if ($q === null && $min === null) continue;
            $curQ = (float)($cur['qty'] ?? 0); $curM = isset($cur['min_qty']) ? (float)$cur['min_qty'] : null;
            $newQ = $q ?? $curQ;
            $minChanged = ($min === null) !== ($curM === null) || ($min !== null && abs($min - (float)$curM) > 0.001);
            if (!$cur || abs($newQ - $curQ) > 0.001 || $minChanged) { stock_set($techId, $itemId, $newQ, $min, $actor); $n++; }
        }
        flash('success', $n ? $n.' ligne(s) mise(s) à jour.' : 'Rien n\'a changé.');
        redirect_to('dispatcher/stock.php?tech='.$techId);
    }
    redirect_to('dispatcher/stock.php');
}

$fmt = static fn(?float $q) => $q === null ? '' : rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ',');
// Alertes : articles bas ou vides, tous techniciens.
$alerts = [];
foreach ($techs as $t) foreach (stock_low((int)$t['id']) as $r) $alerts[] = ['tech' => $t, 'r' => $r];
$items = stock_items_all(false);
?>
<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;min-width:0;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div><div class="d-topbar-title">Stock des véhicules</div><div class="d-topbar-sub">Retiré tout seul quand un technicien rend son rapport</div></div>
  </div>
</div>
<div class="d-content">
  <?php if ($m = flash('success')): ?><div class="d-flash"><?= e($m) ?></div><?php endif; ?>
  <?php if ($m = flash('error')): ?><div class="d-flash" style="background:#fef2f2;border-color:#fecaca;color:#991b1b;"><?= e($m) ?></div><?php endif; ?>
  <div class="sk-pills">
    <a class="sk-pill <?= $tab === 'tech' ? 'on' : '' ?>" href="<?= e(url_for('dispatcher/stock.php')) ?>">Par technicien</a>
    <a class="sk-pill <?= $tab === 'catalogue' ? 'on' : '' ?>" href="<?= e(url_for('dispatcher/stock.php?vue=catalogue')) ?>">Catalogue (<?= count($items) ?>)</a>
  </div>

<?php if ($tab === 'catalogue'): ?>
  <section class="d-card">
    <div class="d-card-head"><div class="d-card-title">Articles suivis</div></div>
    <div class="d-card-body sk-help">Le nom doit être celui que le technicien choisit dans son rapport (liste du matériel) : c'est ainsi que l'article est retiré de son véhicule. Les articles du véhicule apparaissent aussi en tête de sa liste, dans « Dans mon véhicule ».</div>
    <div style="overflow-x:auto;"><table class="d-table sk-table">
      <thead><tr><th>Nom</th><th>Réf.</th><th>Unité</th><th>Métier</th><th>Coût HT</th><th>Minimum</th><th>Actif</th><th></th></tr></thead>
      <tbody>
      <?php foreach (array_merge($items, [['id' => 0, 'name' => '', 'ref' => '', 'unit' => 'pièce', 'category' => '', 'cost_ht' => null, 'default_min' => 0, 'active' => 1]]) as $it): $fid = 'it'.(int)$it['id']; ?>
        <tr<?= (int)$it['active'] ? '' : ' style="opacity:.55"' ?>>
          <td><form id="<?= $fid ?>" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="item_save"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"></form>
            <input class="d-input" form="<?= $fid ?>" name="name" value="<?= e((string)$it['name']) ?>" placeholder="<?= $it['id'] ? '' : 'Nouvel article (ex. Sonde extérieure)' ?>" style="min-width:14rem"></td>
          <td><input class="d-input" form="<?= $fid ?>" name="ref" value="<?= e((string)$it['ref']) ?>" style="width:7rem"></td>
          <td><select class="d-input" form="<?= $fid ?>" name="unit"><?php foreach (['pièce', 'm', 'ml', 'kg', 'L', 'boîte'] as $u): ?><option <?= $u === $it['unit'] ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></td>
          <td><select class="d-input" form="<?= $fid ?>" name="category"><option value="">—</option><?php foreach (intervention_category_config() as $ck => $cc): ?><option value="<?= e($ck) ?>" <?= $ck === ($it['category'] ?? '') ? 'selected' : '' ?>><?= e($cc['label']) ?></option><?php endforeach; ?></select></td>
          <td><input class="d-input" form="<?= $fid ?>" name="cost_ht" value="<?= e($fmt($it['cost_ht'] !== null ? (float)$it['cost_ht'] : null)) ?>" style="width:5.5rem" inputmode="decimal"></td>
          <td><input class="d-input" form="<?= $fid ?>" name="default_min" value="<?= e($fmt((float)$it['default_min'])) ?>" style="width:4.5rem" inputmode="decimal"></td>
          <td><?php if ($it['id']): ?><input type="checkbox" form="<?= $fid ?>" name="active" value="1" <?= (int)$it['active'] ? 'checked' : '' ?>><?php endif; ?></td>
          <td><button class="d-btn d-btn--sm <?= $it['id'] ? '' : 'd-btn--primary' ?>" form="<?= $fid ?>"><?= $it['id'] ? 'Enregistrer' : 'Ajouter' ?></button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

<?php else: ?>
  <?php if ($alerts): ?>
  <section class="d-card sk-alerts">
    <div class="d-card-head"><div class="d-card-title">À réapprovisionner (<?= count($alerts) ?>)</div></div>
    <div class="d-card-body">
      <?php foreach ($alerts as $a): ?><a class="sk-chip <?= e($a['r']['level']) ?>" href="<?= e(url_for('dispatcher/stock.php?tech='.(int)$a['tech']['id'])) ?>"><?= e((string)$a['tech']['name']) ?> · <?= e((string)$a['r']['name']) ?> : <?= e($fmt($a['r']['qty'])) ?></a><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
  <?php if (!$items): ?>
    <section class="d-card"><div class="d-card-body">Commencez par saisir les articles suivis dans l'onglet <a href="<?= e(url_for('dispatcher/stock.php?vue=catalogue')) ?>">Catalogue</a>.</div></section>
  <?php elseif (!$techs): ?>
    <section class="d-card"><div class="d-card-body">Aucun technicien actif.</div></section>
  <?php else: $rows = stock_for_tech($techId); ?>
  <div class="sk-pills sk-techs"><?php foreach ($techs as $t): ?><a class="sk-pill <?= (int)$t['id'] === $techId ? 'on' : '' ?>" href="<?= e(url_for('dispatcher/stock.php?tech='.(int)$t['id'])) ?>"><?= e((string)$t['name']) ?></a><?php endforeach; ?></div>
  <form method="post" class="d-card">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="tech_save">
    <div class="d-card-head"><div class="d-card-title">Véhicule de <?= e((string)(array_column($techs, 'name', 'id')[$techId] ?? '')) ?></div><button class="d-btn d-btn--primary d-btn--sm">Enregistrer</button></div>
    <div class="d-card-body sk-help">« Réassort » ajoute à la quantité (ce que vous lui donnez). « Quantité » fixe le stock réel (inventaire). Le minimum déclenche l'alerte.</div>
    <div style="overflow-x:auto;"><table class="d-table sk-table">
      <thead><tr><th>Article</th><th>État</th><th class="r">Quantité</th><th class="r">Minimum</th><th class="r">Réassort +</th><th class="r">Valeur</th></tr></thead>
      <tbody>
      <?php $val = 0.0; foreach ($rows as $r): $v = $r['cost_ht'] !== null ? $r['qty'] * (float)$r['cost_ht'] : null; $val += (float)$v; ?>
        <tr>
          <td><b><?= e((string)$r['name']) ?></b><?= (string)$r['ref'] !== '' ? ' <span class="sk-muted">'.e((string)$r['ref']).'</span>' : '' ?></td>
          <td><?= (int)$r['in_vehicle'] || (float)$r['min_qty'] > 0 ? ['vide' => '<span class="sk-st vide">Vide</span>', 'bas' => '<span class="sk-st bas">Bas</span>', 'ok' => '<span class="sk-st ok">OK</span>'][$r['level']] : '<span class="sk-muted">non suivi</span>' ?></td>
          <td class="r"><input class="d-input sk-n" name="qty[<?= (int)$r['item_id'] ?>]" value="<?= (int)$r['in_vehicle'] ? e($fmt($r['qty'])) : '' ?>" inputmode="decimal"> <span class="sk-muted"><?= e((string)$r['unit']) ?></span></td>
          <td class="r"><input class="d-input sk-n" name="min[<?= (int)$r['item_id'] ?>]" value="<?= e($fmt($r['min_qty'])) ?>" inputmode="decimal"></td>
          <td class="r"><input class="d-input sk-n" name="add[<?= (int)$r['item_id'] ?>]" value="" placeholder="+" inputmode="decimal"></td>
          <td class="r sk-muted"><?= $v !== null ? e(money_fr($v)) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="5" class="r sk-muted">Valeur du stock (au coût d'achat)</td><td class="r"><b><?= e(money_fr($val)) ?></b></td></tr></tfoot>
    </table></div>
  </form>
  <?php
  try { $moves = db_fetch_all('SELECT m.*, i.name, i.unit, iv.ref FROM stock_moves m JOIN stock_items i ON i.id = m.item_id LEFT JOIN interventions iv ON iv.id = m.intervention_id WHERE m.technician_id = ? ORDER BY m.id DESC LIMIT 30', [$techId]); } catch (Throwable $e) { $moves = []; }
  if ($moves): ?>
  <section class="d-card">
    <div class="d-card-head"><div class="d-card-title">Derniers mouvements</div></div>
    <div style="overflow-x:auto;"><table class="d-table sk-table"><tbody>
      <?php foreach ($moves as $mv): ?>
        <tr><td class="sk-muted" style="white-space:nowrap"><?= e(date('d/m H:i', strtotime((string)$mv['created_at']))) ?></td><td><?= e((string)$mv['name']) ?></td>
          <td class="r" style="color:<?= (float)$mv['delta'] < 0 ? '#b91c1c' : '#15803d' ?>;font-weight:600"><?= (float)$mv['delta'] > 0 ? '+' : '' ?><?= e($fmt((float)$mv['delta'])) ?> <?= e((string)$mv['unit']) ?></td>
          <td><?= e(stock_reasons()[$mv['reason']] ?? (string)$mv['reason']) ?><?= $mv['intervention_id'] ? ' · <a href="'.e(url_for('dispatcher/intervention_view.php?id='.(int)$mv['intervention_id'])).'">'.e((string)($mv['ref'] ?: '#'.$mv['intervention_id'])).'</a>' : '' ?></td>
          <td class="sk-muted"><?= e((string)$mv['actor']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </section>
  <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</div>
<style>
.sk-pills { display:flex; gap:.4rem; overflow-x:auto; margin-bottom:.9rem; scrollbar-width:none; }
.sk-pill { white-space:nowrap; padding:.3rem .8rem; border-radius:999px; font-size:.84rem; text-decoration:none; color:var(--d-t2); background:var(--d-card-2, #f1f5f9); }
.sk-pill.on { background:var(--d-t1, #111827); color:var(--d-card, #fff); }
.sk-help { font-size:.82rem; color:var(--d-t2); }
.sk-table td.r, .sk-table th.r { text-align:right; white-space:nowrap; }
.sk-n { width:4.6rem; text-align:right; }
.sk-muted { color:var(--d-t3); font-size:.78rem; }
.sk-st { font-size:.72rem; font-weight:700; border-radius:20px; padding:.1rem .5rem; }
.sk-st.ok { background:#dcfce7; color:#166534; } .sk-st.bas { background:#fef3c7; color:#92400e; } .sk-st.vide { background:#fee2e2; color:#991b1b; }
.sk-chip { display:inline-block; margin:.15rem .25rem .15rem 0; padding:.2rem .65rem; border-radius:999px; font-size:.8rem; text-decoration:none; }
.sk-chip.bas { background:#fef3c7; color:#92400e; } .sk-chip.vide { background:#fee2e2; color:#991b1b; }
</style>
<?php require __DIR__.'/partials/footer.php'; ?>
