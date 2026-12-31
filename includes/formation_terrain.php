<?php
declare(strict_types=1);
/**
 * Formation, partie terrain : mesures, entretien annuel, exercices de dépannage, codes défaut.
 * Sources : arrêté du 15 septembre 2009 modifié (entretien annuel, CO, attestation) ; guide PROFEEL
 * « L'entretien des installations de chauffage de 4 à 400 kW » (octobre 2025) ; mode opératoire
 * CNPG de mesure du CO (mars 2024) ; ministère de la Santé (CO) ; INRS (risque électrique).
 */

/** Mesures : [titre, qui, outil, avant, étapes, lecture, piège, à filmer]. */
function formation_mesures(): array
{
    return [
        'tension' => ['Vérifier l\'arrivée du 230 V', 'Technicien habilité électrique',
            'Un appareil de mesure adapté au 230 V et en bon état, avec ses pointes protégées.',
            'Retirer montre et bijoux. Contrôler l\'état des cordons.',
            ['Régler l\'appareil sur tension alternative (V~).', 'Le contrôler sur une prise qui fonctionne.', 'Mesurer entre phase et neutre, au bornier d\'alimentation de la chaudière.', 'Mesurer entre phase et terre.', 'Recontrôler l\'appareil sur la prise.'],
            'Environ 230 V entre phase et neutre, et entre phase et terre. Rien : remonter vers le disjoncteur et la prise.',
            'Avant de toucher un fil, on coupe et on vérifie l\'absence de tension avec un vérificateur d\'absence de tension (VAT), pas avec un multimètre.',
            'Le réglage sur V~, la position des deux pointes, l\'écran bien lisible.'],
        'vase' => ['Contrôler et regonfler le vase d\'expansion', 'Tout technicien formé, chaudière froide et arrêtée',
            'Un manomètre à pneu et une pompe.',
            'Couper la chaudière et la laisser refroidir. Fermer départ et retour du chauffage.',
            ['Vider l\'eau de la chaudière jusqu\'à 0 bar au manomètre.', 'Ouvrir le bouchon de la valve du vase et lire la pression.', 'Gonfler à la valeur de la notice, l\'eau toujours à 0 bar.', 'Refermer la vidange, rouvrir les vannes et remettre l\'installation en eau.', 'Purger, puis contrôler la pression à froid et à chaud.'],
            'La notice donne la pression du vase, souvent proche de 1 bar pour une chaudière murale.',
            'Mesurer sans vider l\'eau donne une valeur fausse. De l\'eau sort par la valve : la membrane est percée, on remplace le vase.',
            'L\'emplacement de la valve, l\'aiguille à 0, puis la lecture sur le manomètre à pneu.'],
        'gaz' => ['Mesurer la pression du gaz', 'Professionnel qualifié gaz uniquement',
            'Un manomètre gaz et un produit détecteur de fuite.',
            'Fermer le robinet de gaz avant d\'ouvrir la prise de pression. Aérer.',
            ['Ouvrir la vis de la prise de pression d\'entrée et brancher le tuyau.', 'Ouvrir le gaz et lire la pression, chaudière arrêtée.', 'Mettre la chaudière à puissance maximale et relire.', 'Fermer le gaz, retirer le tuyau et resserrer la vis.', 'Rouvrir et contrôler l\'étanchéité au produit détecteur.'],
            'Pression nominale : 20 mbar en gaz naturel H, 25 mbar en gaz naturel L, 37 mbar en propane. La notice donne la plage admise.',
            'La vis de prise de pression oubliée ou mal serrée est une fuite de gaz. Le contrôle d\'étanchéité est obligatoire.',
            'La prise de pression, l\'écran chaudière en marche, puis le contrôle d\'étanchéité.'],
        'combustion' => ['Contrôler la combustion', 'Professionnel qualifié gaz uniquement',
            'Un analyseur de combustion étalonné.',
            'Laisser l\'analyseur faire sa mise à zéro à l\'air libre. Mettre la chaudière en mode ramoneur ou test.',
            ['Placer la sonde dans la prise de mesure des fumées.', 'Attendre que les valeurs se stabilisent à puissance maximale.', 'Relever O₂ ou CO₂, CO et température des fumées.', 'Recommencer à puissance minimale si la notice le demande.', 'Comparer à la notice, puis refermer la prise de mesure.'],
            'Seule la notice de l\'appareil fait foi. Le guide PROFEEL retient environ 100 ppm de CO au maximum dans les fumées.',
            'Ne pas confondre le CO dans les fumées et le CO dans la pièce : ce ne sont ni les mêmes endroits, ni les mêmes seuils.',
            'L\'emplacement de la prise de mesure et l\'écran de l\'analyseur stabilisé.'],
        'co' => ['Mesurer le CO dans la pièce', 'Technicien formé à cette mesure',
            'Un appareil de mesure du CO étalonné.',
            'Arrêter les autres appareils à combustion. Aérer la pièce, puis fermer portes et fenêtres.',
            ['Mettre la chaudière à puissance maximale pendant au moins 3 minutes.', 'Se placer à environ 50 cm de la façade, sonde à hauteur des yeux.', 'Déplacer lentement la sonde sur toute la largeur, pendant au moins 30 secondes.', 'Retenir la valeur la plus élevée.', 'Si la pièce a une hotte ou une extraction raccordée, mesurer à l\'arrêt puis à débit maximum.'],
            'Moins de 10 ppm : normal. De 10 à moins de 50 ppm : anormal, le client est informé et on recherche la cause. À partir de 50 ppm : danger, la chaudière reste à l\'arrêt.',
            'Si l\'appareil de mesure sonne à votre arrivée, on ne fait pas la mesure : on aère, on sort et on appelle les secours.',
            'La distance de 50 cm, le balayage lent, puis l\'écran.'],
    ] + formation_ce_mesures() + formation_fi_mesures() + formation_cd_mesures();
}

