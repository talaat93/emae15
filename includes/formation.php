<?php
declare(strict_types=1);
/**
 * Formation des techniciens : cours illustrés et animés, lus dans l'espace technicien
 * (tech/formation.php), donc derrière l'identifiant et le mot de passe de chacun.
 *
 * Un cours = un dossier includes/formation/{cours}/ :
 *   pages.json   l'ordre des pages, leur titre et, si besoin, la partie qu'elles ouvrent
 *   cours.css    la mise en forme commune du cours
 *   {id}.html    une page, dessinée sur une surface de 1920 × 1080
 * Le dossier includes/ est interdit d'accès par le .htaccess : une page ne sort que par
 * tech/formation.php, après vérification de la connexion.
 *
 * Quatre appareils (formation_appareils()) : la chaudière gaz, sans préfixe, la chaudière à condensation
 * (« cd- »), la chaudière fioul (« fi- ») et le chauffe-eau électrique (« ce- »). Le préfixe est celui de toutes les clés de l'appareil :
 * cours, pièces, exercices, mesures. Un appareil de plus = une ligne là-bas, ses cours et ses données.
 *
 * Autour des cours : quiz (formation_quiz.php), pièces cliquables (formation_pieces.php), mesures,
 * entretien, exercices et codes défaut (formation_terrain.php), écrans (formation_vues.php).
 * Suivi et envoi des photos et vidéos : admin/formation.php.
 */
require_once __DIR__.'/formation_chauffe_eau.php';
require_once __DIR__.'/formation_fioul.php';
require_once __DIR__.'/formation_condensation.php';
require_once __DIR__.'/formation_quiz.php';
require_once __DIR__.'/formation_pieces.php';
require_once __DIR__.'/formation_terrain.php';
require_once __DIR__.'/formation_pannes.php';

/** Cours proposés, dans l'ordre d'affichage : identifiant => [titre, résumé]. */
function formation_catalogue(): array
{
    return [
        'securite' => ['Sécurité — À suivre en premier', 'Odeur de gaz, monoxyde de carbone, électricité, et ce que chacun a le droit de faire.'],
        'lecon1' => ['Leçon 1 — Comment une chaudière chauffe la maison', 'Le gaz, la flamme, le corps de chauffe, le radiateur et le circulateur.'],
        'lecon2' => ['Leçon 2 — L\'eau chaude sanitaire', 'L\'échangeur à plaques (eau/eau), la vanne 3 voies et le détecteur de débit.'],
        'lecon3' => ['Leçon 3 — La carte électronique et les sécurités', 'Les capteurs, les actionneurs, l\'allumage et la mise en sécurité.'],
        'entretien' => ['L\'entretien annuel, étape par étape', 'Les dix étapes communes à toutes les chaudières, puis ce qui change selon le combustible.'],
        'pannes' => ['30 pannes classiques', 'Pour chaque panne : la comprendre, puis la chercher pas à pas.'],
        'cours'  => ['Cours complet — La chaudière gaz à ventouse', 'La synthèse, avec le schéma de principe complet.'],
        'cd-lecon1' => ['Leçon 1 — Récupérer la chaleur des fumées', 'La condensation, le corps de chauffe, le siphon, l\'évacuation et la ventouse.'],
        'cd-lecon2' => ['Leçon 2 — Le brûleur et la flamme', 'Le ventilateur, la vanne gaz, l\'électrode, le démarrage et les codes.'],
        'cd-lecon3' => ['Leçon 3 — L\'eau, la régulation et le réglage', 'Le débit, les sondes, la courbe de chauffe, la modulation et la combustion.'],
        'cd-cours' => ['Cours complet — La chaudière à condensation', 'La synthèse : schéma complet, installation, mesures et règles 2027.'],
        'cd-entretien' => ['L\'entretien annuel de la chaudière à condensation', 'Neuf étapes : mesurer, nettoyer selon la notice, joints, siphon, réglage.'],
        'cd-pannes' => ['24 pannes de la chaudière à condensation', 'Pour chaque panne : la comprendre, puis la chercher pas à pas.'],
        'fi-lecon1' => ['Leçon 1 — De la cuve à la flamme', 'La cuve, le filtre, la pompe, l\'électrovanne, le gicleur et l\'étincelle.'],
        'fi-lecon2' => ['Leçon 2 — L\'allumage et les sécurités', 'Le cycle de démarrage, la cellule, le coffret et la surchauffe.'],
        'fi-lecon3' => ['Leçon 3 — L\'air, les fumées et le réglage', 'La suie, les mesures de combustion, le tirage et le CO.'],
        'fi-cours' => ['Cours complet — La chaudière à fioul', 'La synthèse : schéma complet, schéma électrique, mesures et règles.'],
        'fi-entretien' => ['L\'entretien annuel de la chaudière fioul', 'Neuf étapes : nettoyer, changer le gicleur, régler, mesurer, attester.'],
        'fi-pannes' => ['24 pannes de la chaudière à fioul', 'Pour chaque panne : la comprendre, puis la chercher pas à pas.'],
        'ce-lecon1' => ['Leçon 1 — Comment un chauffe-eau garde l\'eau chaude', 'La cuve, la résistance, le thermostat et l\'isolant.'],
        'ce-lecon2' => ['Leçon 2 — L\'eau, la pression et le groupe de sécurité', 'Le groupe, le siphon, le réducteur, l\'anode et le calcaire.'],
        'ce-lecon3' => ['Leçon 3 — L\'électricité, du tableau à la résistance', 'Les disjoncteurs, le contacteur, les heures creuses et le thermostat.'],
        'ce-cours' => ['Cours complet — Le chauffe-eau électrique', 'La synthèse, avec le schéma complet et le schéma électrique.'],
        'ce-entretien' => ['L\'entretien du chauffe-eau, étape par étape', 'Vider, ouvrir, détartrer, contrôler et remettre en service.'],
        'ce-pannes' => ['22 pannes du chauffe-eau électrique', 'Pour chaque panne : la comprendre, puis la chercher pas à pas.'],
    ];
}

