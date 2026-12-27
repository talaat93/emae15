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
 */

/** Cours proposés, dans l'ordre d'affichage : identifiant => [titre, résumé]. */
function formation_catalogue(): array
{
    return [
        'lecon1' => ['Leçon 1 — Comment une chaudière chauffe la maison', 'Le gaz, la flamme, l\'échangeur, le radiateur et le circulateur.'],
        'lecon2' => ['Leçon 2 — L\'eau chaude sanitaire', 'L\'échangeur à plaques, la vanne 3 voies et le détecteur de débit.'],
        'lecon3' => ['Leçon 3 — La carte électronique et les sécurités', 'Les capteurs, les actionneurs, l\'allumage et la mise en sécurité.'],
        'pannes' => ['30 pannes classiques', 'Pour chaque panne : la comprendre, puis la chercher pas à pas.'],
        'cours'  => ['Cours complet — La chaudière gaz à ventouse', 'La synthèse, avec le schéma de principe complet.'],
    ];
}

function formation_dir(): string { return __DIR__.'/formation'; }

/** Pages d'un cours : liste de ['id', 'titre', 'partie'?]. Vide si le cours est inconnu. */
function formation_pages(string $cours): array
{
    static $cache = [];
    if (isset($cache[$cours])) return $cache[$cours];
    if (!isset(formation_catalogue()[$cours])) return [];
    $json = @file_get_contents(formation_dir().'/'.$cours.'/pages.json');
    $data = $json === false ? null : json_decode($json, true);
    return $cache[$cours] = is_array($data['pages'] ?? null) ? $data['pages'] : [];
}

/** Contenu d'une page, ou null. Seuls les identifiants listés dans pages.json sont lus. */
function formation_page(string $cours, string $id): ?string
{
    if (!in_array($id, array_column(formation_pages($cours), 'id'), true)) return null;
    $html = @file_get_contents(formation_dir().'/'.$cours.'/'.$id.'.html');
    return $html === false ? null : $html;
}

function formation_css(string $cours): string
{
    if (!isset(formation_catalogue()[$cours])) return '';
    return (string)@file_get_contents(formation_dir().'/'.$cours.'/cours.css');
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
