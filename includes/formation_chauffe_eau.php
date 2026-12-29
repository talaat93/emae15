<?php
declare(strict_types=1);
/**
 * Formation « Chauffe-eau électrique » : pièces, quiz, mesures, entretien, exercices.
 * Même format que la chaudière gaz (formation_pieces.php, formation_quiz.php, formation_terrain.php),
 * où ces listes sont ajoutées. Toute clé commence par « ce- » : c'est elle qui range l'élément
 * avec le bon appareil (formation_appareil()).
 * Sources : notice d'un chauffe-eau mural à résistance stéatite (temps de chauffe, vidange, dépannage,
 * entretien) ; NF EN 1487 (groupe de sécurité) ; NF C 15-100 (circuit) ; arrêté du 23 juin 1978
 * modifié, article 36 (températures).
 */
function formation_ce_pieces(): array
{
    return [
        'ce-cuve' => [
            'nom' => 'Cuve', 'role' => 'Elle garde l\'eau chaude sous la pression du réseau, jusqu\'à ce qu\'un robinet s\'ouvre.',
            'ou' => 'Au centre du chauffe-eau, cachée par l\'isolant et l\'habillage en tôle.',
            'voir' => 'Un réservoir en acier émaillé à l\'intérieur. De dehors, on ne voit que l\'habillage : litres, watts et date sont sur la plaque.',
            'panne' => 'Eau rouille qui sort de l\'isolant, flaque même hors chauffe : cuve percée. Elle ne se répare pas, on change l\'appareil.',
            'pannes' => ['p12', 'p18'], 'etiquettes' => ['Cuve', 'Une cuve isolée', 'L\'intérieur de la cuve', 'Chauffe-eau'],
        ],
        'ce-isolant' => [
            'nom' => 'Isolant et habillage', 'role' => 'Il freine la perte de chaleur : l\'eau chauffée la nuit reste chaude le lendemain.',
            'ou' => 'Entre la cuve et la tôle extérieure, tout autour.',
            'voir' => 'Une mousse jaune et dure, collée à la cuve. On la voit autour de la bride, capot retiré.',
            'panne' => 'Mousse mouillée ou tachée de rouille : l\'eau vient de la cuve ou de la bride.',
            'pannes' => ['p18'], 'etiquettes' => ['Isolant (mousse)', 'Isolant', 'Habillage en tôle'],
        ],
        'ce-tubes' => [
            'nom' => 'Entrée d\'eau froide et sortie d\'eau chaude', 'role' => 'L\'eau froide entre en bas par un tube court. L\'eau chaude est prise tout en haut par un tube long.',
            'ou' => 'Sous l\'appareil sur un modèle vertical mural.',
            'voir' => 'Deux filetages avec un repère de couleur : bleu pour l\'eau froide, rouge pour l\'eau chaude.',
            'panne' => 'Traces vertes, blanches ou brunes au raccord. Débit faible en eau chaude seulement : sortie bouchée par le calcaire.',
            'pannes' => ['p19', 'p20'], 'etiquettes' => ['Arrivée d\'eau froide (repère bleu)', 'Sortie d\'eau chaude', 'Le tube chaud'],
        ],
        'ce-resistance' => [
            'nom' => 'Résistance', 'role' => 'Elle transforme l\'électricité en chaleur et chauffe l\'eau.',
            'ou' => 'En bas de la cuve, fixée à la bride, derrière le capot.',
            'voir' => 'Blindée : une épingle en métal au contact de l\'eau. Stéatite : un bâton de céramique au sec, dans un fourreau.',
            'panne' => 'Eau froide alors que la tension arrive : on mesure les ohms. Le différentiel saute : on mesure l\'isolement à la terre.',
            'pannes' => ['p06', 'p07', 'p10'], 'etiquettes' => ['Résistance', 'La résistance', 'Une résistance', 'Croûte sur la résistance', 'Blindée (thermoplongée)', 'Stéatite'],
        ],
        'ce-thermostat' => [
            'nom' => 'Thermostat', 'role' => 'Il coupe la résistance à la température réglée. Sa sécurité coupe tout si l\'eau devient trop chaude.',
            'ou' => 'Sous le capot, contre la bride. Ses sondes sont glissées dans un doigt de gant.',
            'voir' => 'Un boîtier avec un réglage, un bouton rouge de réarmement et deux tiges fines. Électronique : une petite carte et souvent un voyant.',
            'panne' => 'Tension à l\'entrée mais pas à la sortie, eau froide : il est en panne. Bouton rouge sorti : chercher la surchauffe. On ne le ponte jamais.',
            'pannes' => ['p04', 'p05', 'p11', 'p14'], 'etiquettes' => ['Thermostat', 'Le thermostat', 'Sonde du thermostat', 'Sondes, dans leur doigt de gant', 'Réglage de la température', 'Bouton rouge : sécurité à réarmer à la main'],
        ],
        'ce-anode' => [
            'nom' => 'Anode', 'role' => 'Elle se fait ronger à la place de l\'acier de la cuve.',
            'ou' => 'Dans la cuve, vissée sur la bride ou à côté.',
            'voir' => 'Magnésium : un barreau gris, lisse quand il est neuf. Titane : une tige fine reliée à la carte par un fil.',
            'panne' => 'Magnésium réduit au fil central : à changer. Titane : elle ne protège plus si l\'appareil reste longtemps sans courant.',
            'pannes' => ['p18', 'p21'], 'etiquettes' => ['Anode', 'L\'anode', 'Anode neuve', 'Anode usée'],
        ],
        'ce-bride' => [
            'nom' => 'Bride et joint', 'role' => 'Elle ferme la cuve et porte la résistance, l\'anode et le doigt de gant.',
            'ou' => 'En bas de la cuve, derrière le capot.',
            'voir' => 'Un disque en acier tenu par plusieurs écrous, avec un joint en caoutchouc.',
            'panne' => 'Gouttes qui sortent du capot. On change le joint à chaque ouverture et on serre en croix.',
            'pannes' => ['p17'], 'etiquettes' => ['Bride', 'Joint de bride', 'Joint neuf, portées propres'],
        ],
        'ce-groupe' => [
            'nom' => 'Groupe de sécurité', 'role' => 'Il laisse sortir l\'eau si la pression atteint 7 bar. Il bloque aussi le retour d\'eau chaude, coupe l\'eau froide et sert à vider la cuve.',
            'ou' => 'Vissé directement sur l\'entrée d\'eau froide. Aucune vanne ni réducteur entre lui et la cuve.',
            'voir' => 'Un corps en laiton, avec un robinet d\'arrêt, un bouton de soupape souvent rouge et une sortie vers un siphon.',
            'panne' => 'Goutte pendant la chauffe : normal. Coule jour et nuit : pression trop forte ou clapet sale. Ne goutte jamais et bouton bloqué : à changer.',
            'pannes' => ['p15', 'p16'], 'etiquettes' => ['Groupe de sécurité', 'Soupape 7 bar', 'Robinet d\'arrêt', 'Vérifier le groupe'],
        ],
        'ce-siphon' => [
            'nom' => 'Siphon et garde d\'air', 'role' => 'Il emmène l\'eau du groupe vers l\'égout et bloque les odeurs.',
            'ou' => 'Juste sous le groupe de sécurité.',
            'voir' => 'Un petit entonnoir en plastique, puis un tuyau en forme de S. L\'eau tombe dans le vide : c\'est la garde d\'air.',
            'panne' => 'Eau au sol alors que rien ne fuit : siphon bouché ou mal placé. On ne relie jamais le groupe à un tuyau étanche.',
            'pannes' => ['p15'], 'etiquettes' => ['Siphon', 'Garde d\'air', 'Garde d\'air : l\'eau tombe dans le vide', 'Siphon : il reste toujours un peu d\'eau'],
        ],
        'ce-reducteur' => [
            'nom' => 'Réducteur de pression', 'role' => 'Il baisse la pression de toute la maison. Il est nécessaire au-dessus de 5 bar.',
            'ou' => 'Après le compteur d\'eau. Jamais entre le groupe de sécurité et la cuve.',
            'voir' => 'Un corps en laiton avec une cloche et une vis de réglage. Souvent réglé vers 3 bar.',
            'panne' => 'Groupe qui coule sans arrêt et pression au-dessus de 5 bar : réducteur absent, déréglé ou usé.',
            'pannes' => ['p15'], 'etiquettes' => ['Réducteur de pression', 'Réducteur'],
        ],
        'ce-dielectrique' => [
            'nom' => 'Raccord diélectrique', 'role' => 'Il sépare le cuivre du tuyau et l\'acier de la cuve pour éviter la corrosion.',
            'ou' => 'Sur la sortie d\'eau chaude, entre la cuve et le tuyau.',
            'voir' => 'Un raccord en deux parties de métal avec une bague isolante en plastique entre les deux.',
            'panne' => 'Traces vertes ou brunes et goutte au raccord : il manque, ou son étanchéité est à refaire.',
            'pannes' => ['p19'], 'etiquettes' => ['Raccord diélectrique'],
        ],
        'ce-mitigeur' => [
            'nom' => 'Mitigeur thermostatique', 'role' => 'Il mélange l\'eau chaude et l\'eau froide pour donner une température sans danger de brûlure.',
            'ou' => 'À la douche et à la baignoire, ou en sortie de chauffe-eau pour toute la maison.',
            'voir' => 'Un corps avec deux arrivées et une poignée graduée en degrés. Modèle général : un petit corps en laiton à molette.',
            'panne' => 'Eau tiède alors que la cuve est chaude : cartouche usée, ou clapets qui laissent passer l\'eau froide.',
            'pannes' => ['p13'], 'etiquettes' => ['Mitigeur thermostatique', 'Mitigeur'],
        ],
        'ce-contacteur' => [
            'nom' => 'Contacteur jour/nuit', 'role' => 'Il allume le chauffe-eau quand le compteur passe en heures creuses.',
            'ou' => 'Dans le tableau électrique, à côté du disjoncteur du chauffe-eau.',
            'voir' => 'Un module plus large qu\'un disjoncteur, avec un petit levier : Auto, I (marche forcée), 0 (arrêt).',
            'panne' => 'Eau froide en « Auto » et chaude en « I » : bobine ou signal. Il chauffe toute la journée : contacts soudés. Un ronflement annonce sa fin.',
            'pannes' => ['p02', 'p09'], 'etiquettes' => ['Contacteur jour/nuit', 'Contacteur', 'Le contacteur', 'Bobine', 'Bobine du contacteur', 'Contact'],
        ],
        'ce-disjoncteur' => [
            'nom' => 'Disjoncteurs 20 A et 2 A', 'role' => 'Le 20 A protège le câble et la résistance. Le 2 A protège la bobine du contacteur.',
            'ou' => 'Dans le tableau électrique, en général côte à côte.',
            'voir' => 'Deux modules étroits avec une manette. Le calibre est écrit en façade.',
            'panne' => 'Manette baissée : on la relève une seule fois. Elle retombe : il y a un défaut, on cherche.',
            'pannes' => ['p01', 'p03'], 'etiquettes' => ['Disjoncteur 20 A', 'Disjoncteur 2 A', 'La puissance', 'La commande'],
        ],
        'ce-differentiel' => [
            'nom' => 'Interrupteur différentiel 30 mA', 'role' => 'Il coupe le courant dès qu\'une petite partie fuit vers la terre. Il protège les personnes.',
            'ou' => 'En tête d\'une rangée du tableau électrique.',
            'voir' => 'Un module large, marqué 30 mA, avec un bouton « Test » ou « T ».',
            'panne' => 'Il saute quand le chauffe-eau démarre : résistance à la terre ou eau sur les fils.',
            'pannes' => ['p07'], 'etiquettes' => ['Différentiel 30 mA', 'Interrupteur différentiel'],
        ],
        'ce-bornier' => [
            'nom' => 'Bornier et terre', 'role' => 'Il relie le câble de la maison au thermostat. La terre protège des chocs électriques.',
            'ou' => 'Sous le capot, sur le thermostat ou juste à côté.',
            'voir' => 'Des vis en ligne : phase, neutre (fil bleu) et terre (fil vert et jaune).',
            'panne' => 'Plastique fondu, fil noirci, odeur de brûlé : vis desserrée. La borne se change, elle ne se resserre pas.',
            'pannes' => ['p08'], 'etiquettes' => ['Bornes', 'Bornier', 'Terre', 'Le thermostat et les bornes'],
        ],
        'ce-compteur' => [
            'nom' => 'Compteur électrique', 'role' => 'Il compte l\'énergie et donne le signal des heures creuses au contacteur.',
            'ou' => 'Près du tableau électrique, ou dans un coffret dehors.',
            'voir' => 'Le Linky est vert clair, avec un écran et deux boutons. Un petit contact à deux fils sert aux heures creuses.',
            'panne' => 'Pas de signal en heures creuses : le chauffe-eau ne démarre qu\'en marche forcée. Le compteur appartient au réseau, on ne l\'ouvre pas.',
            'pannes' => ['p03'], 'etiquettes' => ['Compteur électrique', 'Compteur', 'Contact du compteur', 'Le compteur'],
        ],
        'ce-compteur-eau' => [
            'nom' => 'Compteur d\'eau', 'role' => 'Il mesure l\'eau consommée. Le robinet général est juste à côté.',
            'ou' => 'À l\'entrée du logement, dans une gaine ou dans un regard dehors.',
            'voir' => 'Un cadran avec des chiffres noirs pour les mètres cubes et des chiffres rouges pour les litres.',
            'panne' => 'Il tourne alors que tous les robinets sont fermés : il y a une fuite, ou un groupe de sécurité qui coule.',
            'pannes' => ['p15'], 'etiquettes' => ['Compteur d\'eau'],
        ],
    ];
}

