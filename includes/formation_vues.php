<?php
declare(strict_types=1);
/** Écrans de la formation dans l'application technicien, appelés par tech/formation.php. */

function fv_url(string $q = ''): string { return url_for('tech/formation.php'.($q !== '' ? '?'.$q : '')); }

function fv_entete(string $titre, string $sous = '', string $retour = '', string $corps = ''): void
{
    ta_head($titre.' — Formation', $corps);
    echo '<link rel="stylesheet" href="'.e(asset_url('assets/css/formation.css')).'?v='.(int)@filemtime(__DIR__.'/../assets/css/formation.css').'">';
    echo '<header class="ta-top"><a class="ta-icon-btn" href="'.e($retour !== '' ? $retour : fv_retour()).'" aria-label="Retour">'.ta_icon('back').'</a>'
        .'<div class="grow"><h1>'.e($titre).'</h1>'.($sous !== '' ? '<div class="sub">'.e($sous).'</div>' : '').'</div></header><main class="ta-main">';
}
/** Appareil de l'écran en cours : celui de l'élément ouvert, sinon celui de la case d'où l'on vient. */
function fv_app(string $x = ''): string
{
    if ($x !== '') return formation_appareil($x);
    return ($_GET['r'] ?? '') === formation_case('ce') ? 'ce' : '';
}

/** Adresse d'un outil de terrain, en gardant l'appareil. */
function fv_outil(string $q, string $app): string { return fv_url($q.($app !== '' ? '&r='.formation_case($app) : '')); }

function fv_pied(): void { echo '</main>'.ta_nav('formation').'</body></html>'; }

function fv_script(string $fichier): string
{
    return '<script src="'.e(asset_url('assets/js/'.$fichier)).'?v='.(int)@filemtime(__DIR__.'/../assets/js/'.$fichier).'"></script>';
}

function fv_lien(string $url, string $titre, string $sous, string $etat = ''): string
{
    return '<a class="fo-item" href="'.e($url).'"><div class="grow"><b>'.e($titre).'</b><small>'.e($sous).'</small></div>'.$etat.'<span aria-hidden="true">→</span></a>';
}

function fv_etat(?array $r): string
{
    if (!$r) return '';
    $ok = $r['meilleur'] >= FORMATION_SEUIL;
    return '<em class="fo-etat '.($ok ? 'ok' : 'non').'">'.($ok ? 'Réussi' : 'À refaire').' · '.$r['meilleur'].' %</em>';
}

/** Fiche d'une pièce : dessin, photo, rôle, emplacement… Partagée avec le lecteur de cours. */
function fv_piece(string $slug): string
{
    $p = formation_pieces()[$slug]; $dessin = formation_dessins()[$slug] ?? '';
    $perso = ($m = formation_medias()['photo:'.$slug] ?? null) && $m['fichier'] !== '';
    $dep = $p['photo'] ?? null;
    $h = '<div class="fo-compare'.($dessin === '' ? ' seule' : '').'">';
    if ($dessin !== '') $h .= '<figure><div class="fo-dessin">'.$dessin.'</div><figcaption>Sur le schéma</figcaption></figure>';
    if ($perso || $dep) {
        $h .= '<figure><img src="'.e(fv_url('photo='.$slug.($perso ? '&t='.strtotime((string)$m['maj']) : ''))).'" alt="'.e('Photo : '.$p['nom']).'"><figcaption>En vrai</figcaption></figure>';
    } else {
        $h .= '<figure><div class="fo-sans-photo">Photo à venir</div><figcaption>En vrai</figcaption></figure>';
    }
    $h .= '</div>';
    if (!$perso && $dep) {
        $lic = $dep[3] === 'CC BY-SA 3.0' ? 'https://creativecommons.org/licenses/by-sa/3.0/deed.fr' : 'https://creativecommons.org/licenses/by-sa/4.0/deed.fr';
        $h .= '<p class="fo-legende">'.e($dep[1]).' <span>Photo recadrée : '.e($dep[2]).', <a href="'.e($dep[4]).'" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>, <a href="'.e($lic).'" target="_blank" rel="noopener noreferrer">'.e($dep[3]).'</a>.</span></p>';
    }
    foreach (['Son rôle' => 'role', 'Où la trouver' => 'ou', 'Comment la reconnaître' => 'voir', 'Signes de panne' => 'panne'] as $t => $k)
        $h .= '<h4>'.$t.'</h4><p>'.e($p[$k]).'</p>';
    $cp = formation_cours_pannes(formation_appareil($slug));
    $ids = array_column(formation_pages($cp), 'titre', 'id'); $rang = array_flip(array_keys($ids));
    foreach ($p['pannes'] as $id) if (isset($ids[$id]))
        $h .= '<a class="fo-renvoi" href="'.e(fv_url('c='.$cp).'#'.($rang[$id] + 1)).'">Panne '.(int)substr($id, 1).' : '.e($ids[$id]).'</a>';
    return $h;
}