/**
 * Rangement des cours : rubrique => [nom, description, rubrique parente, cours, outils de terrain ?].
 * Une rubrique sans cours s'affiche « À venir ». Ajouter un métier ou un appareil = une ligne ici.
 */
function formation_rubriques(): array
{
    return [
        'electricite'  => ['Électricité', 'Installation, dépannage, sécurité', '', [], false],
        'chauffage'    => ['Chauffage', 'Chaudières et pompes à chaleur', '', [], false],
        'plomberie'    => ['Plomberie', 'Eau froide, eau chaude, évacuation', '', [], false],
        'autres'       => ['Autres', 'Ventilation, climatisation, portail, automatismes', '', [], false],
        'chaudiere'    => ['Chaudière', 'Gaz, fioul, bois, granulés', 'chauffage', [], false],
        'pac'          => ['Pompe à chaleur', 'Air/eau, air/air, géothermie', 'chauffage', [], false],
        'chaudiere-gaz' => ['Chaudière à gaz', 'Le modèle classique à ventouse', 'chaudiere', ['lecon1', 'lecon2', 'lecon3', 'cours', 'entretien', 'pannes'], true],
        'chaudiere-condensation' => ['Chaudière à gaz à condensation', 'Condensats, siphon, basse température', 'chaudiere', ['cd-lecon1', 'cd-lecon2', 'cd-lecon3', 'cd-cours', 'cd-entretien', 'cd-pannes'], true],
        'chaudiere-fioul'    => ['Chaudière à fioul', 'Brûleur, gicleur, cuve', 'chaudiere', ['fi-lecon1', 'fi-lecon2', 'fi-lecon3', 'fi-cours', 'fi-entretien', 'fi-pannes'], true],
        'chaudiere-bois'     => ['Chaudière à bois', 'Bûches et bois déchiqueté', 'chaudiere', ['entretien'], false],
        'chaudiere-granules' => ['Chaudière à granulés', 'Silo, vis d\'alimentation, creuset', 'chaudiere', ['entretien'], false],
        'chauffe-eau' => ['Chauffe-eau électrique', 'Ballon à accumulation, mural ou sur socle', 'plomberie', ['ce-lecon1', 'ce-lecon2', 'ce-lecon3', 'ce-cours', 'ce-entretien', 'ce-pannes'], true],
        'chaudiere-electrique' => ['Chaudière électrique', 'Résistances et régulation', 'chaudiere', [], false],
    ];
}