/** Entretien annuel : [partie => [[opération, précision], …]]. */
function formation_entretien(): array
{
    return [
        'Avant de commencer' => [
            ['Demander au client les pannes, bruits et odeurs de l\'année', ''],
            ['Lire la notice d\'entretien de l\'appareil', 'La fiche SAV donne la page quand elle est connue.'],
            ['Noter marque, modèle, numéro de série et puissance', 'Nécessaire pour l\'attestation.'],
            ['Relever la pression à froid', ''],
        ],
        'Conduit et ventouse' => [
            ['Vérifier l\'état du conduit de raccordement ou de la ventouse', 'Raccords, corrosion, sortie extérieure dégagée.'],
            ['Demander la date du dernier ramonage', 'À noter sur l\'attestation si elle est connue.'],
        ],
        'Nettoyage' => [
            ['Couper l\'électricité et fermer le combustible', 'Robinet de gaz, vanne de fioul, alimentation en granulés.'],
            ['Nettoyer le corps de chauffe', ''],
            ['Nettoyer le brûleur', ''],
            ['Nettoyer l\'extracteur', 'Si l\'appareil en a un.'],
            ['Nettoyer et contrôler l\'électrode et la sonde d\'ionisation', ''],
            ['Condensation : nettoyer le siphon des condensats', 'Uniquement sur ces chaudières.'],
            ['Fioul : contrôler le filtre et le gicleur', 'Uniquement sur ces chaudières.'],
            ['Bois et granulés : décendrer et contrôler les joints de porte', 'Uniquement sur ces chaudières.'],
        ],
        'Sécurités' => [
            ['Vérifier la détection de flamme', ''],
            ['Vérifier le pressostat d\'air', 'Si l\'appareil en a un.'],
            ['Contrôler l\'étanchéité des raccords démontés', 'Gaz ou fioul, toujours après remontage.'],
            ['Vérifier la sécurité de surchauffe et la soupape', ''],
        ],
        'Eau du chauffage' => [
            ['Vérifier le circulateur', ''],
            ['Contrôler la pression de gonflage du vase d\'expansion', ''],
            ['Purger l\'air et contrôler la pression', ''],
            ['Vérifier la présence de boue', 'Couleur de l\'eau, filtre, radiateurs froids en bas.'],
            ['Vérifier la régulation et le thermostat', ''],
        ],
        'Mesures' => [
            ['Régler et contrôler la combustion', 'Selon la notice. Fioul : mesurer aussi l\'opacité des fumées.'],
            ['Mesurer le CO dans la pièce, après les réglages', 'Notez la valeur ci-dessous.'],
        ],
        'Avant de partir' => [
            ['Essayer le chauffage puis l\'eau chaude', ''],
            ['Remplir et signer l\'attestation d\'entretien', 'Dans les 15 jours. Points contrôlés, appareils de mesure et résultats, valeur de CO, rendement, conseils.'],
            ['Expliquer au client ce qui a été fait', ''],
        ],
    ];
}