/** Carte d'un cours : avancement et quiz. */
function fv_cours(string $slug, array $lect, array $res, string $r = ''): string
{
    [$t, $resume] = formation_catalogue()[$slug];
    $n = count(formation_pages($slug)); $pct = $lect[$slug]['pct'] ?? 0; $q = $r !== '' ? '&r='.$r : '';
    $h = '<div class="fo-cours"><a class="fo-item" href="'.e(fv_url('c='.$slug.$q)).'"><div class="grow"><b>'.e($t).'</b><small>'.e($resume).'</small>'
        .'<div class="fo-jauge" role="img" aria-label="'.$pct.' % lu"><i style="width:'.$pct.'%"></i></div><small class="fo-nb">'.$n.' pages · '.($pct >= 100 ? 'terminé' : $pct.' % lu').'</small></div><span aria-hidden="true">→</span></a>';
    if (isset(formation_quiz()[$slug])) $h .= '<a class="fo-quiz" href="'.e(fv_url('v=quiz&x='.$slug.$q)).'"><b>Quiz noté</b> '.count(formation_quiz()[$slug][1]).' questions'.fv_etat($res[$slug] ?? null).'</a>';
    return $h.'</div>';
}

/** Cases d'une rubrique ('' = les métiers). */
function fv_cases(string $r): string
{
    static $icones = [
        'electricite' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'chauffage' => '<path d="M12 2c4 5 6.5 7.5 6.5 12a6.5 6.5 0 0 1-13 0c0-2.5 1.5-4 2.5-6 1 1.5 2 1.5 2.5.5C11.3 6.5 11 4.5 12 2z"/>',
        'plomberie' => '<path d="M12 3s6.5 7 6.5 11.5a6.5 6.5 0 0 1-13 0C5.5 10 12 3 12 3z"/>',
        'autres' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'chaudiere' => '<rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M12 9c2 2.2 3 3.3 3 5a3 3 0 0 1-6 0c0-1.7 1-2.8 3-5zM8.5 5.5h7"/>',
        'chauffe-eau' => '<rect x="6" y="2.5" width="12" height="16" rx="4"/><path d="M9 18.5v3M15 18.5v3M10.5 15v-4a1.5 1.5 0 0 1 3 0v4"/>',
        'pac' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><circle cx="9.5" cy="12" r="4.5"/><path d="M9.5 7.5v9M5 12h9M17 9h2M17 12h2M17 15h2"/>',
    ];
    $h = '<div class="fo-cases">';
    foreach (formation_enfants($r) as $id) {
        [$nom, $desc] = formation_rubriques()[$id]; $n = count(formation_cours_de($id));
        $h .= '<a class="fo-case'.($n ? '' : ' vide').'" href="'.e(fv_url('r='.$id)).'">'
            .(isset($icones[$id]) ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icones[$id].'</svg>' : '')
            .'<b>'.e($nom).'</b><small>'.e($desc).'</small><em class="fo-etat '.($n ? 'ok' : 'attente').'">'.($n ? $n.' cours' : 'À venir').'</em></a>';
    }
    return $h.'</div>';
}

