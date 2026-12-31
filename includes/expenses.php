<?php
declare(strict_types=1);
/**
 * Dépenses des techniciens : factures des achats payés avec la carte de la société (« cb ») et
 * notes de frais avancées de leur poche (« frais »).
 *
 * Le technicien envoie la photo ou le PDF depuis son application (tech/depenses.php) ; le bureau
 * vérifie, demande une correction, refuse ou valide (dispatcher/depenses.php). Une fois validée :
 *   - achat carte   → « Rangée » quand la facture est ajoutée sur la dépense dans Qonto (à la main,
 *     ou toute seule avec contrôle de la TVA : includes/expenses_qonto.php) ;
 *   - note de frais → « Remboursée » quand le virement est fait.
 * Rien n'est payé d'ici : « Remboursée » est un repère posé à la main par le bureau.
 *
 * Fichiers : storage/uploads/depenses/, fermé au web (.htaccess), servis par PHP après connexion.
 */

const EXP_BEFORE_QONTO = ['', 'attente', 'choisir', 'deja'];
const EXP_MAX_FILES = 5;
const EXP_MAX_BYTES = 10 * 1024 * 1024;

function exp_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db_execute("CREATE TABLE IF NOT EXISTS tech_expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            technician_id INT NOT NULL,
            technician_name VARCHAR(120) NOT NULL,
            kind VARCHAR(10) NOT NULL,
            expense_date DATE NOT NULL,
            amount_ttc DECIMAL(10,2) NOT NULL,
            merchant VARCHAR(120) NOT NULL,
            category VARCHAR(30) NOT NULL,
            intervention_id INT NULL,
            note VARCHAR(500) NULL,
            files TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'a_verifier',
            office_note VARCHAR(500) NULL,
            decided_by VARCHAR(120) NULL,
            decided_at DATETIME NULL,
            settled_at DATETIME NULL,
            qonto_state VARCHAR(12) NOT NULL DEFAULT '',
            qonto_tx VARCHAR(60) NULL,
            qonto_label VARCHAR(120) NULL,
            qonto_vat DECIMAL(10,2) NULL,
            qonto_msg VARCHAR(500) NULL,
            qonto_candidates TEXT NULL,
            qonto_files TEXT NULL,
            qonto_sent_at DATETIME NULL,
            qonto_checked_at DATETIME NULL,
            client_token VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_token (technician_id, client_token), UNIQUE KEY uq_qonto (qonto_tx), INDEX idx_qonto (qonto_state),
            INDEX idx_status (status, kind), INDEX idx_tech (technician_id, expense_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $e) { error_log('[EMAE dépenses] table : '.$e->getMessage()); }
}

function exp_kinds(): array
{
    return ['cb' => 'Carte société', 'frais' => 'Note de frais'];
}

function exp_categories(): array
{
    return ['materiel' => 'Matériel, pièces', 'outillage' => 'Outillage', 'carburant' => 'Carburant', 'peage' => 'Péage, parking',
            'repas' => 'Repas', 'hotel' => 'Hôtel', 'vehicule' => 'Véhicule', 'autre' => 'Autre'];
}

/** Libellé et couleur d'un état ; « regle » se dit autrement selon le type. */
function exp_status(string $status, string $kind): array
{
    return match ($status) {
        'a_verifier' => ['À vérifier', '#b45309'],
        'a_corriger' => ['À corriger', '#dc2626'],
        'valide'     => [$kind === 'cb' ? 'Validée' : 'Validée, à rembourser', '#2563eb'],
        'regle'      => [$kind === 'cb' ? 'Rangée' : 'Remboursée', '#16a34a'],
        'refuse'     => ['Refusée', '#6b7280'],
        default      => [$status, '#6b7280'],
    };
}

