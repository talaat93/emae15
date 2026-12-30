<?php
declare(strict_types=1);
/**
 * Application technicien — faire payer le client par carte sur place (JSON, POST) :
 *   action=create (id, amount) → lien Stripe pour cette intervention (QR code affiché par la page) ;
 *   action=status (id)         → état du dernier lien (en attente / payé).
 * Le client paie sur la page sécurisée de Stripe (aucune donnée de carte ici). Voir includes/payments.php.
 */
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
boot_session();
if (empty($_SESSION['tech_id'])) tech_remember_login();
$tech = tech_session_user();
if (!$tech || tech_must_change_password($tech)) { http_response_code(401); exit('{"ok":false,"error":"Reconnectez-vous."}'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
verify_csrf();
if (!payments_enabled()) { http_response_code(409); exit('{"ok":false,"error":"Le paiement par carte n\'est pas activé."}'); }

$id = (int)($_POST['id'] ?? 0);
$techId = (int)$tech['id'];
$iv = $id > 0 ? db_fetch('SELECT i.*, c.firstname, c.lastname, c.phone AS c_phone, c.email AS c_email FROM interventions i LEFT JOIN clients c ON c.id = i.client_id
    WHERE i.id = ? AND (i.technician_id = ? OR i.id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))', [$id, $techId, $techId]) : null;
if (!$iv || ($iv['status'] ?? '') === 'annulé') { http_response_code(404); exit('{"ok":false,"error":"Intervention introuvable."}'); }
session_write_close();
$out = static function (array $d): void { echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
payments_table();
$last = static fn() => db_fetch('SELECT * FROM online_payments WHERE intervention_id = ? ORDER BY id DESC LIMIT 1', [$id]);
$view = static fn(array $p) => ['ok' => true, 'status' => $p['status'] === 'payé' ? 'paye' : 'attente', 'amount' => money_fr($p['amount_cents'] / 100),
    'url' => payment_url((string)$p['token']), 'paid_at' => $p['paid_at'] ? date('H:i', strtotime((string)$p['paid_at'])) : null];

$action = (string)($_POST['action'] ?? '');
if ($action === 'status') {
    $p = $last();
    $out($p ? $view($p) : ['ok' => true, 'status' => 'aucun']);
}
if ($action === 'create') {
    $cents = payment_amount_cents((string)($_POST['amount'] ?? ''));
    if ($cents < 100) $out(['ok' => false, 'error' => 'Montant invalide (1 € minimum).']);
    $p = $last();
    if ($p && $p['status'] === 'payé' && empty($_POST['again'])) $out($view($p) + ['notice' => 'Déjà payé.']);
    // Même montant encore en attente : on remontre le même lien.
    if ($p && $p['status'] === 'en_attente' && (int)$p['amount_cents'] === $cents) $out($view($p));
    $cat = intervention_category_config()[$iv['category'] ?? '']['label'] ?? 'Dépannage';
    $token = payment_create([
        'amount_cents' => $cents, 'description' => 'Intervention '.((string)($iv['ref'] ?? '') ?: '#'.$id).' — '.$cat,
        'client_name' => trim(($iv['firstname'] ?? '').' '.($iv['lastname'] ?? '')), 'phone' => (string)($iv['c_phone'] ?? ''), 'email' => (string)($iv['c_email'] ?? ''),
        'intervention_id' => $id, 'created_by' => 'technicien : '.(string)$tech['name'],
    ]);
    if ($token === '') $out(['ok' => false, 'error' => 'Création du lien impossible.']);
    log_intervention_history($id, (string)$iv['status'], (string)$iv['status'], 'technicien', $techId, (string)$tech['name'], 'Paiement par carte proposé : '.money_fr($cents / 100));
    $out($view(payment_by_token($token)));
}
http_response_code(400);
$out(['ok' => false, 'error' => 'Action inconnue.']);