function fv_accueil(array $tech): void
{
    ta_head('Formation — '.company_name());
    echo '<link rel="stylesheet" href="'.e(asset_url('assets/css/formation.css')).'?v='.(int)@filemtime(__DIR__.'/../assets/css/formation.css').'">';
    echo '<header class="ta-top">'.ta_logo().'<div class="grow"><h1>Formation</h1><div class="sub">Choisissez un métier</div></div></header><main class="ta-main">';
    echo '<div class="ta-h2">À suivre en premier</div>'.fv_cours('securite', formation_lectures((int)$tech['id']), formation_resultats((int)$tech['id']));
    echo '<div class="ta-h2">Les métiers</div>'.fv_cases('');
    echo '<div class="fo-prudence" style="margin-top:1rem">Cours de formation interne. Ils ne donnent ni habilitation électrique, ni qualification gaz. Sur une installation, la notice du fabricant fait foi.</div>';
    fv_pied();
}

function fv_rubrique(array $tech, string $r): void
{
    [$nom, $desc, $parent, $cours, $outils] = formation_rubriques()[$r];
    fv_entete($nom, $desc, $parent !== '' ? fv_url('r='.$parent) : fv_url());
    if (formation_enfants($r)) echo fv_cases($r);
    if ($cours) {
        $lect = formation_lectures((int)$tech['id']); $res = formation_resultats((int)$tech['id']);
        echo '<div class="ta-h2">Les cours</div>';
        foreach ($cours as $c) echo fv_cours($c, $lect, $res, $r);
        if ($cours === ['entretien']) {
            echo '<p class="fo-legende">Ce cours est commun à toutes les chaudières. Les cours propres à cet appareil sont à venir.</p>';
            echo fv_lien(fv_url('v=entretien&r='.$r), 'Liste d\'entretien', 'À cocher chez le client');
        }
    }
    if ($outils) {
        $app = formation_appareil($cours[0] ?? '');
        echo '<div class="ta-h2">Sur le terrain</div>'
            .fv_lien(fv_outil('v=pieces', $app), 'Reconnaître les pièces', count(formation_de(formation_pieces(), $app)).' pièces : le dessin, la vraie pièce, les signes de panne')
            .fv_lien(fv_outil('v=exercices', $app), 'Exercices de dépannage', count(formation_de(formation_exercices(), $app)).' cas chez un client : à vous de décider')
            .fv_lien(fv_outil('v=mesures', $app), 'Les mesures', $app === 'ce' ? 'Tension, ohms, isolement, température, pression' : 'Tension, vase d\'expansion, gaz, combustion, monoxyde de carbone')
            .fv_lien(fv_outil('v=entretien', $app), 'Liste d\'entretien', 'À cocher chez le client')
            .($app === 'ce' ? '' : fv_lien(fv_url('v=codes'), 'Pannes et codes défaut', 'Passer d\'une panne du cours aux codes de chaque marque'));
    }
    if (!$cours && !formation_enfants($r)) echo '<div class="ta-empty"><b>Cours à venir</b>Cette partie n\'a pas encore de cours.</div>';
    fv_pied();
}

/** Retour d'un cours, d'un quiz ou d'un outil vers la case d'où l'on vient. */
function fv_retour(string $cours = ''): string
{
    $r = (string)($_GET['r'] ?? '');
    if (!isset(formation_rubriques()[$r])) $r = $cours !== '' ? formation_rubrique_du_cours($cours) : 'chaudiere-gaz';
    return $r !== '' ? fv_url('r='.$r) : fv_url();
}

