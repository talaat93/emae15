<?php
declare(strict_types=1);
/**
 * Application technicien — « Carte de ma journée » (tech/dashboard.php).
 * Les interventions du jour seulement (ta_day_map_today), numérotées, sur une carte
 * OpenStreetMap (Leaflet). Touchez un point : client, heure, « Ouvrir » et « Itinéraire ».
 */

const TA_DAY_MAP_GEOCODE_MAX = 3;   // adresses recherchées au plus par affichage (les suivantes au prochain)

/**
 * Interventions de la journée, pour la carte : prévues aujourd'hui, ou commencées
 * aujourd'hui (départ ou arrivée) quelle que soit la date prévue. Les retards des
 * jours passés restent dans la liste, pas sur la carte.
 */
function ta_day_map_today(array $list, string $today): array
{
    return array_values(array_filter($list, static fn($i) =>
        substr((string)($i['scheduled_date'] ?? ''), 0, 10) === $today
        || (in_array($i['status'] ?? '', ['en_route', 'sur_place'], true)
            && in_array($today, [substr((string)($i['tech_started_at'] ?? ''), 0, 10), substr((string)($i['tech_arrived_at'] ?? ''), 0, 10)], true))));
}

/**
 * Points de la carte, dans l'ordre de la liste. Une adresse jamais localisée est
 * recherchée puis gardée sur la fiche (0/0 = introuvable, pour ne pas la rechercher
 * à chaque fois), comme sur la fiche d'intervention.
 * @return array{0: array<int, array>, 1: int} [points, nombre d'interventions sans position]
 */
function ta_day_map_points(array $list): array
{
    $points = []; $missing = 0; $looked = 0; $n = 0;
    foreach ($list as $iv) {
        $n++;
        $lat = $iv['latitude'] ?? null; $lng = $iv['longitude'] ?? null;
        $addr = ta_address($iv['address'] ?? '', $iv['postal_code'] ?? '', $iv['client_city'] ?? '');
        if (($lat === null || $lat === '') && $addr !== '' && $looked < TA_DAY_MAP_GEOCODE_MAX) {
            $looked++;
            try {
                $g = geocode_address((string)($iv['address'] ?? ''), (string)($iv['client_city'] ?? ''), (string)($iv['postal_code'] ?? ''));
                if ($g['lat'] !== null) { update_intervention((int)$iv['id'], ['latitude' => $g['lat'], 'longitude' => $g['lng']]); $lat = $g['lat']; $lng = $g['lng']; }
                elseif ($g['reached']) update_intervention((int)$iv['id'], ['latitude' => 0, 'longitude' => 0]);
            } catch (Throwable $e) {}
        }
        if (!geo_valid($lat, $lng)) { $missing++; continue; }
        $status = (string)($iv['status'] ?? '');
        $st = ta_status($status);
        $cat = intervention_category_config()[$iv['category'] ?? '']['label'] ?? '';
        $points[] = [
            'n'      => $n,
            'lat'    => round((float)$lat, 6),
            'lng'    => round((float)$lng, 6),
            'name'   => trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? '')) ?: 'Client',
            'time'   => !empty($iv['scheduled_time']) ? substr((string)$iv['scheduled_time'], 0, 5) : '',
            'what'   => trim($cat.($cat && !empty($iv['type_label']) ? ' · ' : '').($iv['type_label'] ?? '')),
            'addr'   => $addr,
            'status' => $st['label'],
            'color'  => $st['color'],
            'now'    => in_array($status, ['en_route', 'sur_place'], true),
            'urgent' => !empty($iv['urgency']),
            'url'    => url_for('tech/disp_intervention.php?id='.(int)$iv['id']),
            'route'  => $addr !== '' ? ta_route_url($addr) : '',
        ];
    }
    return [$points, $missing];
}

function ta_day_map(array $list): string
{
    if (!$list) return '';
    [$points, $missing] = ta_day_map_points($list);
    if (!$points) {
        return '<div class="ta-daymap-none">Carte de la journée : aucune adresse n\'a pu être placée sur la carte.</div>';
    }
    $cfg = json_encode($points, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $count = count($points);
    ob_start(); ?>
<section class="ta-daymap" aria-label="Carte de ma journée">
  <div class="ta-daymap-h">
    <div class="t"><b>Carte de ma journée</b>
    <span><?= $count ?> lieu<?= $count > 1 ? 'x' : '' ?><?= $missing ? ' · '.$missing.' sans adresse localisée' : '' ?></span></div>
    <button type="button" class="ta-daymap-big" id="daymap-big" aria-expanded="false">Agrandir</button>
  </div>
  <div id="ta-daymap" class="ta-daymap-map" role="region" aria-label="Carte des interventions du jour"></div>
</section>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script>
window.addEventListener('DOMContentLoaded', function () {
  var el = document.getElementById('ta-daymap');
  if (!el || !window.L) { if (el) el.parentNode.hidden = true; return; }
  var pts = <?= $cfg ?>;
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var map = L.map(el, { zoomControl: true, attributionControl: true, scrollWheelZoom: false, tap: true });
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 19 }).addTo(map);
  var bounds = [];
  pts.forEach(function (p) {
    var bg = p.now ? '#F07B1D' : (p.urgent ? '#dc2626' : '#16243f');
    var icon = L.divIcon({ className: '', iconSize: [30, 30], iconAnchor: [15, 15], popupAnchor: [0, -14],
      html: '<div class="ta-daymap-pin' + (p.now ? ' is-now' : '') + '" style="background:' + bg + '">' + p.n + '</div>' });
    var html = '<div class="ta-daymap-pop"><b>' + p.n + '. ' + esc(p.name) + '</b>'
      + '<small>' + (p.time ? esc(p.time) + ' · ' : '') + esc(p.status) + '</small>'
      + (p.what ? '<div>' + esc(p.what) + '</div>' : '')
      + (p.addr ? '<div class="addr">' + esc(p.addr) + '</div>' : '')
      + '<div class="acts"><a href="' + esc(p.url) + '" class="go">Ouvrir</a>'
      + (p.route ? '<a href="' + esc(p.route) + '" target="_blank" rel="noopener">Itinéraire</a>' : '') + '</div></div>';
    L.marker([p.lat, p.lng], { icon: icon, zIndexOffset: p.now ? 1000 : 0 }).bindPopup(html, { maxWidth: 250, autoPanPadding: [16, 16] }).addTo(map);
    bounds.push([p.lat, p.lng]);
  });
  if (bounds.length > 1) L.polyline(bounds, { color: '#16243f', weight: 2, opacity: .35, dashArray: '5 6' }).addTo(map);
  var fit = function () { bounds.length === 1 ? map.setView(bounds[0], 13) : map.fitBounds(bounds, { padding: [28, 28], maxZoom: 14 }); };
  fit();
  var big = document.getElementById('daymap-big');
  big.addEventListener('click', function () {
    map.closePopup();
    var on = el.classList.toggle('is-big');
    big.textContent = on ? 'Réduire' : 'Agrandir';
    big.setAttribute('aria-expanded', on ? 'true' : 'false');
    setTimeout(function () { map.invalidateSize(); fit(); }, 320);
  });
});
</script>
<?php
    return (string)ob_get_clean();
}