function formation_ce_quiz(): array
{
    return [
        'ce-lecon1' => ['Chauffe-eau, leçon 1', [
            ['Par où entre l\'eau froide dans la cuve ?', ['Par le bas', 'Par le haut', 'Par le milieu'], 'L\'eau froide reste en bas et pousse l\'eau chaude vers le haut, sans la mélanger.'],
            ['Où l\'eau chaude est-elle prise ?', ['Tout en haut de la cuve', 'Au fond de la cuve', 'Contre la résistance'], 'Un long tube va chercher l\'eau en haut, là où elle est la plus chaude.'],
            ['Pourquoi la résistance est-elle placée en bas ?', ['Parce que l\'eau chaude monte : toute la cuve est chauffée', 'Pour être plus près du sol', 'Pour ne jamais s\'entartrer'], 'Placée en haut, elle ne chaufferait que l\'eau située au-dessus d\'elle.'],
            ['Qu\'est-ce qui pousse l\'eau chaude jusqu\'à la douche ?', ['La pression du réseau d\'eau froide', 'Une pompe dans le chauffe-eau', 'La vapeur'], 'Il n\'y a pas de pompe : l\'eau froide qui entre pousse l\'eau chaude dehors.'],
            ['À quelle température règle-t-on la cuve ?', ['Entre 55 et 60 °C', 'À 38 °C, comme la douche', 'À 80 °C, pour avoir plus d\'eau'], 'En dessous, les bactéries se développent mieux. Au-dessus, le calcaire se dépose plus vite et le risque de brûlure augmente.'],
            ['Un client a vidé sa cuve de 200 litres en prenant plusieurs douches. Au bout d\'une heure, l\'eau est encore froide. Que lui dites-vous ?', ['C\'est normal : il faut plusieurs heures de chauffe', 'La résistance est coupée', 'Le groupe de sécurité est bloqué'], 'Avec 2 400 W, il faut environ 5 h 30 pour passer de 15 à 65 °C.'],
            ['Que se passe-t-il si l\'on met sous tension une cuve vide ?', ['La résistance peut griller en quelques instants', 'Rien, elle chauffe l\'air', 'Le disjoncteur empêche le démarrage'], 'C\'est l\'eau qui refroidit la résistance. On remplit toujours avant de remettre le courant.'],
        ]],
        'ce-lecon2' => ['Chauffe-eau, leçon 2', [
            ['Le groupe de sécurité goutte pendant la chauffe. Que faites-vous ?', ['Rien : il évacue l\'eau en trop', 'Je bouche la sortie', 'Je remplace la cuve'], 'L\'eau chauffée prend plus de place : environ 4 litres de plus pour une cuve de 200 litres.'],
            ['À quelle pression s\'ouvre sa soupape ?', ['7 bar', '3 bar', '1,5 bar'], 'Le groupe de sécurité est taré à 7 bar. Les 3 bar concernent la soupape du chauffage.'],
            ['Où visse-t-on le groupe de sécurité ?', ['Directement sur l\'entrée d\'eau froide de la cuve', 'Sur la sortie d\'eau chaude', 'Après une vanne d\'arrêt, pour pouvoir le changer'], 'Aucun organe ne doit pouvoir isoler la cuve de sa sécurité.'],
            ['La pression est de 6 bar dans la maison. Que proposez-vous ?', ['Un réducteur de pression après le compteur', 'Un réducteur entre le groupe et la cuve', 'Un groupe plus dur'], 'Au-dessus de 5 bar, un réducteur est nécessaire. Il protège toute la maison.'],
            ['À quoi sert le raccord diélectrique ?', ['À séparer le cuivre et l\'acier pour éviter la corrosion', 'À couper le courant', 'À réduire la pression'], 'Deux métaux différents dans l\'eau forment une petite pile qui ronge l\'acier.'],
            ['L\'anode en magnésium est réduite à un fil. Que faites-vous ?', ['Je la remplace', 'Je la laisse : elle a bien travaillé', 'Je la nettoie à la brosse'], 'Quand elle n\'existe plus, c\'est la cuve qui rouille.'],
            ['Quelle est la température maximale de l\'eau à la douche ?', ['50 °C', '60 °C', '70 °C'], 'Dans les pièces de toilette, l\'arrêté du 23 juin 1978 modifié fixe 50 °C aux points de puisage.'],
        ]],
        'ce-lecon3' => ['Chauffe-eau, leçon 3', [
            ['Quel circuit alimente un chauffe-eau ?', ['Un circuit réservé : 2,5 mm² au moins et disjoncteur 20 A', 'Une prise de la salle de bain', 'Le circuit des lampes'], 'Il a son propre circuit, avec la terre et une protection différentielle 30 mA. Pas de prise de courant.'],
            ['Que protège le disjoncteur 2 A ?', ['La bobine du contacteur', 'La résistance', 'Toute la maison'], 'Le 2 A est sur la commande, le 20 A sur la puissance.'],
            ['Que fait le contacteur quand sa bobine est alimentée ?', ['Il ferme le contact et la résistance est alimentée', 'Il coupe le chauffe-eau', 'Il règle la température'], 'Un petit courant commande un gros courant. La température, c\'est le thermostat.'],
            ['L\'eau chauffe en marche forcée, mais pas en « Auto ». Où cherchez-vous ?', ['Du côté de la commande : 2 A, signal, bobine', 'Du côté de la résistance', 'Du côté de l\'anode'], 'En marche forcée, la résistance chauffe : elle est donc bonne.'],
            ['Une résistance de 2 400 W en 230 V : quelle valeur lisez-vous ?', ['Environ 22 Ω', 'Environ 2 400 Ω', '0 Ω'], '230 × 230 ÷ 2 400 = 22 Ω. À 0 Ω elle est en court-circuit, à l\'infini elle est coupée.'],
            ['Le bouton rouge du thermostat est sorti. Que faites-vous après l\'avoir réarmé ?', ['Je cherche pourquoi l\'eau a trop chauffé', 'Je le ponte pour éviter le retour de la panne', 'Je pars tout de suite'], 'Calcaire, borne desserrée ou thermostat usé : sans la cause, la sécurité sautera encore.'],
            ['Pour ouvrir le capot, suffit-il de mettre le contacteur sur « 0 » ?', ['Non : je coupe les deux disjoncteurs, je condamne et je vérifie', 'Oui, le « 0 » coupe tout', 'Oui, si le client surveille le tableau'], 'Le contacteur est un organe de commande. Il ne met pas l\'installation en sécurité.'],
            ['Quelle différence y a-t-il entre une résistance blindée et une stéatite ?', ['La blindée est dans l\'eau, la stéatite est au sec dans un fourreau', 'La blindée est en 12 V', 'La stéatite ne s\'use jamais'], 'La stéatite se change souvent sans vider la cuve. La blindée demande une vidange.'],
        ]],
        'ce-cours' => ['Chauffe-eau, cours complet', [
            ['Dans quel ordre l\'eau rencontre-t-elle les organes ?', ['Compteur, réducteur, groupe de sécurité, cuve', 'Compteur, groupe de sécurité, réducteur, cuve', 'Groupe de sécurité, compteur, cuve, réducteur'], 'Rien ne se place entre le groupe et la cuve.'],
            ['Un mur en plaque de plâtre doit porter un chauffe-eau de 150 litres. Que prévoyez-vous ?', ['Un trépied sous l\'appareil', 'Des chevilles plus longues', 'Un joint neuf'], 'Plein, il pèse plus de 150 kg. Si le mur ne porte pas, le trépied est obligatoire.'],
            ['Quelle étape vient juste avant de remettre le courant ?', ['Remplir la cuve, robinet d\'eau chaude ouvert', 'Remettre le contacteur sur « Auto »', 'Fermer le groupe de sécurité'], 'L\'eau doit couler sans air au robinet : la cuve est alors pleine.'],
            ['Le client dit « ça coule sous le ballon ». Quelle est la première question ?', ['D\'où vient exactement l\'eau ?', 'Quel est votre contrat d\'électricité ?', 'Combien de watts ?'], 'Groupe, joint, raccord ou cuve : la réponse change tout, du réglage au remplacement.'],
            ['Un appareil est marqué 400 V triphasé. Que faites-vous ?', ['Je suis le schéma de sa notice avant tout branchement', 'Je le branche comme un 230 V', 'Je coupe un fil'], 'Certains modèles peuvent passer en monophasé, mais seulement selon la notice.'],
            ['Où mesure-t-on la tension pour savoir si le courant arrive ?', ['À l\'entrée du thermostat', 'Sur le groupe de sécurité', 'Au robinet'], '230 V à l\'entrée du thermostat : le tableau et le contacteur font leur travail.'],
        ]],
        'ce-entretien' => ['Entretien du chauffe-eau', [
            ['Tous les combien ouvre-t-on la cuve, en général ?', ['Tous les 2 à 3 ans, plus souvent si l\'eau est très calcaire', 'Tous les mois', 'Jamais, elle est émaillée'], 'La notice et la dureté de l\'eau fixent le rythme.'],
            ['La vidange ne coule pas, groupe ouvert. Que manque-t-il ?', ['L\'entrée d\'air : j\'ouvre un robinet d\'eau chaude', 'La pression du réseau : je rouvre l\'eau froide', 'Du courant'], 'Sans air qui entre par le haut, l\'eau ne descend pas.'],
            ['Avec quoi grattez-vous le calcaire ?', ['Un outil en bois ou en plastique', 'Un tournevis', 'Un marteau et un burin'], 'Un éclat dans l\'émail devient un point de rouille.'],
            ['Peut-on remonter l\'ancien joint de bride ?', ['Non, on met un joint neuf à chaque ouverture', 'Oui, s\'il paraît propre', 'Oui, avec de la pâte'], 'Un joint déjà écrasé ne reprend pas sa forme.'],
            ['Comment serre-t-on les écrous de la bride ?', ['En croix, au couple de la notice', 'L\'un après l\'autre, à fond', 'À la pince, le plus fort possible'], 'Le serrage en croix écrase le joint de façon régulière.'],
            ['Que demandez-vous au client de faire chaque mois ?', ['Manœuvrer la soupape du groupe de sécurité', 'Vider la cuve', 'Changer l\'anode'], 'La manœuvre évite que le calcaire ne bloque la soupape.'],
            ['Vous avez fini. Où laissez-vous le contacteur ?', ['Sur « Auto »', 'Sur « I »', 'Sur « 0 »'], 'Sur « 0 », le client n\'aura plus d\'eau chaude. Certains modèles restent en « I » et chauffent alors en heures pleines.'],
        ]],
        'ce-pannes' => ['Pannes du chauffe-eau', [
            ['Pas d\'eau chaude. Quel est le premier test au tableau ?', ['La marche forcée du contacteur', 'Le bouton « Test » du différentiel', 'Couper le compteur'], 'Il chauffe : on cherche la commande. Il ne chauffe pas : on cherche le 20 A, le thermostat ou la résistance.'],
            ['Le différentiel saute chaque nuit vers la même heure. Que suspectez-vous ?', ['La résistance du chauffe-eau, à la terre', 'Le réfrigérateur', 'Le groupe de sécurité'], 'Le chauffe-eau démarre en heures creuses. Une résistance percée laisse fuir le courant vers la terre.'],
            ['230 V à l\'entrée du thermostat, 0 V à la sortie, eau froide, sécurité réarmée. Conclusion ?', ['Le thermostat est en panne', 'La résistance est coupée', 'Le contacteur est collé'], 'Eau froide, il doit laisser passer le courant.'],
            ['Le multimètre affiche « OL » sur la résistance débranchée. Conclusion ?', ['Elle est coupée', 'Elle est bonne', 'Elle est entartrée'], '« OL » veut dire infini : le courant ne passe plus.'],
            ['L\'eau est tiède partout. Vous fermez l\'eau froide du chauffe-eau et un robinet chaud coule encore. Conclusion ?', ['Un mitigeur laisse passer l\'eau froide', 'La cuve est percée', 'Le thermostat est réglé trop haut'], 'L\'eau ne peut venir que du réseau froid, à travers un mitigeur.'],
            ['Eau brûlante et vapeur au robinet. Quel est votre premier geste ?', ['Je coupe le disjoncteur 20 A', 'J\'ouvre la bride', 'Je baisse le thermostat sous tension'], 'On arrête la chauffe, puis on laisse refroidir avant de toucher à quoi que ce soit.'],
            ['Eau rouille qui sort de la mousse isolante. Que proposez-vous ?', ['Le remplacement du chauffe-eau', 'Une soudure', 'Un détartrage'], 'Une cuve percée est sous pression : aucune réparation ne tient.'],
            ['Une borne a fondu. Que faites-vous ?', ['Je change la pièce brûlée et je recoupe le fil au propre', 'Je resserre la vis', 'Je mets un disjoncteur plus fort'], 'Une borne qui a chauffé garde un mauvais contact. Le calibre du disjoncteur, lui, protège le câble.'],
        ]],
    ];
}