/** Décisions possibles du bureau depuis un état : [nouvel état => libellé du bouton]. */
function exp_next(string $status, string $kind): array
{
    return match ($status) {
        'a_verifier' => ['valide' => 'Valider', 'a_corriger' => 'Demander une correction', 'refuse' => 'Refuser'],
        'a_corriger' => ['valide' => 'Valider quand même', 'refuse' => 'Refuser'],
        'valide'     => ['regle' => $kind === 'cb' ? 'Ajoutée dans Qonto' : 'Remboursée', 'a_verifier' => 'Annuler la validation'],
        'regle'      => ['valide' => 'Annuler'],
        'refuse'     => ['a_verifier' => 'Reprendre'],
        default      => [],
    };
}

/** Le technicien corrige tant que le bureau n'a pas validé et que le ticket n'est pas parti dans Qonto (sauf si on le lui demande). */
function exp_tech_editable(array $row): bool
{
    return $row['status'] === 'a_corriger' || ($row['status'] === 'a_verifier' && in_array($row['qonto_state'], EXP_BEFORE_QONTO, true));
}

/** Il ne retire plus une dépense dont le ticket est déjà dans Qonto. */
function exp_tech_removable(array $row): bool
{
    return exp_tech_editable($row) && (string)$row['qonto_tx'] === '';
}

/** « 1 234,50 € » → 1234.5 ; null si ce n'est pas un montant. */
function exp_amount(string $s): ?float
{
    $s = (string)preg_replace('/[\s\x{00A0}\x{202F}€]+/u', '', $s);
    if (!preg_match('/^\d{1,6}([.,]\d{1,2})?$/', $s)) return null;
    $v = round((float)str_replace(',', '.', $s), 2);
    return $v > 0 ? $v : null;
}

/** Nom affiché : le magasin s'il est connu (écrit par le technicien ou repris du paiement Qonto). */
function exp_title(array $row): string
{
    return (string)$row['merchant'] !== '' ? (string)$row['merchant'] : ($row['kind'] === 'cb' ? 'Ticket carte' : 'Note de frais');
}

/** Contrôle le formulaire : seuls « payé avec » et le prix sont obligatoires. Retour : [données propres, message d'erreur ou '']. */
function exp_clean(array $in, string $today): array
{
    $one = static fn(string $k, int $max): string => is_string($in[$k] ?? null) ? mb_substr(trim((string)preg_replace('/\s+/u', ' ', $in[$k])), 0, $max) : '';
    $kind = $one('kind', 10);
    if (!isset(exp_kinds()[$kind])) return [[], 'Choisissez : carte de la société ou votre argent.'];
    $amount = exp_amount($one('amount', 20));
    if ($amount === null) return [[], 'Le montant n\'est pas valable (exemple : 24,90).'];
    $date = $one('date', 10) ?: $today;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return [[], 'La date n\'est pas valable.'];
    if ($date > $today) return [[], 'La date est dans le futur.'];
    if ($date < date('Y-m-d', strtotime($today.' -1 year'))) return [[], 'Cette dépense a plus d\'un an : voyez avec le bureau.'];
    $merchant = $one('merchant', 120);
    $cat = $one('category', 30);
    if (!isset(exp_categories()[$cat])) $cat = '';
    return [['kind' => $kind, 'expense_date' => $date, 'amount_ttc' => $amount, 'merchant' => $merchant, 'category' => $cat,
             'intervention_id' => (int)$one('intervention_id', 12) ?: null, 'note' => $one('note', 500) ?: null], ''];
}

/** Interventions récentes du technicien (principal ou renfort), pour rattacher un achat. */
function exp_interventions(int $techId): array
{
    try {
        return db_fetch_all("SELECT i.id, i.ref, i.scheduled_date, c.lastname, c.city FROM interventions i LEFT JOIN clients c ON c.id = i.client_id
            WHERE (i.technician_id = ? OR i.id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))
              AND i.scheduled_date BETWEEN ? AND ? ORDER BY i.scheduled_date DESC, i.id DESC LIMIT 40",
            [$techId, $techId, date('Y-m-d', strtotime('-45 days')), date('Y-m-d', strtotime('+7 days'))]);
    } catch (Throwable $e) { error_log('[EMAE dépenses] interventions : '.$e->getMessage()); return []; }
}

