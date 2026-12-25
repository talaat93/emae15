<?php
declare(strict_types=1);

/* ═══════════════════════════════════════════════════
   PAGES MÉTIER × VILLE : /intervention/{ville}/{métier}
   Pour la recherche « électricien Dole » : la page reprend le métier ET la ville.
   Destination des groupes d'annonces Google Ads (une page par groupe). Une page n'est
   indexée par Google que si elle a un contenu propre (chantiers du métier dans le
   secteur) ; sinon « noindex » : elle sert aux annonces sans faire doublon.
═══════════════════════════════════════════════════ */

/** Métiers déclinés par ville : slug d'adresse => [métier du site, intitulé]. */
function city_trades(): array
{
    return [
        'electricien'   => ['electricite',   'Électricien'],
        'plombier'      => ['plomberie',     'Plombier'],
        'chauffagiste'  => ['chauffage',     'Chauffagiste'],
        'climatisation' => ['climatisation', 'Climatisation'],
    ];
}

/**
 * Villes sans page plombier (décision du propriétaire, 04/12/2026) : villes ajoutées pour le
 * chauffage, l'électricité et la climatisation. Pas de page /intervention/{ville}/plombier,
 * pas de carte « Plomberie » ni de lien vers ce métier sur leurs pages.
 */
function city_sans_plomberie(): array
{
    return ['chenove', 'fontaine-les-dijon', 'is-sur-tille', 'nuits-saint-georges', 'saint-claude', 'clairvaux-les-lacs',
            'champagnole', 'arbois', 'poligny', 'morteau', 'saone'];
}

/** Métiers déclinés pour une ville (city_trades() sans la plomberie pour les villes concernées). */
function city_trades_for(string $slug): array
{
    $t = city_trades();
    if (in_array($slug, city_sans_plomberie(), true)) unset($t['plombier']);
    return $t;
}

/** Slug d'adresse d'un métier du site (« electricite » → « electricien »), ou ''. */
function city_trade_slug(string $trade): string
{
    foreach (city_trades() as $slug => [$t]) if ($t === $trade) return $slug;
    return '';
}

/** Ville dont le nom correspond (« Lons-Le-Saunier », « Besançon »…), ou null. */
function city_page_by_name(string $nom): ?array
{
    return city_page(trim((string)preg_replace('/[^a-z0-9]+/', '-', text_ascii_lower($nom)), '-'));
}

/** Chantiers du métier faits dans la ville ou une commune voisine. */
function city_trade_reals(array $c, string $trade, int $limit = 3): array
{
    $rows = array_filter(realisations_local(200, $c['nom'], $c['voisines']), static fn(array $r): bool =>
        $r['local'] > 0 && in_array($trade, realisation_trades((string)($r['service_type'] ?? '')), true));
    return array_slice(array_values($rows), 0, $limit);
}

/**
 * Chantiers montrés sur la page : ceux du métier, les plus proches d'abord, puis ceux faits ailleurs
 * (chaque carte affiche sa vraie ville). Ne sert qu'à l'affichage : l'ouverture à Google ne compte
 * que les chantiers locaux (city_trade_reals).
 */
function city_trade_reals_shown(array $c, string $trade, int $limit = 3): array
{
    $rows = array_filter(realisations_local(1000, $c['nom'], $c['voisines']), static fn(array $r): bool =>
        in_array($trade, realisation_trades((string)($r['service_type'] ?? '')), true));
    return array_slice(array_values($rows), 0, $limit);
}

/** Ouverte à Google : chantiers du métier dans le secteur, ou contenu rédigé pour la page. */
function city_trade_indexable(array $c, string $tslug): bool
{
    $t = city_trades()[$tslug][0] ?? '';
    return $t !== '' && (city_trade_content($c['slug'], $tslug) !== null || city_trade_reals($c, $t) !== []);
}

/** Lignes « Déplacement et main-d'œuvre » de la page Tarifs (vide si la page est désactivée). */
function city_trade_price_rows(): array
{
    if (!tarifs_enabled()) return [];
    $g = tarifs_groups()[0] ?? null;
    $rows = [];
    foreach ((array)($g['rows'] ?? []) as $r) {
        [$l, $p] = array_pad(array_values((array)$r), 2, '');
        if (trim((string)$p) !== '') $rows[] = [trim((string)$l), trim((string)$p)];
    }
    return $rows;
}

/** Réponse « combien ça coûte », construite depuis la page Tarifs : jamais un prix recopié à la main. */
function city_trade_price_answer(): string
{
    $forfait = $mo = '';
    foreach (city_trade_price_rows() as [$l, $p]) {
        $ll = text_ascii_lower($l);
        if ($forfait === '' && str_starts_with($ll, 'forfait')) $forfait = $p;
        elseif ($mo === '' && str_starts_with($ll, 'main')) $mo = $p;
    }
    if ($forfait === '') return 'Le prix du déplacement vous est annoncé au téléphone, avant tout départ ; les travaux font l\'objet d\'un devis gratuit.';
    $s = 'En urgence, le forfait déplacement + diagnostic (30 minutes de main-d\'œuvre incluses) coûte '
       .(preg_match('/^\d/u', $forfait) && str_contains($forfait, ' à ') ? 'de ' : '').$forfait.'.';
    if ($mo !== '') $s .= ' Au-delà, la main-d\'œuvre est comptée à la demi-heure, '.$mo.'.';
    return $s.' Tout supplément (soir, week-end, nuit, secteur éloigné) vous est annoncé au téléphone avant le départ ; les pièces et travaux font l\'objet d\'un devis gratuit.';
}

/**
 * Photos de terrain des pages ville × métier, trois emplacements sous la ligne de flottaison :
 *   vehicule     (A) après « Pourquoi EMAE à … »  : véhicule floqué, secteur ;
 *   intervention (B) dans « Intervention en 3 étapes » : technicien, équipement ;
 *   equipe       (C) avant le formulaire de devis final : équipe, chantier.
 * Photos envoyées depuis l'admin (Contenus › Photos des pages ville, admin/terrain_photos.php) :
 *   ct_photo_{emplacement}_{métier}  photo propre au métier, prioritaire ;
 *   ct_photo_{emplacement}           photo pour toutes les pages.
 * Sans photo : rien n'est affiché (jamais d'image cassée ni de photo d'illustration).
 * L'image servie est une copie réduite à 1200 px (+ WebP) quand le serveur sait la produire.
 */
function city_trade_photo_slots(): array
{
    return [
        'vehicule'     => ['A', 'Véhicule floqué, secteur', 'sous « Pourquoi EMAE à … »'],
        'intervention' => ['B', 'Technicien en intervention, équipement pro', 'sous « Intervention en 3 étapes »'],
        'equipe'       => ['C', 'Équipe, chantier', 'juste avant le formulaire de devis final'],
    ];
}

/** Photo d'un emplacement : ['path', 'key'] (métier d'abord, sinon toutes les pages), ou null. */
function city_trade_photo(string $slot, string $trade): ?array
{
    foreach (['ct_photo_'.$slot.'_'.$trade, 'ct_photo_'.$slot] as $k) {
        $path = ltrim(setting_plain($k), '/');
        if ($path !== '' && !str_contains($path, '..') && is_file(dirname(__DIR__).'/'.$path)) return ['path' => $path, 'key' => $k];
    }
    return null;
}

