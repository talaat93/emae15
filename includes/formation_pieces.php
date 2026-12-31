<?php
declare(strict_types=1);
/**
 * Pièces d'une chaudière gaz classique (celles du chauffe-eau : formation_chauffe_eau.php) : fiche ouverte en touchant une pièce sur un dessin.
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
            'pannes' => ['p06', 'p26'], 'etiquettes' => ['Bloc gaz', 'Bloc gaz ouvert', 'Bloc gaz fermé', 'Clapet'],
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
            'pannes' => ['p07'], 'etiquettes' => ['Extracteur', 'Extracteur (ventilateur)', 'Hotte et extracteur'],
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
            'pannes' => ['p09'], 'etiquettes' => ['Ventouse', 'Ventouse concentrique', 'Ventouse, mur extérieur', 'Air neuf', 'Fumées'],
        ],
        'electrode' => [
            'nom' => 'Électrode d\'allumage', 'role' => 'Elle produit l\'étincelle qui allume le gaz.',
            'ou' => 'Au ras du brûleur.',
            'voir' => 'Une ou deux tiges en métal dans une gaine en céramique blanche, avec un câble épais.',
            'panne' => 'Pas d\'étincelle : céramique fendue, tige usée, mauvais écartement ou câble abîmé.',
            'pannes' => ['p04'], 'etiquettes' => ['Électrode', 'Électrode d\'allumage', 'Allumage'],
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
            'nom' => 'Robinet de remplissage', 'role' => 'Il rajoute de l\'eau dans le chauffage quand la pression est trop basse. On le referme toujours après.',
            'ou' => 'Sous la chaudière, entre l\'arrivée d\'eau froide et le circuit de chauffage.',
            'voir' => 'Deux petits robinets, un de chaque côté du disconnecteur (la vanne de remplissage et la vanne aval), ou un seul robinet sous la chaudière.',
            'panne' => 'Pression qui monte toute seule, chaudière éteinte : le robinet laisse passer l\'eau.',
            'pannes' => ['p21', 'p10'], 'etiquettes' => ['VM remplissage', 'Vanne manuelle de remplissage', 'Vanne aval', 'Vanne aval du disconnecteur', 'Robinet étanche', 'Robinet qui fuit'],
        ],
        'pot-a-boue' => [
            'nom' => 'Filtre / pot à boue', 'role' => 'Il retient les boues et les particules de métal avant la chaudière.',
            'ou' => 'Sur le retour du chauffage, près de la chaudière. Toutes les installations n\'en ont pas.',
            'voir' => 'Un corps en laiton ou en plastique noir, avec un bouchon ou un robinet de vidange en bas, parfois un aimant.',
            'panne' => 'Débit faible et radiateurs tièdes : filtre plein.',
            'pannes' => ['p14'], 'etiquettes' => ['Filtre / pot à boue', 'Filtre à boue'],
        ],
        'disconnecteur' => [
            'nom' => 'Disconnecteur', 'role' => 'Il empêche l\'eau du chauffage de revenir dans l\'eau potable.',
            'ou' => 'Sur le remplissage, entre les deux vannes.',
            'voir' => 'Un petit corps en laiton avec, dessous, une évacuation vers l\'égout.',
            'panne' => 'De l\'eau coule par son évacuation : clapet encrassé, ou pression du chauffage plus forte que celle de l\'eau de ville. On ne bouche jamais cette évacuation.',
            'pannes' => ['p21'], 'etiquettes' => ['Disconnecteur'],
        ],
        'capteur-pression' => [
            'nom' => 'Capteur de pression', 'role' => 'Il donne à la carte la pression de l\'eau du chauffage. Le manomètre, lui, sert à l\'œil.',
            'ou' => 'Sur le circuit primaire, souvent sur le bloc hydraulique.',
            'voir' => 'Un petit cylindre vissé ou clipsé, avec une prise à deux ou trois fils.',
            'panne' => 'La pression affichée ne correspond pas au manomètre, ou la chaudière signale un manque d\'eau alors que la pression est bonne.',
            'pannes' => ['p10'], 'etiquettes' => ['Capteur de pression', 'Capteur de pression (sonde de pression)'],
        ],
        'thermometre' => [
            'nom' => 'Thermomètre', 'role' => 'Il affiche la température de l\'eau du chauffage.',
            'ou' => 'Sur le départ, en façade ou sur le tuyau. Pour un contrôle, on utilise aussi un thermomètre de contact, posé sur le tuyau.',
            'voir' => 'Un petit cadran rond gradué en degrés, ou l\'écran de la chaudière.',
            'panne' => 'Aiguille qui ne bouge plus. Comparez avec un thermomètre de contact avant d\'accuser la chaudière.',
            'pannes' => ['p16', 'p20'], 'etiquettes' => ['Thermomètre'],
        ],
        'vanne-isolement' => [
            'nom' => 'Vanne d\'isolement', 'role' => 'Elle coupe l\'eau d\'une partie du circuit, pour travailler sans tout vidanger.',
            'ou' => 'Une sur le départ et une sur le retour, souvent juste sous la chaudière.',
            'voir' => 'Un robinet quart de tour. Poignée dans le sens du tuyau : ouvert. En travers : fermé.',
            'panne' => 'Radiateurs froids après une intervention : une vanne est restée fermée. Vanne grippée ou qui goutte sur la tige.',
            'pannes' => ['p12', 'p16'], 'etiquettes' => ['Vanne d\'isolement', 'Vanne d\'isolement départ', 'Vanne d\'isolement retour'],
        ],
        'te-reglage' => [
            'nom' => 'Té de réglage', 'role' => 'Il règle le débit d\'eau de chaque radiateur, pour que tous chauffent. C\'est l\'équilibrage.',
            'ou' => 'À la sortie du radiateur, à l\'opposé du robinet.',
            'voir' => 'Un raccord en laiton avec un bouchon à visser. Dessous, une vis à tourner avec une clé six pans ou un tournevis.',
            'panne' => 'Un radiateur reste tiède alors que les autres sont brûlants : té trop fermé. Comptez les tours avant d\'y toucher.',
            'pannes' => ['p14', 'p15'], 'etiquettes' => ['Té de réglage'],
        ],
        'bypass' => [
            'nom' => 'Bypass (soupape différentielle)', 'role' => 'Il laisse passer un peu d\'eau du départ vers le retour quand les robinets des radiateurs se ferment. Le circulateur garde ainsi un débit.',
            'ou' => 'Entre le départ et le retour, souvent à l\'intérieur de la chaudière.',
            'voir' => 'Un petit corps en laiton, avec une vis ou une molette de réglage graduée.',
            'panne' => 'Bloqué ouvert : radiateurs tièdes. Bloqué fermé : bruit dans les robinets, et surchauffe quand tout se ferme.',
            'pannes' => ['p16'], 'etiquettes' => ['Bypass', 'Bypass (soupape différentielle)'],
        ],
        'vanne-arret' => [
            'nom' => 'Vanne d\'arrêt d\'eau froide', 'role' => 'Elle coupe l\'arrivée d\'eau froide de la chaudière.',
            'ou' => 'Sur l\'eau froide sanitaire, sous la chaudière.',
            'voir' => 'Un petit robinet sur le tuyau d\'eau froide, à poignée ou à vis.',
            'panne' => 'Mal ouverte : peu de débit au robinet, et la chaudière ne détecte pas la demande d\'eau chaude.',
            'pannes' => ['p17'], 'etiquettes' => ['Vanne d\'arrêt', 'Vanne d\'arrêt eau de ville'],
        ],
        'vidange' => [
            'nom' => 'Robinet de vidange', 'role' => 'Il vide l\'eau du chauffage avant de démonter une pièce.',
            'ou' => 'Au point bas du circuit, sous la chaudière ou sur le retour.',
            'voir' => 'Un petit robinet avec un embout pour brancher un tuyau, souvent manœuvré avec un carré ou une clé.',
            'panne' => 'Il goutte après une vidange : joint usé ou saleté sur le siège. La pression baisse lentement.',
            'pannes' => ['p10'], 'etiquettes' => ['Vidange'],
        ],
        'robinet-gaz' => [
            'nom' => 'Robinet de gaz', 'role' => 'Il coupe le gaz de la chaudière. C\'est le premier geste en cas de doute.',
            'ou' => 'Sur le tuyau de gaz, juste avant la chaudière.',
            'voir' => 'Une poignée, souvent jaune. Dans le sens du tuyau : ouvert. En travers : fermé.',
            'panne' => 'Fermé par erreur : la chaudière essaie de s\'allumer, sans flamme. Dur à tourner ou odeur de gaz : on ne force pas, on appelle un professionnel.',
            'pannes' => ['p03'], 'etiquettes' => ['VM gaz', 'Vanne manuelle gaz', 'Robinet', 'Robinet ouvert', 'Robinet fermé'],
        ],
        'compteur-gaz' => [
            'nom' => 'Compteur de gaz', 'role' => 'Il mesure le gaz consommé par le logement.',
            'ou' => 'Dans un coffret en limite de propriété, en gaine technique ou dans le logement.',
            'voir' => 'Un boîtier avec des chiffres qui défilent. Les plus récents sont jaunes.',
            'panne' => 'Les chiffres tournent alors que tous les appareils sont éteints : fuite possible. On ferme, on aère, on sort, puis on appelle.',
            'pannes' => ['p03'], 'etiquettes' => ['Compteur gaz', 'Compteur', 'Le compteur tourne'],
        ],
        'servomoteur' => [
            'nom' => 'Servomoteur et fin de course', 'role' => 'Le servomoteur (SM) est le moteur qui ouvre ou ferme une vanne, sur ordre de la carte. Le contact de fin de course confirme à la carte que le mouvement est terminé.',
            'ou' => 'Sur la vanne qu\'il commande : vanne 3 voies ou vanne de gaz.',
            'voir' => 'Un petit boîtier en plastique avec une prise, clipsé ou vissé sur la vanne. Le contact de fin de course est souvent dedans.',
            'panne' => 'La carte donne l\'ordre, mais rien ne bouge. Ou il tourne sans que la vanne suive : axe ou pignon cassé.',
            'pannes' => ['p18'], 'etiquettes' => ['Servomoteur', 'SM', 'Fin de course'],
        ],
        'chambre-etanche' => [
            'nom' => 'Chambre étanche', 'role' => 'Elle enferme la flamme. L\'air vient de dehors et les fumées y repartent, sans contact avec l\'air de la pièce.',
            'ou' => 'Au centre de la chaudière, autour du brûleur et du corps de chauffe.',
            'voir' => 'Un caisson en tôle fermé par un couvercle vissé, avec un joint sur tout le tour.',
            'panne' => 'Joint abîmé ou couvercle mal remis : les fumées peuvent passer dans la pièce. Le joint se contrôle à chaque ouverture.',
            'pannes' => ['p25'], 'etiquettes' => ['Chambre étanche'],
        ],
        'alimentation' => [
            'nom' => 'Alimentation électrique 230 V', 'role' => 'Elle alimente la carte, qui alimente toutes les autres pièces.',
            'ou' => 'Du tableau électrique à la chaudière, sur un circuit protégé par un disjoncteur.',
            'voir' => 'Un câble à trois fils : phase, neutre (bleu) et terre (vert et jaune).',
            'panne' => 'Écran éteint : disjoncteur déclenché ou fil desserré. Phase et neutre inversés, ou terre absente, peuvent gêner la détection de flamme. Mesure réservée à une personne habilitée.',
            'pannes' => ['p01'], 'etiquettes' => ['Alimentation', '230 V + terre', 'Disjoncteur'],
        ],
    ] + formation_ce_pieces() + formation_fi_pieces() + formation_cd_pieces();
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

/** étiquette => pièce, pour les dessins d'un appareil : « Thermostat » n'est pas la même pièce sur les deux. */
function formation_etiquettes(string $app = ''): array
{
    $out = [];
    foreach (formation_de(formation_pieces(), $app) as $slug => $p) foreach ($p['etiquettes'] as $e) $out[formation_etiquette($e)] = $slug;
    return $out;
}
