<?php
declare(strict_types=1);
/**
 * Formation « Chaudière à gaz à condensation » : pièces, quiz, mesures, entretien, exercices.
 * Même format que les autres appareils ; toute clé commence par « cd- » (formation_appareil()).
 * Côté radiateurs et eau chaude, l’installation est celle de la chaudière gaz : l’accès aux pannes y renvoie.
 * Sources : notices elm leblanc 6721826519, Wolf CGB et De Dietrich Naneo EMC-S (CO₂, pression, codes,
 * ionisation, nettoyage) ; fiche Cegibat (ventouse, condensats) ; arrêté du 15 septembre 2009 modifié.
 */
function formation_cd_pieces(): array
{
    return [
        'cd-corps' => [
            'nom' => 'Corps de chauffe (fumées/eau)', 'role' => 'Il prend la chaleur de la flamme, puis celle des fumées. C\'est là que la vapeur redevient de l\'eau.',
            'ou' => 'Au centre de la chaudière, derrière la porte du brûleur.',
            'voir' => 'Un bloc en inox ou en aluminium, avec des passages très étroits et un départ vers le siphon en bas.',
            'panne' => 'Puissance en baisse, flamme perdue, fumées trop chaudes : encrassé côté fumées. Bruit de bouilloire : débit faible ou boue côté eau. Selon la marque, on le brosse ou on n\'y touche pas : lire la notice.',
            'pannes' => ['p12', 'p18', 'p17'], 'etiquettes' => ['Corps de chauffe (fumées/eau)', 'Corps de chauffe'],
        ],
        'cd-bruleur' => [
            'nom' => 'Brûleur à prémélange', 'role' => 'Il brûle le mélange d\'air et de gaz déjà préparé.',
            'ou' => 'Fixé sur la porte, à l\'intérieur du corps de chauffe.',
            'voir' => 'Un cylindre ou une plaque percée de centaines de petits trous.',
            'panne' => 'Surface fendue ou déformée : on le remplace. Sifflement ou flamme jaune : mélange à contrôler.',
            'pannes' => ['p10', 'p15'], 'etiquettes' => ['Brûleur', 'Brûleur à prémélange'],
        ],
        'cd-joint' => [
            'nom' => 'Joint du brûleur', 'role' => 'Il empêche les gaz brûlés de sortir par la porte.',
            'ou' => 'Entre la porte du brûleur et le corps de chauffe.',
            'voir' => 'Un joint souple, souvent avec un isolant blanc à côté.',
            'panne' => 'Trace brune, odeur ou CO : chaudière à l\'arrêt. Beaucoup de notices demandent un joint neuf à chaque ouverture.',
            'pannes' => ['p15'], 'etiquettes' => ['Joint du brûleur'],
        ],
        'cd-electrode' => [
            'nom' => 'Électrode', 'role' => 'Elle fait l\'étincelle, puis surveille la flamme grâce à un courant minuscule.',
            'ou' => 'Sur la porte, sa pointe juste devant le brûleur.',
            'voir' => 'Une tige de métal dans une porcelaine blanche, avec un ou deux câbles.',
            'panne' => 'Pas d\'étincelle, ou flamme qui s\'éteint après quelques secondes : dépôt, écart, porcelaine, câble ou terre.',
            'pannes' => ['p07', 'p08'], 'etiquettes' => ['Électrode'],
        ],
        'cd-ventilateur' => [
            'nom' => 'Ventilateur', 'role' => 'Il apporte l\'air et pousse les fumées dehors. Sa vitesse fixe la puissance.',
            'ou' => 'En haut de la chaudière, relié au brûleur.',
            'voir' => 'Une coque ronde avec un petit moteur et deux prises.',
            'panne' => 'Silence au démarrage, bruit de roulement ou code de vitesse. Chercher aussi une trace d\'eau.',
            'pannes' => ['p11'], 'etiquettes' => ['Ventilateur'],
        ],
        'cd-venturi' => [
            'nom' => 'Venturi', 'role' => 'L\'air y accélère et aspire la bonne quantité de gaz.',
            'ou' => 'Entre la vanne gaz et le ventilateur.',
            'voir' => 'Une pièce en plastique ou en aluminium, plus étroite au milieu.',
            'panne' => 'Poussière ou fissure : le mélange n\'est plus juste. Il n\'a pas de réglage.',
            'pannes' => ['p10', 'p11'], 'etiquettes' => ['Venturi'],
        ],
        'cd-vannegaz' => [
            'nom' => 'Vanne gaz', 'role' => 'Elle ouvre le gaz et le dose selon l\'aspiration de l\'air.',
            'ou' => 'Au bout du tuyau de gaz, contre le venturi ou le ventilateur.',
            'voir' => 'Un bloc de métal avec une bobine, une prise et des points de mesure de pression.',
            'panne' => 'Air et étincelle sans flamme : bobine, prise ou clapet. La vis de réglage ne se touche qu\'avec un analyseur.',
            'pannes' => ['p09', 'p10', 'p06'], 'etiquettes' => ['Vanne gaz'],
        ],
        'cd-robgaz' => [
            'nom' => 'Robinet de gaz', 'role' => 'Il coupe l\'arrivée du gaz à la chaudière.',
            'ou' => 'Sous l\'appareil, sur le tuyau de gaz.',
            'voir' => 'Une manette, souvent jaune. Dans l\'axe du tuyau : ouvert.',
            'panne' => 'À moitié ouvert : la flamme lâche quand la puissance monte. Dur ou qui fuit : on le remplace.',
            'pannes' => ['p06'], 'etiquettes' => ['Robinet de gaz', 'Arrivée du gaz'],
        ],
        'cd-siphon' => [
            'nom' => 'Siphon', 'role' => 'Il laisse sortir les condensats et retient les fumées grâce à son bouchon d\'eau.',
            'ou' => 'Tout en bas, sous le corps de chauffe.',
            'voir' => 'Un petit pot en plastique, clipsé ou vissé, avec un tuyau souple.',
            'panne' => 'Bouché : glouglou, puis blocage. Vide : les fumées passent dans la pièce. Toujours le remplir avant de rallumer.',
            'pannes' => ['p01', 'p03'], 'etiquettes' => ['Siphon', 'Bouchon d\'eau', 'Condensats', 'Arrivée des condensats'],
        ],
        'cd-evacuation' => [
            'nom' => 'Évacuation des condensats', 'role' => 'Elle conduit l\'eau acide jusqu\'aux eaux usées.',
            'ou' => 'Du siphon jusqu\'à un écoulement de la maison.',
            'voir' => 'Un tube en PVC ou en polypropylène, en pente d\'environ 3 cm par mètre. Jamais de cuivre.',
            'panne' => 'Gelée, sans pente ou bouchée : l\'eau remonte dans la chaudière.',
            'pannes' => ['p02', 'p04'], 'etiquettes' => ['Évacuation des condensats', 'Évacuation', 'Vers les eaux usées'],
        ],
        'cd-neutra' => [
            'nom' => 'Neutralisation', 'role' => 'Elle rend les condensats moins acides avant le rejet.',
            'ou' => 'Sur l\'évacuation, après le siphon. Toutes les installations n\'en ont pas.',
            'voir' => 'Un bac ou une cartouche remplie de granulés blancs.',
            'panne' => 'Granulés usés ou en boue : on les remplace à l\'entretien, souvent chaque année.',
            'pannes' => ['p01'], 'etiquettes' => ['Neutralisation'],
        ],
        'cd-relevage' => [
            'nom' => 'Pompe de relevage', 'role' => 'Elle remonte les condensats quand l\'écoulement est plus haut que la chaudière.',
            'ou' => 'Posée au sol ou fixée sous la chaudière, avec sa prise électrique.',
            'voir' => 'Un petit bac avec un moteur dessus et un tube fin qui remonte.',
            'panne' => 'Bac plein, eau au sol. Flotteur coincé ou pompe pleine de dépôts.',
            'pannes' => ['p05'], 'etiquettes' => ['Pompe de relevage'],
        ],
        'cd-ventouse' => [
            'nom' => 'Ventouse', 'role' => 'Elle fait sortir les fumées au centre et entrer l\'air autour.',
            'ou' => 'De la chaudière jusqu\'au mur ou au toit.',
            'voir' => 'Deux tubes l\'un dans l\'autre. Celui des fumées est en plastique prévu pour la condensation.',
            'panne' => 'Terminal givré ou bouché : elle respire ses fumées. Joint pincé : eau et fumées dans la pièce. Elle descend vers la chaudière.',
            'pannes' => ['p13', 'p14', 'p04'], 'etiquettes' => ['Ventouse', 'Conduit de fumées', 'Ventouse : sortie des fumées, entrée d\'air'],
        ],
        'cd-sfumees' => [
            'nom' => 'Sonde de fumées', 'role' => 'Elle surveille la température des fumées et protège le conduit.',
            'ou' => 'Au départ du conduit de fumées.',
            'voir' => 'Une petite sonde vissée ou clipsée, avec deux fils.',
            'panne' => 'Code de température des fumées, autour de 110 °C : chercher l\'encrassement et le débit d\'eau avant d\'accuser la sonde.',
            'pannes' => ['p16'], 'etiquettes' => ['Sonde de fumées'],
        ],
        'cd-sdepart' => [
            'nom' => 'Sondes de départ et de retour', 'role' => 'Elles mesurent l\'eau qui part et l\'eau qui revient.',
            'ou' => 'Clipsées ou vissées sur les deux tubes du corps de chauffe.',
            'voir' => 'Deux petites sondes identiques, une par tube.',
            'panne' => 'Valeur impossible, arrêt trop tôt ou surchauffe. À froid, les deux affichent presque la même température.',
            'pannes' => ['p19', 'p17'], 'etiquettes' => ['Sonde de départ', 'Sonde de retour'],
        ],
        'cd-sext' => [
            'nom' => 'Sonde extérieure', 'role' => 'Elle dit à la chaudière s\'il fait froid dehors, pour choisir la température de l\'eau.',
            'ou' => 'Dehors, sur un mur au nord, loin des fenêtres et du soleil.',
            'voir' => 'Un petit boîtier blanc fermé, à deux fils.',
            'panne' => 'Trop chaud ou trop froid sans raison : emplacement, câble ou sonde.',
            'pannes' => ['p22'], 'etiquettes' => ['Sonde extérieure'],
        ],
        'cd-circulateur' => [
            'nom' => 'Circulateur', 'role' => 'Il fait tourner l\'eau entre la chaudière et les radiateurs.',
            'ou' => 'Sur le retour, en bas de la chaudière.',
            'voir' => 'Un moteur rond avec un câble de puissance et souvent un câble de commande.',
            'panne' => 'Bruit de bouilloire, départ brûlant et retour froid. Vérifier d\'abord air, vannes et boue.',
            'pannes' => ['p17'], 'etiquettes' => ['Circulateur'],
        ],
        'cd-v3v' => [
            'nom' => 'Vanne 3 voies', 'role' => 'Elle envoie l\'eau vers les radiateurs ou vers l\'eau chaude.',
            'ou' => 'En bas, sur le départ. Seulement sur les modèles qui font l\'eau chaude.',
            'voir' => 'Un corps en laiton ou en plastique avec un petit moteur.',
            'panne' => 'Radiateurs chauds pendant la douche, ou un seul des deux services marche : moteur ou vanne bloquée.',
            'pannes' => [], 'etiquettes' => ['Vanne 3 voies'],
        ],
        'cd-plaques' => [
            'nom' => 'Échangeur à plaques (eau/eau)', 'role' => 'L\'eau du chauffage y chauffe l\'eau de la douche, sans se mélanger avec elle.',
            'ou' => 'En bas de la chaudière, à côté de la vanne 3 voies.',
            'voir' => 'Un bloc de plaques en inox, avec quatre raccords.',
            'panne' => 'Eau tiède ou débit faible à la douche : tartre. On le détartre ou on le remplace.',
            'pannes' => [], 'etiquettes' => ['Échangeur à plaques (eau/eau)', 'Échangeur à plaques'],
        ],
        'cd-pression' => [
            'nom' => 'Capteur de pression', 'role' => 'Il dit à la carte s\'il y a assez d\'eau dans le chauffage.',
            'ou' => 'Sur le circuit d\'eau, en bas de la chaudière.',
            'voir' => 'Une petite pièce vissée ou clipsée, avec trois fils.',
            'panne' => 'Le manomètre est bon mais l\'écran affiche un manque d\'eau : capteur bouché par la boue ou usé.',
            'pannes' => ['p20'], 'etiquettes' => ['Capteur de pression'],
        ],
        'cd-vase' => [
            'nom' => 'Vase d\'expansion', 'role' => 'Il absorbe l\'eau qui gonfle en chauffant.',
            'ou' => 'Derrière ou à côté du corps de chauffe, parfois hors de la chaudière.',
            'voir' => 'Un disque ou un ballon en métal, souvent rouge ou gris, avec une valve.',
            'panne' => 'Pression qui monte à chaud et tombe à froid : vase dégonflé ou membrane percée.',
            'pannes' => ['p20'], 'etiquettes' => ['Vase d\'expansion'],
        ],
        'cd-soupape' => [
            'nom' => 'Soupape de sécurité', 'role' => 'Elle s\'ouvre à 3 bar pour protéger le chauffage.',
            'ou' => 'En bas de la chaudière, reliée à un écoulement.',
            'voir' => 'Un petit bouton rouge ou noir sur un corps en laiton.',
            'panne' => 'Elle coule : pression trop haute, souvent à cause du vase. Une saleté peut aussi l\'empêcher de refermer.',
            'pannes' => ['p20'], 'etiquettes' => ['Soupape de sécurité'],
        ],
        'cd-filtre' => [
            'nom' => 'Filtre à boue', 'role' => 'Son aimant retient la boue avant le corps de chauffe.',
            'ou' => 'Sur le retour du chauffage, juste avant la chaudière.',
            'voir' => 'Un pot en laiton ou en plastique avec un bouchon de vidange.',
            'panne' => 'Plein : le débit baisse et la chaudière surchauffe. On le vide à chaque entretien.',
            'pannes' => ['p18', 'p17'], 'etiquettes' => ['Filtre à boue'],
        ],
        'cd-carte' => [
            'nom' => 'Carte électronique', 'role' => 'Elle lit les sondes, commande tous les organes et affiche les codes.',
            'ou' => 'Dans le boîtier derrière l\'écran, en bas de la façade.',
            'voir' => 'Une plaque verte avec des prises. Une clé ou un code indique le modèle de la chaudière.',
            'panne' => 'Dernière suspecte : on contrôle d\'abord tension, fusible, prises, sondes et traces d\'eau.',
            'pannes' => ['p24', 'p23'], 'etiquettes' => ['Carte électronique', 'Clé de codage', 'Écran'],
        ],
    ];
}

