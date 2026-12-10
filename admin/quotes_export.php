<?php
/**
 * Téléchargement CSV des demandes de devis, de rappel, de rendez-vous et d'entretien.
 * Paramètres : type (rappel / devis / rdv / entretien, vide = toutes),
 * j (nombre de jours, 0 = tout), archives=1 pour inclure les demandes archivées.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/render.php';
require_admin();

$type = in_array($_GET['type'] ?? '', ['rappel', 'devis', 'rdv', 'entretien'], true) ? (string)$_GET['type'] : '';
$days = in_array((int)($_GET['j'] ?? 0), [0, 7, 30, 90, 365], true) ? (int)($_GET['j'] ?? 0) : 0;
$quotes = all_quotes();
if (($_GET['archives'] ?? '') === '1') {
    $quotes = array_merge($quotes, all_quotes(true));
    usort($quotes, static fn(array $a, array $b): int => strcmp((string)$b['created_at'], (string)$a['created_at']));
}

$name = 'demandes'.($type !== '' ? '-'.$type : '').'-'.date('Y-m-d').'.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$name.'"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo quotes_csv($quotes, $type, $days);
