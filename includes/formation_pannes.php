<?php
declare(strict_types=1);
/**
 * Pannes classiques : leur place dans les leçons, et l'accès rapide en dépannage (?v=pannes).
 * Une seule source : les pages p01, p01b, p01c… des cours « pannes » (chaudière gaz),
 * « ce-pannes » (chauffe-eau), « fi-pannes » (chaudière fioul)
 * et « cd-pannes » (chaudière à condensation). Les leçons les reprennent, l'accès rapide en lit le texte.
 * Identifiant d'une panne hors de son cours : « p05 » (gaz), « ce-p05 », « fi-p05 », « cd-p05 ».
 */

/** Leçon => [page de la leçon => pannes placées juste après, une fois la notion vue]. */
function formation_pannes_lecons(): array
{
    return [
        'lecon1' => [
            'idee' => ['p01'], 'blocgaz' => ['p03'], 'flamme' => ['p25'],
            'radiateur' => ['p13', 'p14', 'p15'], 'circulateur' => ['p12'],
            'trajet' => ['p10', 'p24', 'p23', 'p02'],
        ],
        'lecon2' => ['plaques' => ['p19', 'p21', 'p22'], 'douche' => ['p18'], 'trajet' => ['p17'], 'attention' => ['p30']],
        'lecon3' => [
            'capteurs' => ['p20'], 'fumees' => ['p07', 'p08', 'p09'], 'allumage' => ['p04', 'p06', 'p26'],
            'ionisation' => ['p05'], 'gardiens' => ['p11', 'p16'], 'arret' => ['p29', 'p28', 'p27'],
        ],
        'cd-lecon1' => [
            'retour' => ['p21'], 'corps' => ['p12'], 'siphon' => ['p01', 'p03'],
            'evacuation' => ['p02', 'p04', 'p05'], 'ventouse' => ['p14'],
        ],
        'cd-lecon2' => [
            'ventilateur' => ['p11'], 'vannegaz' => ['p06', 'p09'], 'bruleur' => ['p15'], 'electrode' => ['p07', 'p08'],
            'melange' => ['p10'], 'conduit' => ['p13'], 'sfumees' => ['p16'],
        ],
        'cd-lecon3' => [
            'circulation' => ['p17'], 'protection' => ['p18'], 'sondes' => ['p19', 'p20'],
            'loi' => ['p22'], 'modulation' => ['p23'], 'carte' => ['p24'],
        ],
        'fi-lecon1' => [
            'cuve' => ['p07', 'p10', 'p11'], 'filtre' => ['p08', 'p09'], 'pompe' => ['p12', 'p06'],
            'electrovanne' => ['p13', 'p14'], 'gicleur' => ['p17'], 'flamme' => ['p15'],
        ],
        'fi-lecon2' => [
            'ordre' => ['p01'], 'rechauffeur' => ['p04'], 'moteur' => ['p05'], 'transfo' => ['p16'],
            'cellule' => ['p18', 'p19'], 'rearmer' => ['p03'], 'aquastat' => ['p02'],
        ],
        'fi-lecon3' => ['suie' => ['p21'], 'mesures' => ['p24'], 'puissance' => ['p20'], 'reglage' => ['p22'], 'conduit' => ['p23']],
        'ce-lecon1' => ['puisage' => ['p20'], 'thermostat' => ['p11', 'p14'], 'temps' => ['p12']],
        'ce-lecon2' => [
            'reducteur' => ['p15', 'p16'], 'dielectrique' => ['p19'], 'anode' => ['p17', 'p18', 'p21'],
            'calcaire' => ['p10', 'p22'], 'mitigeur' => ['p13'],
        ],
        'ce-lecon3' => ['circuit' => ['p01'], 'positions' => ['p02', 'p03', 'p09'], 'thermostat' => ['p04', 'p05'], 'types' => ['p06', 'p07'], 'securite' => ['p08']],
    ];
}

/**
 * Glisse les pannes dans les pages d'une leçon. Chaque page ajoutée porte 'de', le cours où elle
 * est écrite. Un intertitre ouvre chaque groupe de pannes, un autre signale la reprise du cours.
 */
function formation_avec_pannes(string $cours, array $pages): array
{
    $plan = formation_pannes_lecons()[$cours] ?? [];
    if (!$plan) return $pages;
    $de = formation_cours_pannes(formation_appareil($cours));
    $src = formation_pages($de); $out = []; $partie = ''; $reprise = false;
    foreach ($pages as $p) {
        if (($p['partie'] ?? '') !== '') $partie = $p['partie'];
        elseif ($reprise) $p['partie'] = $partie.' (suite)';
        $reprise = false; $out[] = $p;
        foreach ($plan[$p['id']] ?? [] as $i => $id) foreach ($src as $s) {
            if (rtrim($s['id'], 'bc') !== $id) continue;
            $s['de'] = $de; unset($s['partie']);
            if ($i === 0 && $s['id'] === $id) $s['partie'] = count($plan[$p['id']]) > 1 ? 'Pannes à connaître maintenant' : 'Panne à connaître maintenant';
            $out[] = $s; $reprise = true;
        }
    }
    return $out;
}

