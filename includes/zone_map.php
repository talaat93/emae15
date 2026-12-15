<?php
declare(strict_types=1);

/**
 * Carte des départements desservis (accueil) : Côte-d'Or (21), Jura (39), Doubs (25).
 *
 * SVG en ligne, sans bibliothèque ni appel extérieur (rien à charger, rien avant le
 * consentement). Chaque département renvoie à sa page de zone, chaque point à la page
 * /intervention/{ville}. Une ville de city_pages() sans position ici n'a simplement pas de point.
 * Tracés regénérés par un script (contours simplifiés) : ne pas les éditer à la main.
 */
function zone_map_data(): array
{
    return [
    // Généré le 11/11/2026 depuis les contours france-geojson (IGN Admin Express) et geo.api.gouv.fr.
    'w' => 400, 'h' => 349,
    'deps' => [
        '21' => 'M16.4,178.8L15.3,177.6L16.9,176.4L15.7,175.2L16.3,174.6L20,175.1L24.5,173.5L25.9,174.6L24.6,178.5L23.1,178.8L24.2,180.7L22.1,179.1L20.4,180.6L17.8,177.5L16.4,178.8ZM38.9,29.6L40.1,27.5L39.5,25.2L41.4,22.8L45.2,24L54.7,21.7L58.4,24L64.3,21.7L72,21.9L72.4,19.2L70.3,17.3L69.7,14.6L71.4,15L75.9,10.2L79.9,10L80.6,11.3L83.9,11.1L84.9,12.6L86.1,12L86.8,13L90.5,11.4L93,14.2L95.8,15L101.8,14.4L102.3,16.5L104.5,18L102.5,18.7L101.5,22.5L108.9,23L111.5,26.9L109,29.3L109.1,30.5L107.1,31.1L107.1,32.7L110.4,35.2L112,31.2L116.2,30.5L119.5,37L119.3,39.7L122.7,40.6L123.9,43.3L123.5,45.7L127.8,49.3L126.3,53L118.1,57.3L118.9,57.6L118,59.2L119.2,59.6L118.7,60.6L121.9,59.2L123.3,60.1L124.2,64.1L123,65.6L124.7,65L124.9,66.1L122.7,71.3L125,73.2L124.6,74.2L128.1,73.5L129.1,71.4L132.2,69.8L132.2,72.9L136.2,72.6L134.1,76L135.3,77.5L137.3,77.4L139.4,79.7L141.4,79.1L142.3,81L143.3,80.5L144.4,81.5L146.1,80.7L149,75.2L151.1,75.1L150.5,80.4L155.3,82.4L158.6,87.1L161.3,86.1L158.7,90.8L160.6,94.5L163.8,93.7L163.8,92.1L166.3,89.4L169.4,87.9L171.8,88.6L171.7,90.9L173.6,91.8L175.4,89.2L178.7,91.1L182.5,84.2L184.5,84.6L189.1,88.6L190.4,94.5L189.4,96.9L190.8,97L191.5,98.7L190.2,103.8L188.4,103.7L185.3,109.5L183.8,110.4L182.9,110.2L183.3,109.2L179.1,109L177.7,112.1L180.2,113L175.1,115.4L177.5,116.4L176.7,118L180.5,115.9L181.6,118.3L184.4,118.3L183.1,123.4L184.9,126.6L183.8,126.9L183.5,128.7L185.8,130.5L189.1,128.3L191.6,129.3L190.4,134.4L191,140L190.3,141L189.2,140L188.1,142.9L191.7,143.1L194.3,145.2L192.6,149.1L190.4,148L189.4,154.1L190.2,156.5L188.6,158.8L189.4,161.3L185,164.6L186.8,167.8L185.7,171.6L184,173.3L184.1,175.4L180.3,178.2L180.6,180.5L177.5,186.5L169.6,187.9L168,190.9L167.3,190L164.5,192.8L163.4,196.7L168.9,199.4L167.1,199.5L166.7,201.4L163.3,202L161.3,205.3L156.7,203.8L155.4,205.4L154.5,204.5L153.3,207.2L151.6,206.4L149.6,208.5L143.8,208.6L142.1,209.4L140.9,212L141.5,209.6L137.9,209.2L137.8,207.9L134.8,205.2L132.4,205.3L130.7,207.6L129,206.9L127.9,208.9L128.8,209.5L116.1,207.8L115.2,208L115,210.9L109.9,211.8L104.3,214.6L101.7,214.4L102.1,215.5L99.9,217.2L97.4,217.2L96.1,215.8L93.2,216.3L92.5,219.1L88.9,220.3L86,217.7L87.8,214.7L84.2,212.7L79.9,212.6L79.9,211.4L76.5,210L76.8,207.7L74.5,206.7L73.6,203.1L71.2,203.2L72.5,200.2L72.1,198L66.7,199.6L63.8,195.5L61.5,196.1L59.5,193.9L56,194.8L55.2,193L52.6,191.9L53.1,188.8L54.5,187.5L53.1,186.5L48.7,187L47.2,190.2L45.4,188.3L45.7,182.9L40.6,182.5L39.4,180.7L36.6,181.8L33.9,179.9L34.3,178.4L31.7,175.1L32.4,174.2L31.2,175.3L30.4,174.4L28.8,174.9L28.4,168.3L30.8,165.8L30.7,163.1L29.8,160.9L26.1,158.2L24.5,154.4L19,157.6L17.7,155.7L16.3,147.3L18.7,144.8L17.4,145.4L16.2,144.5L18.1,142.7L17.6,139.3L19.9,135.9L18.7,135.5L16.5,139.2L15.2,139.4L15.3,136.3L14.1,134.5L15.2,134.3L15.3,131.8L14.3,132.7L13.6,131.6L12.9,132.5L11.7,131.7L11.5,130.3L13.1,128.4L10.2,127.7L10,126L12.5,123.5L11.9,119.8L14.2,121.7L15.5,120.4L14.6,119.2L16.9,119.3L18.2,115.7L18.3,113.6L16.3,112L17.4,110.5L16,108.1L16.3,106L19.1,105.4L21.6,99.2L23.8,99.1L26.7,89.3L28.9,89.9L28.6,85L30,84.4L33.3,79.1L30.3,77L30.5,75.7L37.7,74.8L34.9,72.7L35.7,70.6L34.3,70.4L33.8,68.6L32.3,68.5L32.1,67.1L34.4,66.8L34.8,63.8L38.9,65.5L40.9,62.1L43.9,61.1L44.2,57.1L43.2,55.7L44.9,53.1L42.3,50.9L43,49.1L42.2,46.1L43.6,46L43.5,44.4L39.9,43.9L36.1,45.8L34.8,44.9L35.3,39.3L33,39.3L37,34.4L41.2,33.7L40.5,30.6L38.9,29.6Z',
        '25' => 'M357.6,97.1L358.9,99.9L364.5,100L367.3,98.5L369.7,99.5L371.5,103L370.4,104L375.7,107.2L374.8,111.6L373.9,111.5L373.3,108.7L370.4,109.9L371.5,113L370.5,113.8L373.6,117.1L374.6,125.2L374.3,126.3L371.3,126.6L371.1,129.7L367.3,132.5L366.8,136.2L369.6,134.9L371.9,135.7L378,135L384.1,132.4L388.2,134.4L388.4,137.1L390,137.8L389.3,139.5L388,141L383.3,141.4L384.2,143.4L381.7,146.7L375.6,147.5L374.6,148.5L376,151.5L375.3,154.5L376.5,156.5L366.9,164.5L366.2,167.3L362,169.9L364.2,171.2L362.9,172.8L357.5,177.5L349.2,181.4L349.6,184.6L347.3,184.7L344.4,186.6L344.8,188L343,189.4L346.4,192.3L343.6,194.8L338.8,196.8L336.3,201.5L333.6,203.3L330.9,203.1L319.4,208.1L318.3,206.5L310.2,215L314.2,222.2L313.7,229.3L311.4,232.9L311.2,236L310,236.6L310.5,238.7L313.5,241.1L312.7,243.7L309.9,247L305.4,248.5L304,251.8L302,252.1L302.5,253L291.1,259.3L278,273.2L271.3,278.1L269.4,280.5L272.8,284L272,284.7L261.5,274.7L262.1,273.6L263.5,273.8L262.8,271.3L268.7,266.7L264.2,259.5L278.3,249.7L278.6,247.3L281.6,245.4L281.1,244L274.2,236L274.6,235.1L269.7,232.2L268.7,230.5L266.3,230.9L266.3,229.6L263.6,227.7L261.3,230.4L258.2,229.2L259.5,225.7L258.1,224.9L257.5,226.3L256.1,225.3L256.9,222.1L253,218.9L253,216.9L255,214.1L249.8,211.3L252.8,208.5L252.2,206.2L248.2,205.5L248.9,203.6L247.7,205.1L245.2,205.4L244.3,203.7L245.4,199.1L244,201.8L242.3,202.5L240.9,202.3L240.3,200.8L237,200.1L235.9,201.2L235,198.9L233.6,199.5L231.7,198.5L232.2,194.2L231.2,193L229.6,193.9L229.9,196L228.4,197.9L225.1,199.6L222.9,197.7L222.5,196L224,194.3L222,191.5L223.1,191.1L225.3,193.4L228,191.5L226.3,184.2L228.3,184L233.5,175.5L231.7,173.9L231.4,170.3L227.9,169.7L227.5,165.9L225.1,165.8L224.1,163.4L222.1,164.3L217.1,152.5L219,151.4L222.9,152.6L223.8,150.8L226.3,150.2L227.6,147.9L235.5,146L237.6,143.1L239.3,143.4L240.2,142.1L242.4,144L242.1,140.8L243,139.7L246.5,140.8L246,137.7L250.3,138.4L252.7,141.1L254.5,140.5L255.1,138.4L258.3,140L261.9,136.3L264.8,136.4L266.3,132.4L268.1,132.7L268.3,134.6L269.6,134.6L270.5,133.2L268.8,131.6L269.4,131.2L268.6,131.5L268.8,130L270.6,128.2L272.5,129.8L276.6,129.6L275.8,128.8L276.8,129.4L277.9,127L279.5,127L277,125.8L277.6,124.3L280.1,124.7L281.1,121.7L285.9,125.4L284.9,121.8L287.8,122.8L288.9,118.6L291.7,118.8L291.6,116.1L293.6,114.4L293.7,110.4L295.8,111.5L297.9,107.6L302,106.3L304.8,107.7L305.2,105.7L307.5,104.6L314.1,106.5L315,111.2L318.6,106.8L320.7,109.4L322.9,107.6L325.8,110.6L326.1,109.4L328,109.6L329.3,106.9L329,103.3L327.3,103L329,100.6L334.5,103.4L337.7,101.9L340.3,98L338,95.3L339,93.9L338.8,95.4L342.7,95.6L342.6,97.5L346,99L347.6,97.5L349.1,98.2L353.3,102.3L356.4,99.7L357.6,97.1Z',
        '39' => 'M194.3,145.2L195.8,146.7L195.9,148.8L199.4,150L199,151.8L201.1,151.8L201.8,154.8L204.9,153.1L207.5,154.7L209.7,154.2L213,152.1L213.4,150.7L216.3,151.1L219.8,157.1L219.1,157.9L219.9,160.9L222.1,163L222.1,164.3L224.1,163.4L225.1,165.8L228.2,166.8L228.1,170L229.1,169.3L231.4,170.3L231.7,173.9L233.5,175.5L228.3,184L226.3,184.2L228,191.5L225.3,193.4L223.1,191.1L222,191.5L224,194.3L222.5,196L223.4,198.4L225.3,199.6L228.4,197.9L229.9,196L229.6,193.9L231.2,193L232.2,194.2L231.7,198.5L233.6,199.5L235,198.9L235.9,201.2L237,200.1L240.3,200.8L240.9,202.3L242.3,202.5L244,201.8L245.4,199.1L244.3,203.7L245.2,205.4L247.7,205.1L248.9,203.6L248.2,205.5L252.2,206.2L252.8,208.5L249.8,211.3L255,214.1L253,216.9L253,218.9L256.9,222.1L256.1,225.3L257.5,226.3L258.1,224.9L259.5,225.7L258.2,229.2L261.3,230.4L263.6,227.7L266.3,229.6L266.3,230.9L268.7,230.5L269.7,232.2L274.6,235.1L274.2,236L278.2,239.6L281.6,245.4L278.6,247.3L278.3,249.7L264.2,259.5L268.7,266.7L262.8,271.3L263.5,273.8L262.1,273.6L261.5,274.7L271.3,284.2L272.8,284L275.2,286.2L274.8,287.9L270.1,292.2L267.6,298.2L264.5,301.1L266.3,305.2L263.4,310.3L257.2,317.7L253.2,320.2L247.9,330.3L245.9,329.3L244.9,330.2L243.8,334.9L242,334.4L239.6,337.9L238.7,338.4L238.1,337.2L236.7,339L225.6,337.8L220.5,339.2L219.1,335.4L219.1,330.3L215.3,329.9L213.1,327.3L210.2,327.3L210.9,324.3L210.1,323.6L208.5,326.3L205.9,327.4L204.3,332.4L200.2,333.1L196.9,337.7L193.1,338.5L192.2,337.3L188.6,338.5L186.5,336.6L188.8,329L187.7,327.6L184,329L182.2,323L181,328.8L179.8,330L179.4,324.5L176.5,323.1L176.3,320L174.5,318.9L176.4,316.6L174.5,314.4L171.8,313L170.9,313.8L166.4,310.9L168.1,310.3L167.7,308.7L169.7,308L167.9,304.6L169.5,301.7L175.9,302.1L177.2,300.1L179,300.9L181.5,299.2L182,294.6L180.5,294.7L177.3,291.8L174,291L174.5,285L173.7,283L175.2,282.3L175.1,279.9L180,279.5L181,276L178.7,274L182,272.8L184.5,269.1L180.9,266L182.7,264.9L182,262.5L178.7,260.3L180.3,257.8L178.5,256L178.4,252.2L174.3,251.8L175,247.8L175.9,248L178,244.4L175.7,243.3L175.3,241.4L174.8,242.1L173.4,240.3L170.7,239.7L170,236.1L171.4,234.7L171.9,235.3L171.5,234.1L173.1,236.4L175.2,234.2L180.3,232.8L182.9,234.1L187.2,233.8L186.4,233.2L187.5,231.3L186.5,230.5L186.7,228.6L183.8,227.5L184.3,228.6L185.6,228.5L184.9,229.3L179.5,226.2L179.2,221.7L174.4,223.5L173.1,221.6L171.1,223.2L170.2,222.6L168.1,218.5L167.6,213.2L164.5,212.9L161.7,215.2L162,213.4L160.5,211.7L161.6,211.7L162.1,209.4L160.7,205.7L163.3,203.3L163.3,202L166.7,201.4L167.1,199.5L168.9,199.4L163.4,196.7L164.5,192.8L167.3,190L168,190.9L169.6,187.9L177.5,186.5L180.6,180.5L180.3,178.2L184.1,175.4L184,173.3L185.7,171.6L186.8,167.8L185,164.6L189.4,161.3L188.6,158.8L190.2,156.5L189.4,154.1L190.4,148L192.6,149.1L194.3,145.2Z',
    ],
    'labels' => ['21' => [99, 120], '25' => [296, 164], '39' => [206, 242]],
    'cities' => [
        'dijon' => [132.6, 140],
        'quetigny' => [142.8, 142.1],
        'genlis' => [156.4, 157.1],
        'beaune' => [108.5, 196.7],
        'auxonne' => [180.1, 166.7],
        'dole' => [192.2, 188],
        'lons-le-saunier' => [199.2, 262],
        'tavaux' => [179.6, 194.4],
        'besancon' => [256.9, 153.4],
        'saint-vit' => [233.3, 166.8],
        'pontarlier' => [303.4, 217.2],
        'montbeliard' => [354.6, 105.7],
        // Ajoutées le 04/12/2026 : zone_map_project() sur le centre de la commune (geo.api.gouv.fr).
        // Fontaine-lès-Dijon est décalée d'environ 3 unités vers le nord-ouest pour ne pas recouvrir Dijon.
        'chenove' => [129.2, 146.7],
        'fontaine-les-dijon' => [130.8, 133.2],
        'is-sur-tille' => [143.5, 102.8],
        'nuits-saint-georges' => [121.8, 172.8],
        'saint-claude' => [240.5, 311.8],
        'clairvaux-les-lacs' => [224.8, 283.1],
        'champagnole' => [242.2, 249.5],
        'arbois' => [226.9, 222.3],
        'poligny' => [220.8, 234.8],
        'morteau' => [330.1, 189.2],
        'saone' => [269.9, 161.3],
    ],
    ];
}