/** Exercices : [titre, départ, [[question, [[choix, juste ?, ce qui se passe], …]], …], à retenir, panne liée]. */
function formation_exercices(): array
{
    return [
        'eau-froide' => ['« Je n\'ai plus d\'eau chaude, mais le chauffage marche »', 'Madame Martin vous appelle un matin de janvier. Les radiateurs sont chauds. La douche reste froide.', [
            ['Que vérifiez-vous en premier ?', [
                ['J\'ouvre un robinet d\'eau chaude et je regarde si la chaudière réagit', true, 'Rien ne se passe : ni bruit, ni changement à l\'écran. La chaudière ne sait pas que l\'eau coule.'],
                ['Je remplace le circulateur', false, 'Les radiateurs sont chauds : le circulateur marche. Vous auriez changé une pièce bonne.'],
                ['Je mesure la pression du gaz', false, 'Le chauffage marche : le gaz arrive et la flamme s\'allume. Cette mesure ne vous apprend rien ici.']]],
            ['La chaudière ne réagit pas à l\'ouverture du robinet. Quelle pièce doit la prévenir ?', [
                ['Le détecteur de débit', true, 'Exact. C\'est lui qui signale à la carte que l\'eau coule.'],
                ['Le thermostat d\'ambiance', false, 'Il ne s\'occupe que du chauffage de la pièce.'],
                ['La sonde d\'ionisation', false, 'Elle surveille la flamme, pas l\'eau.']]],
            ['Que contrôlez-vous sur ce détecteur ?', [
                ['Le débit au robinet et le petit filtre d\'entrée', true, 'Le filtre est plein de grains de calcaire. Le débit est trop faible pour faire tourner la turbine.'],
                ['La couleur de la flamme', false, 'Il n\'y a pas de flamme, puisque la chaudière n\'a pas démarré.'],
                ['La pression du vase d\'expansion', false, 'Le vase appartient au circuit de chauffage, qui fonctionne.']]],
            ['Le filtre est propre et remonté. Que faites-vous avant de partir ?', [
                ['J\'essaie l\'eau chaude, puis je contrôle que rien ne fuit', true, 'La chaudière démarre dès l\'ouverture. L\'eau est chaude et le raccord est sec.'],
                ['Je pars : la cause est trouvée', false, 'Sans essai, vous ne savez pas si la panne est réparée, ni si votre raccord fuit.']]],
        ], 'Si le chauffage marche, tout ce qu\'il utilise est bon : cherchez du côté de l\'eau sanitaire.', 'p17'],
        'pression' => ['« Je remets de l\'eau toutes les semaines »', 'Chez Monsieur Diallo, la pression tombe à 0,5 bar. Il remplit, et cela recommence. Un tuyau goutte dehors quand la chaudière chauffe.', [
            ['Que vous apprend le tuyau qui goutte ?', [
                ['La soupape s\'ouvre : la pression monte trop à chaud', true, 'Vous lisez 1,2 bar à froid, puis presque 3 bar à chaud. L\'eau perdue explique la baisse ensuite.'],
                ['Le robinet de la cuisine fuit', false, 'Ce tuyau vient de la soupape du chauffage.'],
                ['C\'est normal, une soupape goutte toujours', false, 'Non. Une soupape en bon état reste sèche en marche normale.']]],
            ['Pourquoi la pression monte-t-elle autant ?', [
                ['L\'eau se dilate et le vase d\'expansion ne l\'absorbe plus', true, 'C\'est la cause la plus fréquente. Il faut contrôler le vase.'],
                ['Le gaz est trop puissant', false, 'La puissance ne change pas la place disponible pour l\'eau.'],
                ['Le thermostat est trop haut', false, 'Même à température normale, l\'eau a besoin d\'un vase qui marche.']]],
            ['Comment contrôler le vase correctement ?', [
                ['Chaudière froide, eau à 0 bar, puis lecture à la valve', true, 'Vous lisez 0,1 bar. Le vase est dégonflé.'],
                ['Je lis à la valve, chaudière en pression', false, 'Vous liriez la pression de l\'eau à travers la membrane : la valeur serait fausse.'],
                ['Je tape dessus pour entendre s\'il est plein', false, 'Le son donne une idée, pas une mesure.']]],
            ['Vous gonflez à la valeur de la notice. De l\'eau sort par la valve. Conclusion ?', [
                ['La membrane est percée : le vase est à remplacer', true, 'Exact. Le regonfler ne servirait à rien.'],
                ['Il faut gonfler plus fort', false, 'L\'air passerait dans l\'eau et la panne reviendrait aussitôt.'],
                ['Il faut boucher la soupape', false, 'Jamais : la pression monterait sans limite et le circuit pourrait éclater.']]],
        ], 'La soupape qui coule est souvent la victime, pas la coupable : cherchez pourquoi la pression monte.', 'p11'],
        'flamme' => ['« Elle s\'allume, puis elle s\'éteint »', 'La chaudière de Madame Petit démarre, on voit la flamme, puis tout s\'arrête au bout de quelques secondes. Un code s\'affiche.', [
            ['Quel est votre premier geste ?', [
                ['Je note le code et je lis sa signification dans la notice', true, 'La notice indique : perte de flamme.'],
                ['Je réarme dix fois de suite', false, 'Vous perdez l\'information du code et vous envoyez du gaz à répétition.'],
                ['Je commande une carte électronique', false, 'Beaucoup trop tôt : rien n\'a été contrôlé.']]],
            ['La flamme apparaît, donc le gaz et l\'étincelle sont présents. Que manque-t-il ?', [
                ['La preuve de la flamme envoyée à la carte', true, 'Sans cette preuve, la carte coupe le gaz. Elle fait son travail.'],
                ['De l\'eau chaude au robinet', false, 'Cela n\'a pas de lien avec l\'arrêt.'],
                ['De la pression dans le vase', false, 'Le vase ne provoque pas un arrêt en quelques secondes.']]],
            ['Quelle pièce contrôler ?', [
                ['La sonde d\'ionisation et son fil', true, 'La tige est couverte d\'un dépôt blanc. Un professionnel qualifié la nettoie, gaz et courant coupés.'],
                ['Le circulateur', false, 'Son arrêt provoquerait une surchauffe, pas une coupure aussi rapide.'],
                ['Le robinet thermostatique', false, 'Il agit sur un radiateur, pas sur la flamme.']]],
            ['Après nettoyage, la panne continue. Que contrôler ensuite ?', [
                ['La terre, le sens phase-neutre et le courant d\'ionisation', true, 'La phase et le neutre avaient été inversés sur une prise neuve. C\'était la cause.'],
                ['Je ponte la sonde pour finir la journée', false, 'Interdit. Le gaz pourrait sortir sans flamme et s\'accumuler.']]],
        ], 'Un arrêt après quelques secondes, toujours le même temps : pensez à la preuve de flamme.', 'p05'],
        'radiateurs' => ['« Tous les radiateurs sont froids »', 'Chez Monsieur Lopez, l\'eau chaude marche. En chauffage, la chaudière monte vite à 85 °C et se bloque. Les radiateurs restent froids.', [
            ['Que vous dit cette montée rapide ?', [
                ['La chaleur ne part pas : l\'eau circule mal', true, 'Exact. La chaudière produit, mais rien n\'est emporté vers les radiateurs.'],
                ['La chaudière est trop petite', false, 'Trop petite, elle monterait lentement.'],
                ['Il n\'y a plus de gaz', false, 'Sans gaz, elle ne chaufferait pas du tout.']]],
            ['Quels contrôles simples faites-vous d\'abord ?', [
                ['La pression, l\'air et les vannes ouvertes', true, 'Pression 1,3 bar, purge faite, vannes ouvertes. Tout est bon : il faut aller plus loin.'],
                ['Je remplace la carte', false, 'On garde la carte pour la fin.'],
                ['Je désactive la sécurité de surchauffe', false, 'Jamais. Sans elle, l\'eau peut bouillir et le corps de chauffe se détruire.']]],
            ['L\'eau chaude marche, donc le circulateur tourne en mode douche. Que devient-il suspect ?', [
                ['La vanne 3 voies, restée côté eau chaude', true, 'Vous touchez les tuyaux : en mode chauffage, c\'est encore celui de l\'échangeur à plaques qui chauffe.'],
                ['La ventouse', false, 'La flamme tient : les fumées sortent.'],
                ['Le détecteur de débit', false, 'L\'eau chaude marche, il fait son travail.']]],
            ['Le moteur de la vanne tourne, mais l\'eau ne change pas de côté. Conclusion ?', [
                ['Le mécanisme de la vanne est coincé ou usé', true, 'La vanne est remplacée. Les radiateurs chauffent en quelques minutes.'],
                ['Le thermostat est en panne', false, 'La chaudière démarre bien en chauffage : la demande arrive.']]],
        ], 'Comparer ce qui marche et ce qui ne marche pas permet d\'éliminer la moitié des pièces sans rien démonter.', 'p18'],
        'co' => ['« On a tous mal à la tête »', 'Vous arrivez pour un simple entretien. Le couple et leur fille ont mal à la tête et envie de vomir depuis le matin. La chaudière tourne dans la cuisine, fenêtres fermées.', [
            ['Que pensez-vous ?', [
                ['Plusieurs personnes, mêmes signes, même lieu : peut-être du monoxyde de carbone', true, 'C\'est le bon réflexe. Ces signes sont souvent pris pour une grippe ou une intoxication alimentaire.'],
                ['Ils ont mal mangé, ce n\'est pas mon métier', false, 'Dans une maison avec un appareil à combustion, ce raisonnement peut coûter des vies.']]],
            ['Que faites-vous immédiatement ?', [
                ['J\'ouvre les fenêtres, j\'arrête la chaudière si possible et je fais sortir tout le monde', true, 'Tout le monde est dehors, à l\'air libre.'],
                ['Je fais d\'abord une mesure précise de 3 minutes', false, 'Vous exposez la famille et vous-même plus longtemps. On met à l\'abri d\'abord.'],
                ['Je commence l\'entretien pour trouver la cause', false, 'La cause se cherche plus tard, une fois les personnes en sécurité.']]],
            ['Qui appelez-vous ?', [
                ['Le 15, le 18 ou le 112, depuis l\'extérieur', true, 'Les secours arrivent. Vous dites : plusieurs personnes malades, chaudière gaz, suspicion de monoxyde de carbone.'],
                ['Le service après-vente du fabricant', false, 'Ce sont les personnes qui sont en danger, pas l\'appareil.']]],
            ['Les secours sont passés. Le client veut remettre le chauffage. Que répondez-vous ?', [
                ['Non : la chaudière reste à l\'arrêt tant que la cause n\'est pas trouvée et corrigée', true, 'Vous prévenez le bureau et vous le notez dans votre rapport.'],
                ['Oui, en laissant la fenêtre ouverte', false, 'La cause est toujours là. Une fenêtre se referme.']]],
        ], 'Les personnes d\'abord, la chaudière ensuite.', ''],
    ] + formation_ce_exercices() + formation_fi_exercices() + formation_cd_exercices();
}

