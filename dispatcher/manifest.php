<?php
declare(strict_types=1);
// Manifeste de l'application dispatcher (installation sur iPhone, Android et ordinateur).
require_once __DIR__.'/../includes/helpers.php';
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$icon = static fn(string $f) => url_for('assets/img/'.$f);
echo json_encode([
    'name'             => 'EMAE Dispatch',
    'short_name'       => 'EMAE Dispatch',
    'description'      => 'Appels, interventions, planning et techniciens.',
    'lang'             => 'fr',
    'id'               => url_for('dispatcher/index.php'),
    'start_url'        => url_for('dispatcher/index.php'),
    'scope'            => url_for('dispatcher/'),
    'display'          => 'standalone',
    'display_override' => ['window-controls-overlay', 'standalone'],
    'orientation'      => 'any',
    'background_color' => '#f5f5f7',
    'theme_color'      => '#16243f',
    'icons'            => [
        // Icône propre au dispatcher (blanc et or) : on ne la confond pas avec celle des techniciens (bleu marine).
        ['src' => $icon('dispatch-icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $icon('dispatch-icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => $icon('dispatch-icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts'        => [
        ['name' => 'Nouvelle intervention', 'url' => url_for('dispatcher/intervention_new.php')],
        ['name' => 'Planning', 'url' => url_for('dispatcher/calendar.php')],
        ['name' => 'Notifications', 'url' => url_for('dispatcher/notifications.php')],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