function fv_quiz(array $tech, string $slug): void
{
    [$titre, $qs] = formation_quiz()[$slug];
    $suite = isset(formation_rubriques()[(string)($_GET['r'] ?? '')]) ? '&r='.$_GET['r'] : '';
    $rendu = null; $rep = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $rep = array_map('strval', array_filter((array)($_POST['r'] ?? []), 'is_scalar'));
        $rendu = formation_quiz_corriger($slug, $rep);
        formation_resultat_ajouter((int)$tech['id'], $slug, $rendu['score'], $rendu['total'], $rendu['fautes']);
    }
    fv_entete('Quiz — '.$titre, count($qs).' questions, '.FORMATION_SEUIL.' % pour réussir', fv_retour($slug), ' data-position="haut"');
    if ($rendu) {
        $pct = (int)floor(100 * $rendu['score'] / $rendu['total']); $ok = $pct >= FORMATION_SEUIL;
        echo '<div class="fo-note '.($ok ? 'ok' : 'non').'"><strong>'.$rendu['score'].' / '.$rendu['total'].'</strong><span>'
            .($ok ? 'Quiz réussi.' : 'Pas encore réussi. Relisez les explications ci-dessous, puis recommencez.').'</span></div>';
        foreach ($qs as $i => [$q, $r, $exp]) {
            $juste = !in_array($i, $rendu['fautes'], true); $choix = formation_quiz_reponses($slug, $i)[$rep[$i] ?? ''] ?? null;
            echo '<div class="fo-corrige '.($juste ? 'ok' : 'non').'"><b>'.($i + 1).'. '.e($q).'</b>'
                .($juste ? '' : '<p>Votre réponse : '.e($choix ?? 'aucune').'</p>').'<p class="bon">Bonne réponse : '.e($r[0]).'</p><p>'.e($exp).'</p></div>';
        }
        echo '<div class="fo-boutons"><a class="ta-btn primary" href="'.e(fv_url('v=quiz&x='.$slug.$suite)).'">Refaire le quiz</a><a class="ta-btn" href="'.e(fv_url('c='.$slug.$suite)).'">Revoir le cours</a></div>';
    } else {
        echo '<form method="post"><input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">';
        foreach ($qs as $i => [$q]) {
            echo '<fieldset class="fo-question"><legend>'.($i + 1).'. '.e($q).'</legend>';
            foreach (formation_quiz_reponses($slug, $i) as $cle => $r)
                echo '<label><input type="radio" name="r['.$i.']" value="'.$cle.'" required><span>'.e($r).'</span></label>';
            echo '</fieldset>';
        }
        echo '<button class="ta-btn primary fo-large" type="submit">Voir ma note</button></form>';
    }
    fv_pied();
}

function fv_pieces(string $x): void
{
    $app = fv_app($x); $ps = formation_de(formation_pieces(), $app);
    if (isset($ps[$x])) { fv_entete($ps[$x]['nom'], 'Reconnaître les pièces', fv_outil('v=pieces', $app)); echo '<div class="ta-card"><div class="ta-card-b fo-fiche">'.fv_piece($x).'</div></div>'; fv_pied(); return; }
    fv_entete('Reconnaître les pièces', 'Le dessin, la vraie pièce, les signes de panne');
    $med = formation_medias();
    if ($app === '') echo '<figure class="fo-grande"><img src="'.e(fv_url('photo=chaudiere-ouverte')).'" alt="Chaudière gaz murale ouverte"><figcaption class="fo-legende">Une chaudière murale ouverte : ventouse en haut, bloc gaz à droite, circulateurs en bas. C\'est un modèle à condensation : la disposition change d\'une marque à l\'autre. <span>Photo recadrée : The RedBurn, <a href="https://commons.wikimedia.org/wiki/File:Chaudi%C3%A8re_%C3%A0_gaz_Br%C3%B6tje_WGB_28_C_(int%C3%A9rieur).jpg" target="_blank" rel="noopener noreferrer">Wikimedia Commons</a>, <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.fr" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a>.</span></figcaption></figure>';
    foreach ($ps as $s => $p) echo fv_lien(fv_url('v=pieces&x='.$s), $p['nom'], $p['role'], isset($p['photo']) || ($med['photo:'.$s]['fichier'] ?? '') !== '' ? '<em class="fo-etat ok">Photo</em>' : '');
    fv_pied();
}