/** Appareils de la formation : code (préfixe des clés) => [case, nom court]. '' = chaudière gaz. */
function formation_appareils(): array
{
    return ['' => ['chaudiere-gaz', 'Chaudière gaz'], 'cd' => ['chaudiere-condensation', 'Chaudière à condensation'], 'fi' => ['chaudiere-fioul', 'Chaudière fioul'], 'ce' => ['chauffe-eau', 'Chauffe-eau électrique']];
}

/** Appareil d'un cours, d'une pièce, d'une mesure ou d'un exercice, d'après sa clé. */
function formation_appareil(string $cle): string
{
    $p = strstr($cle, '-', true);
    return $p !== false && $p !== '' && isset(formation_appareils()[$p]) ? $p : '';
}

/** Appareil d'une case, ou null si la case n'est pas celle d'un appareil. */
function formation_appareil_de_case(string $r): ?string
{
    foreach (formation_appareils() as $a => $x) if ($x[0] === $r) return (string)$a;
    return null;
}

/** Garde, dans une liste indexée par clé, ce qui concerne un appareil. */
function formation_de(array $liste, string $app): array
{
    return array_filter($liste, static fn($k) => formation_appareil((string)$k) === $app, ARRAY_FILTER_USE_KEY);
}

/** Cours des pannes et case d'un appareil. */
function formation_cours_pannes(string $app): string { return ($app !== '' ? $app.'-' : '').'pannes'; }
function formation_case(string $app): string { return formation_appareils()[$app][0]; }

/** Sous-rubriques directes : identifiants. */
function formation_enfants(string $r): array
{
    return array_keys(array_filter(formation_rubriques(), static fn(array $x) => $x[2] === $r));
}

/** Tous les cours d'une rubrique et de ses sous-rubriques, sans doublon. */
function formation_cours_de(string $r): array
{
    $out = formation_rubriques()[$r][3] ?? [];
    foreach (formation_enfants($r) as $e) $out = array_merge($out, formation_cours_de($e));
    return array_values(array_unique($out));
}

/** Rubrique où un cours est rangé en premier ('' = à l'accueil). */
function formation_rubrique_du_cours(string $cours): string
{
    foreach (formation_rubriques() as $r => $x) if (in_array($cours, $x[3], true)) return $r;
    return '';
}

function formation_dir(): string { return __DIR__.'/formation'; }

/** Pages d'un cours : liste de ['id', 'titre', 'partie'?, 'de'? (cours d'origine d'une panne reprise)]. Vide si le cours est inconnu. */
function formation_pages(string $cours): array
{
    static $cache = [];
    if (isset($cache[$cours])) return $cache[$cours];
    if (!isset(formation_catalogue()[$cours])) return [];
    $json = @file_get_contents(formation_dir().'/'.$cours.'/pages.json');
    $data = $json === false ? null : json_decode($json, true);
    return $cache[$cours] = formation_avec_pannes($cours, is_array($data['pages'] ?? null) ? $data['pages'] : []);
}

/** Contenu d'une page, ou null. Seuls les identifiants listés dans pages.json sont lus. */
function formation_page(string $cours, string $id): ?string
{
    $n = array_search($id, array_column(formation_pages($cours), 'id'), true);
    if ($n === false) return null;
    $html = @file_get_contents(formation_dir().'/'.(formation_pages($cours)[$n]['de'] ?? $cours).'/'.$id.'.html');
    return $html === false ? null : $html;
}

function formation_css(string $cours): string
{
    if (!isset(formation_catalogue()[$cours])) return '';
    $css = (string)@file_get_contents(formation_dir().'/'.$cours.'/cours.css');
    if (isset(formation_pannes_lecons()[$cours])) $css .= "\n".formation_css(formation_cours_pannes(formation_appareil($cours)));
    return $css;
}