/** Panne du cours => mots cherchés dans les codes défaut des fiches SAV (texte sans accents). */
function formation_pannes_codes(): array
{
    return [
        'p01' => 'tension d alimentation',
        'p03' => 'pression (d entree|dynamique|gaz)|alimentation (gaz|et pression)|robinet gaz',
        'p04' => '(?<!sans )(?<!contacts )allum(age|eur)',
        'p05' => 'perte?s? de flamme|flamme non detectee|absence de flamme|panne en fonctionnement',
        'p06' => 'mecanisme gaz|electrovanne gaz',
        'p07' => 'ventilateur|turbine',
        'p09' => 'fumees|tube d entree d air|gaz de combustion',
        'p10' => 'manque d eau|pression d eau (sous|trop basse)|quantite d eau',
        'p11' => 'pression d eau (trop (haute|elevee)|au dessus)',
        'p12' => 'pompe bloquee|(?<!re)circulation|circulateur|ecart de temperature',
        'p13' => '\bair (dans|dans le)|presence d air',
        'p16' => 'surchauffe|limiteur de temperature|montee en temperature|aquastat|temperature .*trop elevee',
        'p20' => 'sonde (?!de pression)|capteur de temperature',
        'p26' => 'calibrage|rapport air gaz',
        'p27' => 'eeprom|circuit imprime|psu|donnees internes|defaut interne',
    ];
}

