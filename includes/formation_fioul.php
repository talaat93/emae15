<?php
declare(strict_types=1);
/**
 * Formation « Chaudière à fioul » : pièces, quiz, mesures, entretien, exercices.
 * Même format que les deux autres appareils ; toute clé commence par « fi- » (formation_appareil()).
 * La partie eau (radiateurs, circulateur, vase…) est celle de la chaudière gaz : l'accès aux pannes y renvoie.
 * Sources : notices de brûleurs Stella 3050 et Deville HL 60, coffret Siemens LMO (pression, dépression,
 * combustion, temps, codes du voyant, pannes) ; arrêté du 15 septembre 2009 modifié (entretien, seuils
 * de CO) ; arrêté du 1er juillet 2004 (stockage) ; spécifications du fioul domestique (froid).
 */
function formation_fi_pieces(): array
{
    return [
        'fi-cuve' => [
            'nom' => 'Cuve à fioul', 'role' => 'Elle garde la réserve de fioul de la maison.',
            'ou' => 'Au sous-sol, au garage, dehors ou enterrée. Au-delà de 2 500 litres dans un bâtiment, elle a son propre local.',
            'voir' => 'Un réservoir en acier ou en plastique, avec sur le dessus le remplissage, l\'évent, la jauge et le départ vers le brûleur.',
            'panne' => 'Brûleur qui s\'arrête après une livraison ou un gel : boue, eau ou fioul figé. Odeur ou trace grasse : fuite.',
            'pannes' => ['p07', 'p10', 'p11'], 'etiquettes' => ['Cuve à fioul', 'La cuve'],
        ],
        'fi-remplissage' => [
            'nom' => 'Remplissage et évent', 'role' => 'Le remplissage reçoit la livraison. L\'évent laisse l\'air entrer et sortir de la cuve.',
            'ou' => 'Les deux tubes sortent dehors. L\'évent finit par une petite crosse tournée vers le bas.',
            'voir' => 'Un gros bouchon vissé pour le remplissage, un tube plus fin sans bouchon pour l\'évent.',
            'panne' => 'Évent bouché : la cuve se met en dépression et le brûleur cale. Bouchon mal fermé : l\'eau de pluie entre.',
            'pannes' => ['p10'], 'etiquettes' => ['Remplissage', 'Évent'],
        ],
        'fi-jauge' => [
            'nom' => 'Jauge', 'role' => 'Elle donne la hauteur de fioul dans la cuve.',
            'ou' => 'Sur le dessus de la cuve, parfois avec un cadran à distance.',
            'voir' => 'Un flotteur relié à un cadran, ou un tube transparent sur le côté.',
            'panne' => 'Elle reste bloquée sur la même valeur. En cas de doute, on mesure à la pige.',
            'pannes' => ['p07'], 'etiquettes' => ['Jauge'],
        ],
        'fi-crepine' => [
            'nom' => 'Crépine d\'aspiration', 'role' => 'Elle prend le fioul un peu au-dessus du fond et arrête les gros débris. Certaines ont un clapet qui garde le tube plein.',
            'ou' => 'Au bout du tube qui plonge dans la cuve.',
            'voir' => 'Un petit embout grillagé en laiton. On ne la voit qu\'en sortant la canne d\'aspiration.',
            'panne' => 'Dépression trop forte à la pompe alors que le filtre est neuf : crépine prise dans la boue. Pompe qui se désamorce : clapet qui ne tient plus.',
            'pannes' => ['p08', 'p10'], 'etiquettes' => ['Crépine'],
        ],
        'fi-retention' => [
            'nom' => 'Bac de rétention', 'role' => 'Il retient le fioul si la cuve fuit.',
            'ou' => 'Autour ou sous une cuve à simple paroi. Une cuve à double paroi l\'a déjà en elle.',
            'voir' => 'Un muret étanche ou un grand bac en plastique ou en acier.',
            'panne' => 'Du fioul au fond : la cuve ou un raccord fuit. Fissuré ou plein d\'eau, il ne protège plus.',
            'pannes' => ['p14'], 'etiquettes' => ['Bac de rétention'],
        ],
        'fi-vanne' => [
            'nom' => 'Vanne d\'arrêt', 'role' => 'Elle coupe l\'arrivée de fioul au brûleur.',
            'ou' => 'Au départ de la cuve ou juste avant le filtre.',
            'voir' => 'Une petite manette, souvent rouge, sur le tube de fioul.',
            'panne' => 'Fermée ou à moitié ouverte après une intervention : pas de flamme, ou bulles et dépression trop forte.',
            'pannes' => ['p08'], 'etiquettes' => ['Vanne d\'arrêt'],
        ],
        'fi-filtre' => [
            'nom' => 'Filtre à fioul', 'role' => 'Il retient les saletés avant la pompe et le gicleur.',
            'ou' => 'Entre la cuve et le brûleur, souvent près de la chaudière.',
            'voir' => 'Une cuvette, souvent transparente, avec une cartouche. On y voit la couleur du fioul, l\'eau et les bulles.',
            'panne' => 'Cartouche brune : à changer. Bulles en continu : prise d\'air. Aspect laiteux par grand froid : fioul figé.',
            'pannes' => ['p08', 'p09', 'p11'], 'etiquettes' => ['Filtre à fioul', 'Cartouche', 'Le filtre'],
        ],
        'fi-pompe' => [
            'nom' => 'Pompe à fioul', 'role' => 'Elle aspire le fioul dans la cuve et l\'envoie sous pression au gicleur.',
            'ou' => 'Sur le brûleur, au bout de l\'axe du moteur.',
            'voir' => 'Un petit bloc en métal avec deux flexibles, une vis de réglage et des prises pour le manomètre.',
            'panne' => 'Pression basse ou instable, bruit aigu. Avant de la changer : niveau, filtre, prise d\'air et accouplement.',
            'pannes' => ['p06', 'p12'], 'etiquettes' => ['Pompe à fioul', 'La pompe', 'Aspiration'],
        ],
        'fi-electrovanne' => [
            'nom' => 'Électrovanne', 'role' => 'Elle ouvre le fioul après la ventilation et le coupe net à l\'arrêt.',
            'ou' => 'Sur la pompe, ou sur le petit tube qui va au gicleur.',
            'voir' => 'Une bobine noire avec une fiche à deux ou trois fils.',
            'panne' => 'Pas de clic une quinzaine de secondes après le moteur : bobine ou alimentation. Gicleur qui goutte à l\'arrêt : elle ferme mal.',
            'pannes' => ['p13', 'p20'], 'etiquettes' => ['Électrovanne'],
        ],
        'fi-moteur' => [
            'nom' => 'Moteur et condensateur', 'role' => 'Le moteur fait tourner la turbine et la pompe. Le condensateur lui donne l\'élan du départ.',
            'ou' => 'Sur le côté du brûleur, à l\'opposé de la pompe.',
            'voir' => 'Un cylindre à ailettes, avec un petit boîtier noir collé dessus : le condensateur.',
            'panne' => 'Il ronfle sans tourner : condensateur ou axe bloqué. Courant coupé, la turbine doit tourner à la main.',
            'pannes' => ['p05'], 'etiquettes' => ['Moteur', 'Condensateur'],
        ],
        'fi-accouplement' => [
            'nom' => 'Accouplement', 'role' => 'Il relie l\'axe du moteur à celui de la pompe.',
            'ou' => 'Au centre du brûleur, entre la turbine et la pompe.',
            'voir' => 'Un petit manchon en plastique, long de quelques centimètres.',
            'panne' => 'Le moteur tourne et la pression reste à 0 bar : il est cassé. Vérifier que la pompe tourne librement.',
            'pannes' => ['p06'], 'etiquettes' => ['Accouplement'],
        ],
        'fi-turbine' => [
            'nom' => 'Turbine et volet d\'air', 'role' => 'La turbine souffle l\'air. Le volet en règle la quantité.',
            'ou' => 'Dans la carcasse ronde du brûleur.',
            'voir' => 'Une roue à petites pales, et une réglette graduée pour le volet.',
            'panne' => 'Ailettes pleines de poussière : fumée noire et suie. Volet bloqué : combustion impossible à régler.',
            'pannes' => ['p21'], 'etiquettes' => ['Turbine', 'Le volet d\'air'],
        ],
        'fi-deflecteur' => [
            'nom' => 'Déflecteur (accroche-flamme)', 'role' => 'Il fait tourner l\'air et retient la flamme au bon endroit.',
            'ou' => 'Au bout de la tête du brûleur, autour du gicleur.',
            'voir' => 'Un disque en métal percé de fentes.',
            'panne' => 'Couvert de coke ou déformé : flamme de travers, suie, allumage brutal. Il se replace à la cote de la notice.',
            'pannes' => ['p20', 'p22'], 'etiquettes' => ['Déflecteur', 'Déflecteur (accroche-flamme)'],
        ],
        'fi-gicleur' => [
            'nom' => 'Gicleur', 'role' => 'Il transforme le fioul sous pression en brouillard et fixe le débit.',
            'ou' => 'Au bout de la ligne, au centre du déflecteur.',
            'voir' => 'Une petite pièce en laiton ou en acier, gravée : débit, angle, type de cône.',
            'panne' => 'Flamme de travers, fumée ou pas de flamme. Il ne se débouche pas : on le change, à l\'identique, à chaque entretien.',
            'pannes' => ['p17', 'p20'], 'etiquettes' => ['Gicleur', 'Du fioul en brouillard', 'Trois chiffres gravés'],
        ],
        'fi-rechauffeur' => [
            'nom' => 'Réchauffeur de fioul', 'role' => 'Il tiédit le fioul pour que le brouillard soit plus fin et plus régulier.',
            'ou' => 'Sur la ligne, juste derrière le gicleur. Tous les brûleurs n\'en ont pas.',
            'voir' => 'Un manchon plus gros que le tube, avec des fils électriques.',
            'panne' => 'Le voyant reste jaune et le moteur ne part jamais : il ne chauffe plus, ou son contact reste ouvert.',
            'pannes' => ['p04'], 'etiquettes' => ['Réchauffeur'],
        ],
        'fi-electrodes' => [
            'nom' => 'Électrodes', 'role' => 'L\'étincelle saute entre leurs pointes et allume le brouillard.',
            'ou' => 'Dans la tête du brûleur, juste au-dessus du gicleur.',
            'voir' => 'Deux tiges de métal tenues par de la porcelaine blanche.',
            'panne' => 'Pas de flamme ou allumage brutal : écart faux, pointes sales, porcelaine fendue. On règle aux cotes de la notice.',
            'pannes' => ['p15', 'p22'], 'etiquettes' => ['Électrodes', 'Une étincelle'],
        ],
        'fi-transfo' => [
            'nom' => 'Transformateur d\'allumage', 'role' => 'Il transforme le 230 V en haute tension, environ 10 000 V.',
            'ou' => 'Sur le brûleur, à côté du coffret.',
            'voir' => 'Un bloc noir d\'où partent un ou deux gros câbles vers les électrodes.',
            'panne' => '230 V à l\'entrée, électrodes bonnes, mais aucune étincelle. On ne mesure jamais la sortie au multimètre.',
            'pannes' => ['p16'], 'etiquettes' => ['Transformateur', 'Haute tension'],
        ],
        'fi-cellule' => [
            'nom' => 'Cellule', 'role' => 'C\'est l\'œil du brûleur : elle dit au coffret si la flamme est là.',
            'ou' => 'Enfichée dans le corps du brûleur, tournée vers la flamme.',
            'voir' => 'Un petit cylindre avec une vitre au bout et deux fils.',
            'panne' => 'La flamme s\'allume puis tout s\'arrête : vitre sale ou cellule usée. Départ refusé : elle voit une lumière.',
            'pannes' => ['p18', 'p19'], 'etiquettes' => ['Cellule', 'La cellule'],
        ],
        'fi-coffret' => [
            'nom' => 'Coffret de sécurité', 'role' => 'Il commande le démarrage dans l\'ordre et coupe tout si la flamme manque.',
            'ou' => 'Sur le brûleur, enfiché sur un socle.',
            'voir' => 'Un boîtier avec un bouton rouge ou lumineux.',
            'panne' => 'Voyant rouge : il a détecté un défaut, le plus souvent ailleurs. On le change en dernier, après avoir contrôlé le reste.',
            'pannes' => ['p03'], 'etiquettes' => ['Coffret de sécurité', 'Le coffret', 'Bouton de réarmement'],
        ],
        'fi-aquastat' => [
            'nom' => 'Aquastat de réglage', 'role' => 'Il arrête et relance le brûleur selon la température de l\'eau.',
            'ou' => 'Sur le tableau de la chaudière, avec une sonde dans l\'eau.',
            'voir' => 'Un bouton gradué en degrés. Sur les modèles récents, la régulation électronique le remplace.',
            'panne' => 'Le brûleur ne démarre pas, eau froide : contact resté ouvert. Il ne s\'arrête plus : contact collé.',
            'pannes' => ['p01', 'p02'], 'etiquettes' => ['Aquastat de réglage', 'L\'aquastat'],
        ],
        'fi-surchauffe' => [
            'nom' => 'Thermostat de surchauffe', 'role' => 'Il coupe le brûleur si l\'eau devient trop chaude. Il se réarme à la main.',
            'ou' => 'Sur le tableau de la chaudière, sous un petit capuchon à dévisser.',
            'voir' => 'Un bouton caché sous un capuchon noir.',
            'panne' => 'Il a sauté : l\'eau ne circule plus ou l\'aquastat est collé. On ne le ponte jamais.',
            'pannes' => ['p02'], 'etiquettes' => ['Thermostat de surchauffe'],
        ],
        'fi-corps' => [
            'nom' => 'Foyer et corps de chauffe (échangeur fumées/eau)', 'role' => 'La flamme brûle dans le foyer. Les fumées donnent ensuite leur chaleur à l\'eau dans le corps de chauffe.',
            'ou' => 'Au cœur de la chaudière, derrière la porte qui porte le brûleur.',
            'voir' => 'Une chambre en fonte ou en acier, puis des passages étroits avec des lames appelées turbulateurs.',
            'panne' => 'Fumées très chaudes, consommation en hausse : suie à brosser. Eau dans le foyer : corps percé, à faire expertiser.',
            'pannes' => ['p21', 'p24'], 'etiquettes' => ['Foyer', 'Corps de chauffe (fumées/eau)'],
        ],
        'fi-conduit' => [
            'nom' => 'Conduit de fumées et modérateur', 'role' => 'Le conduit évacue les fumées. Le modérateur stabilise le tirage.',
            'ou' => 'Entre la chaudière et le toit. Le modérateur est sur le tuyau, près de la chaudière.',
            'voir' => 'Un tuyau en métal, puis la cheminée. Le modérateur est un clapet rond qui bat librement.',
            'panne' => 'Odeur de fumée ou CO dans la pièce : arrêt immédiat, conduit à contrôler et à ramoner.',
            'pannes' => ['p23'], 'etiquettes' => ['Conduit de fumées', 'Conduit', 'Modérateur de tirage'],
        ],
        'fi-disjoncteur' => [
            'nom' => 'Disjoncteur et interrupteur', 'role' => 'Ils protègent et coupent l\'alimentation de la chaudière.',
            'ou' => 'Le disjoncteur au tableau électrique, l\'interrupteur à l\'entrée de la chaufferie ou sur la chaudière.',
            'voir' => 'Une manette au tableau, un interrupteur souvent rouge près de la porte.',
            'panne' => 'Tout est éteint : l\'interrupteur de la chaufferie est souvent coupé par erreur.',
            'pannes' => ['p01'], 'etiquettes' => ['Disjoncteur', 'Le courant'],
        ],
    ];
}