/** Une page de panne ? Elle compte comme lue dans la leçon et dans le cours des pannes à la fois. */
function formation_est_panne(string $page): bool { return (bool)preg_match('/^p\d\d[bc]?$/', $page); }

/** Leçon où une panne est expliquée : [cours, n° de page] ou null. */
function formation_panne_lecon(string $app, string $id): ?array
{
    foreach (formation_pannes_lecons() as $l => $plan) {
        if (formation_appareil($l) !== $app || !in_array($id, array_merge(...array_values($plan)), true)) continue;
        $n = array_search($id, array_column(formation_pages($l), 'id'), true);
        return $n === false ? null : [$l, $n + 1];
    }
    return null;
}

/** Ce que dit le client ou ce qu'on voit => pannes à regarder, la plus fréquente d'abord. */
function formation_symptomes(string $app): array
{
    if ($app === 'cd') return [
        'Écran éteint ou code interne' => ['p24', 'p11'],
        'Glouglou ou bruit d\'eau, puis blocage' => ['p01', 'p04', 'p05', 'p02'],
        'Pas de flamme au démarrage' => ['p07', 'p06', 'p01', 'p09', 'p11', 'p10'],
        'La flamme s\'éteint après quelques secondes' => ['p08', 'p07', 'p13', 'p10'],
        'La flamme lâche en pleine marche' => ['p13', 'p06', 'p12', 'p01', 'p08', 'p10'],
        'Panne un matin de gel' => ['p02', 'p13'],
        'Odeur de fumée ou alarme CO' => ['p03', 'p15', 'p14', 'p13'],
        'Eau sous la chaudière' => ['p05', 'p01', 'p14', 'p04'],
        'Bruit de bouilloire ou surchauffe' => ['p17', 'p18', 'p20', 'p16'],
        'Radiateurs tièdes ou froids' => ['p20', 'p17', 'p18', 'p12', 'p22'],
        'Trop chaud ou trop froid sans raison' => ['p22', 'p19'],
        'Démarre et s\'arrête sans cesse' => ['p23', 'p17', 'p19'],
        'Consomme trop' => ['p21', 'p12', 'p22', 'p23'],
        'Code de température des fumées' => ['p16', 'p12', 'p17'],
    ];
    if ($app === 'fi') return [
        'Rien ne démarre' => ['p01', 'p02', 'p04', 'p03'],
        'Le moteur ronfle ou ne tourne pas' => ['p05', 'p03'],
        'Il tourne, mais pas de flamme' => ['p07', 'p08', 'p15', 'p17', 'p13', 'p12', 'p09', 'p16', 'p06'],
        'La flamme s\'éteint après quelques secondes' => ['p18', 'p09', 'p08', 'p17'],
        'Bouton rouge à répétition' => ['p08', 'p18', 'p15', 'p17', 'p09', 'p10'],
        'Panne après une livraison' => ['p08', 'p10', 'p17'],
        'Panne par grand froid' => ['p11', 'p04', 'p10'],
        'Il ventile, puis refuse d\'allumer' => ['p19', 'p20'],
        'Coup sourd au démarrage' => ['p22', 'p15', 'p20'],
        'Fumée noire ou suie' => ['p21', 'p17', 'p12', 'p24'],
        'Odeur de fumée dans la pièce' => ['p23', 'p21'],
        'Odeur ou trace de fioul' => ['p14', 'p20', 'p22'],
        'La chaudière a trop chauffé' => ['p02'],
        'Elle consomme trop' => ['p24', 'p21'],
    ];
    return $app === 'ce' ? [
        'Pas d\'eau chaude' => ['p01', 'p02', 'p06', 'p04', 'p05', 'p03', 'p08'],
        'Eau tiède' => ['p11', 'p13', 'p10', 'p12'],
        'Pas assez d\'eau chaude' => ['p12', 'p10', 'p11'],
        'Eau trop chaude' => ['p14'],
        'Le courant saute' => ['p07', 'p01'],
        'Ça coule ou ça goutte' => ['p15', 'p17', 'p19', 'p18'],
        'Il chauffe tout le temps' => ['p09', 'p14'],
        'Odeur de brûlé' => ['p08'],
        'Bruit' => ['p22', 'p10'],
        'Peu de débit' => ['p20'],
        'Eau sale ou qui sent' => ['p21'],
        'Le groupe ne goutte jamais' => ['p16'],
    ] : [
        'Rien ne s\'allume' => ['p01', 'p28', 'p27'],
        'Pas de flamme' => ['p03', 'p04', 'p06', 'p07', 'p08', 'p09', 'p27'],
        'La flamme s\'éteint' => ['p05', 'p09', 'p29', 'p26'],
        'Chauffage froid, eau chaude bonne' => ['p02', 'p18', 'p12', 'p13'],
        'Un radiateur froid' => ['p15', 'p13', 'p14'],
        'Eau chaude froide ou tiède' => ['p17', 'p19', 'p18', 'p30', 'p20'],
        'La pression baisse ou fuite' => ['p10', 'p24', 'p23', 'p11'],
        'La pression monte' => ['p11', 'p21', 'p22'],
        'Trop chaude, bruit de bouilloire' => ['p16', 'p12'],
        'Démarre et s\'arrête sans cesse' => ['p29', 'p05', 'p16'],
        'Flamme jaune ou allumage bruyant' => ['p25', 'p26'],
        'Panne qui va et vient' => ['p28', 'p20', 'p27'],
    ];
}