function fv_mesures(string $x): void
{
    $app = fv_app($x); $ms = formation_de(formation_mesures(), $app); $med = formation_medias();
    if (!isset($ms[$x])) {
        fv_entete('Les mesures', 'Outil, méthode et lecture');
        foreach ($ms as $s => $m) echo fv_lien(fv_url('v=mesures&x='.$s), $m[0], $m[1], isset($med['video:'.$s]) ? '<em class="fo-etat ok">Vidéo</em>' : '');
        fv_pied(); return;
    }
    [$t, $qui, $outil, $avant, $etapes, $lecture, $piege] = $ms[$x];
    fv_entete($t, 'Les mesures', fv_outil('v=mesures', $app));
    $v = $med['video:'.$x] ?? null;
    if ($v && $v['fichier'] !== '') echo '<video class="fo-video" controls playsinline preload="metadata" src="'.e(fv_url('video='.$x.'&t='.strtotime((string)$v['maj']))).'"></video>';
    elseif ($v && $v['lien'] !== '') echo '<a class="ta-btn primary fo-large" href="'.e($v['lien']).'" target="_blank" rel="noopener noreferrer">Voir la vidéo</a>';
    echo '<div class="fo-prudence"><b>Qui peut la faire :</b> '.e($qui).'</div><div class="ta-card"><div class="ta-card-b fo-fiche"><h4>Outil</h4><p>'.e($outil).'</p><h4>Avant</h4><p>'.e($avant).'</p><h4>Étapes</h4><ol>';
    foreach ($etapes as $s) echo '<li>'.e($s).'</li>';
    echo '</ol><h4>Ce qu\'on lit</h4><p>'.e($lecture).'</p><h4>Attention</h4><p>'.e($piege).'</p></div></div>';
    fv_pied();
}

function fv_entretien(): void
{
    $ce = fv_app() === 'ce';
    fv_entete('Liste d\'entretien', $ce ? 'Chauffe-eau électrique' : 'Chaudières de 4 à 400 kW');
    if ($ce) echo '<div class="fo-prudence">Le travail sur la partie électrique est réservé à une personne habilitée. La notice de l\'appareil fixe le détail des opérations. Cette liste reste sur ce téléphone. <a href="'.e(fv_url('c=ce-entretien')).'">Revoir le cours</a></div>';
    else echo '<div class="fo-prudence">Réservé à un professionnel qualifié. La notice de l\'appareil fixe le détail des opérations, avec la norme NF X50-010 pour le gaz. Cette liste ne remplace pas l\'attestation d\'entretien. Elle reste sur ce téléphone. <a href="'.e(fv_url('c=entretien')).'">Revoir le cours</a></div>';
    echo '<div id="fo-entretien" data-cle="'.($ce ? 'emae_entretien_ce' : 'emae_entretien2').'">';
    $n = 0;
    foreach (($ce ? formation_ce_entretien() : formation_entretien()) as $partie => $ops) {
        echo '<div class="ta-h2">'.e($partie).'</div>';
        foreach ($ops as [$o, $d]) echo '<label class="fo-coche"><input type="checkbox" data-n="'.$n++.'"><span>'.e($o).($d !== '' ? '<small>'.e($d).'</small>' : '').'</span></label>';
        if ($partie === 'Mesures') echo '<label class="fo-co">CO dans la pièce (ppm)<input type="number" id="fo-co" min="0" max="2000" step="1" inputmode="numeric"></label><p id="fo-co-avis" class="fo-co-avis" aria-live="polite" hidden></p>';
    }
    echo '</div><p class="fo-legende" id="fo-avance"></p><button type="button" class="ta-btn fo-large" id="fo-vider">Commencer une nouvelle liste</button>'
        .'<p class="fo-legende">'.($ce ? 'Source : notice d\'un chauffe-eau mural vertical à résistance stéatite (Tecnomat, Olympic).' : 'Sources : arrêté du 15 septembre 2009 modifié ; guide PROFEEL « L\'entretien des installations de chauffage de 4 à 400 kW », octobre 2025.').'</p>'.fv_script('formation-terrain.js');
    fv_pied();
}

