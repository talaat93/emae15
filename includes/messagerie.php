<?php
declare(strict_types=1);
/**
 * Messagerie dispatcher ↔ technicien (livraison 38) : un fil de messages par intervention, photos
 * jointes possibles. Le bureau écrit depuis la fiche intervention, le technicien (et ses renforts)
 * depuis sa fiche dans l'application. Chaque message prévient l'autre côté : notification push au
 * technicien, notification du bureau (et push sur l'application dispatcher) pour un message du terrain.
 */

function msg_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS iv_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            intervention_id INT NOT NULL,
            sender VARCHAR(10) NOT NULL,
            sender_id INT NULL, sender_name VARCHAR(120) NULL,
            body TEXT NULL, photos TEXT NULL,
            read_tech_at DATETIME NULL, read_disp_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_iv (intervention_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) {}
}

/** Enregistre jusqu'à 4 photos envoyées ($files = $_FILES['photos']) ; renvoie leurs chemins. */
function msg_save_photos(int $ivId, array $files): array
{
    $saved = [];
    if (empty($files['tmp_name']) || !is_array($files['tmp_name'])) return $saved;
    $dir = __DIR__.'/../storage/uploads/interventions/'.$ivId.'/';
    $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    foreach (array_slice($files['tmp_name'], 0, 4, true) as $i => $tmp) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)($files['size'][$i] ?? 0) > 12 * 1024 * 1024) continue;
        $mt = mime_content_type($tmp) ?: '';
        if (!isset($mimeMap[$mt])) continue;
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $fn = 'msg_'.$ivId.'_'.date('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$mimeMap[$mt];
        if (move_uploaded_file($tmp, $dir.$fn)) $saved[] = 'storage/uploads/interventions/'.$ivId.'/'.$fn;
    }
    return $saved;
}

/** Ajoute un message ($side : 'disp' ou 'tech') et prévient l'autre côté. Renvoie l'id ou null. */
function msg_add(int $ivId, string $side, int $senderId, string $senderName, string $body, array $photos = []): ?int
{
    msg_table();
    $side = $side === 'tech' ? 'tech' : 'disp';
    $body = mb_substr(trim($body), 0, 2000);
    if ($body === '' && !$photos) return null;
    db_execute('INSERT INTO iv_messages (intervention_id, sender, sender_id, sender_name, body, photos, '.($side === 'tech' ? 'read_tech_at' : 'read_disp_at').') VALUES (?,?,?,?,?,?,NOW())',
        [$ivId, $side, $senderId ?: null, mb_substr($senderName, 0, 120), $body !== '' ? $body : null, $photos ? json_encode(array_values($photos)) : null]);
    $id = db_last_id();
    $preview = $body !== '' ? mb_substr($body, 0, 120) : 'Photo';
    try {
        $iv = get_intervention_by_id($ivId);
        $ref = (string)($iv['ref'] ?? '#'.$ivId);
        if ($side === 'disp') {
            // Au technicien principal et à ses renforts.
            $techs = array_filter(array_merge([(int)($iv['technician_id'] ?? 0)], array_map(static fn($m) => (int)$m['technician_id'], function_exists('team_members') ? team_members($ivId) : [])));
            foreach (array_unique($techs) as $t) push_send_to('tech', $t, 'Message du bureau — '.$ref, $preview, notif_abs_url('tech/disp_intervention.php?id='.$ivId.'#messages'), 'msg-'.$ivId);
        } elseif (function_exists('disp_notify')) {
            disp_notify('message', 'Message de '.$senderName.' — '.$ref, $preview, 'dispatcher/intervention_view.php?id='.$ivId.'#messages', $ivId, 'msg-'.$id);
        }
    } catch (Throwable $e) { error_log('[EMAE messagerie] '.$e->getMessage()); }
    return $id;
}

