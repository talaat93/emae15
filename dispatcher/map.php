<?php
declare(strict_types=1);
$pageTitle = 'Carte GPS';
$dispSection = 'map';
$mobileDark  = true;   // sombre automatique sur téléphone
$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
#map { flex: 1; min-height: 0; background: #fff; position: relative; z-index: 0; isolation: isolate; }   /* marqueurs jamais au-dessus de la barre de titre */
.map-panel { width: 300px; flex-shrink: 0; display: flex; flex-direction: column; background: var(--d-card-2); border-right: 1px solid var(--d-border); overflow: hidden; }
.map-panel-head { padding: .85rem 1rem; border-bottom: 1px solid var(--d-border); flex-shrink: 0; }
.map-panel-list { flex: 1; overflow-y: auto; }
.map-list-item { padding: .7rem 1rem; border-bottom: 1px solid var(--d-border); cursor: pointer; transition: background .15s; }
.map-list-item:hover { background: var(--d-card-2); }
.map-list-item.active { background: rgba(238,125,26,.1); border-left: 3px solid #ee7d1a; }
.map-list-title { font-size: .8rem; font-weight: 700; color: var(--d-t1); }
.map-list-meta { font-size: .72rem; color: var(--d-t2); margin-top: .15rem; }
.map-filter-bar { display: flex; gap: .5rem; flex-wrap: wrap; padding: .75rem 1rem; border-bottom: 1px solid var(--d-border); background: var(--d-card); flex-shrink: 0; }
.map-filter-select { background: var(--d-card-2); border: 1px solid var(--d-border); color: var(--d-t1); font-size: .75rem; padding: .35rem .65rem; border-radius: 6px; outline: none; cursor: pointer; }
.map-filter-select option { background: var(--d-card); color: var(--d-t1); }
.leaflet-popup-content-wrapper { background: var(--d-card); color: var(--d-t1); border: 1px solid var(--d-border); border-radius: 10px; box-shadow: 0 8px 24px rgba(16,24,40,.12); }
.leaflet-popup-tip { background: var(--d-card); }
.leaflet-popup-content { margin: 1rem; font-family: inherit; font-size: .85rem; min-width: 200px; }
.popup-title { font-weight: 700; color: var(--d-t1); font-size: .92rem; margin-bottom: .5rem; }
.popup-row { display: flex; gap: .5rem; align-items: flex-start; margin-bottom: .3rem; font-size: .8rem; color: var(--d-t2); }
.popup-row span:last-child { color: var(--d-t1); }
.popup-link { display: inline-block; margin-top: .65rem; background: rgba(238,125,26,.2); color: #ee7d1a; border: 1px solid rgba(238,125,26,.4); border-radius: 6px; padding: .35rem .85rem; font-size: .78rem; font-weight: 700; text-decoration: none; }
.popup-link:hover { background: rgba(238,125,26,.35); }
.marker-dot { width: 14px; height: 14px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,.4); }
.marker-urgent { animation: pulse-map 1.5s infinite; }
@keyframes pulse-map {
  0%,100% { box-shadow: 0 0 0 0 rgba(239,68,68,.6); }
  50% { box-shadow: 0 0 0 6px rgba(239,68,68,0); }
}
.map-counter { font-size: .78rem; font-weight: 600; color: var(--d-t2); }
/* Techniciens (position partagée, livraison 40) */
.tk-pin { width: 34px; height: 34px; border-radius: 50%; background: #16243f; color: #fff; font: 700 14px/30px -apple-system, Inter, system-ui, sans-serif; text-align: center; border: 2px solid #fff; box-shadow: 0 3px 10px rgba(0,0,0,.3); position: relative; box-sizing: border-box; }
.tk-head { padding: .6rem 1rem .3rem; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--d-t2); }
.tk-item { display: flex; align-items: center; gap: .6rem; padding: .55rem 1rem; border-bottom: 1px solid var(--d-border); cursor: pointer; }
.tk-item .tk-pin { width: 28px; height: 28px; line-height: 24px; font-size: 12px; flex-shrink: 0; }
.tk-item b { font-size: .8rem; color: var(--d-t1); display: block; } .tk-item small { font-size: .72rem; color: var(--d-t2); }
.tk-none { padding: .4rem 1rem .8rem; font-size: .74rem; color: var(--d-t3); }
@media (max-width: 768px) {
  .map-filter-bar { padding: .5rem .75rem; }
  .d-content > div[style*="display:flex;height"] { flex-direction: column-reverse; height: auto !important; }
  .map-panel { width: 100%; border-right: none; border-top: 1px solid var(--d-border); overflow: visible; }
  .map-panel-list { overflow: visible; }
  #map { height: 58vh; flex: none; }
}
</style>';
require __DIR__.'/partials/header.php';

$statusConfig   = intervention_status_config();
$categoryConfig = intervention_category_config();
$technicians    = all_technicians();
?>

<div class="d-topbar">
  <div style="display:flex;align-items:center;gap:.75rem;">
    <button class="d-menu-toggle" id="d-menu-toggle" aria-label="Menu">☰</button>
    <div class="d-topbar-title">Carte</div>
  </div>
  <div class="d-topbar-actions" style="display:flex;gap:.5rem;align-items:center;">
    <span id="marker-count" class="map-counter" hidden></span>
    <span id="tech-count" class="map-counter" title="Techniciens en trajet qui partagent leur position" hidden></span>
    <a href="<?= e(url_for('dispatcher/intervention_new.php')) ?>" class="d-btn d-btn--primary d-btn--sm">Nouvelle</a>
  </div>
</div>

<!-- Barre de filtres -->
<div class="map-filter-bar">
  <select class="map-filter-select" id="filter-status" onchange="applyFilters()">
    <option value="">Tous les statuts</option>
    <?php foreach ($statusConfig as $key => $cfg): ?>
    <option value="<?= e($key) ?>"><?= e($cfg['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="map-filter-select" id="filter-category" onchange="applyFilters()">
    <option value="">Toutes catégories</option>
    <?php foreach ($categoryConfig as $key => $cfg): ?>
    <option value="<?= e($key) ?>"><?= e($cfg['icon'].' '.$cfg['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <select class="map-filter-select" id="filter-tech" onchange="applyFilters()">
    <option value="">Tous les techniciens</option>
    <?php foreach ($technicians as $tech): ?>
    <option value="<?= (int)$tech['id'] ?>"><?= e($tech['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:var(--d-t2);cursor:pointer;">
    <input type="checkbox" id="show-techs" checked onchange="toggleTechs()" style="accent-color:#0a84ff;"> Techniciens
  </label>
  <label style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:var(--d-t2);cursor:pointer;">
    <input type="checkbox" id="filter-urgent" onchange="applyFilters()" style="accent-color:#ef4444;"> Urgences seulement
  </label>
  <button onclick="resetFilters()" style="background:var(--d-card-2);border:1px solid var(--d-border);color:var(--d-t2);font-size:.72rem;padding:.3rem .7rem;border-radius:6px;cursor:pointer;">Réinitialiser</button>
</div>

<div class="d-content" style="padding:0;flex:1;">
  <div style="display:flex;height:calc(100vh - 56px - 56px);">

    <!-- Panneau gauche : liste -->
    <div class="map-panel">
      <div id="tk-list"></div>
      <div class="map-panel-head">
        <div style="font-size:.8rem;font-weight:600;color:var(--d-t2);">Interventions sur la carte</div>
        <div style="font-size:.85rem;font-weight:700;color:var(--d-t1);margin-top:.2rem;" id="panel-count">—</div>
      </div>
      <div class="map-panel-list" id="panel-list">
        <div style="padding:2rem 1rem;text-align:center;color:var(--d-t2);font-size:.82rem;">
          Chargement des interventions…
        </div>
      </div>
    </div>

    <!-- Carte Leaflet -->
    <div id="map"></div>

  </div>
</div>

<script>
var statusConfig = <?= json_encode(array_map(fn($c) => ['label'=>$c['label'],'color'=>$c['color'],'bg'=>$c['bg']], $statusConfig), JSON_UNESCAPED_SLASHES) ?>;
var categoryConfig = <?= json_encode(array_map(fn($c) => ['label'=>$c['label'],'icon'=>$c['icon'],'color'=>$c['color']], $categoryConfig), JSON_UNESCAPED_SLASHES) ?>;

// Init map
var map = L.map('map', { center: [46.2276, 2.2137], zoom: 6, zoomControl: true });
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  maxZoom: 19
}).addTo(map);

var allMarkers = [];
var markerObjects = {};
var markerLayer = L.layerGroup().addTo(map);

function getStatusColor(status) {
  return (statusConfig[status] && statusConfig[status].color) ? statusConfig[status].color : '#8fa0c4';
}
function getCategoryColor(cat) {
  return (categoryConfig[cat] && categoryConfig[cat].color) ? categoryConfig[cat].color : '#8fa0c4';
}

function createMarkerIcon(color, urgent) {
  var cls = urgent ? 'marker-dot marker-urgent' : 'marker-dot';
  var html = '<div class="' + cls + '" style="background:' + color + ';border-color:var(--d-border);"></div>';
  return L.divIcon({ html: html, className: '', iconSize: [14, 14], iconAnchor: [7, 7], popupAnchor: [0, -10] });
}

function buildPopup(m) {
  var stLabel = (statusConfig[m.status] && statusConfig[m.status].label) ? statusConfig[m.status].label : m.status;
  var stColor = getStatusColor(m.status);
  var catLabel = (categoryConfig[m.category] && categoryConfig[m.category].label) ? categoryConfig[m.category].icon + ' ' + categoryConfig[m.category].label : m.category;
  var html = '<div class="popup-title">' + escHtml(m.client) + (m.urgency ? ' <span style="color:#ef4444;font-size:.75rem;">URGENT</span>' : '') + '</div>';
  html += '<div class="popup-row"><span></span><span>' + escHtml(m.address || '') + (m.city ? ', ' + escHtml(m.city) : '') + '</span></div>';
  html += '<div class="popup-row"><span>Statut:</span><span style="color:' + stColor + ';font-weight:700;">' + escHtml(stLabel) + '</span></div>';
  html += '<div class="popup-row"><span>Catégorie:</span><span>' + escHtml(catLabel) + '</span></div>';
  if (m.tech_name) html += '<div class="popup-row"><span></span><span>' + escHtml(m.tech_name) + '</span></div>';
  if (m.ref) html += '<div class="popup-row"><span>Réf:</span><span>' + escHtml(m.ref) + '</span></div>';
  html += '<a href="<?= e(url_for('dispatcher/intervention_view.php')) ?>?id=' + m.id + '" class="popup-link">Voir la fiche →</a>';
  return html;
}

function escHtml(s) {
  return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function loadMarkers() {
  fetch('<?= e(url_for('dispatcher/api.php')) ?>?action=map_markers')
    .then(function(r){ return r.json(); })
    .then(function(data) {
      allMarkers = Array.isArray(data) ? data : [];
      renderMarkers(allMarkers);
    })
    .catch(function(e){ console.error(e); });
}

function renderMarkers(markers) {
  markerLayer.clearLayers();
  markerObjects = {};
  document.getElementById('panel-list').innerHTML = '';
  document.getElementById('panel-count').textContent = markers.length + ' intervention' + (markers.length > 1 ? 's' : '');
  var mc = document.getElementById('marker-count'); mc.hidden = false;
  mc.textContent = markers.length + ' intervention' + (markers.length > 1 ? 's' : '');

  if (markers.length === 0) {
    document.getElementById('panel-list').innerHTML = '<div style="padding:2rem 1rem;text-align:center;color:var(--d-t2);font-size:.82rem;"><div style="font-size:1.8rem;margin-bottom:.5rem;"></div>Aucune intervention géolocalisée</div>';
    return;
  }

  markers.forEach(function(m) {
    var color = getCategoryColor(m.category);
    var icon  = createMarkerIcon(color, !!m.urgency);
    var mk = L.marker([m.lat, m.lng], { icon: icon });
    mk.bindPopup(buildPopup(m), { maxWidth: 280 });
    mk.addTo(markerLayer);
    markerObjects[m.id] = mk;

    // Panel item
    var stColor = getStatusColor(m.status);
    var catLabel = (categoryConfig[m.category]) ? categoryConfig[m.category].icon + ' ' + categoryConfig[m.category].label : m.category;
    var stLabel = (statusConfig[m.status]) ? statusConfig[m.status].label : m.status;
    var clientName = escHtml(m.client || 'Client #' + m.id);
    var item = document.createElement('div');
    item.className = 'map-list-item';
    item.dataset.id = m.id;
    item.innerHTML =
      '<div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.3rem;">' +
        '<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:' + color + ';flex-shrink:0;' + (m.urgency ? 'box-shadow:0 0 0 2px rgba(239,68,68,.5);' : '') + '"></span>' +
        '<div class="map-list-title">' + clientName + (m.urgency ? ' <span style="color:#ef4444;font-size:.68rem;">URGENT</span>' : '') + '</div>' +
      '</div>' +
      '<div class="map-list-meta">' + escHtml(catLabel) + ' · <span style="color:' + stColor + ';font-weight:700;">' + escHtml(stLabel) + '</span></div>' +
      (m.city ? '<div class="map-list-meta">' + escHtml(m.city) + '</div>' : '');
    item.addEventListener('click', function() {
      document.querySelectorAll('.map-list-item').forEach(function(el){ el.classList.remove('active'); });
      item.classList.add('active');
      map.setView([m.lat, m.lng], 14, { animate: true });
      markerObjects[m.id].openPopup();
    });
    document.getElementById('panel-list').appendChild(item);
  });
}

function applyFilters() {
  var fStatus   = document.getElementById('filter-status').value;
  var fCategory = document.getElementById('filter-category').value;
  var fTech     = document.getElementById('filter-tech').value;
  var fUrgent   = document.getElementById('filter-urgent').checked;
  var filtered  = allMarkers.filter(function(m) {
    if (fStatus   && m.status   !== fStatus)              return false;
    if (fCategory && m.category !== fCategory)            return false;
    if (fTech     && String(m.tech_id) !== String(fTech)) return false;
    if (fUrgent   && !m.urgency)                          return false;
    return true;
  });
  renderMarkers(filtered);
}

function resetFilters() {
  document.getElementById('filter-status').value = '';
  document.getElementById('filter-category').value = '';
  document.getElementById('filter-tech').value = '';
  document.getElementById('filter-urgent').checked = false;
  renderMarkers(allMarkers);
}

loadMarkers();

// Techniciens en trajet : position partagée par leur téléphone entre « Je pars » et « Je suis arrivé »
// (includes/tech_position.php, partage désactivable par le technicien). Rafraîchie toutes les 30 s.
var techLayer = L.layerGroup().addTo(map), techMarkers = {}, techFitted = false;
function techAge(t) { return t.age_min < 1 ? 'à l\'instant' : 'il y a ' + t.age_min + ' min'; }
function techPopup(t) {
  var h = '<div class="popup-title">' + escHtml(t.tech) + '</div>' +
    '<div class="popup-row"><span>En route vers</span><span>' + escHtml(t.client || t.iv_ref) + (t.city ? ', ' + escHtml(t.city) : '') + '</span></div>' +
    '<div class="popup-row"><span>Position</span><span>' + techAge(t) + (t.accuracy ? ' (± ' + t.accuracy + ' m)' : '') + '</span></div>' +
    '<div style="display:flex;gap:.4rem;flex-wrap:wrap;">';
  if (t.phone) h += '<a class="popup-link" href="tel:' + escHtml(t.phone) + '">Appeler</a>';
  h += '<a class="popup-link" href="<?= e(url_for('dispatcher/intervention_view.php')) ?>?id=' + t.iv_id + '#messages">Message</a>';
  h += '<a class="popup-link" href="<?= e(url_for('dispatcher/intervention_view.php')) ?>?id=' + t.iv_id + '">Voir la fiche →</a>';
  return h + '</div>';
}
function loadTechs() {
  fetch('<?= e(url_for('dispatcher/api.php')) ?>?action=tech_positions', { credentials: 'same-origin', cache: 'no-store' })
    .then(function(r){ return r.json(); })
    .then(function(list) {
      list = Array.isArray(list) ? list : [];
      var c = document.getElementById('tech-count');
      c.hidden = list.length === 0;
      c.textContent = list.length + ' en trajet';
      var seen = {};
      list.forEach(function(t) {
        seen[t.tech_id] = true;
        if (techMarkers[t.tech_id]) { techMarkers[t.tech_id].setLatLng([t.lat, t.lng]).setPopupContent(techPopup(t)); return; }
        // Pastille aux initiales du technicien (lettres seules : rien d'autre n'entre dans le HTML).
        var ini = String(t.name || '').split(/\s+/).map(function (w) { return w.charAt(0); }).join('').replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '').slice(0, 2).toUpperCase() || '?';
        var icon = L.divIcon({ className: '', iconSize: [32, 32], iconAnchor: [16, 16], popupAnchor: [0, -14],
          html: '<div style="width:32px;height:32px;border-radius:50%;background:#0071e3;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;font:600 12px -apple-system,system-ui,sans-serif;color:#fff;">' + ini + '</div>' });
        techMarkers[t.tech_id] = L.marker([t.lat, t.lng], { icon: icon, zIndexOffset: 1000 }).bindPopup(techPopup(t), { maxWidth: 280 }).addTo(techLayer);
      });
      Object.keys(techMarkers).forEach(function(id) { if (!seen[id]) { techLayer.removeLayer(techMarkers[id]); delete techMarkers[id]; } });
      // Liste dans le panneau : un appui centre la carte sur le technicien.
      var box = document.getElementById('tk-list');
      box.innerHTML = '<div class="tk-head">Techniciens en trajet</div>' + (list.length ? list.map(function(t) {
        return '<div class="tk-item" data-tk="' + t.tech_id + '"><span class="tk-pin">' + escHtml((t.tech || '?').charAt(0).toUpperCase()) + '</span><span><b>' + escHtml(t.tech) + '</b><small>' +
          escHtml(techAge(t)) + ' · vers ' + escHtml(t.client || t.iv_ref) + (t.city ? ', ' + escHtml(t.city) : '') + '</small></span></div>';
      }).join('') : '<div class="tk-none">Aucun technicien en trajet. La position s\'affiche entre « Je pars » et « Je suis arrivé » (le technicien peut couper le partage).</div>');
      box.querySelectorAll('[data-tk]').forEach(function(el) { el.addEventListener('click', function() { var m = techMarkers[el.dataset.tk]; if (m) { map.setView(m.getLatLng(), 13, { animate: true }); m.openPopup(); } }); });
      if (!techFitted && list.length && !allMarkers.length) { techFitted = true; map.fitBounds(L.latLngBounds(list.map(function(t) { return [t.lat, t.lng]; })).pad(0.3)); }
    })
    .catch(function(){});
}
function toggleTechs() { if (document.getElementById('show-techs').checked) techLayer.addTo(map); else map.removeLayer(techLayer); }
loadTechs();
setInterval(function() { if (!document.hidden) loadTechs(); }, 30000);
</script>

<?php require __DIR__.'/partials/footer.php'; ?>