function exp_iv_label(array $iv): string
{
    return trim(($iv['scheduled_date'] ? date('d/m', strtotime((string)$iv['scheduled_date'])).' · ' : '').($iv['lastname'] ?? 'Client').($iv['city'] ? ' ('.$iv['city'].')' : ''));
}

function exp_iv_allowed(int $ivId, int $techId): bool
{
    return (bool)db_fetch('SELECT id FROM interventions WHERE id = ? AND (technician_id = ? OR id IN (SELECT intervention_id FROM intervention_team WHERE technician_id = ?))', [$ivId, $techId, $techId]);
}

/* ── Fichiers ─────────────────────────────────────────────── */

function exp_dir(): string { return dirname(__DIR__).'/storage/uploads/depenses'; }

/** @return list<string> noms des fichiers d'une dépense */
function exp_files(array $row): array
{
    $f = json_decode((string)($row['files'] ?? ''), true);
    return is_array($f) ? array_values(array_filter($f, 'is_string')) : [];
}

/**
 * Enregistre les fichiers envoyés (champ « files[] »). Retour : [noms, message d'erreur ou ''].
 * Tout ou rien. Une photo est redressée, réduite et réencodée (position GPS effacée).
 */
function exp_store_uploads(string $field, int $techId, int $already = 0): array
{
    $up = $_FILES[$field] ?? null;
    $names = is_array($up['name'] ?? null) ? $up['name'] : [];
    $saved = [];
    $fail = static function (string $why) use (&$saved): array { exp_delete_files($saved); return [[], $why]; };
    $dir = exp_dir();
    foreach ($names as $i => $name) {
        $err = (int)($up['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        $label = '« '.mb_substr((string)$name, 0, 60).' »';
        if ($already + count($saved) >= EXP_MAX_FILES) return $fail(EXP_MAX_FILES.' fichiers au plus par dépense.');
        $tmp = (string)($up['tmp_name'][$i] ?? '');
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int)($up['size'][$i] ?? 0) > EXP_MAX_BYTES) return $fail($label.' est trop lourd (10 Mo au plus).');
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) return $fail($label.' n\'a pas pu être envoyé, réessayez.');
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        if (!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess', "Require all denied\n");
        $fn = 'dep_'.$techId.'_'.date('YmdHis').'_'.bin2hex(random_bytes(8));
        $mime = (string)mime_content_type($tmp);
        if ($mime === 'application/pdf') {
            $fn .= '.pdf';
            if (!move_uploaded_file($tmp, $dir.'/'.$fn)) return $fail('Enregistrement impossible sur le serveur.');
        } elseif (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $fn .= '.jpg';
            $why = exp_write_photo($tmp, $mime, $dir.'/'.$fn);
            if ($why !== '') return $fail($label.' : '.$why);
        } else {
            return $fail($label.' n\'est pas une photo (JPG, PNG, WebP) ni un PDF.');
        }
        $saved[] = $fn;
    }
    return [$saved, ''];
}

function exp_write_photo(string $src, string $mime, string $dest): string
{
    $size = @getimagesize($src);
    if (!$size || $size[0] * $size[1] > 50_000_000) return 'photo illisible ou trop grande.';
    $read = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime];
    $img = function_exists($read) ? @$read($src) : false;
    if (!$img) return 'photo illisible, reprenez-la.';
    $o = $mime === 'image/jpeg' && function_exists('exif_read_data') ? (int)(@exif_read_data($src)['Orientation'] ?? 1) : 1;
    $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($angle) $img = imagerotate($img, $angle, 0);
    $w = imagesx($img); $h = imagesy($img);
    // Un ticket est long et étroit : c'est le grand côté qui est limité, assez pour rester lisible.
    $k = min(1, 2400 / max($w, $h));
    $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($h * $k));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    return imagejpeg($out, $dest, 84) ? '' : 'enregistrement impossible sur le serveur.';
}