/** Mesures : même ordre que formation_mesures(). */
function formation_ce_mesures(): array
{
    return [
        'ce-tension' => ['Vérifier que le courant arrive au chauffe-eau', 'Technicien habilité électrique',
            'Un appareil de mesure adapté au 230 V et en bon état, avec ses pointes protégées.',
            'Ouvrir le capot courant coupé et vérifié. Dégager les fils, écarter l\'eau, puis remettre le courant en marche forcée.',
            ['Régler l\'appareil sur tension alternative (V~) et le contrôler sur une prise qui fonctionne.', 'Mesurer à l\'entrée du thermostat, entre phase et neutre.', 'Mesurer à sa sortie, vers la résistance.', 'Recontrôler l\'appareil sur la prise, puis couper et condamner avant de toucher un fil.'],
            'Environ 230 V à l\'entrée et à la sortie, eau froide : le thermostat laisse passer. Rien à l\'entrée : remonter vers le contacteur et le disjoncteur.',
            'Eau déjà chaude, 0 V à la sortie est normal. Un modèle triphasé se mesure autrement : suivre sa notice.',
            'Le contacteur en marche forcée, la position des pointes, puis l\'écran à l\'entrée et à la sortie.'],
        'ce-ohms' => ['Mesurer la résistance', 'Technicien habilité électrique, courant coupé',
            'Un multimètre réglé sur ohms (Ω).',
            'Couper le 20 A et le 2 A, condamner, vérifier l\'absence de tension. Débrancher les deux fils de la résistance.',
            ['Lire la puissance sur la plaque de l\'appareil.', 'Toucher les deux pointes ensemble : l\'écran doit indiquer presque 0.', 'Placer une pointe sur chaque borne de la résistance.', 'Comparer au calcul : 230 × 230 ÷ puissance.'],
            '1 200 W : 44 Ω. 1 800 W : 29 Ω. 2 400 W : 22 Ω. 3 000 W : 18 Ω. Infini ou « OL » : coupée. Proche de 0 : court-circuit.',
            'Fils non débranchés : on mesure aussi le reste du circuit et la valeur est fausse. Ces valeurs valent pour une résistance en 230 V.',
            'La plaque, les deux fils retirés, les pointes sur les bornes et l\'écran.'],
        'ce-isolement' => ['Contrôler l\'isolement à la terre', 'Technicien habilité électrique, courant coupé',
            'Un contrôleur d\'isolement. À défaut, un multimètre donne un premier avis.',
            'Même mise en sécurité que pour les ohms. Résistance débranchée, bornes sèches.',
            ['Placer une pointe sur une borne de la résistance.', 'Placer l\'autre sur la terre de la bride ou de la cuve.', 'Lire la valeur, puis recommencer sur l\'autre borne.', 'Sécher et mesurer à nouveau si le résultat est douteux.'],
            'Valeur très élevée, en mégohms (MΩ) : bonne. Quelques kilohms ou presque 0 : la résistance est à la terre, on la change.',
            'Le multimètre mesure sous une petite tension : il peut laisser passer un défaut qui n\'apparaît qu\'en 230 V. Avec un contrôleur d\'isolement, débrancher d\'abord toute carte électronique.',
            'Le point de terre choisi, la pointe sur la borne et l\'écran.'],
        'ce-temperature' => ['Mesurer la température de l\'eau chaude', 'Tout technicien formé',
            'Un thermomètre à sonde.',
            'Fermer tous les autres robinets. Choisir un robinet sans mitigeur thermostatique, le plus proche du chauffe-eau.',
            ['Ouvrir l\'eau chaude seule et laisser couler environ une minute.', 'Placer la sonde dans le jet, sans mettre la main.', 'Attendre que la valeur se stabilise.', 'Comparer au réglage du thermostat, après une nuit complète de chauffe.'],
            'Entre 55 et 60 °C près de la cuve. Moins de 50 °C après une nuit : réglage, calcaire ou mélange. Plus de 70 °C : couper l\'appareil.',
            'À 60 °C, l\'eau brûle en quelques secondes. À la douche et au lavabo, la limite est de 50 °C.',
            'Le jet, la sonde dedans et l\'écran stabilisé.'],
        'ce-pression' => ['Mesurer la pression du réseau d\'eau', 'Tout technicien formé',
            'Un manomètre d\'eau à visser sur un robinet, si possible avec une aiguille qui garde le maximum.',
            'Choisir un robinet d\'eau froide fileté. Fermer tous les autres.',
            ['Visser le manomètre et ouvrir le robinet doucement.', 'Lire la pression quand plus personne ne tire d\'eau.', 'Ouvrir un autre robinet et relire : la baisse montre le débit disponible.', 'Laisser en place une nuit si le groupe coule sans raison le jour.'],
            'Autour de 3 bar : idéal. Au-dessus de 5 bar : réducteur après le compteur.',
            'La pression monte souvent la nuit : une mesure en pleine journée peut rassurer à tort.',
            'Le manomètre vissé, l\'aiguille au repos, puis avec un robinet ouvert.'],
    ];
}