function formation_fi_quiz(): array
{
    return [
        'fi-lecon1' => ['Chaudière fioul, leçon 1', [
            ['Dans quel ordre le fioul traverse-t-il les organes ?', ['Cuve, filtre, pompe, électrovanne, gicleur', 'Cuve, pompe, filtre, gicleur, électrovanne', 'Cuve, gicleur, pompe, filtre, électrovanne'], 'C\'est aussi l\'ordre dans lequel on cherche une panne d\'alimentation.'],
            ['À quoi sert le gicleur ?', ['À transformer le fioul en brouillard et à fixer le débit', 'À aspirer le fioul dans la cuve', 'À régler la quantité d\'air'], 'Le fioul liquide brûle mal. En fines gouttes, il se mélange à l\'air.'],
            ['Qui fait tourner la pompe à fioul ?', ['Le moteur du brûleur, par un accouplement', 'La pression de la cuve', 'Le circulateur du chauffage'], 'Le même moteur entraîne la turbine et la pompe.'],
            ['Quelle dépression ne faut-il pas dépasser à l\'aspiration ?', ['0,4 bar', '4 bar', '12 bar'], 'Au-delà, le fioul dégaze : des bulles se forment et la flamme devient instable.'],
            ['Le client a déjà appuyé dix fois sur le bouton rouge. Que faites-vous avant tout essai ?', ['Je contrôle que le foyer ne contient pas de fioul', 'J\'appuie une onzième fois', 'J\'ouvre le volet d\'air en grand'], 'Chaque essai raté envoie du fioul. Il peut s\'enflammer d\'un coup.'],
            ['Vous voyez des bulles en continu dans le filtre. Que cherchez-vous ?', ['Une entrée d\'air entre la cuve et le filtre', 'Un gicleur trop gros', 'Un conduit bouché'], 'Le tube est en dépression : la fuite laisse entrer l\'air sans faire de goutte.'],
            ['Que se passe-t-il si la pompe tourne longtemps sans fioul ?', ['Elle s\'abîme : le fioul la graisse', 'Rien, elle est faite pour cela', 'Elle nettoie le circuit'], 'On remplit le filtre et on purge avant de laisser tourner.'],
        ]],
        'fi-lecon2' => ['Chaudière fioul, leçon 2', [
            ['Dans quel ordre se fait un démarrage ?', ['Moteur et étincelle, puis fioul, puis surveillance de la flamme', 'Fioul, puis étincelle, puis moteur', 'Flamme, puis ventilation'], 'La ventilation chasse les vapeurs avant l\'arrivée du fioul.'],
            ['Le voyant est jaune fixe et le moteur ne part pas encore. Que se passe-t-il ?', ['Le réchauffeur tiédit le fioul', 'Le coffret est en sécurité', 'La cuve est vide'], 'Cela peut durer une à deux minutes, davantage par grand froid. Code relevé sur un coffret Siemens LMO.'],
            ['Que doit voir la cellule avant l\'allumage ?', ['Le noir', 'La flamme', 'La lumière du jour'], 'Une lumière avant l\'allumage annonce une flamme anormale : le coffret refuse de partir.'],
            ['Flamme belle et stable, puis arrêt au bout de quelques secondes. Premier geste ?', ['Nettoyer la cellule', 'Changer la pompe', 'Remplir la cuve'], 'La flamme est là, mais le coffret ne la voit pas.'],
            ['Combien de réarmements peut-on faire sans chercher la cause ?', ['Un, deux au grand maximum', 'Cinq', 'Autant qu\'il faut'], 'Ensuite, on contrôle le foyer et on cherche.'],
            ['La sécurité de surchauffe a sauté. Où cherchez-vous ?', ['Du côté de la circulation d\'eau et de l\'aquastat', 'Dans la cuve à fioul', 'Dans le gicleur'], 'L\'eau est restée dans la chaudière, ou le brûleur n\'a pas reçu l\'ordre de s\'arrêter.'],
            ['Comment vérifie-t-on un transformateur d\'allumage ?', ['On mesure son entrée 230 V et on observe l\'étincelle', 'On mesure sa sortie au multimètre', 'On touche les électrodes'], 'La sortie est autour de 10 000 V : elle détruit le multimètre et elle est dangereuse.'],
        ]],
        'fi-lecon3' => ['Chaudière fioul, leçon 3', [
            ['Fumée noire et suie. Quelle est la cause la plus courante ?', ['Un manque d\'air', 'Trop d\'air', 'Une cuve trop pleine'], 'Le carbone ne trouve pas assez d\'oxygène et sort en suie.'],
            ['Quel indice de noircissement visez-vous ?', ['0 à 1', '4 à 5', '9'], 'Certaines notices demandent même 0,5 au plus.'],
            ['Que faites-vous avant de toucher au volet d\'air ?', ['Je contrôle gicleur, électrodes et pression', 'Je règle le thermostat', 'Je monte la pression au maximum'], 'Régler l\'air sur une mécanique mauvaise ne tient pas.'],
            ['Vous ouvrez l\'air : comment évolue le CO₂ ?', ['Il baisse', 'Il monte', 'Il ne change pas'], 'L\'air en trop dilue les fumées. Le CO₂ baisse et l\'O₂ monte.'],
            ['Les fumées sortent à 300 °C au lieu de 190. Que suspectez-vous ?', ['Un corps de chauffe plein de suie', 'Un fioul trop froid', 'Une cellule sale'], 'La suie isole : la chaleur ne passe plus dans l\'eau. Vérifier aussi les turbulateurs et la puissance.'],
            ['Vous mesurez 60 ppm de CO dans la chaufferie. Que faites-vous ?', ['J\'aère et la chaudière reste à l\'arrêt jusqu\'à la réparation', 'Je note et je reviens l\'an prochain', 'Je ferme la grille d\'aération'], 'Dès 50 ppm, l\'arrêté du 15 septembre 2009 modifié parle de danger grave et immédiat.'],
            ['Que fait un gicleur plus gros, à pression égale ?', ['Il augmente la puissance du brûleur', 'Il économise du fioul', 'Il supprime la suie'], 'Plus de fioul par heure, donc plus de puissance. Trop gros, il encrasse la chaudière.'],
        ]],
        'fi-cours' => ['Chaudière fioul, cours complet', [
            ['Le client veut faire réparer sa vieille chaudière fioul. Est-ce permis ?', ['Oui, l\'entretien et la réparation restent permis', 'Non, depuis juillet 2022', 'Seulement si elle a moins de dix ans'], 'L\'interdiction de juillet 2022 vise les appareils neufs, sauf ceux prévus pour 30 % de biofioul. Cette exception doit disparaître : vérifier avant un devis.'],
            ['Le moteur tourne, l\'étincelle est bonne, mais pas de flamme. Où cherchez-vous ?', ['Du côté du fioul : niveau, filtre, pression, électrovanne, gicleur', 'Du côté de l\'aquastat', 'Du côté des radiateurs'], 'L\'air et l\'étincelle sont là : il manque le brouillard.'],
            ['Quelle mesure départage un filtre bouché et une pompe usée ?', ['La dépression à l\'aspiration', 'La température des fumées', 'Le CO dans la pièce'], 'Dépression forte : l\'aspiration est freinée. Dépression normale et pression basse : la pompe.'],
            ['Le brûleur a été changé. Quelle notice suivez-vous pour le réglage ?', ['Celle du brûleur, avec la puissance de la chaudière', 'Celle de l\'ancien brûleur', 'Aucune, on règle à l\'œil'], 'La plaque du brûleur donne la marque et le type.'],
            ['Que contrôle-t-on en plus sur une chaudière à condensation ?', ['Le siphon et l\'évacuation des condensats', 'La veilleuse', 'Le détendeur de gaz'], 'Les condensats du fioul sont acides : siphon et neutralisation se nettoient selon la notice.'],
            ['Panne au premier matin de gel, tube de fioul dehors. Que suspectez-vous ?', ['Des cristaux de paraffine dans le filtre', 'Une cellule sale', 'Un conduit bouché'], 'Le fioul ordinaire peut se troubler vers 2 °C et boucher un filtre vers −4 °C.'],
        ]],
        'fi-entretien' => ['Entretien de la chaudière fioul', [
            ['Pourquoi mesurer avant de démonter ?', ['Pour comparer et repérer les défauts', 'Pour chauffer la pièce', 'Ce n\'est pas utile'], 'Les mesures d\'avant et d\'après prouvent le travail au client.'],
            ['Comment nettoie-t-on la cellule ?', ['Au chiffon doux et sec', 'À la toile émeri', 'Au fioul'], 'Un solvant ou un abrasif abîme la vitre.'],
            ['Que faites-vous d\'un gicleur bouché ?', ['Je le remplace par le même', 'Je le débouche avec une aiguille', 'J\'augmente la pression'], 'Une aiguille déforme le trou : le brouillard ne sera plus jamais régulier.'],
            ['Avant de redémarrer après un changement de filtre, que faites-vous ?', ['Je remplis la cuvette et je purge la pompe', 'Je réarme jusqu\'à ce que cela parte', 'Je ferme la vanne'], 'La pompe ne doit pas tourner à sec.'],
            ['Dans quel ordre règle-t-on ?', ['Pression, noircissement, CO₂ et CO, puis noircissement à nouveau', 'CO₂, puis gicleur, puis pression', 'Au son du brûleur'], 'On finit toujours par recontrôler le noircissement.'],
            ['Comment essayez-vous la sécurité de flamme ?', ['Je masque la cellule au démarrage : le brûleur doit s\'arrêter', 'Je coupe le disjoncteur', 'Je ferme un radiateur'], 'Il doit se mettre en sécurité à la fin du temps prévu par le coffret.'],
            ['Où jetez-vous le fioul récupéré ?', ['Dans un bidon, vers une filière de déchets dangereux', 'À l\'évier avec beaucoup d\'eau', 'Dans le jardin'], 'Un peu de fioul suffit à polluer beaucoup d\'eau.'],
        ]],
        'fi-pannes' => ['Pannes de la chaudière fioul', [
            ['Aucun bruit, aucun voyant sur le brûleur. Première recherche ?', ['La chaîne des contacts : courant, thermostat, aquastat, surchauffe', 'Le gicleur', 'La cuve'], 'Le brûleur attend un ordre ou du courant.'],
            ['Le moteur tourne et le manomètre reste à 0 bar. Que suspectez-vous ?', ['L\'accouplement de la pompe', 'La cellule', 'Le modérateur de tirage'], 'La turbine tourne, mais la pompe n\'est plus entraînée. Écarter aussi la cuve vide.'],
            ['Le moteur ronfle sans tourner. Première pièce suspecte ?', ['Le condensateur', 'Le transformateur', 'Le thermostat'], 'Sans son élan, le moteur reste bloqué. Vérifier aussi que l\'axe tourne à la main.'],
            ['Panne le lendemain d\'une livraison sur une cuve presque vide. Que suspectez-vous ?', ['La boue remuée qui a bouché le filtre', 'Un fioul trop neuf', 'Le conduit'], 'On change la cartouche, puis on contrôle le gicleur.'],
            ['Coup sourd à l\'allumage. Que faites-vous ?', ['J\'arrête et je contrôle foyer, électrodes et gicleur', 'Je continue : cela se calmera', 'J\'augmente la pression'], 'Le fioul s\'accumule avant de prendre feu. La porte ou le conduit peuvent céder.'],
            ['Le brûleur ventile puis refuse d\'allumer, quatre éclats rouges sur un coffret LMO. Que veut dire ce code ?', ['La cellule voit une lumière avant l\'allumage', 'La cuve est vide', 'Le moteur est bloqué'], 'Flamme qui traîne, œilleton ouvert, ou cellule en défaut.'],
            ['Un occupant a mal à la tête et la chaufferie sent la fumée. Que faites-vous d\'abord ?', ['Aérer, arrêter, faire sortir tout le monde et appeler les secours', 'Chercher la panne', 'Nettoyer la cellule'], 'Le monoxyde de carbone tue sans prévenir. Secours : 18 ou 112.'],
            ['Le gicleur goutte après l\'arrêt et il y a des bulles au filtre. Que traitez-vous en premier ?', ['La prise d\'air', 'Le thermostat', 'Le modérateur'], 'L\'air comprimé dans la ligne pousse encore du fioul après l\'arrêt.'],
        ]],
    ];
}

