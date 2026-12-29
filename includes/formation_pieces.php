<?php
declare(strict_types=1);
/**
 * Pièces d'une chaudière gaz classique : fiche ouverte en touchant une pièce sur un dessin.
 * Chaque fiche : nom, role, ou (où la trouver), voir (comment la reconnaître), panne (signes),
 * pannes (pages du cours « 30 pannes »), etiquettes (textes des dessins qui l'ouvrent),
 * photo de départ facultative [fichier, légende, auteur, licence, page d'origine].
 * Les photos ajoutées dans Admin → Formation passent avant celles de départ.
 */
function formation_pieces(): array
{
    $c4 = 'CC BY-SA 4.0'; $c3 = 'CC BY-SA 3.0'; $w = 'https://commons.wikimedia.org/wiki/File:';
    $brotje = 'Chaudi%C3%A8re_%C3%A0_gaz_Br%C3%B6tje_WGB_28_C_(int%C3%A9rieur).jpg';
    return [
        'echangeur-plaques' => [
            'nom' => 'Échangeur à plaques (eau/eau)', 'role' => 'Il passe la chaleur de l\'eau du chauffage à l\'eau du robinet, sans mélanger les deux.',
            'ou' => 'En bas de la chaudière, près du bloc hydraulique. Il a quatre raccordements : deux pour le primaire, deux pour l\'eau sanitaire.',
            'voir' => 'Un bloc de métal plein, plus haut que large, avec sur la tranche de fines plaques serrées les unes contre les autres.',
            'panne' => 'Eau tiède ou qui change de température : entartrage. Pression du chauffage qui monte toute seule : plaque percée possible.',
            'pannes' => ['p19', 'p22'], 'etiquettes' => ['Échangeur à plaques', 'Échangeur à plaques eau/eau', 'Échangeur à plaques (eau/eau)', 'Plaque saine', 'Plaque percée'],
            'photo' => ['echangeur-plaques', 'Grand modèle, sur une station d\'eau chaude. Dans une chaudière murale, il est bien plus petit, mais on reconnaît les mêmes plaques serrées.', 'Thmsfrst', $c4, $w.'FriWa_Heizung.jpg'],
        ],
        'soupape' => [
            'nom' => 'Soupape de sécurité 3 bar', 'role' => 'Elle s\'ouvre et évacue de l\'eau si la pression du chauffage atteint 3 bar.',
            'ou' => 'Sur le circuit primaire, dans la chaudière ou juste dessous, reliée à une évacuation.',
            'voir' => 'Un petit corps en laiton avec un bouton, souvent rouge, et un tuyau d\'écoulement. La pression est gravée ou écrite dessus.',
            'panne' => 'Elle goutte en permanence, ou coule quand la chaudière chauffe. Cherchez d\'abord pourquoi la pression monte. On ne la bouche jamais.',
            'pannes' => ['p11'], 'etiquettes' => ['Soupape', 'Soupape 3 bar', 'Soupape de sécurité (SDS)', 'Soupape de sécurité'],
            'photo' => ['soupape', 'Soupape de chauffage démontée : bouton rouge en haut à gauche, corps en laiton, manomètre à droite, puis joint, membrane et clapet.', 'StromBer', $c3, $w.'Sicherheitsventil_Heizung.JPG'],
        ],
        'manometre' => [
            'nom' => 'Manomètre', 'role' => 'Il affiche la pression de l\'eau du chauffage.',
            'ou' => 'En façade ou sous la chaudière. Sur beaucoup d\'appareils récents, la pression s\'affiche sur l\'écran.',
            'voir' => 'Un petit cadran rond gradué en bar, souvent de 0 à 4, avec une aiguille.',
            'panne' => 'Aiguille qui ne bouge jamais, même après un remplissage : manomètre bloqué.',
            'pannes' => ['p10', 'p11'], 'etiquettes' => ['Manomètre', '1,3 bar', '0,2 bar', '2,6 bar', '1,7 bar', '3 bar'],
        ],
        'circulateur' => [
            'nom' => 'Circulateur', 'role' => 'Il pousse l\'eau du chauffage dans tout le circuit.',
            'ou' => 'En bas de la chaudière, sur le retour, juste avant le corps de chauffe.',
            'voir' => 'Un moteur rond posé sur un corps en fonte ou en plastique, avec une plaque signalétique et un câble. Une grosse vis au centre sur les anciens modèles.',
            'panne' => 'Radiateurs froids alors que la chaudière monte vite en température, bruit ou vibration.',
            'pannes' => ['p12', 'p16'], 'etiquettes' => ['Circulateur'],
            'photo' => ['circulateur', 'Deux circulateurs côte à côte, en bas d\'une chaudière ouverte.', 'The RedBurn', $c4, $w.$brotje],
        ],
        'vanne-3-voies' => [
            'nom' => 'Vanne 3 voies (V3V)', 'role' => 'Elle dirige l\'eau chaude du primaire vers les radiateurs ou vers l\'échangeur à plaques.',
            'ou' => 'En bas de la chaudière, sur le bloc hydraulique.',
            'voir' => 'Un corps à trois raccordements, coiffé d\'un petit moteur en plastique avec une prise électrique.',
            'panne' => 'Radiateurs qui chauffent pendant la douche, ou eau chaude absente alors que le chauffage marche.',
            'pannes' => ['p18'], 'etiquettes' => ['Vanne 3 voies', 'V3V', 'Électrovanne 3 voies (V3V)', 'Bloquée'],
        ],
        'vase-expansion' => [
            'nom' => 'Vase d\'expansion', 'role' => 'Il absorbe l\'augmentation de volume de l\'eau quand elle chauffe.',
            'ou' => 'À l\'arrière ou sur le côté dans une chaudière murale ; à part, près de la chaudière, sur une plus grande installation.',
            'voir' => 'Dans une murale : un réservoir plat en tôle, souvent rouge ou gris. À part : une cuve ronde. Toujours une valve de gonflage, comme sur un pneu.',
            'panne' => 'Pression qui monte fort à chaud, soupape qui coule, puis pression trop basse à froid. De l\'eau qui sort par la valve : membrane percée.',
            'pannes' => ['p11'], 'etiquettes' => ['Vase d\'expansion', 'Sans air', 'Air'],
            'photo' => ['vase-expansion', 'Deux vases posés au sol, à côté de la chaudière. Celui d\'une chaudière murale est plat et caché à l\'intérieur.', 'Stefan Thiesen', $c3, $w.'Expansion_vessels_of_solar_installation.jpg'],
        ],
        'bloc-gaz' => [
            'nom' => 'Bloc gaz', 'role' => 'Il ouvre, ferme et dose le gaz, sur ordre de la carte.',
            'ou' => 'Sur l\'arrivée de gaz, juste avant le brûleur.',
            'voir' => 'Un bloc en métal clair, avec une ou deux bobines électriques, des fils et des vis de réglage souvent scellées.',
            'panne' => 'Pas d\'arrivée de gaz au brûleur alors que l\'ordre électrique est présent. Réservé à un professionnel qualifié gaz.',
            'pannes' => ['p06', 'p26'], 'etiquettes' => ['Bloc gaz', 'Bloc gaz ouvert', 'Bloc gaz fermé', 'Servomoteur', 'Clapet'],
            'photo' => ['bloc-gaz', 'Le bloc gaz est la pièce en métal clair, sur le tuyau en cuivre, avec ses bobines et ses fils.', 'The RedBurn', $c4, $w.$brotje],
        ],
        'bruleur' => [
            'nom' => 'Brûleur', 'role' => 'Il mélange l\'air et le gaz et porte la flamme.',
            'ou' => 'Dans la chambre de combustion, sous le corps de chauffe sur une chaudière classique.',
            'voir' => 'Une rangée de lames en métal percées de petites fentes, au-dessus d\'une rampe d\'injecteurs.',
            'panne' => 'Flamme jaune, suie, allumage bruyant. Une flamme jaune peut produire du monoxyde de carbone : on arrête l\'appareil.',
            'pannes' => ['p25'], 'etiquettes' => ['Brûleur', 'Flamme bleue et régulière', 'Flamme jaune et suie', 'Flamme posée', 'Flamme qui décolle'],
        ],
        'corps-chauffe' => [
            'nom' => 'Corps de chauffe (échangeur fumées/eau)', 'role' => 'La flamme et les fumées chauffent son métal, et le métal chauffe l\'eau du chauffage. À ne pas confondre avec l\'échangeur à plaques, qui est un échangeur eau/eau.',
            'ou' => 'Juste au-dessus du brûleur.',
            'voir' => 'Un bloc de tubes en cuivre traversant de nombreuses ailettes très fines.',
            'panne' => 'Bruit de bouilloire, surchauffe, ailettes noires de suie ou bouchées.',
            'pannes' => ['p16'], 'etiquettes' => ['Corps de chauffe', 'Corps de chauffe (fumées/eau)', 'Corps de chauffe (échangeur fumées/eau)'],
        ],
        'extracteur' => [
            'nom' => 'Extracteur (ventilateur)', 'role' => 'Il aspire les fumées et fait entrer l\'air neuf.',
            'ou' => 'En haut de la chambre étanche, au-dessus de la hotte, au départ de la ventouse.',
            'voir' => 'Un moteur sur un boîtier rond en métal, en forme d\'escargot, relié au conduit de fumées.',
            'panne' => 'Il ne démarre pas, ou il siffle et vibre. Sans lui, la carte interdit l\'allumage.',
            'pannes' => ['p07'], 'etiquettes' => ['Extracteur', 'Hotte et extracteur'],
        ],
        'pressostat' => [
            'nom' => 'Pressostat d\'air', 'role' => 'Il confirme à la carte que l\'air circule avant l\'allumage.',
            'ou' => 'Près de l\'extracteur, relié à lui par un ou deux petits tuyaux souples.',
            'voir' => 'Un boîtier rond et plat en plastique, avec deux petits tuyaux en silicone et deux ou trois fils.',
            'panne' => 'L\'extracteur tourne, mais aucune étincelle ne suit. Tuyau percé, débranché ou rempli d\'eau. On ne le ponte jamais.',
            'pannes' => ['p08'], 'etiquettes' => ['Pressostat', 'Pressostat d\'air', 'Petit tuyau', 'Tuyau percé'],
        ],
        'ventouse' => [
            'nom' => 'Ventouse', 'role' => 'Elle rejette les fumées dehors et amène l\'air neuf, par deux tubes l\'un dans l\'autre.',
            'ou' => 'Elle part du haut de la chaudière et traverse le mur ou le toit.',
            'voir' => 'Dehors : un embout rond avec une grille, qui dépasse du mur.',
            'panne' => 'Nid, feuilles, givre ou végétation devant la sortie. La chaudière se met en sécurité.',
            'pannes' => ['p09'], 'etiquettes' => ['Ventouse', 'Ventouse concentrique', 'Ventouse, mur extérieur'],
        ],
        'electrode' => [
            'nom' => 'Électrode d\'allumage', 'role' => 'Elle produit l\'étincelle qui allume le gaz.',
            'ou' => 'Au ras du brûleur.',
            'voir' => 'Une ou deux tiges en métal dans une gaine en céramique blanche, avec un câble épais.',
            'panne' => 'Pas d\'étincelle : céramique fendue, tige usée, mauvais écartement ou câble abîmé.',
            'pannes' => ['p04'], 'etiquettes' => ['Électrode', 'Électrode d\'allumage'],
        ],
        'ionisation' => [
            'nom' => 'Sonde d\'ionisation', 'role' => 'Elle prouve à la carte que la flamme existe.',
            'ou' => 'Au ras du brûleur, sa pointe dans la flamme.',
            'voir' => 'Une seule tige en métal dans une céramique blanche. Elle ressemble à l\'électrode, avec un fil plus fin.',
            'panne' => 'La flamme s\'allume puis s\'éteint au bout de quelques secondes.',
            'pannes' => ['p05'], 'etiquettes' => ['Sonde d\'ionisation', 'Ionisation', 'Sonde sale'],
        ],
        'carte' => [
            'nom' => 'Carte électronique', 'role' => 'Elle lit les capteurs, décide et commande les pièces.',
            'ou' => 'Dans un boîtier fermé, en bas ou derrière la façade.',
            'voir' => 'Une plaque de circuit imprimé avec beaucoup de connecteurs, un ou plusieurs fusibles et des relais.',
            'panne' => 'Écran éteint alors que le 230 V arrive, ou ordres absents. On la soupçonne en dernier. Partie sous tension : habilitation électrique nécessaire.',
            'pannes' => ['p27', 'p28'], 'etiquettes' => ['Carte', 'Carte mère', 'Contacts propres', 'Contacts oxydés'],
        ],
        'sonde-temperature' => [
            'nom' => 'Sonde de température', 'role' => 'Elle donne à la carte la température de l\'eau.',
            'ou' => 'Clipsée sur un tuyau de cuivre, ou vissée dans le circuit. Il y en a au départ, au retour et sur l\'eau sanitaire.',
            'voir' => 'Une petite pince avec deux fils, ou un petit doigt en laiton avec une prise.',
            'panne' => 'Eau trop chaude ou trop froide, température affichée impossible. Sa résistance se compare au tableau de la notice.',
            'pannes' => ['p20'], 'etiquettes' => ['Sonde ECS', 'Sonde départ', 'Sonde retour', 'Sonde ECS (sonde de température)', 'Sonde départ (sonde de température)', 'Sonde retour (sonde de température)'],
        ],
        'surchauffe' => [
            'nom' => 'Sécurité de surchauffe (thermostat)', 'role' => 'Elle coupe la chaudière si l\'eau devient trop chaude.',
            'ou' => 'Sur le départ, au plus près du corps de chauffe.',
            'voir' => 'Une petite pastille ronde en métal avec deux fils, parfois avec un bouton de réarmement.',
            'panne' => 'Elle a presque toujours raison : cherchez pourquoi l\'eau ne circule pas. On ne la ponte jamais.',
            'pannes' => ['p16'], 'etiquettes' => ['Sécurité de surchauffe', 'Sécurité de surchauffe (thermostat)'],
        ],
        'fluxostat' => [
            'nom' => 'Détecteur de débit (fluxostat)', 'role' => 'Il prévient la carte qu\'un robinet d\'eau chaude est ouvert.',
            'ou' => 'Sur l\'arrivée d\'eau froide sanitaire, en bas de la chaudière, souvent avec un petit filtre.',
            'voir' => 'Un petit corps en plastique ou en laiton sur le tuyau, avec un capteur et une prise.',
            'panne' => 'Rien ne démarre quand on ouvre l\'eau chaude, alors que le chauffage marche. Filtre bouché ou turbine bloquée.',
            'pannes' => ['p17'], 'etiquettes' => ['Détecteur', 'Le détecteur tourne', 'Détecteur bloqué', 'Détecteur de débit ECS', 'Détecteur de débit ECS (fluxostat)'],
        ],
        'purgeur' => [
            'nom' => 'Purgeur automatique', 'role' => 'Il laisse sortir l\'air du circuit et garde l\'eau.',
            'ou' => 'Au point haut du circuit, souvent sur le circulateur ou en haut de la chaudière.',
            'voir' => 'Un petit cylindre vertical en laiton avec un capuchon à vis sur le dessus.',
            'panne' => 'Trace d\'eau ou de calcaire autour du capuchon : il fuit. Capuchon serré à fond : l\'air ne sort plus.',
            'pannes' => ['p23', 'p13'], 'etiquettes' => ['Purgeur', 'Purgeur d\'air', 'L\'air sort', 'L\'eau sort'],
        ],
        'radiateur' => [
            'nom' => 'Radiateur', 'role' => 'Il donne la chaleur de l\'eau à la pièce.',
            'ou' => 'Dans chaque pièce, relié par un aller et un retour.',
            'voir' => 'Robinet d\'un côté, té de réglage de l\'autre, petit purgeur en haut.',
            'panne' => 'Froid en haut : air. Froid en bas : boue. Froid partout, lui seul : robinet coincé.',
            'pannes' => ['p13', 'p14', 'p15'], 'etiquettes' => ['Radiateur', 'Radiateur chaud', 'Radiateur froid', 'Froid : air', 'Boue froide'],
        ],
        'robinet-thermostatique' => [
            'nom' => 'Robinet thermostatique', 'role' => 'Il règle le débit d\'eau du radiateur selon la température de la pièce.',
            'ou' => 'Sur l\'arrivée du radiateur.',
            'voir' => 'Une tête graduée de 1 à 5 environ, vissée sur le corps du robinet. Dessous se cache une petite tige qui s\'enfonce.',
            'panne' => 'Radiateur froid après l\'été : la tige est restée coincée.',
            'pannes' => ['p15'], 'etiquettes' => ['Robinet thermostatique', 'Tête du robinet', 'Tige levée', 'Tige coincée'],
            'photo' => ['robinet-thermostatique', 'Tête thermostatique démontée. La bague en métal se visse sur le corps du robinet.', 'VSchagow', $c4, $w.'Mechanisches_Thermostatventil_2021.jpg'],
        ],
        'thermostat' => [
            'nom' => 'Thermostat d\'ambiance', 'role' => 'Il compare la température de la pièce à celle demandée et appelle le chauffage.',
            'ou' => 'Au mur d\'une pièce de vie, loin d\'un radiateur ou d\'une fenêtre.',
            'voir' => 'Un boîtier avec un écran ou une molette, à fil ou à piles.',
            'panne' => 'Écran vide, piles usées, mauvais programme : la chaudière ne reçoit aucune demande.',
            'pannes' => ['p02'], 'etiquettes' => ['Thermostat', 'Thermostat d\'ambiance', 'Pile pleine', 'Pile vide'],
        ],
        'remplissage' => [
            'nom' => 'Robinet de remplissage et disconnecteur', 'role' => 'Il rajoute de l\'eau dans le chauffage. Le disconnecteur empêche l\'eau du chauffage de revenir dans l\'eau potable.',
            'ou' => 'Sous la chaudière, entre l\'arrivée d\'eau froide et le circuit de chauffage.',
            'voir' => 'Un ou deux petits robinets, avec entre les deux un corps en laiton et une petite évacuation.',
            'panne' => 'Pression qui monte toute seule, chaudière éteinte : le robinet laisse passer l\'eau.',
            'pannes' => ['p21', 'p10'], 'etiquettes' => ['VM remplissage', 'Disconnecteur', 'Vanne manuelle de remplissage', 'Robinet étanche', 'Robinet qui fuit'],
        ],
        'pot-a-boue' => [
            'nom' => 'Filtre / pot à boue', 'role' => 'Il retient les boues et les particules de métal avant la chaudière.',
            'ou' => 'Sur le retour du chauffage, près de la chaudière. Toutes les installations n\'en ont pas.',
            'voir' => 'Un corps en laiton ou en plastique noir, avec un bouchon ou un robinet de vidange en bas, parfois un aimant.',
            'panne' => 'Débit faible et radiateurs tièdes : filtre plein.',
            'pannes' => ['p14'], 'etiquettes' => ['Filtre / pot à boue', 'Filtre à boue'],
        ],
    ];
}

/** Étiquettes ambiguës : la même étiquette désigne une autre pièce sur ces pages. */
function formation_etiquettes_pages(): array
{
    return [
        'pannes/p05b' => ['sonde' => 'ionisation'],
        'pannes/p20b' => ['sonde' => 'sonde-temperature'],
        'pannes/p08b' => ['contact' => 'pressostat'],
    ];
}

/** Texte comparable d'une étiquette : minuscules, apostrophe droite, espaces simples. */
function formation_etiquette(string $t): string
{
    return trim(preg_replace('/\s+/u', ' ', str_replace(['’', "\u{00a0}"], ["'", ' '], mb_strtolower($t, 'UTF-8'))));
}

/** étiquette => pièce, pour tous les dessins. */
function formation_etiquettes(): array
{
    $out = [];
    foreach (formation_pieces() as $slug => $p) foreach ($p['etiquettes'] as $e) $out[formation_etiquette($e)] = $slug;
    return $out;
}