function formation_cd_quiz(): array
{
    return [
        'cd-lecon1' => ['Condensation, leçon 1', [
            ['D\'où vient l\'eau qui sort du siphon ?', ['De la vapeur contenue dans les fumées', 'D\'une fuite du chauffage', 'De l\'eau de la douche'], 'Le gaz qui brûle fabrique de la vapeur d\'eau. Refroidie, elle redevient liquide.'],
            ['À partir de quelle température de retour les fumées du gaz commencent-elles à condenser ?', ['Sous 55 °C environ', 'Sous 80 °C', 'Au-dessus de 70 °C'], 'Plus le retour est froid sous ce seuil, plus elle récupère de chaleur.'],
            ['Pourquoi le siphon doit-il rester plein d\'eau ?', ['Pour empêcher les fumées d\'entrer dans la pièce', 'Pour refroidir la flamme', 'Pour faire monter la pression'], 'Sans bouchon d\'eau, le ventilateur pousse les fumées dans le tuyau.'],
            ['Quel tube choisissez-vous pour évacuer les condensats ?', ['Du PVC ou une matière prévue pour', 'Du cuivre', 'De l\'acier galvanisé'], 'Les condensats sont acides : ils rongent le cuivre et l\'acier.'],
            ['Dans quel sens penche une ventouse horizontale à condensation ?', ['Vers la chaudière', 'Vers l\'extérieur', 'Elle doit être parfaitement plate'], 'L\'eau du conduit revient au siphon. La pente est d\'environ 5 cm par mètre, selon la notice.'],
            ['Que chauffe-t-on dans le corps de chauffe ?', ['L\'eau du chauffage, avec la chaleur des fumées', 'L\'eau de la douche avec l\'eau du chauffage', 'L\'air de la pièce'], 'L\'échangeur à plaques, lui, travaille eau contre eau pour la douche.'],
            ['Un client voit de la buée blanche sortir de la ventouse. Que lui répondez-vous ?', ['C\'est normal : les fumées sont humides', 'C\'est une fuite d\'eau', 'Il faut couper le gaz'], 'Ce panache est surtout de la vapeur, bien visible par temps froid.'],
        ]],
        'cd-lecon2' => ['Condensation, leçon 2', [
            ['Qui fait augmenter la quantité de gaz quand il faut plus de chaleur ?', ['Le ventilateur : le gaz suit l\'air', 'Le thermostat directement', 'Le vase d\'expansion'], 'L\'air qui accélère dans le venturi aspire davantage de gaz.'],
            ['Quand mesurez-vous la pression du gaz ?', ['À l\'arrêt, puis à pleine puissance', 'Seulement à l\'arrêt', 'Seulement en été'], 'Un tuyau trop petit ou un robinet à moitié fermé ne se voit qu\'en marche.'],
            ['Quelle plage de pression pour le gaz naturel H, chaudière en marche ?', ['17 à 25 mbar', '2 à 5 mbar', '37 à 50 mbar'], 'La valeur nominale est 20 mbar.'],
            ['Que fait l\'électrode après l\'allumage ?', ['Elle surveille la flamme', 'Elle chauffe l\'eau', 'Elle règle l\'air'], 'Un courant de quelques microampères traverse la flamme.'],
            ['Flamme présente quelques secondes, puis coupure. Que contrôlez-vous d\'abord ?', ['L\'électrode, la terre et le courant d\'ionisation', 'Les radiateurs', 'La sonde extérieure'], 'La flamme est là, mais la carte ne la voit pas.'],
            ['L\'O₂ mesuré dans l\'air aspiré est à 18 %. Que comprenez-vous ?', ['Des fumées reviennent dans l\'air neuf', 'Tout va bien', 'Le gaz est trop froid'], 'L\'air du dehors en contient près de 21 %.'],
            ['Un écran affiche F.28. Que faites-vous ?', ['Je cherche la cause avec la notice et des mesures', 'Je change la carte', 'Je change la vanne gaz'], 'Un code nomme un symptôme. Sur une Vaillant, F.28 dit que la flamme n\'est pas apparue.'],
        ]],
        'cd-lecon3' => ['Condensation, leçon 3', [
            ['Bruit de bouilloire dans la chaudière. Que suspectez-vous ?', ['Un débit d\'eau trop faible', 'Un siphon plein', 'Un gaz trop froid'], 'L\'eau reste sur place et bout dans les tubes.'],
            ['La maison est froide seulement par grand gel. Que réglez-vous ?', ['Je monte un peu la pente de la courbe', 'Je baisse la pression d\'eau', 'Je ferme des radiateurs'], 'La pente agit surtout quand il fait très froid.'],
            ['Où pose-t-on une sonde extérieure ?', ['Sur un mur au nord, à l\'ombre', 'En plein soleil', 'Au-dessus d\'une fenêtre'], 'Le soleil ou l\'air chaud d\'une fenêtre fausse la mesure.'],
            ['La chaudière démarre toutes les deux minutes en chauffage. Premier réglage à regarder ?', ['La puissance chauffage', 'La pression du vase', 'La température de l\'eau chaude'], 'Elle est choisie pour la douche, donc souvent trop forte pour les radiateurs.'],
            ['Que contrôlez-vous avant de toucher à la vis de la vanne gaz ?', ['L\'air, la pression du gaz et la propreté', 'La couleur de la façade', 'La sonde extérieure'], 'Régler par-dessus un défaut le cache sans le réparer.'],
            ['Vous lisez 60 ppm de CO dans la pièce. Que faites-vous ?', ['J\'aère et la chaudière reste à l\'arrêt jusqu\'à la réparation', 'Je note et je reviens dans un an', 'Je baisse le thermostat'], 'Dès 50 ppm, l\'arrêté du 15 septembre 2009 modifié parle de danger grave et immédiat.'],
            ['Quelle installation fait le mieux condenser ?', ['Un plancher chauffant à 35 °C', 'Des petits radiateurs à 75 °C', 'Aucune différence'], 'C\'est la température de retour qui décide.'],
        ]],
        'cd-cours' => ['Condensation, cours complet', [
            ['Un client veut remplacer sa vieille chaudière gaz par une neuve, dans sa maison ancienne. Est-ce permis en janvier 2027 ?', ['Oui, dans un logement existant', 'Non, le gaz y est interdit', 'Seulement avec un permis de construire'], 'Le décret du 12 septembre 2026 écarte le gaz des logements neufs dont le permis est déposé à partir du 1er janvier 2027.'],
            ['La chaudière glougloute puis se bloque. Où regardez-vous ?', ['Le siphon et l\'évacuation des condensats', 'La sonde extérieure', 'La vanne 3 voies'], 'L\'eau remonte dans le corps de chauffe et éteint la flamme.'],
            ['Panne un matin à −5 °C, évacuation dans un garage ouvert. Que suspectez-vous ?', ['Un bouchon de glace dans le tube', 'La carte', 'Le vase d\'expansion'], 'On dégèle à l\'eau tiède, jamais au chalumeau.'],
            ['Que cherche-t-on avec l\'écart entre départ et retour ?', ['À savoir si l\'eau circule bien', 'À mesurer le CO', 'À régler le gaz'], 'En chauffage, un écart de 10 à 20 °C est courant.'],
            ['Quelle différence entre le corps de chauffe et l\'échangeur à plaques ?', ['Le premier est fumées/eau, le second eau/eau', 'Aucune', 'Le second est dans le conduit'], 'Les deux noms ne désignent jamais la même pièce.'],
            ['Vous changez une carte électronique. Que n\'oubliez-vous pas ?', ['La clé ou le code du modèle', 'La couleur du câble', 'Le gonflage du vase'], 'Sans le bon code, puissance et sécurités peuvent être fausses.'],
        ]],
        'cd-entretien' => ['Entretien de la chaudière à condensation', [
            ['Comment nettoie-t-on le corps de chauffe ?', ['Comme la notice du modèle le demande', 'Toujours à la brosse en acier', 'Toujours à l\'acide'], 'elm leblanc demande brosse et eau ; De Dietrich interdit tout nettoyage sur le Naneo.'],
            ['Que faites-vous du joint du brûleur après ouverture ?', ['Je le remplace si la notice le demande', 'Je le retourne', 'Je mets de la pâte à joint'], 'Plusieurs marques l\'imposent à chaque ouverture : on l\'a donc toujours dans le camion.'],
            ['Que faites-vous avant de remonter le siphon ?', ['Je le remplis d\'eau', 'Je le graisse à l\'intérieur', 'Je le laisse sécher'], 'Vide, il laisserait passer les fumées.'],
            ['Pourquoi rebrancher avec soin le fil de terre de la porte ?', ['La détection de flamme en dépend', 'Il fait l\'étincelle', 'Il alimente la pompe'], 'Le courant d\'ionisation revient par la terre.'],
            ['Dans quel ordre mesurez-vous le CO₂ ?', ['Pleine puissance, puis petite puissance', 'Petite puissance seulement', 'Chaudière arrêtée'], 'Les deux valeurs ont chacune leur plage dans la notice.'],
            ['Comment cherchez-vous une fuite de gaz après remontage ?', ['Au produit moussant ou au détecteur', 'Avec une flamme', 'À l\'odeur seulement'], 'Chaque raccord démonté est contrôlé.'],
            ['Que vérifiez-vous au siphon côté tuyau ?', ['Que l\'eau versée s\'écoule librement', 'Que le tuyau est en cuivre', 'Que le tuyau remonte'], 'Un litre d\'eau dans l\'évacuation montre tout de suite un bouchon.'],
        ]],
        'cd-pannes' => ['Pannes de la chaudière à condensation', [
            ['Alarme CO le lendemain d\'un entretien. Premier suspect, une fois tout le monde dehors ?', ['Le siphon remonté sans eau, ou le joint du brûleur', 'La sonde extérieure', 'Le filtre à boue'], 'On regarde d\'abord ce qui a été démonté.'],
            ['La flamme tient à petite puissance et lâche quand elle monte. Que mesurez-vous ?', ['La pression du gaz à pleine puissance', 'La pression du vase', 'La température dehors'], 'Contrôler ensuite ventouse et encrassement.'],
            ['La panne arrive surtout par vent fort. Où regardez-vous ?', ['Au terminal de la ventouse', 'Au circulateur', 'Au thermostat'], 'Le vent ou un obstacle ramène les fumées vers l\'entrée d\'air.'],
            ['Départ à 80 °C, retour à 35 °C, bruit de bouilloire. Que comprenez-vous ?', ['L\'eau circule mal', 'La chaudière condense très bien', 'Le gaz est déréglé'], 'L\'écart est bien trop grand : air, vannes, boue, puis circulateur.'],
            ['Le code dit « température des fumées ». Que cherchez-vous ?', ['Un encrassement ou un débit d\'eau faible', 'Un siphon trop plein', 'Une sonde extérieure au soleil'], 'La chaleur ne passe plus dans l\'eau. La sonde vient en dernier.'],
            ['Trace brune sur la façade près du brûleur. Que faites-vous ?', ['J\'arrête et je contrôle joint et isolant', 'Je nettoie la façade', 'Je monte la puissance'], 'Des gaz brûlants sortent par la porte.'],
            ['Un occupant a mal à la tête et la pièce sent la fumée. Que faites-vous d\'abord ?', ['Aérer, arrêter, faire sortir tout le monde et appeler les secours', 'Chercher la panne', 'Remplir le siphon'], 'Le monoxyde de carbone tue sans prévenir. Secours : 18 ou 112.'],
            ['Aucune panne, mais le tuyau de condensats reste sec tout l\'hiver. Que réglez-vous ?', ['La température de départ et la courbe de chauffe', 'La vis du gaz', 'La pression du vase'], 'Le retour est trop chaud : elle travaille comme une chaudière classique.'],
        ]],
    ];
}