/** Mesures : même ordre que formation_mesures(). */
function formation_fi_mesures(): array
{
    return [
        'fi-pression' => ['Mesurer la pression de la pompe', 'Technicien formé au fioul',
            'Un manomètre à fioul de 0 à 25 bar environ, avec le bon raccord.',
            'Brûleur arrêté et coupé, vanne fermée. Bac et chiffon sous la pompe.',
            ['Repérer la prise de pression, souvent marquée P.', 'Visser le manomètre avec son joint, puis ouvrir la vanne.', 'Démarrer et purger l\'air, puis lire quand la flamme est stable.', 'Arrêter : l\'électrovanne coupe et la flamme s\'éteint net. Reposer le bouchon avec un joint neuf.'],
            'Souvent 10 à 14 bar : la notice du brûleur donne la valeur. Un écart de plus d\'un bar avec le réglage d\'origine demande une recherche.',
            'Pression basse : contrôler filtre et dépression avant d\'accuser la pompe. Après la mesure, chercher la moindre goutte.',
            'La prise utilisée, le raccord vissé, puis l\'aiguille pendant la marche.'],
        'fi-depression' => ['Mesurer la dépression à l\'aspiration', 'Technicien formé au fioul',
            'Un vacuomètre de 0 à 1 bar.',
            'Même préparation que pour la pression. Repérer la prise d\'aspiration, souvent marquée V.',
            ['Visser le vacuomètre sur la prise d\'aspiration.', 'Démarrer et attendre une flamme stable.', 'Lire la valeur, vanne grande ouverte.', 'Recommencer avec une cartouche de filtre neuve si la valeur est trop forte.'],
            '0,4 bar au plus. Plus de 0,4 bar : filtre, crépine, vanne, tube trop long ou trop fin. Presque 0 avec une cuve placée plus bas : prise d\'air.',
            'Une cuve plus haute que le brûleur donne une valeur faible, et c\'est normal.',
            'La prise utilisée et le cadran, avant puis après le changement du filtre.'],
        'fi-noircissement' => ['Mesurer l\'indice de noircissement', 'Technicien formé à la combustion',
            'Une pompe à fumées, du papier filtre et l\'échelle de 0 à 9.',
            'Brûleur en marche depuis 10 minutes, capot en place. Trou de mesure du conduit accessible.',
            ['Glisser un papier neuf dans la pompe.', 'Introduire la sonde au centre du conduit.', 'Tirer lentement le nombre de coups indiqué par l\'appareil, souvent dix.', 'Sortir le papier et comparer la tache à l\'échelle.'],
            '0 à 1 : bon. Au-delà : manque d\'air, gicleur, pression ou encrassement. Tache jaune et grasse : du fioul n\'a pas brûlé.',
            'À faire avant l\'analyseur : la suie bouche ses filtres et ses cellules.',
            'Le papier neuf, les coups de pompe, puis la tache à côté de l\'échelle.'],
        'fi-combustion' => ['Analyser la combustion', 'Technicien formé à la combustion',
            'Un analyseur contrôlé dans l\'année, réglé sur « fioul domestique ».',
            'Noircissement déjà à 0 ou 1. Mise à zéro de l\'analyseur à l\'air libre.',
            ['Placer la sonde au centre du conduit, au point le plus chaud.', 'Attendre que les valeurs se stabilisent.', 'Relever CO₂, O₂, CO et température des fumées.', 'Affiner l\'air, attendre, relever, puis refaire le noircissement.'],
            'Repères hors condensation : CO₂ 10 à 13 %, O₂ 3 à 7 %, fumées entre 160 et 220 °C environ, CO le plus bas possible. La notice du brûleur passe avant.',
            'Un conduit ou une porte qui prend l\'air fausse tout : le CO₂ paraît trop bas.',
            'L\'emplacement de la sonde, l\'écran stabilisé, puis le réglage bloqué.'],
        'fi-co' => ['Mesurer le CO dans la chaufferie', 'Tout technicien formé',
            'Un détecteur ou un analyseur qui mesure le CO dans l\'air.',
            'Mettre l\'appareil à zéro dehors. Portes et fenêtres dans leur position habituelle.',
            ['Garder le détecteur allumé dès l\'entrée dans la maison.', 'Faire marcher la chaudière au moins 3 minutes.', 'Mesurer à 50 cm environ de la face avant, pendant 30 secondes au moins.', 'Noter la valeur sur l\'attestation.'],
            'Moins de 10 ppm : normal. De 10 à 50 ppm : anormal, informer le client. 50 ppm et plus : danger grave et immédiat, arrêt de la chaudière.',
            'Ne jamais aérer juste avant la mesure : on cacherait le danger. Si l\'alarme sonne en entrant, sortir et aérer d\'abord.',
            'La distance à la chaudière, le chronomètre et l\'écran.'],
        'fi-electrique' => ['Suivre le courant jusqu\'au brûleur', 'Technicien habilité électrique',
            'Un appareil de mesure adapté au 230 V, ses pointes protégées.',
            'Thermostat et aquastat en demande. Capot ouvert, câbles dégagés, sol sec.',
            ['Contrôler l\'appareil sur une prise qui fonctionne.', 'Mesurer entre phase et neutre à la fiche du brûleur.', 'Si 0 V : remonter surchauffe, aquastat, thermostat, interrupteur.', 'Si 230 V : mesurer les sorties du coffret pendant un démarrage.'],
            'Environ 230 V à la fiche : la panne est dans le brûleur. 0 V : un contact est ouvert avant.',
            'La sortie du transformateur ne se mesure jamais. L\'électrovanne n\'est alimentée que quelques secondes si la flamme ne prend pas.',
            'La fiche du brûleur, la position des pointes et l\'écran.'],
    ];
}