/** Messages d'une intervention après l'id $after (pour le rafraîchissement), du plus ancien au plus récent. */
function msg_list(int $ivId, int $after = 0, int $limit = 200): array
{
    msg_table();
    try { return db_fetch_all('SELECT * FROM iv_messages WHERE intervention_id = ? AND id > ? ORDER BY id LIMIT '.max(1, min(500, $limit)), [$ivId, $after]); }
    catch (Throwable $e) { return []; }
}

/** Marque comme lus les messages reçus par ce côté. */
function msg_mark_read(int $ivId, string $side): void
{
    msg_table();
    $col = $side === 'tech' ? 'read_tech_at' : 'read_disp_at';
    $other = $side === 'tech' ? 'disp' : 'tech';
    try { db_execute("UPDATE iv_messages SET $col = NOW() WHERE intervention_id = ? AND sender = ? AND $col IS NULL", [$ivId, $other]); } catch (Throwable $e) {}
}

/** Nombre de messages non lus par ce côté pour une intervention. */
function msg_unread(int $ivId, string $side): int
{
    msg_table();
    $col = $side === 'tech' ? 'read_tech_at' : 'read_disp_at';
    $other = $side === 'tech' ? 'disp' : 'tech';
    try { $r = db_fetch("SELECT COUNT(*) AS n FROM iv_messages WHERE intervention_id = ? AND sender = ? AND $col IS NULL", [$ivId, $other]); return (int)($r['n'] ?? 0); }
    catch (Throwable $e) { return 0; }
}

/** Forme JSON d'un message pour l'écran ($side : qui regarde). */
function msg_public(array $m, string $side): array
{
    $photos = json_decode((string)($m['photos'] ?? ''), true);
    $t = strtotime((string)$m['created_at']);
    return [
        'id' => (int)$m['id'], 'mine' => $m['sender'] === $side, 'from' => (string)($m['sender_name'] ?? ''),
        'side' => (string)$m['sender'], 'body' => (string)($m['body'] ?? ''),
        'photos' => is_array($photos) ? array_map(static fn($p) => asset_url((string)$p), $photos) : [],
        'at' => date('Y-m-d') === date('Y-m-d', $t) ? date('H:i', $t) : date('d/m H:i', $t),
        'read' => $m['sender'] === $side && !empty($m[$side === 'tech' ? 'read_disp_at' : 'read_tech_at']),
    ];
}

/**
 * Point d'entrée commun aux deux côtés (dispatcher/messages.php, tech/messages.php), réponse JSON :
 * GET ?iv=ID&after=N → nouveaux messages (marqués lus) ; POST (csrf, iv, body, photos[]) → envoi.
 */
function msg_handle(string $side, int $ivId, int $actorId, string $actorName): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) { http_response_code(419); echo '{"error":"Session expirée : rechargez la page."}'; return; }
        $photos = msg_save_photos($ivId, $_FILES['photos'] ?? []);
        if (!msg_add($ivId, $side, $actorId, $actorName, (string)($_POST['body'] ?? ''), $photos)) { http_response_code(400); echo '{"error":"Message vide."}'; return; }
    }
    // Simple coup d'œil (pastille) : nombre de messages non lus, sans les marquer lus.
    if (!empty($_GET['peek'])) { echo json_encode(['unread' => msg_unread($ivId, $side)]); return; }
    $after = max(0, (int)($_GET['after'] ?? $_POST['after'] ?? 0));
    $rows = msg_list($ivId, $after);
    msg_mark_read($ivId, $side);
    // Accusés de lecture des messages déjà affichés (« Lu »).
    $lastRead = 0;
    try { $r = db_fetch('SELECT MAX(id) AS m FROM iv_messages WHERE intervention_id = ? AND sender = ? AND '.($side === 'tech' ? 'read_disp_at' : 'read_tech_at').' IS NOT NULL', [$ivId, $side]); $lastRead = (int)($r['m'] ?? 0); } catch (Throwable $e) {}
    echo json_encode(['items' => array_map(static fn($m) => msg_public($m, $side), $rows), 'last_read' => $lastRead], JSON_UNESCAPED_UNICODE);
}