function exp_delete_files(array $names): void
{
    foreach ($names as $n) @unlink(exp_dir().'/'.basename((string)$n));
}

/** Envoie au navigateur le n-ième fichier d'une dépense déjà contrôlée. */
function exp_serve(?array $row, int $n): never
{
    $f = $row ? (exp_files($row)[$n] ?? '') : '';
    $path = exp_dir().'/'.basename($f);
    if ($f === '' || !is_file($path)) { http_response_code(404); exit('Fichier introuvable.'); }
    session_write_close();
    while (ob_get_level() > 0) ob_end_clean();
    $pdf = str_ends_with($f, '.pdf');
    header('Content-Type: '.($pdf ? 'application/pdf' : 'image/jpeg'));
    header('Content-Disposition: inline; filename="'.exp_file_name($row, $n).'"');
    header('Content-Length: '.(int)filesize($path));
    header('X-Content-Type-Options: nosniff');
    header_remove('Pragma'); header_remove('Expires');
    header('Cache-Control: private, max-age=3600');
    readfile($path);
    exit;
}

/** Nom parlant à l'enregistrement : « 2026-12-21-leroy-merlin-87.13.pdf ». */
function exp_file_name(array $row, int $n): string
{
    $m = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string)$row['merchant']) ?: '';
    $m = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($m)), '-') ?: 'depense';
    $f = exp_files($row)[$n] ?? '';
    return $row['expense_date'].'-'.$m.'-'.number_format((float)$row['amount_ttc'], 2, '.', '').($n ? '-'.($n + 1) : '').(str_ends_with($f, '.pdf') ? '.pdf' : '.jpg');
}

/* ── Technicien ───────────────────────────────────────────── */