/** Liste à cocher de l'entretien d'une chaudière fioul. La partie « Mesures » ouvre la saisie du CO. */
function formation_fi_entretien(): array
{
    return [
        'Avant de démonter' => [
            ['Demander au client : pannes, réarmements, odeur, livraison', ''],
            ['Mesurer le CO dans la pièce', 'Chaudière en marche depuis 3 minutes au moins.'],
            ['Faire une première analyse des fumées', 'Elle servira de comparaison.'],
            ['Regarder fuites, suie, conduit et arrivée d\'air', 'Eau dans le foyer ou fissure : arrêter là.'],
        ],
        'Mettre en sécurité' => [
            ['Couper le courant, débrancher la fiche du brûleur', ''],
            ['Condamner et vérifier l\'absence de tension', 'VAT contrôlé avant et après.'],
            ['Fermer la vanne de fioul', ''],
        ],
        'Chaudière' => [
            ['Sortir et brosser les turbulateurs', 'Repérer leur place.'],
            ['Brosser le corps de chauffe, aspirer le foyer et la boîte à fumées', 'Masque et aspirateur à suie.'],
            ['Contrôler joints de porte, isolants et conduit', ''],
        ],
        'Brûleur' => [
            ['Nettoyer turbine, volet d\'air, tête et déflecteur', ''],
            ['Essuyer la cellule', 'Chiffon doux et sec.'],
            ['Changer le gicleur, à l\'identique', 'Noter débit, angle et cône.'],
            ['Contrôler et régler les électrodes', 'Aux cotes de la notice.'],
            ['Contrôler flexibles et accouplement', ''],
        ],
        'Fioul' => [
            ['Changer cartouche et joint du filtre', 'Chercher de l\'eau au fond de la cuvette.'],
            ['Nettoyer le filtre de la pompe', ''],
            ['Jauger la cuve, contrôler évent et remplissage', 'Pâte à eau en cas de doute.'],
            ['Ouvrir la vanne, purger, chercher les fuites', 'Pas de pompe à sec.'],
        ],
        'Mesures' => [
            ['Pression de pompe', 'Valeur de la notice.'],
            ['Dépression à l\'aspiration', '0,4 bar au plus.'],
            ['Noircissement', '0 à 1.'],
            ['CO₂, O₂, CO et température des fumées', 'Après 10 minutes de marche.'],
        ],
        'Sécurités et eau' => [
            ['Essayer la sécurité de flamme, cellule masquée', 'Mise en sécurité au premier essai.'],
            ['Essayer l\'aquastat, puis la surchauffe selon la notice', ''],
            ['Contrôler pression, vase, soupape, circulateur', ''],
        ],
        'Avant de partir' => [
            ['Faire trois démarrages de suite', 'Allumage doux, sans fumée.'],
            ['Récupérer fioul, cartouche et suie', 'Filière de déchets dangereux.'],
            ['Remettre l\'attestation et les conseils', 'Avec les mesures et les défauts constatés.'],
        ],
    ];
}