/** <figure> d'un emplacement photo ('' sans photo) : dimensions réelles + ratio fixe (pas de CLS), chargement différé. */
function render_city_trade_photo(string $slot, array $c, string $trade, string $metier): string
{
    $p = city_trade_photo($slot, $trade);
    if (!$p) return '';
    $small = image_resized_variant($p['path'], 1200);
    $sz = $small ? [$small['w'], $small['h']] : @getimagesize(dirname(__DIR__).'/'.$p['path']);
    if (!$sz || $sz[0] < 1 || $sz[1] < 1) return '';
    $label = mb_strtolower(service_template($trade)['label'], 'UTF-8');
    [$alt, $cap] = match ($slot) {
        'vehicule'     => ['Véhicule d\'intervention EMAE, '.$metier.' '.$c['a'].' et dans les communes voisines', 'Véhicule d\'intervention EMAE'],
        'intervention' => ['Technicien EMAE en intervention ('.$label.'), dépannage et installation '.$c['a'], 'Technicien EMAE en intervention'],
        default        => ['L\'équipe EMAE, '.$metier.' '.$c['a'].' ('.$c['dep_code'].')', 'L\'équipe EMAE'],
    };
    return '<figure class="ct-photo">'.picture_html($p['path'], $alt, ['width' => $sz[0], 'height' => $sz[1], 'loading' => 'lazy', 'decoding' => 'async'])
         .'<figcaption>'.e($cap).'</figcaption></figure>';
}

/**
 * Même photo de terrain sur la page métier (11/12/2026, demande du gérant) : véhicule sous « Zones couvertes »,
 * technicien sous « Intervention en 3 étapes ». Mêmes photos que les pages ville (admin › Photos des pages ville).
 */
function render_service_photo(string $slot, string $trade): string
{
    $p = city_trade_photo($slot, $trade);
    // Électricité (25/12/2026) : jamais la photo commune « toutes les pages » (une clim/PAC) ;
    // seulement une photo propre à l'électricité, envoyée dans l'admin (Photos des pages ville).
    if ($p && $trade === 'electricite' && $p['key'] !== 'ct_photo_'.$slot.'_electricite') return '';
    if (!$p) return '';
    $small = image_resized_variant($p['path'], 1200);
    $sz = $small ? [$small['w'], $small['h']] : @getimagesize(dirname(__DIR__).'/'.$p['path']);
    if (!$sz || $sz[0] < 1 || $sz[1] < 1) return '';
    $label = mb_strtolower(service_template($trade)['label'], 'UTF-8');
    [$alt, $cap] = match ($slot) {
        'vehicule'     => [geo_replace('Véhicule d\'intervention EMAE, '.$label.' {en_region}'), 'Véhicule d\'intervention EMAE'],
        'intervention' => ['Technicien EMAE en intervention ('.$label.')', 'Technicien EMAE en intervention'],
        default        => ['L\'équipe EMAE ('.$label.')', 'L\'équipe EMAE'],
    };
    return '<figure class="ct-photo">'.picture_html($p['path'], $alt, ['width' => $sz[0], 'height' => $sz[1], 'loading' => 'lazy', 'decoding' => 'async'])
         .'<figcaption>'.e($cap).'</figcaption></figure>';
}

/** Intitulé de la page : « Électricien à Dole », « Climatisation à Dole ». */
function city_trade_title(array $c, string $tslug): string
{
    return city_trades()[$tslug][1].' '.$c['a'];
}

/** Délai annoncé sur les pages ville × métier (confirmé par le gérant le 21/11/2026 : sur place en 2h maximum, comme dans les annonces). */
function city_trade_delay_text(): string
{
    return 'Sur place en moins de 2h. Le prix du déplacement vous est annoncé au téléphone avant de partir.';
}

/** Métier dans le surtitre du haut de page (« Dépannage chauffage & PAC – Dole (39) et environs »). */
function city_trade_hero_label(string $trade): string
{
    return ['chauffage' => 'chauffage & PAC', 'electricite' => 'électricité', 'plomberie' => 'plomberie', 'climatisation' => 'climatisation'][$trade] ?? $trade;
}

/** Question d'accroche du haut de page, selon le métier. */
function city_trade_hero_question(string $trade): string
{
    return [
        'chauffage'     => "Chaudière ou pompe à chaleur à l'arrêt ?",
        'electricite'   => 'Plus de courant ou disjoncteur qui saute ?',
        'plomberie'     => "Fuite d'eau, WC bouché ou plus d'eau chaude ?",
        'climatisation' => 'Climatisation en panne ou qui ne refroidit plus ?',
    ][$trade] ?? 'Une panne ?';
}

/** Pastilles orange du haut de page (29/11/2026, demande du gérant) ; suivies de la pastille bleue « 24h/24 – 7j/7 ». */
function city_trade_hero_badges(string $trade): array
{
    return [
        'chauffage'     => ['Urgence panne chauffage', 'Chauffagiste qualifié'],
        'electricite'   => ['Urgence panne électrique', 'Électricien qualifié'],
        'plomberie'     => ["Urgence fuite d'eau", 'Plombier qualifié'],
        'climatisation' => ['Urgence panne clim', 'Technicien clim qualifié'],
    ][$trade] ?? [];
}

/**
 * Appel direct (29/11/2026, demande du gérant) : un seul gros bouton orange « Appeler maintenant »,
 * des repères courts dessous, et « être rappelé » en simple lien pour ne pas lui faire concurrence.
 * « Non surtaxé » et non « gratuit » : un numéro en 03 est facturé comme un appel local.
 */
function render_call_now_cta(): string
{
    return '<div class="call-now">'
         . '<a class="btn btn-p btn-lg call-now-btn" href="'.e(company_phone_link()).'">'.icon_svg('phone').' <span>Appeler maintenant — '.e(company_phone()).'</span></a>'
         . '<p class="call-now-micro"><span class="call-now-dot" aria-hidden="true"></span>Disponible maintenant · Réponse directe · Appel non surtaxé</p>'
         . '<a class="call-now-alt" href="#etre-rappele">ou être rappelé gratuitement →</a>'
         . '</div>';
}

/**
 * Titre de la page métier (11/12/2026) : la question d'ouverture (« Chaudière en panne ? ») passe en orange,
 * comme la ville sur les pages ville × métier. Titre sans question : affiché tel quel.
 */
function service_hero_h1_html(string $h1): string
{
    if (preg_match('/^([^?]{3,80}\?)\s+(\S.*)$/su', trim($h1), $m)) {
        return '<em>'.e($m[1]).'</em><br>'.e($m[2]);
    }
    return e($h1);
}

/**
 * Accroche de la page métier (11/12/2026) : les questions du début (« Plus de chauffage ? Plus d'eau chaude ? »)
 * en gras blanc sur leur ligne, comme l'accroche des pages ville × métier ; le reste du texte dessous.
 */
function service_hero_lead_html(string $desc): string
{
    if (preg_match('/^((?:[^?.!]{2,80}\?\s*)+)(\S.*)$/su', trim($desc), $m)) {
        return '<strong style="color:#fff;font-weight:700;">'.e(trim($m[1])).'</strong><br>'.service_lead_more_html(service_lead_depts_html(e($m[2])));
    }
    return service_lead_more_html(service_lead_depts_html(e($desc)));
}

/**
 * Accroche plus courte sur téléphone (25/12/2026) : ce qui est entre [[ ]] (villes en plus)
 * n'apparaît que sur ordinateur, pour que le haut de page tienne sur un écran.
 */
function service_lead_more_html(string $html): string
{
    return str_replace(['[[', ']]'], ['<span class="lead-more">', '</span>'], $html);
}

/**
 * « Doubs (25) » dans l'accroche (25/12/2026, demande du gérant) : le nom du département
 * en blanc, son numéro entre parenthèses en orange et en gras. Reçoit du texte déjà échappé.
 */