/** Liste à cocher de l'entretien d'un chauffe-eau électrique. */
function formation_ce_entretien(): array
{
    return [
        'Observer' => [
            ['Demander au client : bruit, eau tiède, courant qui saute, fuite', ''],
            ['Noter marque, litres, puissance et année', 'Sur la plaque de l\'appareil.'],
            ['Mesurer la température au robinet', 'Elle servira de comparaison à la fin.'],
            ['Regarder raccords, groupe, siphon et dessous de la cuve', 'Cuve qui suinte : arrêter là et proposer le remplacement.'],
        ],
        'Mettre en sécurité' => [
            ['Couper le disjoncteur 20 A et le 2 A', 'Le contacteur sur « 0 » ne suffit pas.'],
            ['Condamner, puis vérifier l\'absence de tension', 'VAT contrôlé avant et après.'],
            ['Photographier le câblage', ''],
        ],
        'Vider et ouvrir' => [
            ['Fermer l\'eau froide au groupe de sécurité', ''],
            ['Ouvrir la vidange et un robinet d\'eau chaude', 'Eau brûlante : surveiller l\'évacuation.'],
            ['Débrancher, sortir le thermostat et déposer la bride', 'Écrous desserrés en croix.'],
        ],
        'Nettoyer et contrôler' => [
            ['Retirer le calcaire de la cuve', 'Bois ou plastique, jamais de métal.'],
            ['Nettoyer la résistance ou son fourreau', ''],
            ['Contrôler l\'anode, la changer si besoin', 'Titane : contrôler son fil.'],
            ['Mesurer la résistance et son isolement', 'Comparer à la puissance de la plaque.'],
            ['Contrôler les bornes, le câble et la terre', 'Aucune trace de chauffe.'],
        ],
        'Remonter et remettre en service' => [
            ['Poser un joint de bride neuf et serrer en croix', 'Au couple de la notice.'],
            ['Remplir, robinet d\'eau chaude ouvert, jusqu\'à un jet sans air', 'Avant de remettre le courant.'],
            ['Contrôler l\'étanchéité : bride, raccords, groupe', ''],
            ['Rebrancher, régler le thermostat et refermer le capot', 'Entre 55 et 60 °C.'],
            ['Remettre le courant et essayer en marche forcée', ''],
            ['Manœuvrer le groupe de sécurité', 'L\'eau doit s\'écouler dans le siphon, puis s\'arrêter.'],
        ],
        'Avant de partir' => [
            ['Remettre le contacteur sur « Auto »', ''],
            ['Contrôler une dernière fois la bride', ''],
            ['Expliquer au client la goutte normale et la manœuvre mensuelle', 'Prévenir que l\'eau sera chaude dans quelques heures.'],
        ],
    ];
}