/** Libellés de département et positions (décalés pour ne pas couvrir les villes). */
function zone_map_departements(): array
{
    return [
        '21' => ['Côte-d\'Or', 38, 62],      // déplacé le 04/12/2026 : Is-sur-Tille est sous l'ancien emplacement
        '39' => ['Jura', 176, 330],           // déplacé le 04/12/2026 : Clairvaux et Saint-Claude occupent l'ancien
        '25' => ['Doubs', 322, 158],
    ];
}

/** Lien de la page de zone qui couvre ce département, sinon la page « Nos zones ». */
function zone_map_dept_url(string $code, string $name): string
{
    foreach (intervention_zones_listed() as $z) {
        foreach ($z['depts'] as $d) {
            if (stripos($d, $name) !== false || preg_match('/\b'.$code.'\b/', $d)) return zone_url($z['slug']);
        }
    }
    return route_url('zones');
}

/** Position du nom de chaque ville par rapport à son point : [dx, dy, ancrage] (évite les chevauchements). */
function zone_map_label_pos(string $slug): array
{
    return [
        'dijon'       => [-7, 4, 'end'],
        'quetigny'    => [6, -4, 'start'],
        'auxonne'     => [-5, 13, 'end'],
        'tavaux'      => [0, 14, 'middle'],
        'saint-vit'   => [0, 14, 'middle'],
        'montbeliard' => [-7, 4, 'end'],
        'besancon'    => [-7, 2, 'end'],          // à gauche : Saône est juste à droite
        'saone'       => [7, 6, 'start'],
        'chenove'     => [-6, 9, 'end'],          // sous le nom de Dijon
        'fontaine-les-dijon' => [-6, -5, 'end'],  // au-dessus du nom de Dijon
        'champagnole' => [7, 0, 'start'],         // un peu plus haut : le nom de Lons-le-Saunier est juste dessous
        'nuits-saint-georges' => [-7, 4, 'end'],  // à gauche : le nom d'Auxonne est à droite
        'poligny'     => [-7, 4, 'end'],
    ][$slug] ?? [7, 4, 'start'];
}

