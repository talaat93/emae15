<?php
declare(strict_types=1);
/** Réponse du bouton « Prompt Master » de l'admin (JSON). Voir includes/prompt_master.php. */
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function pm_reply(array $out, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!admin_logged_in()) pm_reply(['ok' => false, 'error' => 'Session expirée, reconnectez-vous.'], 403);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') pm_reply(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);
if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
    pm_reply(['ok' => false, 'error' => 'Jeton de sécurité invalide, rechargez la page.'], 419);
}
if (!rate_limit_passed('prompt_master', 3)) pm_reply(['ok' => false, 'error' => 'Patientez quelques secondes avant de recommencer.'], 429);

// Claude peut mettre du temps : sans cela, les autres pages de l'admin attendraient la fin.
session_write_close();
@set_time_limit(120);

$r = prompt_master_run((string)($_POST['idee'] ?? ''), ($_POST['entreprise'] ?? '') === '1');
if ($r['ok']) admin_log('prompt master', 'Prompt généré');
pm_reply($r);