/**
 * Sommaire d'un cours : les pages qui se suivent avec le même titre (une panne = trois
 * pages) ne font qu'une ligne. Chaque ligne : ['n' => 1re page, 'nb', 'titre', 'partie'].
 */
function formation_sommaire(string $cours): array
{
    $out = [];
    foreach (formation_pages($cours) as $i => $p) {
        $partie = (string)($p['partie'] ?? '');
        $d = count($out) - 1;
        if ($d >= 0 && $partie === '' && $out[$d]['titre'] === $p['titre']) { $out[$d]['nb']++; continue; }
        $out[] = ['n' => $i + 1, 'nb' => 1, 'titre' => (string)$p['titre'], 'partie' => $partie];
    }
    return $out;
}

/* ── Suivi : pages lues, résultats, photos et vidéos ── */

function formation_tables(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    foreach ([
        "CREATE TABLE IF NOT EXISTS formation_lectures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tech_id INT NOT NULL,
            cours VARCHAR(40) NOT NULL,
            vues TEXT NOT NULL,
            maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tech_cours (tech_id, cours)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS formation_resultats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tech_id INT NOT NULL,
            epreuve VARCHAR(60) NOT NULL,
            score INT NOT NULL,
            total INT NOT NULL,
            fautes VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tech (tech_id, epreuve, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS formation_medias (
            cle VARCHAR(80) NOT NULL PRIMARY KEY,
            fichier VARCHAR(190) NOT NULL DEFAULT '',
            lien VARCHAR(500) NOT NULL DEFAULT '',
            maj DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ] as $sql) {
        try { db_execute($sql); } catch (Throwable $e) { error_log('[EMAE] formation : '.$e->getMessage()); }
    }
}

/** Ajoute des pages lues à un cours. */
function formation_lu(int $techId, string $cours, array $ids): void
{
    $connus = array_column(formation_pages($cours), 'id');
    $ids = array_values(array_intersect($connus, array_map('strval', $ids)));
    if (!$ids) return;
    formation_tables();
    $avant = formation_lectures($techId)[$cours]['vues'] ?? [];
    $vues = array_values(array_unique(array_merge($avant, $ids)));
    if (count($vues) === count($avant)) return;
    db_execute('INSERT INTO formation_lectures (tech_id, cours, vues, maj) VALUES (?,?,?,NOW())
                ON DUPLICATE KEY UPDATE vues = VALUES(vues), maj = NOW()', [$techId, $cours, implode(',', $vues)]);
}

/** cours => ['vues' => [ids], 'pct' => 0-100, 'maj']. */
function formation_lectures(int $techId): array
{
    formation_tables();
    $out = [];
    try { $rows = db_fetch_all('SELECT cours, vues, maj FROM formation_lectures WHERE tech_id = ?', [$techId]); }
    catch (Throwable $e) { return []; }
    // Une panne lue dans une leçon est lue aussi dans le cours des pannes, et inversement.
    $lues = []; $pannes = array_map(static fn() => [], formation_appareils()); $maj = [];
    foreach ($rows as $r) {
        $c = (string)$r['cours']; $lues[$c] = explode(',', (string)$r['vues']); $maj[$c] = (string)$r['maj'];
        $app = formation_appareil($c);
        foreach ($lues[$c] as $id) if (formation_est_panne($id)) { $pannes[$app][$id] = $id; $maj['+'.$app] = max($maj['+'.$app] ?? '', (string)$r['maj']); }
    }
    foreach (formation_catalogue() as $c => $_) {
        $app = formation_appareil($c); $connus = array_column(formation_pages($c), 'id');
        $vues = array_values(array_intersect($connus, array_merge($lues[$c] ?? [], $pannes[$app])));
        if (!$vues) continue;
        $r = ['maj' => $maj[$c] ?? $maj['+'.$app] ?? ''];
        $out[$c] = ['vues' => $vues, 'pct' => (int)floor(100 * count($vues) / count($connus)), 'maj' => (string)$r['maj']];
    }
    return $out;
}

function formation_resultat_ajouter(int $techId, string $epreuve, int $score, int $total, array $fautes = []): void
{
    formation_tables();
    db_execute('INSERT INTO formation_resultats (tech_id, epreuve, score, total, fautes) VALUES (?,?,?,?,?)',
        [$techId, $epreuve, $score, $total, implode(',', array_map('intval', $fautes))]);
}

/** épreuve => ['meilleur' => %, 'dernier' => %, 'essais', 'date', 'fautes' => n° ratés au dernier essai]. */
function formation_resultats(int $techId): array
{
    formation_tables();
    $out = [];
    try { $rows = db_fetch_all('SELECT epreuve, score, total, fautes, created_at FROM formation_resultats WHERE tech_id = ? ORDER BY id', [$techId]); }
    catch (Throwable $e) { return []; }
    foreach ($rows as $r) {
        $pct = (int)$r['total'] > 0 ? (int)floor(100 * (int)$r['score'] / (int)$r['total']) : 0;
        $k = (string)$r['epreuve'];
        $out[$k] = ['meilleur' => max($pct, $out[$k]['meilleur'] ?? 0), 'dernier' => $pct, 'essais' => ($out[$k]['essais'] ?? 0) + 1,
            'date' => (string)$r['created_at'], 'fautes' => $r['fautes'] === '' ? [] : array_map('intval', explode(',', (string)$r['fautes']))];
    }
    return $out;
}

/* Photos et vidéos envoyées par le bureau : storage/uploads/formation/, fermé au web (.htaccess),
   servies par tech/formation.php ou admin/formation.php après connexion. */

function formation_medias_dir(): string { return dirname(__DIR__).'/storage/uploads/formation'; }

/** clé (« photo:soupape », « video:gaz ») => ligne. */
function formation_medias(): array
{
    formation_tables();
    $out = [];
    try { foreach (db_fetch_all('SELECT * FROM formation_medias') as $r) $out[$r['cle']] = $r; } catch (Throwable $e) {}
    return $out;
}

function formation_media_cle_ok(string $cle): bool
{
    [$type, $slug] = array_pad(explode(':', $cle, 2), 2, '');
    return ($type === 'photo' && isset(formation_pieces()[$slug])) || ($type === 'video' && isset(formation_mesures()[$slug]));
}

/** Fichier à servir pour une clé : [chemin, type MIME] ou null. Photo de départ à défaut. */
function formation_media_fichier(string $cle): ?array
{
    if ($cle === 'photo:chaudiere-ouverte') return [formation_dir().'/photos/chaudiere-ouverte.jpg', 'image/jpeg'];
    if (!formation_media_cle_ok($cle)) return null;
    $f = basename((string)(formation_medias()[$cle]['fichier'] ?? ''));
    if ($f !== '' && is_file(formation_medias_dir().'/'.$f)) {
        $mimes = ['jpg' => 'image/jpeg', 'mp4' => 'video/mp4', 'mov' => 'video/quicktime', 'webm' => 'video/webm'];
        return [formation_medias_dir().'/'.$f, $mimes[pathinfo($f, PATHINFO_EXTENSION)] ?? 'application/octet-stream'];
    }
    $slug = substr($cle, 6);
    $dep = str_starts_with($cle, 'photo:') ? (formation_pieces()[$slug]['photo'][0] ?? '') : '';
    return $dep !== '' ? [formation_dir().'/photos/'.$dep.'.jpg', 'image/jpeg'] : null;
}

/** Envoie le fichier au navigateur, par morceaux si demandé (l'iPhone l'exige pour une vidéo). */
function formation_media_servir(string $cle): never
{
    $m = formation_media_fichier($cle);
    if ($m === null || !is_file($m[0])) { http_response_code(404); exit; }
    [$chemin, $mime] = $m;
    session_write_close();
    while (ob_get_level() > 0) ob_end_clean();
    $taille = (int)filesize($chemin); $de = 0; $a = $taille - 1;
    header('Content-Type: '.$mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    header_remove('Pragma'); header_remove('Expires');
    header('Accept-Ranges: bytes');
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $r) && ($r[1] !== '' || $r[2] !== '')) {
        if ($r[1] === '') $de = max(0, $taille - (int)$r[2]);
        else { $de = (int)$r[1]; if ($r[2] !== '') $a = min($a, (int)$r[2]); }
        if ($de > $a || $de >= $taille) { http_response_code(416); header('Content-Range: bytes */'.$taille); exit; }
        http_response_code(206);
        header("Content-Range: bytes $de-$a/$taille");
    }
    header('Content-Length: '.($a - $de + 1));
    $fh = fopen($chemin, 'rb'); fseek($fh, $de);
    for ($reste = $a - $de + 1; $reste > 0 && !feof($fh) && !connection_aborted();) {
        $bloc = (string)fread($fh, min(262144, $reste)); $reste -= strlen($bloc);
        echo $bloc; flush();
    }
    exit;
}

/**
 * Enregistre une photo ou une vidéo envoyée par le bureau. '' si tout va bien, sinon le message.
 * Une photo est réduite et réencodée : la position GPS du téléphone n'est jamais gardée.
 */
function formation_media_envoyer(string $cle, string $champ): string
{
    if (!formation_media_cle_ok($cle)) return 'Emplacement inconnu.';
    $f = $_FILES[$champ] ?? null;
    if (!$f || empty($f['name'])) return 'Aucun fichier choisi.';
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) return upload_refus_raison($champ) ?: 'Envoi interrompu, réessayez.';
    $dir = formation_medias_dir();
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess', "Require all denied\n");
    $mime = (string)mime_content_type((string)$f['tmp_name']);
    $nom = str_replace(':', '-', $cle).'-'.bin2hex(random_bytes(6));
    if (str_starts_with($cle, 'photo:')) {
        $lire = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$mime] ?? '';
        if ($lire === '' || !function_exists($lire)) return upload_refus_raison($champ);
        $img = @$lire((string)$f['tmp_name']);
        if (!$img) return 'Cette photo est illisible, essayez-en une autre.';
        $sens = $mime === 'image/jpeg' && function_exists('exif_read_data') ? (int)(@exif_read_data((string)$f['tmp_name'])['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$sens] ?? 0;
        if ($angle) $img = imagerotate($img, $angle, 0);
        if (imagesx($img) > 1400) $img = imagescale($img, 1400);
        $fond = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($fond, 0, 0, imagecolorallocate($fond, 255, 255, 255));
        imagecopy($fond, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
        $nom .= '.jpg';
        if (!imagejpeg($fond, $dir.'/'.$nom, 84)) return 'Enregistrement impossible sur le serveur.';
    } else {
        $ext = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'][$mime] ?? '';
        if ($ext === '') return '« '.$f['name'].' » n\'est pas une vidéo MP4, MOV ou WebM.';
        $nom .= '.'.$ext;
        if (!move_uploaded_file((string)$f['tmp_name'], $dir.'/'.$nom)) return 'Enregistrement impossible sur le serveur.';
    }
    formation_media_retirer($cle);
    db_execute('REPLACE INTO formation_medias (cle, fichier, lien, maj) VALUES (?,?,?,NOW())', [$cle, $nom, '']);
    return '';
}

function formation_media_retirer(string $cle): void
{
    $f = basename((string)(formation_medias()[$cle]['fichier'] ?? ''));
    if ($f !== '') @unlink(formation_medias_dir().'/'.$f);
    db_execute('DELETE FROM formation_medias WHERE cle = ?', [$cle]);
}

/** Lien vers une vidéo hébergée ailleurs (ex. YouTube « non répertoriée »). */
function formation_media_lien(string $cle, string $lien): string
{
    if (!formation_media_cle_ok($cle)) return 'Emplacement inconnu.';
    if (!preg_match('#^https://[^\s"<>]+$#', $lien) || strlen($lien) > 500) return 'Le lien doit commencer par https://';
    formation_media_retirer($cle);
    db_execute('REPLACE INTO formation_medias (cle, fichier, lien, maj) VALUES (?,?,?,NOW())', [$cle, '', $lien]);
    return '';
}

/** Dessins des pièces, repris du schéma complet : pièce => SVG. */
function formation_dessins(): array
{
    static $d = null;
    return $d ??= (array)json_decode((string)@file_get_contents(formation_dir().'/dessins.json'), true);
}