/** Villes collées à une plus grande (Dijon) : nom écrit plus petit pour rester lisible. */
function zone_map_label_small(string $slug): bool
{
    return in_array($slug, ['chenove', 'fontaine-les-dijon'], true);
}

/** Rectangle englobant d'un tracé SVG (commandes M/L absolues de zone_map_data). */
function zone_map_bbox(string $d): array
{
    preg_match_all('/(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $d, $m);
    $xs = array_map('floatval', $m[1]); $ys = array_map('floatval', $m[2]);
    return [min($xs), min($ys), max($xs), max($ys)];
}

/**
 * Carte des zones : un seul composant pour tout le site (SVG en ligne, sans appel extérieur).
 * Options :
 *  - 'depts'   : départements à montrer (['21','39','25'] par défaut) ; un seul = vue zoomée ;
 *  - 'focus'   : ville mise en évidence (slug de city_pages) ;
 *  - 'caption' : légende (null = légende par défaut, '' = aucune).
 * Chaque département renvoie à sa page de zone, chaque ville à sa page /intervention/{ville}.
 */
function render_zone_map(array $opt = []): string
{
    static $n = 0; $n++;
    $m     = zone_map_data();
    $depts = array_values(array_intersect(array_map('strval', $opt['depts'] ?? ['21', '39', '25']), array_map('strval', array_keys($m['deps']))));
    if ($depts === []) return '';
    $focus = (string)($opt['focus'] ?? '');
    // Cadrage : toute la carte, ou le département seul avec une marge.
    if (count($depts) === 3) { $vb = [0, 0, (float)$m['w'], (float)$m['h']]; }
    else {
        $bb = [INF, INF, -INF, -INF];
        foreach ($depts as $d) { $b = zone_map_bbox($m['deps'][$d]); $bb = [min($bb[0], $b[0]), min($bb[1], $b[1]), max($bb[2], $b[2]), max($bb[3], $b[3])]; }
        $pad = 14; $vb = [$bb[0] - $pad, $bb[1] - $pad, $bb[2] - $bb[0] + 2 * $pad, $bb[3] - $bb[1] + 2 * $pad];
    }
    // Échelle des textes et des points en unités de carte : la vue d'un département, zoomée et
    // affichée plus petite, garde des noms lisibles.
    $k = round(max($vb[2], $vb[3]) / (count($depts) === 1 ? 290 : 400), 3);
    $noms = []; foreach ($depts as $d) $noms[] = (zone_map_departements()[$d][0] ?? $d).' ('.$d.')';
    $fc = $focus !== '' ? city_page($focus) : null;
    $titre = $fc ? 'Carte : '.$fc['nom'].' ('.$fc['cp'].') dans le département '.implode(', ', $noms)
                 : 'Carte de nos zones d\'intervention : '.implode(', ', $noms);
    $o = '<figure class="zmap'.(count($depts) === 1 ? ' zmap--dep' : '').'"><svg viewBox="'.implode(' ', $vb).'" role="img" aria-labelledby="zmap-t'.$n.'" style="--k:'.$k.'" xmlns="http://www.w3.org/2000/svg">'
       . '<title id="zmap-t'.$n.'">'.e($titre).'</title>';
    foreach ($depts as $code) {
        [$name, $lx, $ly] = zone_map_departements()[$code] ?? [$code, 0, 0];
        $o .= '<a href="'.e(zone_map_dept_url($code, $name)).'" class="zmap-dep zmap-d'.$code.'">'
            . '<title>'.e($name.' ('.$code.')').'</title><path d="'.$m['deps'][$code].'"/>'
            . (count($depts) > 1 ? '<text x="'.$lx.'" y="'.$ly.'" class="zmap-dlab">'.e($name).' <tspan class="zmap-code">'.$code.'</tspan></text>' : '')
            . '</a>';
    }
    // Ville mise en évidence dessinée en dernier (au-dessus des autres).
    $villes = array_keys(city_pages());
    if ($focus !== '' && in_array($focus, $villes, true)) $villes = array_merge(array_diff($villes, [$focus]), [$focus]);
    foreach ($villes as $slug) {
        $c = city_page($slug);
        if (!isset($m['cities'][$slug]) || !in_array((string)$c['dep_code'], $depts, true)) continue;
        [$x, $y] = $m['cities'][$slug];
        [$dx, $dy, $anc] = zone_map_label_pos($slug);
        $on = $slug === $focus;
        $o .= '<a href="'.e($c['url']).'" class="zmap-city'.($on ? ' is-focus' : '').'"'.($on ? ' aria-current="page"' : '').'><title>'.e($c['nom'].' ('.$c['cp'].')').'</title>'
            . ($on ? '<circle class="zmap-halo" cx="'.$x.'" cy="'.$y.'" r="'.round(13 * $k, 2).'"/>' : '')
            . '<circle cx="'.$x.'" cy="'.$y.'" r="'.round(($on ? 6.5 : (in_array($slug, array_column(company_bases(), 'slug'), true) ? 5 : 4.2)) * $k, 2).'"/>'
            . '<text x="'.round($x + $dx * $k, 2).'" y="'.round($y + $dy * $k, 2).'"'.($anc !== 'start' ? ' text-anchor="'.$anc.'"' : '').' class="zmap-clab'.(zone_map_label_small($slug) && !$on ? ' zmap-clab--s' : '').'">'.e($c['nom']).'</text></a>';
    }
    $o .= '</svg>';
    $cap = $opt['caption'] ?? null;
    if ($cap === null) {
        $nb = 0; foreach (city_pages() as $s => $cc) if (isset($m['cities'][$s]) && in_array((string)$cc[2], $depts, true)) $nb++;
        $cap = $fc ? 'Cliquez sur une ville pour voir sa page.' : $nb.' villes principales et leurs communes voisines · cliquez sur une ville';
    }
    if ($cap !== '') $o .= '<figcaption>'.e($cap).'</figcaption>';
    return $o.'</figure>';
}

/* ─── Carte de l'intervention, sur la fiche du technicien ──────────
 * Même fond que la carte du site (Côte-d'Or, Jura, Doubs), sans liens, avec un point rouge
 * à l'adresse de l'intervention. Les tracés n'ayant pas de coordonnées GPS, la correspondance
 * GPS → carte a été calculée sur 8 villes de référence (écart de 4 unités au plus sur 400). */

/** Position sur la carte [x, y] d'un point GPS. */
function zone_map_project(float $lat, float $lng): array
{
    return [round(126.4614 * $lng - 503.146, 1), round(-187.3406 * $lat + 9006.203, 1)];
}

/** Point GPS approximatif [lat, lng] d'une position de la carte (inverse de zone_map_project). */
function zone_map_unproject(float $x, float $y): array
{
    return [round((9006.203 - $y) / 187.3406, 4), round(($x + 503.146) / 126.4614, 4)];
}

/** Ville repère la plus proche : ['slug' => …, 'km' => …] (villes de la carte). */
function zone_map_nearest_city(float $lat, float $lng): ?array
{
    $best = null;
    foreach (zone_map_data()['cities'] as $slug => [$x, $y]) {
        [$clat, $clng] = zone_map_unproject((float)$x, (float)$y);
        $km = geo_km($lat, $lng, $clat, $clng);
        if ($best === null || $km < $best['km']) $best = ['slug' => (string)$slug, 'km' => round($km)];
    }
    return $best;
}

/**
 * Carte de l'intervention pour le technicien : les 3 départements, quelques villes repères
 * et un point rouge. Hors de la carte, le point est posé au bord avec « hors zone habituelle ».
 * Chaîne vide si la position de l'adresse est inconnue.
 */
function render_tech_zone_map(?float $lat, ?float $lng, string $label): string
{
    if ($lat === null || $lng === null || !geo_valid($lat, $lng)) return '';
    $m = zone_map_data();
    [$x, $y] = zone_map_project($lat, $lng);
    $inside = $x >= 0 && $x <= $m['w'] && $y >= 0 && $y <= $m['h'];
    $px = max(14.0, min($m['w'] - 14.0, $x)); $py = max(14.0, min($m['h'] - 14.0, $y));
    $o = '<figure class="tzmap"><svg viewBox="0 0 '.$m['w'].' '.$m['h'].'" role="img" aria-label="'.e('Position de l\'intervention : '.$label).'" xmlns="http://www.w3.org/2000/svg">';
    foreach ($m['deps'] as $code => $d) {
        [$name, $lx, $ly] = zone_map_departements()[$code] ?? [$code, 0, 0];
        $o .= '<path d="'.$d.'" class="tz-dep"/><text x="'.$lx.'" y="'.$ly.'" class="tz-dlab">'.e($name).'</text>';
    }
    $reperes = ['dijon' => 'Dijon', 'beaune' => 'Beaune', 'dole' => 'Dole', 'lons-le-saunier' => 'Lons', 'besancon' => 'Besançon', 'pontarlier' => 'Pontarlier', 'montbeliard' => 'Montbéliard'];
    foreach ($reperes as $slug => $nom) {
        if (!isset($m['cities'][$slug])) continue;
        [$cx, $cy] = $m['cities'][$slug];
        // Nom masqué si le point rouge le recouvre : la légende sous la carte le donne déjà.
        $hidden = abs($cx + 25 - $px) < 34 && abs($cy - $py) < 14;
        $o .= '<circle cx="'.$cx.'" cy="'.$cy.'" r="3" class="tz-city"/>'.($hidden ? '' : '<text x="'.($cx + 6).'" y="'.($cy + 4).'" class="tz-clab">'.e($nom).'</text>');
    }
    $o .= '<circle cx="'.$px.'" cy="'.$py.'" r="16" class="tz-halo"/><circle cx="'.$px.'" cy="'.$py.'" r="7.5" class="tz-pin"/>';
    $o .= '</svg>';
    $near = zone_map_nearest_city($lat, $lng);
    $nearName = $near ? (city_page($near['slug'])['nom'] ?? ucfirst($near['slug'])) : '';
    $cap = $inside
        ? ($near && $near['km'] >= 2 ? 'À environ '.$near['km'].' km de '.$nearName : ($nearName !== '' ? 'À '.$nearName : ''))
        : 'Hors zone habituelle'.($near ? ' · à environ '.$near['km'].' km de '.$nearName : '');
    if ($cap !== '') $o .= '<figcaption>'.e($cap).'</figcaption>';
    $o .= '<style>.tzmap{margin:.7rem 0 0;background:#f7f9fc;border:1px solid var(--line,#e4e8ee);border-radius:10px;padding:.4rem}'
        . '.tzmap svg{display:block;width:100%;height:auto;max-height:240px}'
        . '.tz-dep{fill:#e8edf5;stroke:#b9c4d4;stroke-width:1.2}.tz-dlab{font:600 13px sans-serif;fill:#8c99ad}'
        . '.tz-city{fill:#8c99ad}.tz-clab{font:500 11px sans-serif;fill:#5a6a82}'
        . '.tz-pin{fill:#dc2626;stroke:#fff;stroke-width:2.5}.tz-halo{fill:rgba(220,38,38,.22);animation:tzp 1.8s ease-out infinite;transform-box:fill-box;transform-origin:center}'
        . '@keyframes tzp{0%{transform:scale(.5);opacity:1}100%{transform:scale(1.6);opacity:0}}@media (prefers-reduced-motion:reduce){.tz-halo{animation:none}}'
        . '.tzmap figcaption{font-size:.82rem;color:var(--t2,#5a6a82);text-align:center;margin-top:.2rem}</style>';
    return $o.'</figure>';
}