/** Mesures : même ordre que formation_mesures(). */
function formation_cd_mesures(): array
{
    return [
        'cd-gaz' => ['Mesurer la pression du gaz', 'Professionnel qualifié gaz uniquement',
            'Un manomètre à gaz qui lit les millibars, avec un tuyau souple.',
            'Repérer le gaz sur la plaque. Fermer le robinet avant d\'ouvrir la prise de pression.',
            ['Desserrer la vis de la prise d\'entrée de la vanne gaz et brancher le tuyau.', 'Ouvrir le gaz et lire la pression chaudière à l\'arrêt.', 'Lancer la pleine puissance, robinets de radiateur ouverts, et relire.', 'Fermer, resserrer la vis, rouvrir et contrôler l\'étanchéité.'],
            'Gaz naturel H : 20 mbar, avec 17 à 25 mbar acceptés en marche sur beaucoup de notices. Hors plage : pas de mise en service.',
            'Une bonne pression à l\'arrêt ne prouve rien. La vis oubliée desserrée est une fuite de gaz.',
            'La prise utilisée, la valeur à l\'arrêt, puis à pleine puissance.'],
        'cd-combustion' => ['Analyser la combustion', 'Professionnel qualifié gaz uniquement',
            'Un analyseur contrôlé dans l\'année, réglé sur le bon gaz.',
            'Mise à zéro à l\'air libre. Façade dans la position demandée par la notice.',
            ['Ouvrir la prise de fumées et placer la sonde au centre du conduit.', 'Lancer la pleine puissance par le menu et attendre des valeurs stables.', 'Relever CO₂ et CO, puis recommencer à la petite puissance.', 'Refermer la prise, contrôler son bouchon et quitter le mode de test.'],
            'Exemple elm leblanc, gaz naturel : 9,0 à 9,8 % à pleine puissance, 8,2 à 9,0 % à la petite, CO sous 250 ppm. Exemple Wolf : 8,8 % façade ouverte. La notice du modèle décide.',
            'Avant de régler : ventouse, pression du gaz et propreté. Condensats : tenir la sonde vers le bas pour ne pas noyer l\'analyseur.',
            'La place de la sonde, l\'écran à pleine puissance, puis à petite puissance.'],
        'cd-air' => ['Vérifier l\'air aspiré', 'Technicien formé à la combustion',
            'Le même analyseur, sur la mesure d\'O₂.',
            'Chaudière à pleine puissance depuis quelques minutes. Prise d\'air de la ventouse accessible.',
            ['Contrôler que l\'appareil lit près de 21 % à l\'air libre.', 'Placer la sonde dans la prise d\'air, entre les deux tubes.', 'Attendre une minute et lire l\'O₂.', 'Refermer la prise.'],
            'Près de 21 % : le conduit est étanche. Nettement moins : des fumées reviennent.',
            'À faire avant tout réglage du gaz : un air pauvre fausse le CO₂.',
            'La prise d\'air utilisée et la valeur stabilisée.'],
        'cd-ionisation' => ['Contrôler le courant de flamme', 'Technicien habilité électrique',
            'Le menu de la chaudière ou un multimètre qui lit les microampères.',
            'Relever d\'abord la valeur minimale de la notice. Courant coupé pour brancher le multimètre.',
            ['Chercher la valeur dans le menu de diagnostic.', 'Sinon, brancher le multimètre en série sur le fil d\'ionisation.', 'Démarrer et attendre une flamme stable, une minute environ.', 'Lire à pleine puissance, puis à la petite.'],
            'Sur un De Dietrich Naneo, 3 µA au moins. En dessous : nettoyer ou changer l\'électrode, puis contrôler terre et polarité.',
            'Si une seule électrode allume et surveille, la haute tension passe par le même fil : utiliser le menu, jamais un multimètre ordinaire.',
            'Le chemin dans le menu, puis la valeur à pleine et petite puissance.'],
        'cd-depart' => ['Mesurer l\'écart départ/retour', 'Tout technicien formé',
            'Deux sondes à pince, ou les valeurs du menu.',
            'Chauffage en demande depuis 15 minutes, radiateurs ouverts.',
            ['Pincer une sonde sur le départ, l\'autre sur le retour, sur un tube propre.', 'Attendre que les valeurs se stabilisent.', 'Lire les deux en même temps.', 'Comparer avec l\'écran de la chaudière.'],
            'Écart courant : 10 à 20 °C. Retour sous 55 °C : elle peut condenser. Écart très grand : débit faible.',
            'Un tube peint ou un mauvais contact donne une valeur trop basse.',
            'La place des deux pinces et les deux écrans ensemble.'],
        'cd-co' => ['Mesurer le CO dans la pièce', 'Tout technicien formé',
            'Un détecteur ou un analyseur qui mesure le CO dans l\'air.',
            'Mettre l\'appareil à zéro dehors. Portes et fenêtres dans leur position habituelle.',
            ['Garder le détecteur allumé dès l\'entrée dans le logement.', 'Faire marcher la chaudière au moins 3 minutes.', 'Mesurer à 50 cm environ de la façade, pendant 30 secondes au moins.', 'Noter la valeur sur l\'attestation.'],
            'Moins de 10 ppm : normal. De 10 à 50 ppm : anormal, informer le client. 50 ppm et plus : danger grave et immédiat, arrêt de la chaudière.',
            'Ne jamais aérer juste avant la mesure : on cacherait le danger. Si l\'alarme sonne en entrant, sortir et aérer d\'abord.',
            'La distance à la chaudière, le chronomètre et l\'écran.'],
    ];
}