function formation_fi_exercices(): array
{
    return [
        'fi-rouge' => ['« Le bouton rouge s\'allume tout le temps »', 'Madame Perrin a froid. Elle réarme sa chaudière fioul, elle part quelques secondes, puis le voyant rouge revient. Le fioul a été livré hier.', [
            ['Quelle question posez-vous avant toute autre ?', [
                ['Combien de fois avez-vous réarmé ?', true, '« Une dizaine de fois depuis ce matin. » Vous lui demandez de ne plus y toucher.'],
                ['Quel est votre contrat d\'électricité ?', false, 'Cela ne dit rien de la panne.'],
                ['Pouvez-vous réarmer encore une fois ?', false, 'Chaque essai peut ajouter du fioul dans le foyer.']]],
            ['Sur place, que contrôlez-vous d\'abord ?', [
                ['Le foyer, courant coupé', true, 'Un peu de fioul au fond. Vous l\'épongez et vous laissez sécher avant tout essai.'],
                ['Je réarme pour voir', false, 'Le fioul accumulé peut s\'enflammer d\'un seul coup.']]],
            ['Le foyer est propre. Où regardez-vous maintenant ?', [
                ['Le filtre à fioul', true, 'La cartouche est brune et pâteuse.'],
                ['Les radiateurs', false, 'Ils n\'ont aucun lien avec l\'allumage.'],
                ['Le compteur électrique', false, 'Le moteur tourne : le courant arrive.']]],
            ['Pourquoi le filtre s\'est-il bouché hier ?', [
                ['La livraison a remué la boue du fond de la cuve', true, 'La cuve était presque vide avant le remplissage.'],
                ['Le nouveau fioul est trop liquide', false, 'Ce n\'est pas ce qui bouche une cartouche.']]],
            ['Cartouche et joint changés. Que faites-vous ensuite ?', [
                ['Je remplis la cuvette, je purge et je mesure pression et dépression', true, '12 bar et 0,2 bar. Vous changez aussi le gicleur, puis trois démarrages propres.'],
                ['Je réarme et je pars dès que la flamme prend', false, 'La saleté a pu atteindre le gicleur : il faut mesurer avant de partir.']]],
        ], 'Avant de chercher la panne, demandez combien de fois on a réarmé. Et après une livraison, pensez au filtre.', 'p08'],
        'fi-secondes' => ['« Elle s\'allume, puis elle s\'éteint »', 'Chez Monsieur Lopez, le brûleur s\'allume avec une belle flamme, puis s\'arrête au bout de quelques secondes. Rouge.', [
            ['La flamme est bien là. Qu\'est-ce que cela élimine ?', [
                ['Le fioul, l\'étincelle et le moteur', true, 'Tout ce qu\'il faut pour allumer fonctionne.'],
                ['La cellule', false, 'Au contraire : c\'est elle qui doit confirmer la flamme.']]],
            ['Quelle pièce suspectez-vous ?', [
                ['La cellule', true, 'Vous coupez le courant et vous la sortez : sa vitre est noire de suie.'],
                ['La pompe', false, 'La flamme est belle : la pression est là.'],
                ['Le thermostat d\'ambiance', false, 'Il aurait arrêté le brûleur sans voyant rouge.']]],
            ['Vous l\'essuyez et le brûleur reste allumé. Est-ce fini ?', [
                ['Non : je cherche d\'où vient la suie', true, 'Le noircissement est à 4. La combustion est mauvaise.'],
                ['Oui, je facture', false, 'Elle sera noire à nouveau dans quelques semaines.']]],
            ['Noircissement à 4 : par quoi commencez-vous ?', [
                ['Turbine, gicleur et pression, puis l\'air', true, 'La turbine était pleine de poussière. Nettoyage, gicleur neuf, réglage : noircissement à 1.'],
                ['J\'ouvre l\'air au maximum', false, 'Trop d\'air fait décrocher la flamme et cache la vraie cause.']]],
        ], 'Une cellule sale est souvent la conséquence d\'une mauvaise combustion. On nettoie, puis on cherche la suie.', 'p18'],
        'fi-air' => ['« Ça marche un jour sur deux »', 'La chaudière de Monsieur Weber s\'arrête au hasard depuis l\'entretien fait par un autre, il y a deux semaines.', [
            ['Quelle information compte le plus ?', [
                ['Tout a commencé après l\'entretien', true, 'Vous allez regarder d\'abord ce qui a été démonté.'],
                ['La marque des radiateurs', false, 'Sans rapport avec le brûleur.']]],
            ['Qu\'observez-vous au filtre pendant la marche ?', [
                ['Je regarde s\'il y a des bulles', true, 'Un chapelet de bulles, sans arrêt.'],
                ['Je mesure la température de l\'eau', false, 'Utile plus tard, pas pour une flamme instable.']]],
            ['Pourtant, aucune goutte de fioul au sol. Est-ce logique ?', [
                ['Oui : le tube est en dépression, il aspire l\'air', true, 'Une fuite avant la pompe laisse entrer de l\'air sans rien laisser sortir.'],
                ['Non, donc le filtre est bon', false, 'Les bulles prouvent l\'inverse.']]],
            ['Que faites-vous ?', [
                ['Je change le joint de la cuvette et je remplis le filtre', true, 'L\'ancien joint était resté collé sous le neuf. Plus une bulle.'],
                ['Je monte la pression de la pompe', false, 'L\'air passera toujours, et le réglage sera faux.'],
                ['Je change le coffret', false, 'Il a fait son travail en coupant.']]],
        ], 'Une panne qui suit une intervention : on contrôle d\'abord ce qui a été touché. Des bulles sans goutte : prise d\'air.', 'p09'],
        'fi-boum' => ['« Elle fait boum au démarrage »', 'Madame Klein entend un coup sourd à chaque démarrage. La porte de la chaudière tremble et cela sent le fioul.', [
            ['Que lui dites-vous au téléphone ?', [
                ['De couper la chaudière et de ne plus la relancer', true, 'Elle coupe l\'interrupteur de la chaufferie et ouvre la fenêtre.'],
                ['D\'attendre votre passage la semaine prochaine', false, 'La porte ou le conduit peuvent céder, avec des fumées dans la maison.']]],
            ['Que contrôlez-vous avant de rallumer ?', [
                ['Porte, joints, conduit, et l\'absence de fioul dans le foyer', true, 'Tout est en place. Le foyer est légèrement humide : vous le séchez.'],
                ['La pression des radiateurs', false, 'Elle n\'explique pas un allumage brutal.']]],
            ['Quelle est la cause la plus probable ?', [
                ['L\'étincelle arrive en retard ou au mauvais endroit', true, 'Les électrodes sont trop écartées et une porcelaine est fendue.'],
                ['La cuve est trop pleine', false, 'Le niveau ne change pas l\'allumage.'],
                ['Le thermostat est réglé trop haut', false, 'Il donne l\'ordre, il n\'allume pas.']]],
            ['Électrodes neuves aux cotes, gicleur neuf. Comment validez-vous ?', [
                ['Trois démarrages sans bruit, puis noircissement, CO₂ et CO', true, 'Allumage doux, noircissement à 0, CO très bas.'],
                ['Un démarrage suffit', false, 'Le défaut peut revenir au second essai, foyer chaud.']]],
        ], 'Un allumage brutal est une petite explosion. On arrête d\'abord, on répare ensuite.', 'p22'],
        'fi-tete' => ['« On a tous mal à la tête »', 'La famille Morel vous appelle : la chaudière fioul sent la fumée, et trois personnes ont mal à la tête depuis ce matin.', [
            ['Quelle est votre première consigne ?', [
                ['Ouvrez, sortez tous et appelez le 18 ou le 112', true, 'Mal de tête à plusieurs et odeur de fumée : on pense au monoxyde de carbone. Les secours les examinent.'],
                ['Prenez un cachet, j\'arrive', false, 'Le CO peut faire perdre connaissance en peu de temps.'],
                ['Montez le chauffage pour sécher la fumée', false, 'La chaudière produirait encore plus de fumées.']]],
            ['Les secours ont donné l\'accès. Comment entrez-vous ?', [
                ['Détecteur de CO allumé, pièces aérées', true, 'L\'air est revenu à 0 ppm. La chaudière est à l\'arrêt.'],
                ['Comme d\'habitude', false, 'Le CO ne se voit pas et ne se sent pas.']]],
            ['Que contrôlez-vous ?', [
                ['Le conduit, par la trappe de ramonage', true, 'Un bouchon de suie et un nid tombé.'],
                ['Le gicleur seulement', false, 'Il explique la suie, pas le refoulement dans la maison.']]],
            ['Conduit ramoné, chaudière nettoyée et réglée. Quand la remettez-vous en service ?', [
                ['Quand tirage, combustion et CO dans la pièce sont bons', true, 'Moins de 10 ppm après la mise en route. Vous conseillez un détecteur de CO et vous notez tout.'],
                ['Tout de suite, sans mesure', false, 'Seule la mesure prouve que le danger a disparu.']]],
        ], 'Plusieurs personnes avec les mêmes malaises près d\'une chaudière : les gens d\'abord, la panne ensuite.', 'p23'],
    ];
}