function formation_ce_exercices(): array
{
    return [
        'ce-froid' => ['« Je n\'ai plus une goutte d\'eau chaude »', 'Monsieur Bernard vous appelle à 7 heures. L\'eau est froide partout. Les lampes et les prises marchent.', [
            ['Que regardez-vous en premier ?', [
                ['Au tableau : disjoncteurs 20 A et 2 A, position du contacteur', true, 'Les deux disjoncteurs sont levés. Le contacteur est sur « Auto ».'],
                ['Je vide la cuve pour voir la résistance', false, 'Une heure de travail avant le moindre contrôle : beaucoup trop tôt.'],
                ['Je change le groupe de sécurité', false, 'Il protège de la pression. Il ne chauffe pas l\'eau.']]],
            ['Quel essai faites-vous sur le contacteur ?', [
                ['La marche forcée', true, 'On entend un « clac ». Pourtant, le compteur n\'accélère pas : rien ne chauffe.'],
                ['Je le mets sur « 0 »', false, 'Vous l\'arrêtez : vous n\'apprenez rien.']]],
            ['Le contacteur se ferme, mais rien ne chauffe. Où mesurez-vous ?', [
                ['À l\'entrée puis à la sortie du thermostat', true, 'Habilité et équipé, vous lisez 230 V à l\'entrée et 230 V à la sortie.'],
                ['Sur les tuyaux', false, 'Un tuyau ne dit pas si le courant arrive.'],
                ['Je remplace le compteur', false, 'Il appartient au réseau, et le contacteur est bien alimenté.']]],
            ['Le courant arrive à la résistance. Que faites-vous ?', [
                ['Je coupe, je vérifie, je débranche ses fils et je mesure les ohms', true, 'L\'appareil affiche « OL » : la résistance est coupée.'],
                ['Je mesure les ohms sous tension', false, 'Dangereux pour vous et pour l\'appareil. Les ohms se mesurent toujours courant coupé.']]],
            ['Nouvelle résistance en place, joint neuf. Que faites-vous avant de remettre le courant ?', [
                ['Je remplis la cuve, robinet d\'eau chaude ouvert, jusqu\'à un jet sans air', true, 'La cuve est pleine. Vous remettez le courant : le compteur accélère.'],
                ['Je remets le courant pour gagner du temps', false, 'Sans eau, la résistance neuve grille en quelques instants.']]],
        ], 'On suit le courant dans l\'ordre : disjoncteur, contacteur, thermostat, résistance. La panne est entre le dernier point bon et le premier mauvais.', 'p06'],
        'ce-nuit' => ['« Tout saute la nuit »', 'Chez Madame Roux, le différentiel coupe toutes les nuits vers 23 h 30. Le matin, elle le relève et il tient toute la journée.', [
            ['Qu\'est-ce qui démarre à cette heure-là ?', [
                ['Le chauffe-eau, avec les heures creuses', true, 'Le contrat indique des heures creuses à partir de 23 h 30.'],
                ['Le réfrigérateur', false, 'Il démarre plusieurs fois par jour, pas seulement la nuit.'],
                ['Les lampes', false, 'Elles servent aussi le soir, sans que cela saute.']]],
            ['Comment le prouver simplement ?', [
                ['Je passe le contacteur en marche forcée devant le client', true, 'Le différentiel saute aussitôt. Le défaut est sur ce circuit.'],
                ['Je remplace le différentiel', false, 'Il a peut-être raison de couper. Changer la protection ne répare pas le défaut.']]],
            ['Que mesurez-vous sur la résistance débranchée ?', [
                ['L\'isolement entre une borne et la terre', true, 'Presque 0 : la résistance est percée et touche l\'eau.'],
                ['La température de l\'eau', false, 'Elle ne dit rien d\'une fuite de courant.'],
                ['La pression du réseau', false, 'Aucun lien avec le différentiel.']]],
            ['La cliente veut de l\'eau chaude ce soir et vous n\'avez pas la pièce. Que faites-vous ?', [
                ['Je laisse le chauffe-eau coupé et je reviens avec la résistance', true, 'La maison garde son courant et ses protections. L\'eau chaude attendra une journée.'],
                ['Je débranche la terre pour que cela tienne', false, 'Interdit : la cuve et les robinets pourraient se trouver sous tension.'],
                ['Je mets le circuit hors du différentiel', false, 'Vous supprimez la protection des personnes, dans une pièce d\'eau.']]],
        ], 'Une panne à heure fixe : cherchez ce qui démarre à cette heure. Une protection qui coupe fait son travail.', 'p07'],
        'ce-tiede' => ['« L\'eau est juste tiède »', 'Chez Monsieur Haddad, toute la maison a de l\'eau tiède depuis la pose d\'une nouvelle douche. Le chauffe-eau a trois ans.', [
            ['Que touchez-vous, avec prudence ?', [
                ['Le tuyau de sortie d\'eau chaude, juste sous la cuve', true, 'Il est brûlant : la cuve produit bien de l\'eau chaude.'],
                ['Les fils du thermostat', false, 'Jamais. Et rien ne dit que la panne est électrique.']]],
            ['La cuve est chaude, les robinets sont tièdes. Que supposez-vous ?', [
                ['De l\'eau froide se mélange quelque part', true, 'Le lieu le plus probable est un mitigeur.'],
                ['La résistance est entartrée', false, 'Alors l\'eau serait tiède dès la sortie de la cuve.'],
                ['La cuve est trop petite', false, 'L\'eau serait bien chaude au début, puis froide.']]],
            ['Comment le vérifier ?', [
                ['Je ferme l\'arrivée d\'eau froide du chauffe-eau et j\'ouvre un robinet chaud', true, 'L\'eau coule encore. Elle ne peut venir que du réseau froid.'],
                ['Je règle le thermostat au maximum', false, 'Vous augmentez le risque de brûlure sans supprimer le mélange.']]],
            ['Comment trouver le coupable ?', [
                ['J\'isole les mitigeurs un par un, en commençant par la nouvelle douche', true, 'Mitigeur de la douche isolé : l\'écoulement s\'arrête. Un clapet manquait au montage.'],
                ['Je change tous les mitigeurs', false, 'Cher et inutile : un essai de cinq minutes désigne le bon.']]],
        ], '« Depuis quand ? » est la question la plus rentable : ici, la nouvelle douche donnait déjà la réponse.', 'p13'],
        'ce-fuite' => ['« Il y a de l\'eau sous mon ballon »', 'Madame Costa trouve une petite flaque chaque matin sous son chauffe-eau. Dans la journée, tout est sec.', [
            ['Que demandez-vous d\'abord ?', [
                ['À quel moment et à quel endroit l\'eau apparaît', true, 'Seulement la nuit, sous le groupe de sécurité.'],
                ['L\'âge du compteur', false, 'Cela ne vous aide pas à trouver la fuite.']]],
            ['L\'eau n\'apparaît que pendant la chauffe. Que pensez-vous ?', [
                ['Le groupe évacue l\'eau de dilatation : c\'est normal', true, 'Il fait son travail. Reste à savoir pourquoi l\'eau arrive au sol.'],
                ['La cuve est percée', false, 'Elle coulerait aussi le jour.'],
                ['Il faut boucher le groupe', false, 'Jamais : la cuve pourrait éclater.']]],
            ['Pourquoi l\'eau tombe-t-elle par terre ?', [
                ['Je regarde le siphon et son tuyau', true, 'L\'entonnoir s\'est décroché : l\'eau tombe à côté.'],
                ['Je change la résistance', false, 'Elle n\'a aucun lien avec cette eau.']]],
            ['Siphon remis en place. Quel contrôle ajoutez-vous ?', [
                ['La pression du réseau, et la manœuvre du groupe', true, '3 bar, la soupape tourne bien et l\'eau part à l\'égout. Vous expliquez la goutte normale à la cliente.'],
                ['Aucun, c\'est réparé', false, 'Avec une pression trop forte, le groupe coulerait beaucoup plus que nécessaire.']]],
        ], 'Avant de réparer une fuite, trouvez d\'où vient l\'eau et quand elle coule. Une goutte pendant la chauffe est normale.', 'p15'],
        'ce-brulante' => ['« L\'eau me brûle »', 'Monsieur Nguyen s\'est presque brûlé sous la douche. De la vapeur sort du robinet et le groupe de sécurité crache de l\'eau très chaude.', [
            ['Quel est votre premier geste ?', [
                ['Je fais couper le disjoncteur 20 A tout de suite, par téléphone', true, 'La chauffe s\'arrête avant même votre arrivée. Vous lui demandez de ne plus utiliser l\'eau chaude.'],
                ['Je lui dis de baisser le thermostat lui-même', false, 'Il devrait ouvrir le capot, avec du 230 V à côté des doigts.'],
                ['Je lui propose un rendez-vous dans la semaine', false, 'L\'eau continue de chauffer. Il y a un risque de brûlure et de surpression.']]],
            ['Sur place, l\'eau est à 85 °C. Que contrôlez-vous, courant coupé et vérifié ?', [
                ['Le câblage entre le thermostat et la résistance', true, 'Un fil relie directement l\'arrivée à la résistance : quelqu\'un a ponté le thermostat.'],
                ['La couleur du capot', false, 'Aucun intérêt ici.']]],
            ['Le client explique : « le thermostat sautait tout le temps ». Que faites-vous ?', [
                ['Je retire le pontage, je change le thermostat et je cherche la surchauffe', true, 'La résistance est couverte de calcaire : c\'est elle qui faisait sauter la sécurité.'],
                ['Je laisse le pontage, l\'eau est chaude', false, 'Sans sécurité, il ne reste que le groupe pour éviter l\'explosion de la cuve.']]],
            ['Cuve détartrée, thermostat neuf. Que vérifiez-vous avant de partir ?', [
                ['Qu\'il coupe bien à la température réglée', true, 'Réglé à 60 °C. Vous contrôlez la coupure, ou vous revenez le faire après la première chauffe complète.'],
                ['Que l\'eau est très chaude', false, 'C\'est justement ce qu\'il faut éviter.']]],
        ], 'Une sécurité qui saute souvent signale un problème. La supprimer ne supprime que l\'alerte.', 'p14'],
    ];
}