function service_lead_depts_html(string $html): string
{
    return (string)preg_replace(
        "/(\\p{Lu}[\\p{L}]*(?:(?:-|&#039;)\\p{L}+)*) \\((\\d{2,3}|2A|2B)\\)/u",
        '<span style="color:#fff;">$1</span> <strong style="color:#F07B1D;font-weight:700;">($2)</strong>',
        $html
    );
}

/**
 * Pastilles du haut de la page métier (11/12/2026, demande du gérant) : deux au plus, sur une ligne,
 * comme les pages ville × métier. Celles qui répètent le titre ou l'accroche sont écartées en premier.
 */
function service_hero_badges(array $badges, string $texte, int $max = 2, string $trade = ''): array
{
    // Pastilles choisies par le gérant (11/12/2026) : « Chauffage en panne », la recherche la plus tapée.
    $choisies = ['chauffage' => ['Chauffage en panne', 'Entretien annuel']][$trade] ?? null;
    if ($choisies !== null) return array_slice($choisies, 0, $max);
    $norm = static fn(string $s): string => mb_strtolower(str_replace(['’', '‘'], "'", trim($s)), 'UTF-8');
    $t = $norm($texte);
    $badges = array_values(array_filter(array_map(static fn($b) => trim(is_array($b) ? (string)reset($b) : (string)$b), $badges), 'strlen'));
    $neufs  = array_values(array_filter($badges, static fn(string $b): bool => !str_contains($t, $norm($b))));
    return array_slice(array_values(array_unique(array_merge($neufs, $badges))), 0, $max);
}

/**
 * Paragraphe de présentation de la page métier (11/12/2026, demande du gérant) : la phrase
 * « En période de froid, les dépannages urgents sont prioritaires. » ressort en orange.
 */
function service_intro_html(string $para): string
{
    $h = (string)preg_replace('/(En période de froid[^.!?]*[.!?])/u', '<strong class="svc-intro-hl">$1</strong>', e($para), 1);
    // Numéro cliquable (appel direct depuis un téléphone)
    $tel = e(company_phone());
    return $tel !== '' ? (string)preg_replace('/'.preg_quote($tel, '/').'/u', '<a href="'.e(company_phone_link()).'">'.$tel.'</a>', $h, 1) : $h;
}

/**
 * Présentation de la page métier fixée par le gérant (11/12/2026), à la place du texte de l'admin ;
 * null pour les métiers qui gardent le texte de l'admin.
 */
function service_intro_fixed(string $sk): ?string
{
    if ($sk !== 'chauffage') return null;
    return "Chaudière en panne, plus de chauffage ou plus d'eau chaude ? Nos équipes interviennent pour le diagnostic, la réparation, l'entretien annuel et le remplacement de vos équipements, avec rapport remis après chaque passage.\n\n"
         ."En période de froid, les dépannages urgents sont prioritaires. Nos équipes interviennent en Côte-d'Or, dans le Jura et le Doubs — notamment autour de Dijon, Beaune, Dole, Lons-le-Saunier, Besançon et les communes voisines. "
         ."Contactez-nous au ".company_phone()." ou demandez un rappel avant tout déplacement.";
}

/**
 * Texte sous le grand titre des pages Chauffage et Électricité (25/12/2026, texte du gérant).
 * Site principal : le texte exact du gérant (Doubs, Jura, Côte-d'Or). Sous-sites de zone :
 * même texte, avec le secteur et les villes de la zone, pour ne pas annoncer la Bourgogne
 * ailleurs. Les questions du début ressortent en gras (service_hero_lead_html).
 */
function service_hero_lead_fixed(string $sk): ?string
{
    // [questions du début, fin de phrase] par métier (chauffage et électricité : textes du gérant)
    $txt = [
        'chauffage'   => ["Plus de chauffage ? Plus d'eau chaude ?", 'pour dépanner vos chaudières et pompes à chaleur.'],
        'electricite' => ['Plus de courant ? Un disjoncteur qui saute ?', 'pour dépanner, sécuriser et mettre aux normes votre installation électrique.'],
    ][$sk] ?? null;
    if ($txt === null) return null;
    if (zone_ctx_slug() === '') {
        return $txt[0]." Grâce à nos techniciens répartis dans le Doubs (25), le Jura (39) et la Côte-d'Or (21), "
             ."EMAE intervient vite près de chez vous — Besançon, Dole, Dijon, Beaune[[, Pontarlier, Lons-le-Saunier, Montbéliard]] et alentours — ".$txt[1];
    }
    return geo_replace($txt[0]." Grâce à nos techniciens répartis {en_region}, "
             ."EMAE intervient vite près de chez vous — {ville} et alentours — ".$txt[1]);
}

/** Ligne d'entretien, de remplacement ou d'installation (pas une panne urgente). */
function city_trade_is_projet(string $p): bool
{
    return (bool)preg_match('/^(entretien|remplacement|installation|pose|mise aux normes|passage)\b|entretien annuel/iu', trim($p));
}

/**
 * Bloc « Prix annoncés » (11/12/2026, texte du gérant) : page métier et pages ville × métier.
 * Prix TTC avec la TVA à 10 % (logement de plus de 2 ans) ; l'équivalent HT est donné à côté.
 * [dessin, titre, explication, prix principal, précision du prix]
 */
function city_trade_price_lines(): array
{
    return [
        ['diagnostic', 'Forfait déplacement + diagnostic (30 min incluses)', 'Prise en charge sur votre secteur, recherche de panne et premières vérifications incluses.',
         'De 119 € à 152,90 € TTC', 'soit 108,18 € à 139 € HT, en urgence'],
        ['outil', "Main-d'œuvre suivante", "Uniquement au-delà des 30 minutes incluses, facturée à la demi-heure.",
         '69 € HT / h', 'soit 75,90 € TTC / h'],
        ['pieces', 'Pièces et réparation', 'Aucun remplacement engagé sans votre accord préalable.',
         'Devis clair et gratuit', 'avant travaux'],
        ['urgence', 'Soir, week-end, nuit ou secteur éloigné', "Tout supplément éventuel vous est annoncé de vive voix avant le départ de l'équipe, pour décider en toute transparence.",
         'Annoncé avant le départ', ''],
    ];
}

/** Bloc « Prix annoncés » (cartes), commun à la page métier et aux pages ville × métier ; '' si la page Tarifs est désactivée. */
function render_price_block(string $trade, string $label): string
{
    if (!city_trade_price_rows()) return '';
    ob_start(); ?>
<section class="sec sec-navy px-sec" id="prix"><div class="wrap" style="max-width:1040px;">
  <div class="svc-label">Prix annoncés</div>
  <h2 class="section-title">Ce que vous payez, <em>annoncé avant de partir</em></h2>
  <ul class="px-cards">
    <?php foreach (city_trade_price_lines() as $i => [$ico, $t, $d, $prix, $sous]): ?>
    <li class="px-card<?= $i === 0 ? ' px-card--main' : '' ?>">
      <div class="px-card-top"><img src="<?= e(service_icon_url($ico)) ?>" alt="" width="34" height="34" loading="lazy"><h3><?= e($t) ?></h3></div>
      <p class="px-card-d"><?= e($d) ?></p>
      <p class="px-card-p"><strong><?= e($prix) ?></strong><?php if ($sous !== ''): ?> <span><?= e($sous) ?></span><?php endif; ?></p>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($trade === 'chauffage') echo render_rdv_prestation_cta('entretien-chaudiere'); ?>
  <p class="px-foot">TVA à 10 % pour les travaux dans un logement de plus de 2 ans (20 % pour un logement plus récent). <a href="<?= e(route_url('tarifs').'#tarifs-'.$trade) ?>">Tous nos prix en <?= e(mb_strtolower($label, 'UTF-8')) ?> →</a></p>
</div></section>
<?php
    return (string)ob_get_clean();
}