/** Liste à cocher de l\'entretien. La partie « Mesures » ouvre la saisie du CO. */
function formation_cd_entretien(): array
{
    return [
        'Avant de démonter' => [
            ['Demander au client : codes, bruit, appoints d\'eau', 'Lire aussi l\'historique des défauts.'],
            ['Mesurer le CO dans la pièce', 'Chaudière en marche depuis 3 minutes au moins.'],
            ['Relever CO₂, CO et O₂ de l\'air aspiré', 'Ils serviront de comparaison.'],
            ['Regarder ventouse, traces brunes et fuites', 'Trace autour du brûleur : arrêter là.'],
            ['Ouvrir la notice du modèle', 'Nettoyage, joints et couples de serrage changent.'],
        ],
        'Mettre en sécurité' => [
            ['Couper et condamner le courant, vérifier l\'absence de tension', 'VAT contrôlé avant et après.'],
            ['Fermer le robinet de gaz', ''],
            ['Protéger la carte de l\'eau', ''],
        ],
        'Brûleur et corps de chauffe' => [
            ['Déposer la porte, contrôler isolant et brûleur', ''],
            ['Nettoyer le corps de chauffe selon la notice', 'Brosse chez certains, interdite chez d\'autres.'],
            ['Contrôler l\'électrode et régler son écart', 'Au gabarit de la notice.'],
            ['Contrôler ventilateur et venturi', 'Poussière, eau, jeu.'],
            ['Poser les joints neufs, serrer, rebrancher la terre', ''],
        ],
        'Condensats' => [
            ['Vider et nettoyer le siphon', 'Gants et lunettes.'],
            ['Remplir le siphon d\'eau, puis le remonter', 'Jusqu\'au repère.'],
            ['Verser de l\'eau dans l\'évacuation', 'Pente, colliers, partie froide.'],
            ['Contrôler neutralisation et pompe de relevage', 'Si l\'installation en a.'],
        ],
        'Mesures' => [
            ['Étanchéité gaz des raccords démontés', 'Produit moussant ou détecteur.'],
            ['Pression du gaz, arrêt puis pleine puissance', '17 à 25 mbar en marche, gaz naturel H.'],
            ['CO₂ et CO, pleine puissance puis petite', 'Dans la plage de la notice.'],
            ['Courant d\'ionisation', 'Au menu, valeur minimale de la notice.'],
        ],
        'Eau et réglages' => [
            ['Contrôler pression, vase et soupape', ''],
            ['Nettoyer le filtre à boue, purger', 'Eau noire : proposer un désembouage.'],
            ['Relever départ et retour', 'Retour sous 55 °C si possible.'],
            ['Vérifier courbe de chauffe et puissance chauffage', ''],
        ],
        'Avant de partir' => [
            ['Essayer chauffage et eau chaude', ''],
            ['Recontrôler siphon, fuites et CO', 'Façade refermée.'],
            ['Remettre l\'attestation et les conseils', 'Avec les mesures et les défauts constatés.'],
        ],
    ];
}