function formation_panne_texte(string $h): string
{
    return trim(preg_replace('/\s+/u', ' ', str_replace("\u{00a0}", ' ', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
}

/** Texte d'une panne, lu dans ses trois pages : titre, famille, voit, causes, vous, pro, suspect, pourquoi, etapes, outil. */
function formation_panne(string $app, string $id): ?array
{
    static $vu = [];
    if (array_key_exists($app.$id, $vu)) return $vu[$app.$id];
    $c = formation_cours_pannes($app);
    $a = formation_page($c, $id); $b = formation_page($c, $id.'b'); $e = formation_page($c, $id.'c');
    if ($a === null || $b === null || $e === null || !preg_match('/^p\d\d$/', $id)) return $vu[$app.$id] = null;
    $t = static fn(string $m, string $h): string => preg_match($m, $h, $r) ? formation_panne_texte($r[1]) : '';
    preg_match_all('#<ul[^>]*>(.*?)</ul>#s', $a, $ul);
    $li = static function (int $i) use ($ul): array { preg_match_all('#<li>(.*?)</li>#s', $ul[1][$i] ?? '', $m); return array_map('formation_panne_texte', $m[1]); };
    preg_match_all('#>(Vous|Pro)</p></div><div[^>]*><p[^>]*>(.*?)</p><p[^>]*>(.*?)</p>#s', $e, $s, PREG_SET_ORDER);
    preg_match('#<h3[^>]*>(.*?)</h3><p[^>]*>(.*?)</p>#s', $e, $o);
    return $vu[$app.$id] = [
        'titre' => $t('#<h2[^>]*>(.*?)</h2>#s', $a),
        'famille' => $t('#font-size:32px;line-height:40px;font-weight:600;[^>]*>(.*?)</p>#s', $a),
        'voit' => $t('#<b>Ce qu.on voit.*?</b>(.*?)</p>#su', $a),
        'causes' => $li(0), 'vous' => $li(1), 'pro' => $li(2),
        'suspect' => $t('#Premier suspect.*?</span>(.*?)</p>#su', $a),
        'pourquoi' => $t('#Pourquoi.*?</span>(.*?)</p>#su', $b),
        'etapes' => array_map(static fn($x) => [$x[1], formation_panne_texte($x[2]), formation_panne_texte($x[3])], $s),
        'outil' => $o ? [formation_panne_texte($o[1]), formation_panne_texte($o[2])] : ['', ''],
    ];
}

/** Toutes les pannes d'un appareil : p01 => texte. */
function formation_pannes_liste(string $app): array
{
    $out = [];
    foreach (formation_pages(formation_cours_pannes($app)) as $p)
        if (preg_match('/^p\d\d$/', $p['id']) && ($x = formation_panne($app, $p['id']))) $out[$p['id']] = $x;
    return $out;
}

/** Appareil dont parle une intervention : code de formation_appareils(), ou null si on ne sait pas. */
function formation_appareil_du_texte(string $t): ?string
{
    $t = formation_code_norm($t);
    if (preg_match('/chauffe eau|cumulus|ballon/', $t) && !preg_match('/chauffe eau (a )?gaz|thermodynamique/', $t)) return 'ce';
    if (preg_match('/fioul|fuel|mazout/', $t)) return 'fi';
    if (preg_match('/condensation/', $t) && preg_match('/chaudiere/', $t)) return 'cd';
    return preg_match('/chaudiere/', $t) && !preg_match('/granules|bois|electrique/', $t) ? '' : null;
}