function fv_exercices(array $tech, string $x): void
{
    $app = fv_app($x); $ex = formation_de(formation_exercices(), $app); $cp = formation_cours_pannes($app);
    if (!isset($ex[$x])) {
        $res = formation_resultats((int)$tech['id']);
        fv_entete('Exercices de dépannage', 'Un client vous appelle : à vous de décider');
        foreach ($ex as $s => [$t, $d, $q]) { $r = $res['ex:'.$s] ?? null; echo fv_lien(fv_url('v=exercices&x='.$s), $t, count($q).' décisions à prendre', $r ? '<em class="fo-etat '.($r['meilleur'] === 100 ? 'ok' : 'non').'">'.($r['meilleur'] === 100 ? 'Sans erreur' : 'Fait').'</em>' : ''); }
        fv_pied(); return;
    }
    [$t, $depart, $qs, $retenir, $panne] = $ex[$x];
    $data = [];
    foreach ($qs as $i => [$q, $choix]) {
        usort($choix, static fn($a, $b) => strcmp(hash('sha256', $x.$i.$a[0]), hash('sha256', $x.$i.$b[0])));
        $data[] = ['q' => $q, 'c' => array_map(static fn($c) => ['t' => $c[0], 'ok' => $c[1], 'r' => $c[2]], $choix)];
    }
    $rang = array_flip(array_column(formation_pages($cp), 'id'));
    fv_entete($t, 'Exercice de dépannage', fv_outil('v=exercices', $app), ' data-position="haut"');
    echo '<div class="ta-card"><div class="ta-card-b"><p>'.e($depart).'</p></div></div><div id="fo-exercice" aria-live="polite"></div>'
        .'<div id="fo-fin" hidden><div class="fo-note ok"><strong id="fo-bilan"></strong><span>'.e($retenir).'</span></div><div class="fo-boutons"><button type="button" class="ta-btn primary" onclick="location.reload()">Recommencer</button>'
        .($panne !== '' ? '<a class="ta-btn" href="'.e(fv_url('c='.$cp).'#'.($rang[$panne] + 1)).'">Voir la panne dans le cours</a>' : '<a class="ta-btn" href="'.e(fv_url('c=securite')).'">Revoir la leçon sécurité</a>').'</div></div>'
        .'<script type="application/json" id="fo-ex-cfg">'.json_encode(['x' => $x, 'qs' => $data, 'url' => fv_url(), 'csrf' => csrf_token()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script>'.fv_script('formation-terrain.js');
    fv_pied();
}

function fv_codes(string $x): void
{
    $pages = array_column(formation_pages('pannes'), 'titre', 'id'); $fiches = sav_all();
    if (isset(formation_pannes_codes()[$x], $pages[$x])) {
        fv_entete($pages[$x], 'Codes défaut par marque', fv_url('v=codes'));
        $codes = formation_codes($x, $fiches);
        echo '<div class="fo-prudence">Un code indique une piste, pas toujours la pièce en cause. Suivez la notice de l\'appareil.</div>';
        if (!$codes) echo '<div class="ta-empty"><b>Aucun code</b>Aucune fiche SAV ne cite cette panne pour le moment.</div>';
        foreach ($codes as $nom => $f) {
            echo '<div class="ta-card"><div class="ta-card-h"><h3>'.e($nom).'</h3></div><div class="ta-card-b fo-fiche">';
            foreach ($f['codes'] as [$c, $txt]) echo '<div class="fo-code"><b>'.e($c).'</b><span>'.e($txt).'</span></div>';
            echo '<a class="fo-renvoi" href="'.e(url_for('tech/sav.php?f='.rawurlencode($f['slug']))).'">Ouvrir la fiche SAV</a></div></div>';
        }
        $rang = array_flip(array_keys($pages));
        echo '<a class="ta-btn primary fo-large" href="'.e(fv_url('c=pannes').'#'.($rang[$x] + 1)).'">Voir la panne dans le cours</a>';
        fv_pied(); return;
    }
    fv_entete('Pannes et codes défaut', 'Choisissez une panne');
    foreach (formation_pannes_codes() as $p => $_) {
        $n = array_sum(array_map(static fn($f) => count($f['codes']), formation_codes($p, $fiches)));
        if ($n && isset($pages[$p])) echo fv_lien(fv_url('v=codes&x='.$p), $pages[$p], $n.' code'.($n > 1 ? 's' : '').' dans les fiches SAV');
    }
    fv_pied();
}