function formation_cd_exercices(): array
{
    return [
        'cd-glouglou' => ['« Elle glougloute et elle s\'arrête »', 'Chez Madame Renaud, la chaudière à condensation fait un bruit d\'eau, puis se bloque. Elle repart dix minutes après chaque réarmement.', [
            ['Qu\'est-ce qui vous met sur la piste ?', [
                ['Le bruit d\'eau juste avant l\'arrêt', true, 'De l\'eau stagne là où passent les fumées.'],
                ['La marque des radiateurs', false, 'Elle ne dit rien d\'un bruit dans l\'appareil.']]],
            ['Que regardez-vous en premier ?', [
                ['Le bout du tuyau de condensats', true, 'Sec, alors qu\'elle chauffe depuis une heure.'],
                ['La sonde extérieure', false, 'Elle règle la température, elle ne bloque pas l\'eau.'],
                ['La carte électronique', false, 'C\'est la dernière suspecte.']]],
            ['Vous déposez le siphon. Que préparez-vous ?', [
                ['Un seau, des gants et des lunettes', true, 'Deux litres d\'eau acide descendent d\'un coup.'],
                ['Une éponge suffit', false, 'Le corps de chauffe est plein : toute l\'eau va tomber.']]],
            ['Le siphon est plein de grains bruns. Que faites-vous ?', [
                ['Je le nettoie et je cherche d\'où viennent les grains', true, 'Ils viennent du corps de chauffe, jamais entretenu.'],
                ['Je le rince et je pars', false, 'Il se bouchera à nouveau dans quelques semaines.']]],
            ['Au remontage, quel geste ne faut-il pas oublier ?', [
                ['Remplir le siphon d\'eau', true, 'Puis contrôler électrode, isolant mouillé, CO₂ et CO.'],
                ['Monter la pression du chauffage à 3 bar', false, 'La soupape s\'ouvrirait.']]],
        ], 'Un bruit d\'eau puis un blocage : siphon et évacuation d\'abord. Et on remplit toujours le siphon avant de rallumer.', 'p01'],
        'cd-gel' => ['« Plus rien ce matin »', 'Il a fait −6 °C cette nuit. La chaudière de Monsieur Costa affiche un code d\'allumage. Hier soir, tout allait bien.', [
            ['Quelle question posez-vous au téléphone ?', [
                ['Où passe le petit tuyau en plastique sous la chaudière ?', true, '« Il traverse le garage et sort dehors. »'],
                ['Depuis quand avez-vous la chaudière ?', false, 'Utile, mais cela n\'explique pas une panne de cette nuit.']]],
            ['Sur place, le tuyau est dur et blanc de givre. Comment le dégelez-vous ?', [
                ['À l\'eau tiède et au linge chaud', true, 'Un bouchon de glace tombe, puis l\'eau coule.'],
                ['Au chalumeau, c\'est plus rapide', false, 'Le PVC fond et vous risquez un incendie.'],
                ['Je coupe le tuyau au ras de la chaudière', false, 'L\'eau acide coulerait dans le garage, et le siphon doit rester en place.']]],
            ['L\'eau coule. Relancez-vous tout de suite ?', [
                ['Non : je contrôle le siphon et l\'eau dans le corps de chauffe', true, 'Il en restait. Vous videz, vous nettoyez, vous remplissez le siphon.'],
                ['Oui, le problème est réglé', false, 'Un brûleur ou un isolant mouillé donnera une autre panne.']]],
            ['Que proposez-vous pour éviter le retour ?', [
                ['Une évacuation à l\'intérieur, ou plus grosse et isolée', true, 'Le client accepte de la raccorder à l\'évier du cellier.'],
                ['De laisser un robinet couler la nuit', false, 'Cela ne change rien aux condensats.']]],
        ], 'Code d\'allumage un matin de gel : suivre le tuyau des condensats avant d\'ouvrir la chaudière.', 'p02'],
        'cd-secondes' => ['« Elle s\'allume et elle s\'éteint »', 'Monsieur Haddad a fait refaire son tableau électrique hier. Depuis, sa chaudière s\'allume cinq secondes, puis coupe.', [
            ['Que vous apprennent ces cinq secondes de flamme ?', [
                ['Le gaz, l\'air et l\'étincelle sont bons', true, 'Il reste la surveillance de la flamme.'],
                ['La vanne gaz est en panne', false, 'Sans gaz, il n\'y aurait pas de flamme du tout.']]],
            ['Quel détail de l\'histoire compte le plus ?', [
                ['Le tableau refait hier', true, 'Terre, phase et neutre ont pu changer.'],
                ['La taille de la maison', false, 'Elle n\'a pas changé hier.']]],
            ['Que lisez-vous dans le menu ?', [
                ['Le courant d\'ionisation', true, '0,6 µA. La notice en demande 3 au moins.'],
                ['La température dehors', false, 'Elle ne coupe pas une flamme.']]],
            ['Que contrôlez-vous ensuite ?', [
                ['La terre et la polarité à l\'alimentation', true, 'Le fil de terre n\'est pas serré au tableau. Une personne habilitée le reprend : 5 µA, la flamme tient.'],
                ['Je remplace la carte', false, 'Elle a fait son travail : elle n\'a pas vu la flamme.'],
                ['Je règle la vis du gaz', false, 'La combustion n\'était pas en cause, et il faut un analyseur.']]],
        ], 'Flamme qui dure quelques secondes : ionisation, terre, polarité. Et toujours demander ce qui a changé.', 'p08'],
        'cd-odeur' => ['« Ça sent depuis l\'entretien »', 'Deux jours après un entretien fait par un autre, la famille Blanc sent une odeur près de la chaudière. Leur fille a mal à la tête.', [
            ['Quelle est votre première consigne ?', [
                ['Ouvrez, sortez tous et appelez le 18 ou le 112', true, 'Les secours les examinent et donnent l\'accès.'],
                ['Coupez la chaudière et attendez-moi dedans', false, 'S\'il y a du CO, chaque minute à l\'intérieur compte.']]],
            ['Comment entrez-vous ensuite ?', [
                ['Détecteur de CO allumé, logement aéré', true, '0 ppm après aération, chaudière à l\'arrêt.'],
                ['Je me fie à mon nez', false, 'Le CO n\'a pas d\'odeur.']]],
            ['Que contrôlez-vous en premier ?', [
                ['Ce qui a été démonté : siphon et porte du brûleur', true, 'Le siphon est sec : il a été remonté vide.'],
                ['Le thermostat d\'ambiance', false, 'Il n\'a aucun lien avec des fumées dans la pièce.']]],
            ['Le siphon est rempli. Est-ce suffisant ?', [
                ['Non : je contrôle aussi joint du brûleur, ventouse et combustion', true, 'Joint neuf posé, CO₂ dans la plage, CO à 0 dans la pièce après 10 minutes.'],
                ['Oui, je rallume et je pars', false, 'Il faut prouver qu\'il n\'y a plus de CO avant de rendre la chaudière.']]],
        ], 'Une odeur après un entretien : on protège les personnes, puis on contrôle ce qui a été démonté.', 'p03'],
        'cd-facture' => ['« On m\'avait promis des économies »', 'Monsieur Petit a une chaudière à condensation depuis deux ans. Aucune panne, mais sa facture n\'a presque pas baissé.', [
            ['Que regardez-vous d\'abord ?', [
                ['Si de l\'eau sort de l\'évacuation', true, 'Le tuyau est sec, alors qu\'elle tourne.'],
                ['La couleur de la façade', false, 'Elle ne dit rien du rendement.']]],
            ['Que mesurez-vous ?', [
                ['Les températures de départ et de retour', true, 'Départ 75 °C, retour 63 °C : elle ne condense pas.'],
                ['La pression du vase', false, 'Rien n\'indique un défaut de pression.']]],
            ['Que réglez-vous ?', [
                ['Je baisse le départ par étapes', true, '65, puis 60, puis 55 °C sur plusieurs jours. La maison reste chaude.'],
                ['Je monte le départ à 80 °C', false, 'Le retour serait encore plus chaud.'],
                ['Je tourne la vis du gaz', false, 'La combustion est bonne : ce n\'est pas le sujet.']]],
            ['Que proposez-vous pour que cela dure ?', [
                ['Une sonde extérieure et une courbe de chauffe', true, 'La chaudière choisit seule l\'eau la moins chaude possible. Le tuyau coule tout l\'hiver.'],
                ['De couper le chauffage la journée', false, 'Elle devrait ensuite chauffer très fort pour rattraper.']]],
        ], 'Une chaudière à condensation mal réglée marche comme une classique. Le tuyau de condensats le dit en un coup d\'œil.', 'p21'],
    ];
}