function formation_code_norm(string $t): string
{
    $t = strtr(mb_strtolower($t, 'UTF-8'), ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','û'=>'u','ù'=>'u','ç'=>'c']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $t));
}

/** Codes défaut des fiches SAV liés à une panne : [nom de la fiche => ['slug', 'codes' => [[code, texte], …]]]. */
function formation_codes(string $panne, array $fiches): array
{
    $motif = formation_pannes_codes()[$panne] ?? '';
    if ($motif === '') return [];
    $out = [];
    foreach ($fiches as $f) {
        if (!str_contains((string)($f['categorie'] ?? ''), 'gaz')) continue;
        foreach (sav_contenu($f)['codes'] as $c) {
            if (!preg_match('/'.$motif.'/', formation_code_norm((string)($c[1] ?? '')))) continue;
            $nom = sav_nom($f);
            $out[$nom]['slug'] = (string)$f['slug'];
            $out[$nom]['codes'][] = [(string)($c[0] ?? ''), (string)($c[1] ?? '')];
        }
    }
    return $out;
}

/** Pannes du cours qui correspondent au texte d'un code défaut. */
function formation_pannes_du_code(string $texte): array
{
    $n = formation_code_norm($texte); $out = [];
    foreach (formation_pannes_codes() as $p => $motif) if (preg_match('/'.$motif.'/', $n)) $out[] = $p;
    return $out;
}