/** Crée la dépense. Un même envoi rejoué (réseau coupé) n'est enregistré qu'une fois. Retour : message d'erreur ou ''. */
function exp_create(array $tech, array $post, string $today): string
{
    exp_table();
    $techId = (int)$tech['id'];
    $token = (string)($post['client_token'] ?? '');
    if (!preg_match('/^[a-z0-9]{16,40}$/', $token)) $token = bin2hex(random_bytes(16));
    if (db_fetch('SELECT id FROM tech_expenses WHERE technician_id = ? AND client_token = ?', [$techId, $token])) return '';
    [$d, $err] = exp_clean($post, $today);
    if ($err !== '') return $err;
    if ($d['intervention_id'] && !exp_iv_allowed($d['intervention_id'], $techId)) $d['intervention_id'] = null;
    [$files, $err] = exp_store_uploads('files', $techId);
    if ($err !== '') return $err;
    if (!$files) return 'Ajoutez la photo du ticket ou le PDF de la facture.';
    try {
        db_execute('INSERT INTO tech_expenses (technician_id, technician_name, kind, expense_date, amount_ttc, merchant, category, intervention_id, note, files, client_token, qonto_state) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$techId, (string)$tech['name'], $d['kind'], $d['expense_date'], $d['amount_ttc'], $d['merchant'], $d['category'], $d['intervention_id'], $d['note'], json_encode($files), $token, $d['kind'] === 'cb' ? 'attente' : '']);
    } catch (Throwable $e) {
        exp_delete_files($files);
        // Deux envois identiques arrivés en même temps : le premier a gagné, tout va bien.
        if (db_fetch('SELECT id FROM tech_expenses WHERE technician_id = ? AND client_token = ?', [$techId, $token])) return '';
        error_log('[EMAE dépenses] '.$e->getMessage());
        return 'Enregistrement impossible, réessayez.';
    }
    exp_notify_office((int)db_last_id(), (string)$tech['name'], $d, false);
    return '';
}

/** Corrige une dépense pas encore validée : elle repasse « À vérifier ». Les nouvelles photos remplacent les anciennes. */
function exp_update(array $tech, int $id, array $post, string $today): string
{
    $row = exp_get($id, (int)$tech['id']);
    if (!$row || !exp_tech_editable($row)) return 'Cette dépense ne peut plus être modifiée.';
    $inQonto = (string)$row['qonto_tx'] !== '';
    if ($inQonto) $post = ['kind' => 'cb', 'amount' => number_format((float)$row['amount_ttc'], 2, '.', ''), 'date' => $row['expense_date']] + $post;   // relié à un paiement : son montant ne change plus
    [$d, $err] = exp_clean($post, $today);
    if ($err !== '') return $err;
    if ($d['intervention_id'] && !exp_iv_allowed($d['intervention_id'], (int)$tech['id'])) $d['intervention_id'] = null;
    [$new, $err] = exp_store_uploads('files', (int)$tech['id']);
    if ($err !== '') return $err;
    $old = exp_files($row);
    $n = exp_run("UPDATE tech_expenses SET kind = ?, expense_date = ?, amount_ttc = ?, merchant = ?, category = ?, intervention_id = ?, note = ?, files = ?, status = 'a_verifier', office_note = NULL, qonto_state = ?, qonto_msg = NULL, qonto_candidates = NULL, qonto_checked_at = NULL
        WHERE id = ? AND technician_id = ? AND status = ? AND qonto_state = ?",
        [$d['kind'], $d['expense_date'], $d['amount_ttc'], $d['merchant'], $d['category'], $d['intervention_id'], $d['note'], json_encode($new ?: $old),
         $d['kind'] !== 'cb' ? '' : ($inQonto && !$new && $row['qonto_sent_at'] ? 'envoye' : 'attente'), $id, (int)$tech['id'], $row['status'], $row['qonto_state']]);
    // Rien changé : soit la saisie est identique, soit le bureau vient de décider.
    $now = $n ? null : exp_get($id, (int)$tech['id']);
    if ($now && ($now['status'] !== $row['status'] || $now['qonto_state'] !== $row['qonto_state'])) { exp_delete_files($new); return 'Le bureau vient de traiter cette dépense : elle ne peut plus être modifiée.'; }
    if ($new) exp_delete_files($old);
    if ($row['status'] === 'a_corriger') exp_notify_office($id, (string)$tech['name'], $d, true);
    return '';
}

function exp_remove(int $techId, int $id): bool
{
    $row = exp_get($id, $techId);
    if (!$row || !exp_tech_removable($row) || exp_run('DELETE FROM tech_expenses WHERE id = ? AND technician_id = ? AND status = ? AND qonto_tx IS NULL', [$id, $techId, $row['status']]) !== 1) return false;
    exp_delete_files(exp_files($row));
    return true;
}

/** Exécute et renvoie le nombre de lignes touchées. */
function exp_run(string $sql, array $p): int
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->rowCount();
}

function exp_get(int $id, ?int $techId = null): ?array
{
    exp_table();
    return $techId === null ? db_fetch('SELECT * FROM tech_expenses WHERE id = ?', [$id])
        : db_fetch('SELECT * FROM tech_expenses WHERE id = ? AND technician_id = ?', [$id, $techId]);
}

function exp_notify_office(int $id, string $techName, array $d, bool $fixed): void
{
    if (!function_exists('disp_notify')) return;
    disp_notify('depense', ($fixed ? 'Dépense corrigée' : 'Dépense').' — '.$techName,
        exp_kinds()[$d['kind']].' · '.($d['merchant'] !== '' ? $d['merchant'].' · ' : '').number_format($d['amount_ttc'], 2, ',', ' ').' €', 'dispatcher/depenses.php#d'.$id);
}

/* ── Bureau ───────────────────────────────────────────────── */