/**
 * Pannes ajoutées à toutes les pages d'un métier, même quand le texte de la page (en base, modifiable
 * dans l'admin) ne les cite pas (30/11/2026, demande du gérant). Pas de doublon : une panne déjà
 * citée avec ses mots-clés n'est pas répétée.
 */
function city_trade_pannes_ajoutees(string $trade, array $pannes): array
{
    $ajouts = ['chauffage' => [['/eau chaude/iu', "Plus d'eau chaude"]]];
    foreach ($ajouts[$trade] ?? [] as [$rx, $panne]) {
        if (!array_filter($pannes, static fn($p) => preg_match($rx, (string)$p))) $pannes[] = $panne;
    }
    return $pannes;
}

/**
 * Début du H1 (30/11/2026, texte du gérant) : « Chauffagiste d’urgence à Dole : intervention &
 * dépannage rapide ». La climatisation n'est pas un métier : « Climatisation en urgence ».
 */
function city_trade_h1_pro(string $pro): string
{
    return $pro === 'Climatisation' ? 'Climatisation en urgence' : $pro.' d’urgence';
}

/**
 * Phrase sous la question du hero (30/11/2026, texte du gérant) : la ville et sa première commune
 * voisine, par exemple « autour de Dole et Tavaux ».
 */
function city_trade_hero_lead(array $c): string
{
    $v = trim((string)($c['voisines'][0] ?? ''));
    return 'Sur place en moins de 2h autour de '.$c['nom'].($v !== '' ? ' et '.$v : '').', prix confirmé avant déplacement.';
}