/** Applique une décision du bureau. Retour : message d'erreur ou ''. */
function exp_decide(int $id, string $to, string $note, string $by): string
{
    $row = exp_get($id);
    if (!$row) return 'Dépense introuvable.';
    if (!isset(exp_next((string)$row['status'], (string)$row['kind'])[$to])) return 'Cette dépense a déjà changé d\'état : vérifiez la liste.';
    $note = mb_substr(trim($note), 0, 500);
    if (in_array($to, ['a_corriger', 'refuse'], true) && $note === '') return 'Écrivez au technicien ce qui ne va pas.';
    $n = exp_run('UPDATE tech_expenses SET status = ?, office_note = ?, decided_by = ?, decided_at = NOW(), settled_at = '.($to === 'regle' ? 'NOW()' : 'NULL').' WHERE id = ? AND status = ?',
        [$to, in_array($to, ['a_corriger', 'refuse'], true) ? $note : null, mb_substr($by, 0, 120), $id, $row['status']]);
    if ($n !== 1) return 'Cette dépense a déjà changé d\'état : vérifiez la liste.';
    integration_log('audit', 'dépense technicien #'.$id.' : '.$row['status'].' → '.$to, ['par' => $by]);
    $msg = ['a_corriger' => 'À corriger : '.$note, 'refuse' => 'Refusée : '.$note, 'regle' => $row['kind'] === 'frais' ? 'Remboursée' : ''][$to] ?? '';
    if ($msg !== '' && function_exists('push_send_to') && notif_enabled('notif_tech_push')) {
        try { push_send_to('tech', (int)$row['technician_id'], exp_title($row).' · '.number_format((float)$row['amount_ttc'], 2, ',', ' ').' €', $msg, notif_abs_url('tech/depenses.php'), 'depense-'.$id); }
        catch (Throwable $e) { error_log('[EMAE dépenses] push : '.$e->getMessage()); }
    }
    return '';
}

/** À vérifier : ce qui suit son cours tout seul dans Qonto n'y est pas. */
function exp_verify_sql(): string
{
    return "status = 'a_verifier' AND qonto_state NOT IN ('envoi', 'envoye'".(exp_qonto_auto() ? ", 'attente'" : '').')';
}

/** Vues de la page du bureau : clé => [libellé, condition SQL]. */
function exp_views(): array
{
    return [
        'verifier'   => ['À vérifier', exp_verify_sql()],
        'qonto'      => ['Qonto à regarder', "status IN ('a_verifier', 'valide') AND qonto_state IN ('".implode("', '", EXP_QONTO_ATTENTION)."')"],
        'encours'    => ['En cours', "status IN ('a_verifier', 'valide') AND qonto_state IN ('envoi', 'envoye')".(exp_qonto_auto() ? " OR (status = 'a_verifier' AND qonto_state = 'attente')" : '')],
        'rembourser' => ['À rembourser', "status = 'valide' AND kind = 'frais'"],
        'ranger'     => ['À mettre dans Qonto', "status = 'valide' AND kind = 'cb' AND qonto_state IN ('', 'attente')"],
        'corriger'   => ['Chez le technicien', "status = 'a_corriger'"],
        'toutes'     => ['Toutes', '1 = 1'],
    ];
}

/** Dépenses en double probables : même technicien, même date, même montant. @return array<int,true> */
function exp_doubles(array $rows): array
{
    $seen = []; $out = [];
    foreach ($rows as $r) {
        if ($r['status'] === 'refuse') continue;
        $k = $r['technician_id'].'|'.$r['expense_date'].'|'.number_format((float)$r['amount_ttc'], 2, '.', '');
        if (isset($seen[$k])) { $out[$seen[$k]] = true; $out[(int)$r['id']] = true; }
        else $seen[$k] = (int)$r['id'];
    }
    return $out;
}

/** Cellule de tableur : un texte qui commence comme une formule est neutralisé. */
function exp_csv_cell(string $s): string
{
    $s = str_replace(["\r", "\n"], ' ', $s);
    return preg_match('/^[=+\-@\t]/', $s) ? "'".$s : $s;
}

/** Nombre à vérifier, pour la pastille du menu. */
function exp_pending_count(): int
{
    exp_table();
    try { return (int)(db_fetch("SELECT COUNT(*) AS n FROM tech_expenses WHERE ".exp_verify_sql())['n'] ?? 0); }
    catch (Throwable $e) { return 0; }
}