function render_city_trade_page(array $c, string $tslug): void
{
    [$trade, $pro] = city_trades()[$tslug];
    $clim  = $trade === 'climatisation';
    $metier = $clim ? 'technicien climatisation' : mb_strtolower($pro, 'UTF-8');
    $tpl   = service_template($trade);
    $reals = city_trade_reals_shown($c, $trade);
    // « Près de {ville} » seulement si tous les chantiers montrés sont vraiment dans le secteur.
    $realsLocal = $reals !== [] && min(array_column($reals, 'local')) > 0;
    $nom   = $c['nom'];
    $titre = city_trade_title($c, $tslug);
    $txt   = city_trade_content($c['slug'], $tslug) ?? [];
    $meta = [
        'title'       => trim((string)($txt['title'] ?? '')) ?: $titre.' ('.$c['dep_code'].') – Dépannage 7j/7 | '.company_name(),
        'description' => claim_clean((string)($txt['meta'] ?? ''), '') ?: (($clim ? 'Dépannage, entretien et installation de climatisation' : $pro.' pour vos dépannages et travaux')
                         .' '.$c['a'].' et ses environs ('.$c['dep'].'). Prix annoncé avant déplacement, devis gratuit, urgences 7j/7.'),
        'canonical'   => url_for('intervention/'.$c['slug'].'/'.$tslug),
    ];
    if (!city_trade_indexable($c, $tslug)) $meta['robots'] = 'noindex, follow';
    $prix = city_trade_price_rows();
    render_head($meta);
    $origin = rtrim(absolute_url('/'), '/');
    echo '<script type="application/ld+json">'.json_encode([
        '@context' => 'https://schema.org', '@type' => 'Service',
        'name' => $titre, 'serviceType' => $tpl['label'],
        'provider' => ['@id' => $origin.'/#entreprise'],
        'areaServed' => array_merge([['@type' => 'City', 'name' => $nom, 'postalCode' => $c['cp']]],
                                    array_map(static fn(string $v): array => ['@type' => 'City', 'name' => $v], $c['voisines'])),
        'url' => absolute_url($meta['canonical']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG).'</script>';
    render_header(route_url($trade));
    $cards  = service_cards_v14();
    $signs  = array_values(array_filter(array_map(static fn($s) => trim(is_array($s) ? (string)($s['v'] ?? reset($s)) : (string)$s), (array)$tpl['signs']), 'strlen'));
    $faq = [];
    if ($txt) {
        // Page rédigée : prix (depuis la page Tarifs), délai, questions propres au métier et à la ville, assurance.
        $faq[] = ['Combien coûte '.($clim ? 'un dépannage de climatisation' : 'l\'intervention d\'un '.$metier).' '.$c['a'].' ?', city_trade_price_answer()];
        // Entretien de chaudière : prix de la page Tarifs (fourchette), jamais recopié ici.
        if ($trade === 'chauffage' && ($_pe = tarif_price('chauffage', 'Entretien annuel de chaudière')) !== '')
            $faq[] = ['Combien coûte l\'entretien annuel d\'une chaudière '.$c['a'].' ?', $_pe.', hors déplacement, selon l\'appareil (gaz, fioul, condensation…) et son accès. Le prix exact, déplacement compris, vous est annoncé avant le rendez-vous, que vous pouvez prendre en ligne.'];
        $_tr = city_travel_label($c['slug']);
        $faq[] = ['Pouvez-vous venir aujourd\'hui '.$c['a'].' ?', 'Les urgences sont prises 24h/24 et 7j/7.'.($_tr !== '' ? ' Le temps de trajet estimé jusqu\'à '.$nom.' est de '.$_tr.', selon la distance et hors circulation.' : '').' Le délai réel dépend des interventions en cours : nous vous le confirmons au téléphone avant de partir, pour que vous ne restiez pas à attendre sans savoir.'];
        unset($_pe, $_tr);
        foreach ((array)($txt['faq'] ?? []) as [$q, $a]) if (!claim_unsupported($q.' '.$a)) $faq[] = [(string)$q, (string)$a];
        $L = legal_info();
        if (in_array($trade, $L['assurance_metiers'], true) && ($L['assurance_fin'] === '' || date('Y-m-d') <= $L['assurance_fin']))
            $faq[] = ['Êtes-vous assurés pour ces travaux ?', 'Oui : '.$L['assurance'].' L\'attestation est envoyée sur simple demande.'];
    }
    $faq[] = ['Intervenez-vous '.$c['a'].' ?', 'Oui, '.$c['a'].' et dans les communes voisines : '.geo_enumerer(array_slice($c['voisines'], 0, 6)).'. Votre adresse n\'est pas citée ? Appelez-nous pour vérifier.'];
    // FAQ générale du métier (la même que sur la page métier), ajoutée à toutes les pages ville.
    $_seen = array_map(static fn(array $f): string => mb_strtolower(trim($f[0]), 'UTF-8'), $faq);
    foreach ($tpl['faq'] as [$q, $a]) {
        $q = trim((string)$q); $a = faq_answer_fix($q, (string)$a);
        if ($q === '' || trim($a) === '' || in_array(mb_strtolower($q, 'UTF-8'), $_seen, true)) continue;
        $faq[] = [$q, $a]; $_seen[] = mb_strtolower($q, 'UTF-8');
    }
    unset($_seen);
    // Ordre des blocs voulu par le propriétaire (24/11/2026) : hero, garanties, prix, pannes + appareils + marques,
    // réalisations du métier, ancrage local, méthode, signes d'alerte et sécurité, FAQ (6 questions), devis, maillage.
    $faqTop = array_slice($faq, 0, 6);
    $equip  = city_trade_equipment($trade);
    $brands = $tpl['brands_on'] ? array_values(array_filter(array_map(fn($b) => trim(is_array($b) ? (string)reset($b) : (string)$b), (array)$tpl['brands']), 'strlen')) : [];
    [$alerteTitre, $alerte] = city_trade_safety($trade);
    // La ligne « odeur de gaz » de la liste devient l'encadré de sécurité : pas de doublon.
    if ($alerte !== '') $signs = array_values(array_filter($signs, static fn(string $s): bool => !preg_match('/odeur de gaz|enedis/iu', $s)));
    $pannes = array_values(array_filter((array)($txt['pannes'] ?? []), static fn($p) => !claim_unsupported((string)$p)));
    // Pannes urgentes d'abord ; entretien, remplacement et installation à part, juste en dessous (29/11/2026).
    $projets = array_values(array_filter($pannes, 'city_trade_is_projet'));
    $pannes  = array_values(array_filter($pannes, static fn($p) => !city_trade_is_projet((string)$p)));
    $pannes  = city_trade_pannes_ajoutees($trade, $pannes);
    $local  = array_values(array_filter((array)($txt['local'] ?? []), static fn($l) => !claim_unsupported(implode(' ', (array)$l))));
    $steps = [1 => ['Diagnostic sur place', 'Le technicien recherche la cause de la panne et vous l\'explique simplement.'],
              2 => ['Devis clair avant travaux', 'Vous connaissez le prix avant toute réparation et vous décidez : rien n\'est fait sans votre accord.'],
              3 => ['Réparation aux normes', 'Réparation ou installation dans les règles de l\'art, puis facture détaillée en fin d\'intervention.']];
    ?>
<?php $heroPhoto = service_hero_photo($trade); ?>
<section class="page-hero hero-glow<?= $heroPhoto !== '' ? ' svc-hero-img' : '' ?>"<?= $heroPhoto !== '' ? ' style="'.hero_bg_style($heroPhoto).'"' : '' ?>>
<?php if ($heroPhoto !== ''): ?><div class="svc-hero-overlay"></div><?php endif; ?>
<div class="wrap svc-hero-grid">
  <div class="svc-hero-content">
    <?php /* Haut de page (29/11/2026, demande du gérant) : surtitre, titre et accroche identiques pour chaque ville */ ?>
    <div class="ph-eyebrow">Dépannage <?= e(city_trade_hero_label($trade)) ?> – <?= e($nom) ?> (<?= e($c['dep_code']) ?>) et environs</div>
    <h1 class="ph-h1"><?= e(city_trade_h1_pro($pro)) ?> <em class="ph-h1-ville"><?= e($c['a']) ?></em>&nbsp;: intervention &amp; dépannage rapide</h1>
    <p class="ph-lead"><strong style="color:#fff;font-weight:700;"><?= e(city_trade_hero_question($trade)) ?></strong><br><?= e(city_trade_hero_lead($c)) ?></p>
    <div class="ph-badges ph-badges--line">
      <?php foreach (city_trade_hero_badges($trade) as $b): ?><span class="ph-badge hl"><?= e($b) ?></span><?php endforeach; ?>
      <span class="ph-badge">24h/24 – 7j/7</span>
    </div>
    <?= render_call_now_cta() ?>
    <?= render_google_badge() ?>
  </div>
  <div class="hero-form" id="etre-rappele">
    <div class="hero-card">
      <div class="hero-card-tag">Rappel gratuit</div>
      <h2><?= e(callback_card_title('Être rappelé')) ?></h2>
      <?php render_quote_form($cards, 'service_'.$trade, 'rappel', ['ville' => $c]); ?>
    </div>
  </div>
</div></section>
<?php /* ── 2. Garanties clés ── */ ?>
<?= render_trust_band($trade) ?>

<?php /* ── 3. Pannes, appareils et marques (une seule grille) ── */ ?>
<section class="sec sec-navy"><div class="wrap" style="max-width:1040px;">
  <div class="svc-label">Nos interventions <?= e($c['a']) ?></div>
  <h2 class="section-title">Pannes, appareils et marques <em>que nous traitons</em></h2>
  <div class="ct-repair">
    <?php if ($pannes): ?>
    <div class="ct-repair-col">
      <h3 class="ct-repair-h">Les pannes</h3>
      <ul class="sign-list"><?php foreach ($pannes as $p): ?><li><?= e((string)$p) ?></li><?php endforeach; ?></ul>
      <?php if ($projets): ?>
      <h3 class="ct-repair-h ct-repair-h--sub">Entretien &amp; remplacement</h3>
      <ul class="sign-list sign-list--projet"><?php foreach ($projets as $p): ?><li><?= e((string)$p) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
    <?php elseif ($projets): ?>
    <div class="ct-repair-col">
      <h3 class="ct-repair-h">Entretien &amp; remplacement</h3>
      <ul class="sign-list sign-list--projet"><?php foreach ($projets as $p): ?><li><?= e((string)$p) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
    <?php if ($equip): ?>
    <div class="ct-repair-col">
      <h3 class="ct-repair-h">Les appareils</h3>
      <ul class="ct-equip"><?php foreach ($equip as [$ico, $nomA]): ?><li><img src="<?= e(service_icon_url($ico)) ?>" alt="" width="36" height="36" loading="lazy"><span><?= e($nomA) ?></span></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($brands): ?>
  <div class="ct-brands">
    <h3 class="ct-repair-h"><?= e($tpl['brands_title']) ?></h3>
    <?= render_brand_list($brands) ?>
    <p class="brands-note"><?= e(setting('svc_brands_note', 'Marques citées à titre indicatif : nous sommes un réparateur indépendant, sans lien avec ces fabricants.')) ?></p>
  </div>
  <?php endif; ?>
  <div class="ct-relance">
    <p><strong>Votre marque ou votre panne n'est pas listée ?</strong><br>Appelez-nous : diagnostic rapide au téléphone.</p>
    <a class="btn btn-p btn-lg call-now-btn" href="<?= e(company_phone_link()) ?>"><?= icon_svg('phone') ?> <span>Appeler — <?= e(company_phone()) ?></span></a>
  </div>
  <?php if (!$prix && $trade === 'chauffage') echo render_rdv_prestation_cta('entretien-chaudiere'); ?>
  <p class="section-lead" style="margin-top:1.25rem;"><a href="<?= e(route_url($trade)) ?>">Toutes nos prestations en <?= e(mb_strtolower($tpl['label'], 'UTF-8')) ?> →</a></p>
</div></section>

<?php /* ── 4. Prix annoncés (après les pannes : le client voit d'abord ce qu'on répare) ── */ echo render_price_block($trade, $tpl['label']); ?>

<?php /* ── 5. Réalisations du métier ── */ if ($reals): ?>
<section class="sec sec-navy" id="realisations"><div class="wrap" style="max-width:1040px;">
  <div class="svc-label"><?= e(setting('svc_reals_label', 'Nos réalisations')) ?></div>
  <?php if ($realsLocal): ?>
  <h2 class="section-title">Chantiers près de <em><?= e($nom) ?></em></h2>
  <?php else: ?>
  <h2 class="section-title">Nos chantiers <em>en <?= e(['electricite' => 'électricité', 'plomberie' => 'plomberie', 'chauffage' => 'chauffage', 'climatisation' => 'climatisation'][$trade]) ?></em></h2>
  <?php endif; ?>
  <div class="reals-grid" style="margin-top:1.75rem;">
    <?php foreach ($reals as $r): ?>
    <div class="real-card"><?php render_realisation_media($r); ?>
      <div class="real-body">
        <h3 class="real-h"><?= e($r['title']) ?></h3>
        <?php if (trim((string)($r['description'] ?? '')) !== ''): ?><p class="real-p"><?= e(trim((string)$r['description'])) ?></p><?php endif; ?>
        <?= realisation_meta($r) ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="section-lead" style="margin-top:1.25rem;"><a href="<?= e(url_with_query(route_url('realisations'), ['metier' => $trade])) ?>"><?= e(setting('reals_btn', 'Voir toutes nos réalisations')) ?> →</a></p>
</div></section>
<?php endif; ?>

<?php /* ── 6. Ancrage local ── */ ?>
<section class="sec sec-navy"><div class="wrap" style="max-width:1040px;">
  <div class="svc-label">Proximité</div>
  <h2 class="section-title"><?= e($nom) ?> <em>et ses environs</em></h2>
  <?php if ($txt && claim_clean((string)($txt['intro'] ?? ''), '') !== ''): ?><p class="section-lead"><?= e((string)$txt['intro']) ?></p><?php endif; ?>
  <div class="prox-grid"><div>
    <p class="section-lead">Notre <?= e($metier) ?> <?= ($bp = city_base_proche($c['slug'])) !== '' ? 'part de notre base de '.e($bp).' et intervient' : 'intervient' ?> <?= e($c['a']) ?> comme dans les communes voisines. <?= e(city_trade_delay_text()) ?></p>
    <?= render_city_travel($c) ?>
    <div class="zone-chips" style="margin-top:1rem;">
      <span class="zone-chip" style="font-weight:700;">📍 <?= e($nom) ?> (<?= e($c['cp']) ?>)</span>
      <?php foreach ($c['voisines'] as $v): ?><span class="zone-chip"><?= e($v) ?></span><?php endforeach; ?>
    </div>
  </div>
  <?= render_zone_map(['depts' => [$c['dep_code']], 'focus' => $c['slug']]) ?>
  </div>
  <?php if ($local): ?>
  <div class="assur-grid">
    <?php foreach ($local as [$lt, $lx]): ?><div class="assur-card"><h3><?= e((string)$lt) ?></h3><p><?= e((string)$lx) ?></p></div><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?= render_city_trade_photo('vehicule', $c, $trade, $metier) /* A : ancrage local */ ?>
</div></section>

<?php /* ── 7. Méthode en 3 étapes ── */ ?>
<section class="sec sec-card"><div class="wrap">
  <div class="svc-label"><?= e(setting('svc_process_label', 'Notre méthode')) ?></div>
  <h2 class="section-title">Intervention en <em>3 étapes</em></h2>
  <div class="steps-grid" style="margin-top:1.5rem;">
    <?php foreach ($steps as $i => [$st, $sx]): ?>
    <div class="step-card"><div class="step-num"><?= $i ?></div><div><h3 class="step-h"><?= e(setting('svc_method_'.$i.'_title', $st)) ?></h3><p class="step-p"><?= e(claim_clean(setting('svc_method_'.$i.'_text', $sx))) ?></p></div></div>
    <?php endforeach; ?>
  </div>
  <?= render_city_trade_photo('intervention', $c, $trade, $metier) /* B : preuve technique */ ?>
</div></section>

<?php /* ── 8. Signes d'alerte et sécurité ── */ if ($signs || $alerte !== ''): ?>
<section class="sec sec-navy"><div class="wrap" style="max-width:960px;">
  <div class="svc-label"><?= e(setting('svc_signs_label', 'Signes d\'alerte')) ?></div>
  <h2 class="section-title"><?= e($tpl['signs_title']) ?></h2>
  <?php if ($alerte !== ''): ?><div class="px-alert" role="note"><strong><?= e($alerteTitre) ?></strong><p><?= e($alerte) ?></p></div><?php endif; ?>
  <?php if ($signs): ?><ul class="sign-list"><?php foreach ($signs as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?= render_call_now_cta() ?>
</div></section>
<?php endif; ?>

<?php /* ── 9. FAQ : les 6 questions clés ── */ ?>
<section class="sec sec-card"><div class="wrap" style="max-width:860px;">
  <div class="svc-label">FAQ</div>
  <h2 class="section-title">Questions <em>fréquentes</em></h2>
  <div class="sfaq-list" style="margin-top:1.5rem;">
    <?php foreach ($faqTop as [$q, $a]): ?><details class="sfaq-item"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?>
  </div>
  <p class="section-lead" style="margin-top:1.25rem;"><a href="<?= e(route_url('faq')) ?>">Toutes nos questions fréquentes →</a></p>
  <script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn(array $f): array => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqTop)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</div></section>

<?php /* ── 10. Formulaire de devis complet ── */ ?>
<section class="sec sec-navy"><div class="wrap" style="max-width:700px;">
  <?= render_city_trade_photo('equipe', $c, $trade, $metier) /* C : confiance finale, avant le contact */ ?>
  <div class="svc-label"><?= e(setting('svc_form_label', 'Devis gratuit')) ?> <?= e(mb_strtolower($tpl['label'], 'UTF-8')) ?> <?= e($c['a']) ?></div>
  <div class="qs-card">
    <div class="hero-card-tag">📋 <?= e(setting('svc_form_tag', 'Votre technicien')) ?> <?= e(mb_strtolower($tpl['label'], 'UTF-8')) ?></div>
    <h2 style="font-family:var(--font-h);font-size:1.4rem;font-weight:800;color:#fff;margin-bottom:1.35rem;"><?= e(setting('svc_form_title', 'Devis gratuit')) ?></h2>
    <?php render_quote_form($cards, 'service_'.$trade, 'devis', ['ville' => $c]); ?>
  </div>
</div></section>

<?php /* ── 11. Maillage local (juste avant le pied de page) ── */ ?>
<section class="sec sec-card ct-links"><div class="wrap" style="max-width:960px;">
  <?php $_pn_list = pannes_for_trade($trade); if ($_pn_list): ?>
  <div class="svc-label">Pannes fréquentes : que faire ?</div>
  <div class="px-chips">
    <?php foreach ($_pn_list as $_pn): ?><a class="px-chip" href="<?= e(route_url($_pn['slug'])) ?>"><?= e($_pn['icon'].' '.$_pn['h1']) ?></a><?php endforeach; ?>
  </div>
  <?php endif; unset($_pn_list, $_pn); ?>
  <p style="margin-top:1.25rem;font-size:.9rem;color:var(--t2);line-height:1.8;">
    Aussi <?= e($c['a']) ?> : <?php $l = []; foreach (city_trades_for($c['slug']) as $ts => [, $pp]) if ($ts !== $tslug) $l[] = '<a href="'.e(url_for('intervention/'.$c['slug'].'/'.$ts)).'">'.e($pp).'</a>'; echo implode(' · ', $l); ?>
    — <a href="<?= e($c['url']) ?>">tous nos métiers <?= e($c['a']) ?></a><br>
    <?= e($pro) ?> ailleurs : <?php $l = []; foreach (array_keys(city_pages()) as $s) if ($s !== $c['slug'] && isset(city_trades_for($s)[$tslug])) { $x = city_page($s); $l[] = '<a href="'.e(url_for('intervention/'.$s.'/'.$tslug)).'">'.e($x['nom']).'</a>'; } echo implode(' · ', $l); ?>
  </p>
</div></section>
<?php
    render_footer();
}

/** Offre du métier (cartes en plus, prestations, RDV entretien ; Enedis est en FAQ depuis le 25/12/2026) : commune à la page métier et aux pages ville × métier. */
function render_service_offer_block(array $tpl, string $sk, bool $rdv = true): void
{
    ?>
  <?php
  // Bloc propre à un métier : prestation recherchée sur Google (chauffe-eau).
  $svcExtras = [
      'chauffage' => [
          ['chauffe-eau', setting('svc_chauffage_ecs_title', 'Chauffe-eau et ballon d\'eau chaude'),
                 setting('svc_chauffage_ecs_text', 'Plus d\'eau chaude ? Nous dépannons et remplaçons les chauffe-eau électriques, les ballons d\'eau chaude et la production d\'eau chaude des chaudières : résistance, thermostat, groupe de sécurité, fuite du ballon. Remplacement complet si l\'appareil est hors d\'usage, avec mise en service le jour même quand c\'est possible.')],
      ],
  ][$sk] ?? [];
  ?>
  <?php if ($svcExtras): ?>
  <div class="ofr-extras">
    <?php foreach ($svcExtras as [$ico, $t, $d]): ?>
    <div class="ofr-card"><span class="ofr-ico"><img src="<?= e(service_icon_url($ico)) ?>" alt="" width="64" height="64" loading="lazy"></span><h3 class="ofr-h"><?= e($t) ?></h3><p class="ofr-p"><?= e($d) ?></p></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="svc-label"><?= e(setting('svc_offer_label','Notre offre')) ?></div>
  <h2 class="section-title"><?= e($tpl['offer_title']) ?></h2>
  <p class="section-lead svc-lead"><?= e(setting('svc_offer_lead','Urgence, entretien ou projet : voici les prestations que nous réalisons le plus souvent. Pour toute autre demande, décrivez-nous votre besoin, nous vous disons rapidement si nous pouvons intervenir.')) ?></p>
  <?php $svcOffers = service_offer_cards((array)$tpl['offer_items']); ?>
  <?php /* Grille (25/12/2026) : toutes les prestations visibles d'un coup, plus de carrousel qui coupait la dernière carte. */ ?>
  <div class="ofr ofr--grid">
    <div class="ofr-scroller" role="list" aria-label="<?= e($tpl['offer_title']) ?>">
      <?php foreach ($svcOffers as $o): ?>
      <article class="ofr-card" role="listitem">
        <span class="ofr-ico"><img src="<?= e(service_icon_url($o['icon'])) ?>" alt="" width="64" height="64" loading="lazy"></span>
        <h3 class="ofr-h"><?= e($o['title']) ?></h3>
        <?php if ($o['text'] !== ''): ?><p class="ofr-p"><?= e($o['text']) ?></p><?php endif; ?>
      </article>
      <?php endforeach; unset($o); ?>
    </div>
  </div>
  <?php if ($rdv && $sk === 'chauffage') echo render_rdv_prestation_cta('entretien-chaudiere'); ?>
<?php
}

/** Appareils pris en charge sur les pages ville × métier : [dessin, nom] (le chauffage reprend la liste de la page métier). */
function city_trade_equipment(string $trade): array
{
    return service_equipment_items($trade) ?: ([
        'electricite' => [
            ['tableau', 'Tableau électrique'], ['eclair', 'Disjoncteurs et différentiels'], ['prise', 'Prises et interrupteurs'],
            ['ampoule', 'Éclairage intérieur et extérieur'], ['cablage', 'Câblage et circuits'], ['radiateur', 'Radiateurs électriques'],
            ['chauffe-eau', 'Chauffe-eau électrique'], ['interphone', 'Interphone et sonnette'],
        ],
        'plomberie' => [
            ['robinet', 'Robinets et mitigeurs'], ['sanitaires', 'WC, lavabos, douches et baignoires'], ['chauffe-eau', 'Chauffe-eau et ballon d\'eau chaude'],
            ['fuite', 'Canalisations, raccords et vannes'], ['debouchage', 'Évacuations et siphons'], ['lave-linge', 'Raccordement lave-linge et lave-vaisselle'],
        ],
        'climatisation' => [
            ['clim', 'Climatiseur mural (monosplit)'], ['clim', 'Climatisation multisplit'], ['ventilation', 'Climatisation gainable'],
            ['pac', 'Pompe à chaleur air/air réversible'], ['fluide', 'Circuit frigorifique et fluide'], ['thermometre', 'Télécommande et régulation'],
        ],
    ][$trade] ?? []);
}

/** Encadré de sécurité du bloc « Signes d'alerte » : [titre, texte], ou ['', '']. */
function city_trade_safety(string $trade): array
{
    return [
        'chauffage'   => ['Odeur de gaz : le bon réflexe', 'Ne touchez à aucun interrupteur, n\'allumez aucune flamme, ouvrez les fenêtres, fermez le robinet de gaz si vous pouvez le faire sans danger, sortez du logement et appelez Urgence Sécurité Gaz au 0 800 47 33 33 (appel gratuit, 24h/24).'],
        'electricite' => [setting('svc_electricite_enedis_title', 'Coupure dans tout le quartier ou le village ?'), setting('svc_electricite_enedis_text', 'Si vos voisins n\'ont plus de courant non plus, la panne vient du réseau public : appelez Enedis au 09 72 67 50 suivi du numéro de votre département (21, 25, 39…), gratuit 24h/24. Si vous êtes le seul sans électricité, c\'est votre installation : appelez-nous.')],
        'plomberie'   => ['Fuite importante : le bon réflexe', 'Fermez le robinet d\'arrivée d\'eau (souvent près du compteur). Si l\'eau touche une prise ou le tableau électrique, coupez le disjoncteur général sans toucher l\'eau, puis appelez-nous.'],
    ][$trade] ?? ['', ''];
}

/** Logo d'une marque (assets/img/marques/{saunier-duval}.svg|png|webp), ou ''. */
function brand_logo_path(string $b): string
{
    $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', function_exists('text_ascii_lower') ? text_ascii_lower($b) : strtolower($b)), '-');
    foreach (['svg', 'png', 'webp'] as $ext) if ($slug !== '' && is_file(dirname(__DIR__).'/assets/img/marques/'.$slug.'.'.$ext)) return 'assets/img/marques/'.$slug.'.'.$ext;
    return '';
}

/** Liste des marques (texte ; logos quand le fichier existe dans assets/img/marques/{marque}.svg|png). */
function render_brand_list(array $brands): string
{
    // Logos d'abord (cases de même taille), puis les marques sans logo en une ligne de texte.
    $logos = ''; $texte = [];
    foreach ($brands as $b) {
        $logo = brand_logo_path($b);
        if ($logo === '') { $texte[] = $b; continue; }
        $sz = @getimagesize(dirname(__DIR__).'/'.$logo);
        $logos .= '<li><img src="'.e(asset_url($logo)).'" alt="'.e($b).'"'.($sz ? ' width="'.(int)$sz[0].'" height="'.(int)$sz[1].'"' : '').' loading="lazy" decoding="async"></li>';
    }
    if ($logos === '') return '<ul class="ct-brand-list">'.implode('', array_map(static fn(string $b): string => '<li>'.e($b).'</li>', $texte)).'</ul>';
    return '<ul class="ct-brand-logos">'.$logos.'</ul>'
         .($texte ? '<p class="ct-brand-more">Et aussi : '.e(implode(', ', $texte)).'.</p>' : '');
}

/**
 * Bandeau défilant des marques du métier (page métier et pages ville × métier).
 * Logos chargés tout de suite et à taille réservée (11/12/2026) : en chargement différé, le second
 * exemplaire (celui qui fait la boucle) arrivait vide à l'écran et la piste changeait de longueur en route.
 */
function render_service_brands(array $tpl): string
{
    $brands = array_values(array_filter(array_map(fn($b) => trim(is_array($b) ? (string)reset($b) : (string)$b), (array)$tpl['brands']), 'strlen'));
    if (!$brands || !$tpl['brands_on']) return '';
    ob_start(); ?>
<!-- Marques : bandeau défilant (texte, pas de logos de fabricants) -->
<section class="brands" aria-label="<?= e($tpl['brands_title']) ?>">
  <div class="wrap"><p class="brands-h"><?= e($tpl['brands_title']) ?></p></div>
  <div class="brands-band">
    <div class="brands-track">
      <?php for ($i = 0; $i < 2; $i++): ?>
      <ul class="brands-list"<?= $i ? ' aria-hidden="true"' : '' ?>>
        <?php foreach ($brands as $b): $_lg = brand_logo_path($b); $_sz = $_lg !== '' ? @getimagesize(dirname(__DIR__).'/'.$_lg) : false; ?><li<?= $_lg !== '' ? ' class="has-logo"' : '' ?>><?php if ($_lg !== ''): ?><img src="<?= e(asset_url($_lg)) ?>" alt="<?= $i ? '' : e($b) ?>"<?= $_sz ? ' width="'.(int)$_sz[0].'" height="'.(int)$_sz[1].'"' : ' height="34"' ?> decoding="async"><?php else: ?><?= e($b) ?><?php endif; ?></li><?php endforeach; unset($_lg, $_sz); ?>
      </ul>
      <?php endfor; unset($i, $b); ?>
    </div>
  </div>
</section>
<?php
    return (string)ob_get_clean();
}

/** Appareils pris en charge, par métier : [dessin, nom]. */
function service_equipment_items(string $sk): array
{
    return [
        'chauffage' => [
            ['pac', 'Pompe à chaleur air/eau'], ['clim', 'Pompe à chaleur air/air'],
            ['chaudiere', 'Chaudière gaz'], ['chaudiere', 'Chaudière à condensation'],
            ['chaudiere', 'Chaudière fioul'], ['flamme', 'Chaudière bois (bûches)'],
            ['flamme', 'Chaudière à granulés (pellets)'], ['eclair', 'Chaudière électrique'],
            ['chauffe-eau', 'Chauffe-eau électrique (cumulus)'], ['chauffe-eau', "Ballon d'eau chaude"],
            ['pac', 'Chauffe-eau thermodynamique'], ['flamme', 'Chauffe-eau gaz'],
            ['radiateur', 'Radiateurs et plancher chauffant'], ['thermometre', 'Thermostat et régulation'],
        ],
    ][$sk] ?? [];
}

/**
 * Appareils de l'encadré fixe de la page métier, par famille (11/12/2026, demande du gérant) :
 * [famille => [[dessin, libellé court], …]]. Libellés courts : la famille donne le contexte.
 */
function service_equipment_groups(string $sk): array
{
    return [
        'chauffage' => [
            'Chaudières' => [
                ['chaudiere', 'Gaz'], ['chaudiere', 'Condensation'], ['chaudiere', 'Fioul'],
                ['flamme', 'Bois'], ['flamme', 'Granulés'], ['eclair', 'Électrique'],
            ],
            'Pompes à chaleur' => [
                ['pac', 'Air / eau'], ['clim', 'Air / air'],
            ],
            'Eau chaude & régulation' => [
                ['chauffe-eau', 'Chauffe-eau électrique'], ['pac', "Thermo\u{AD}dynamique"], ['flamme', 'Chauffe-eau gaz'],
                ['chauffe-eau', "Ballon d'eau chaude"], ['radiateur', 'Radiateurs & plancher chauffant'],
                ['thermometre', 'Thermostat & régulation'],
            ],
        ],
        // Électricité (25/12/2026, demande du gérant) : même encadré que le chauffage, à la place du long texte.
        'electricite' => [
            'Pannes' => [
                ['eclair', 'Plus de courant'], ['urgence', 'Disjoncteur qui saute'],
                ['diagnostic', 'Court-circuit'], ['prise', 'Prise qui chauffe'],
            ],
            'Tableau & circuits' => [
                ['tableau', 'Tableau électrique'], ['tableau', 'Différentiels'],
                ['cablage', 'Câblage & circuits'], ['conformite', 'Mise aux normes'],
            ],
            'Équipements' => [
                ['prise', 'Prises & interrupteurs'], ['ampoule', 'Éclairage'], ['radiateur', 'Radiateurs électriques'],
                ['chauffe-eau', 'Chauffe-eau électrique'], ['interphone', 'Interphone & sonnette'],
            ],
        ],
    ][$sk] ?? [];
}

/** Les trois prestations de l'encadré fixe, en synthèse : [dessin, titre, texte court]. */
function service_equipment_prestations(string $sk): array
{
    return [
        'chauffage' => [
            ['urgence', 'Dépannage & urgence', 'Diagnostic et remise en route : panne, code erreur, pression, bruit.'],
            ['entretien', 'Entretien annuel', 'Visite obligatoire : contrôles, réglages et rapport.'],
            ['installation', 'Installation & remplacement', 'Pose, remplacement (chaudière → PAC) et mise en service.'],
        ],
        'electricite' => [
            ['urgence', 'Dépannage & urgence', 'Recherche de la panne et remise en service, de jour comme de nuit.'],
            ['tableau', 'Tableau & mise aux normes', 'Remplacement du tableau et des différentiels, norme NF C 15-100.'],
            ['installation', 'Installation & rénovation', 'Prises, circuits, éclairage, rénovation complète.'],
        ],
    ][$sk] ?? [];
}

/**
 * Encadré fixe « appareils et prestations » de la page métier (11/12/2026, demande du gérant) :
 * remplace l'ancien bandeau défilant des appareils. Appareils groupés par famille à gauche,
 * prestations en courtes cartes à droite (dessous sur mobile), réassurance en bas.
 */
function render_service_equipment(string $sk): string
{
    $groups = service_equipment_groups($sk);
    if (!$groups) return '';
    $prest = service_equipment_prestations($sk);
    ob_start(); ?>
<section class="sec sec-navy eqp-sec" aria-labelledby="eqp-titre"><div class="wrap">
  <div class="eqp">
    <div class="eqp-head">
      <div class="svc-label"><?= $sk === 'electricite' ? 'Pannes &amp; prestations' : 'Appareils &amp; prestations' ?></div>
      <h2 class="section-title" id="eqp-titre"><?= $sk === 'electricite' ? 'Les pannes et équipements que nous <em>dépannons</em>' : 'Les appareils que nous <em>dépannons et entretenons</em>' ?></h2>
    </div>
    <div class="eqp-grid">
      <div class="eqp-app">
        <?php foreach ($groups as $famille => $items): ?>
        <div class="eqp-row">
          <h3 class="eqp-fam"><?= e($famille) ?></h3>
          <ul class="eqp-items">
            <?php foreach ($items as [$ico, $nom]): ?><li><img src="<?= e(service_icon_url($ico)) ?>" alt="" width="32" height="32" loading="lazy"><span><?= e($nom) ?></span></li><?php endforeach; ?>
          </ul>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($prest): ?>
      <ul class="eqp-prest">
        <?php foreach ($prest as [$ico, $t, $d]): ?>
        <li><img src="<?= e(service_icon_url($ico)) ?>" alt="" width="36" height="36" loading="lazy"><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <div class="eqp-more">
      <p><?= $sk === 'electricite' ? 'Une autre panne ? Décrivez-la-nous, nous vous disons tout de suite si nous pouvons intervenir.' : 'Un autre appareil ? Nous couvrons d\'autres cas sur demande.' ?></p>
      <div class="eqp-acts">
        <a class="eqp-btn eqp-btn--call" href="<?= e(company_phone_link()) ?>"><?= icon_svg('phone') ?> Appeler</a>
        <a class="eqp-btn eqp-btn--alt" href="#etre-rappele">Être rappelé</a>
      </div>
    </div>
  </div>
</div></section>
<?php
    return (string)ob_get_clean();
}
