<?php
declare(strict_types=1);
/**
 * Référentiel complet (livraison 26) : choix en cascade famille → type d'appareil → marque →
 * modèle → types de panne, et intitulés précis par famille.
 *
 * Ajouté UNE fois à preset_items (migration v15.81) : seuls les éléments absents sont ajoutés,
 * rien n'est supprimé ni remplacé (les ajouts et suppressions du dispatcher sont conservés).
 * Ensuite, tout se modifie dans « Listes prédéfinies ».
 *
 * Marques et modèles : gammes commerciales des fabricants vendues en France. Règle : seuls les
 * modèles certains sont listés ; sinon la marque seule (le modèle reste à écrire). Les libellés
 * de type reprennent ceux de la liste de départ (« Chaudière gaz »…) pour garder les marques déjà
 * enregistrées.
 *
 * Clés de métier : celles de intervention_category_config().
 */
return [
    // Familles d'appareils, puis types d'appareil, par métier.
    'familles' => [
        'chauffage' => [
            'Chaudière'                        => ['Chaudière gaz', 'Chaudière fioul', 'Chaudière à granulés / bois', 'Chaudière électrique'],
            'Pompe à chaleur'                  => ['Pompe à chaleur air/eau', 'Pompe à chaleur eau/eau (géothermie)', 'Pompe à chaleur hybride', 'Climatisation / PAC air-air'],
            'Poêle et insert'                  => ['Poêle à granulés', 'Poêle à bois / insert'],
            'Radiateurs et plancher chauffant' => ['Radiateur à eau', 'Radiateur électrique', 'Sèche-serviettes', 'Plancher chauffant'],
            'Régulation'                       => ['Thermostat', 'Robinet thermostatique'],
        ],
        'plomberie' => [
            'Chauffe-eau'          => ['Chauffe-eau électrique', 'Chauffe-eau thermodynamique', 'Chauffe-bain gaz', 'Chauffe-eau solaire'],
            'Sanitaires'           => ['WC et mécanisme de chasse', 'Broyeur WC', 'Douche / baignoire', 'Lavabo / évier'],
            'Robinetterie'         => ['Robinetterie'],
            'Réseau d\'eau'        => ['Canalisation / tuyauterie', 'Compteur et vanne d\'arrêt', 'Réducteur de pression', 'Pompe de relevage'],
            'Traitement de l\'eau' => ['Adoucisseur', 'Filtre / osmoseur'],
        ],
        'electricite' => [
            'Tableau électrique'           => ['Tableau électrique'],
            'Prises et éclairage'          => ['Prises et interrupteurs', 'Éclairage'],
            'Motorisation'                 => ['Volet roulant électrique', 'Portail motorisé', 'Porte de garage motorisée'],
            'Contrôle d\'accès'            => ['Interphone / visiophone'],
            'Chauffage électrique'         => ['Radiateur électrique', 'Sèche-serviettes'],
            'Ventilation'                  => ['VMC'],
            'Recharge véhicule électrique' => ['Borne de recharge'],
        ],
        'climatisation' => [
            'Climatisation'   => ['Climatisation / PAC air-air', 'Climatisation gainable', 'Climatisation cassette', 'Climatiseur mobile'],
            'Pompe à chaleur' => ['Pompe à chaleur air/eau'],
            'Ventilation'     => ['VMC'],
        ],
        'debouchage' => [
            'Intérieur'           => ['WC', 'Évier / lavabo', 'Douche / baignoire'],
            'Extérieur et réseau' => ['Canalisation extérieure / regard', 'Colonne d\'évacuation', 'Fosse septique / micro-station'],
        ],
        'ascenseur' => [
            'Ascenseur' => ['Ascenseur électrique', 'Ascenseur hydraulique', 'Monte-charge', 'Plateforme élévatrice'],
        ],
    ],

    // Marques par type d'appareil, avec les modèles (gammes) certains. Complète la liste de départ.
    'marques' => [
        'Chaudière gaz' => [
            'Saunier Duval' => ['ThemaPlus Condens', 'Thema Condens', 'ThemaFast Condens', 'Isotwin Condens', 'SemiaCondens'],
            'Frisquet'      => ['Hydroconfort Évolution', 'Prestige Condensation', 'Hydromotrix Évolution'],
            'ELM Leblanc'   => ['Mégalis Condens', 'Égalis', 'Acléis'],
            'Chaffoteaux'   => ['Pigma Ultra', 'Talia Green', 'Serelia', 'Inoa Green'],
            'De Dietrich'   => ['Naneo', 'MCR3', 'Vivadens', 'Innovens', 'Evodens'],
            'Viessmann'     => ['Vitodens 050-W', 'Vitodens 100-W', 'Vitodens 111-W', 'Vitodens 200-W', 'Vitodens 222-F'],
            'Vaillant'      => ['ecoTEC plus', 'ecoTEC pure', 'ecoTEC exclusive', 'ecoTEC pro'],
            'Atlantic'      => ['Naema 2', 'Idra Condens'],
            'Bosch'         => ['Condens 2300i', 'Condens 5300i', 'Condens 7000i'],
            'Ariston'       => ['Clas One', 'Genus One', 'Alteas One'],
            'Buderus'       => ['Logamax plus GB172'],
            'Remeha'        => ['Calenta'],
            'Wolf'          => ['CGB-2'],
            'Baxi'          => ['Luna'],
            'Geminox' => [], 'Chappée' => [], 'Ferroli' => [], 'Beretta' => [], 'Oertli' => [], 'Immergas' => [], 'Riello' => [],
        ],
        'Chaudière fioul' => [
            'Viessmann'   => ['Vitoladens 300-C', 'Vitorondens 200-T'],
            'De Dietrich' => ['GTU C'],
            'Atlantic'    => ['Perfinox Condens'],
            'Bosch'       => ['Olio Condens 7000 F'],
            'Buderus'     => ['Logano'],
            'Chappée' => [], 'Frisquet' => [], 'Geminox' => [], 'ELM Leblanc' => [], 'Oertli' => [], 'Wolf' => [],
        ],
        'Chaudière à granulés / bois' => [
            'ÖkoFEN'    => ['Pellematic'],
            'Fröling'   => ['P4 Pellet'],
            'Viessmann' => ['Vitoligno 300-C'],
            'Hargassner' => [], 'ETA' => [], 'Guntamatic' => [],
        ],
        'Chaudière électrique' => [],
        'Pompe à chaleur air/eau' => [
            'Atlantic'            => ['Alféa Excellia', 'Alféa Extensa', 'Alféa Excellia Duo'],
            'Daikin'              => ['Altherma 3', 'Altherma 3 H HT', 'Altherma 3 R', 'Altherma 3 M'],
            'Mitsubishi Electric' => ['Ecodan', 'Ecodan Zubadan'],
            'Panasonic'           => ['Aquarea'],
            'Hitachi'             => ['Yutaki', 'Yutaki S', 'Yutaki M'],
            'Viessmann'           => ['Vitocal 150-A', 'Vitocal 200-S', 'Vitocal 250-A'],
            'Saunier Duval'       => ['Genia Air', 'Genia Air Max', 'Genia Air Split'],
            'Vaillant'            => ['aroTHERM plus', 'aroTHERM Split'],
            'De Dietrich'         => ['Alezio', 'Strateo'],
            'Toshiba'             => ['Estia'],
            'LG'                  => ['Therma V'],
            'Samsung'             => ['EHS Mono'],
            'Bosch'               => ['Compress'],
            'Chaffoteaux'         => ['Arianext'],
            'Ariston'             => ['Nimbus'],
            'NIBE'                => ['F2120'],
            'Stiebel Eltron'      => ['WPL'],
        ],
        'Pompe à chaleur eau/eau (géothermie)' => [
            'NIBE'           => ['F1255', 'S1255'],
            'Viessmann'      => ['Vitocal 300-G'],
            'Stiebel Eltron' => ['WPF'],
            'Vaillant'       => ['flexoTHERM'],
            'Atlantic' => [], 'Ciat' => [], 'Waterkotte' => [],
        ],
        'Pompe à chaleur hybride' => [
            'Atlantic' => ['Alféa Hybrid Duo'],
            'Daikin' => [], 'De Dietrich' => [], 'Vaillant' => [], 'Saunier Duval' => [], 'Chaffoteaux' => [],
        ],
        'Climatisation / PAC air-air' => [
            'Daikin'              => ['Perfera', 'Emura', 'Sensira', 'Comfora', 'Stylish'],
            'Mitsubishi Electric' => ['MSZ-LN', 'MSZ-AP', 'MSZ-HR', 'MSZ-EF'],
            'Atlantic'            => ['Takao'],
            'Fujitsu'             => ['Takao'],
            'Toshiba'             => ['Seiya', 'Shorai', 'Haori'],
            'Panasonic'           => ['Etherea'],
            'LG'                  => ['Artcool'],
            'Samsung'             => ['WindFree'],
            'Hitachi' => [], 'Gree' => [], 'Midea' => [], 'Airwell' => [],
        ],
        'Climatisation gainable' => [
            'Daikin' => [], 'Mitsubishi Electric' => [], 'Atlantic' => [], 'Toshiba' => [], 'Panasonic' => [], 'Hitachi' => [], 'Fujitsu' => [], 'LG' => [], 'Samsung' => [],
        ],
        'Climatisation cassette' => [
            'Daikin' => [], 'Mitsubishi Electric' => [], 'Toshiba' => [], 'Panasonic' => [], 'Hitachi' => [], 'Fujitsu' => [], 'LG' => [], 'Samsung' => [],
        ],
        'Climatiseur mobile' => [
            'De\'Longhi' => ['Pinguino'],
        ],
        'Poêle à granulés' => [
            'MCZ' => [], 'Edilkamin' => [], 'Palazzetti' => [], 'Invicta' => [], 'Jøtul' => [], 'Supra' => [], 'Godin' => [],
            'Rika' => [], 'Ravelli' => [], 'Piazzetta' => [], 'Extraflame' => [], 'Stûv' => [],
        ],
        'Poêle à bois / insert' => [
            'Invicta' => [], 'Jøtul' => [], 'Godin' => [], 'Supra' => [], 'Stûv' => [], 'Rika' => [], 'Hase' => [],
        ],
        'Radiateur à eau' => [
            'Acova' => [], 'Finimetal' => [], 'Zehnder' => [], 'Purmo' => [],
        ],
        'Radiateur électrique' => [
            'Atlantic' => ['Divali', 'Galapagos', 'Agilia'],
            'Thermor'  => ['Équateur', 'Ovation', 'Bilbao', 'Emotion'],
            'Noirot'   => ['Bellagio', 'Calidou'],
            'Acova'    => ['Atoll'],
            'Sauter' => [], 'Campa' => [], 'Airelec' => [],
        ],
        'Sèche-serviettes' => [
            'Acova' => ['Atoll'], 'Atlantic' => ['2012'], 'Thermor' => ['Riva'], 'Zehnder' => [], 'Noirot' => [],
        ],
        'Plancher chauffant' => [
            'Rehau' => [], 'Uponor' => [], 'Thermacome' => [], 'Giacomini' => [],
        ],
        'Thermostat' => [
            'Netatmo'       => ['Thermostat intelligent'],
            'tado°'         => ['Thermostat intelligent'],
            'Delta Dore'    => ['Tybox'],
            'Honeywell'     => ['Evohome', 'Lyric T6'],
            'Saunier Duval' => ['MiGo', 'MiPro'],
            'Vaillant'      => ['sensoCOMFORT', 'vSMART'],
            'Bosch'         => ['EasyControl'],
            'Frisquet'      => ['Eco Radio System Visio'],
            'Atlantic'      => ['Navilink'],
            'Somfy' => [],
        ],
        'Robinet thermostatique' => [
            'Danfoss' => [], 'Giacomini' => [], 'Comap' => [], 'Oventrop' => [], 'Honeywell' => [],
        ],
        'Chauffe-eau électrique' => [
            'Atlantic'    => ['Chauffeo', 'Zeneo', 'Vizengo'],
            'Thermor'     => ['Duralis', 'Steatis', 'Malicio'],
            'Ariston'     => ['Velis', 'Lydos'],
            'De Dietrich' => ['Cor-Email'],
            'Chaffoteaux' => [], 'Sauter' => [],
        ],
        'Chauffe-eau thermodynamique' => [
            'Atlantic'      => ['Explorer', 'Calypso'],
            'Thermor'       => ['Aéromax'],
            'Ariston'       => ['Nuos'],
            'De Dietrich'   => ['Kaliko'],
            'Saunier Duval' => ['Magna Aqua'],
            'Viessmann'     => ['Vitocal 060-A'],
        ],
        'Chauffe-bain gaz' => [
            'Saunier Duval' => ['Opalia'],
            'ELM Leblanc'   => ['Onéa'],
            'Vaillant'      => ['atmoMAG', 'turboMAG'],
            'Chaffoteaux'   => ['Fluendo'],
            'Bosch'         => ['Therm'],
        ],
        'Chauffe-eau solaire' => [
            'Viessmann' => ['Vitosol'], 'Atlantic' => [], 'De Dietrich' => [],
        ],
        'WC et mécanisme de chasse' => [
            'Geberit' => ['Duofix'], 'Grohe' => ['Rapid SL'], 'Siamp' => [], 'Wirquin' => [], 'Jacob Delafon' => [], 'Porcher' => [], 'Ideal Standard' => [], 'Roca' => [],
        ],
        'Broyeur WC' => [
            'SFA' => ['Sanibroyeur', 'Saniplus', 'Sanicompact'],
            'Watermatic' => [],
        ],
        'Douche / baignoire' => [
            'Jacob Delafon' => [], 'Roca' => [], 'Villeroy & Boch' => [], 'Ideal Standard' => [],
        ],
        'Lavabo / évier' => [
            'Jacob Delafon' => [], 'Roca' => [], 'Villeroy & Boch' => [], 'Ideal Standard' => [], 'Franke' => [], 'Blanco' => [],
        ],
        'Robinetterie' => [
            'Grohe' => [], 'Hansgrohe' => [], 'Jacob Delafon' => [], 'Ideal Standard' => [], 'Roca' => [],
        ],
        'Réducteur de pression' => [
            'Watts' => [], 'Honeywell' => [], 'Caleffi' => [],
        ],
        'Pompe de relevage' => [
            'SFA' => ['Sanivite'], 'Grundfos' => ['Sololift'],
        ],
        'Adoucisseur' => [
            'Culligan' => [], 'BWT' => [], 'Permo' => [],
        ],
        'Filtre / osmoseur' => [
            'BWT' => [], 'Culligan' => [],
        ],
        'Tableau électrique' => [
            'Legrand'            => ['Drivia', 'XL3'],
            'Schneider Electric' => ['Resi9', 'Acti9'],
            'Hager'              => ['Gamma', 'Volta'],
            'ABB' => [], 'Siemens' => [],
        ],
        'Prises et interrupteurs' => [
            'Legrand' => ['Céliane', 'Mosaic', 'dooxie'], 'Schneider Electric' => ['Odace', 'Unica'], 'Hager' => ['Gallery'], 'Niko' => [],
        ],
        'Interphone / visiophone' => [
            'Legrand' => [], 'Urmet' => [], 'Aiphone' => [], 'Comelit' => [], 'Somfy' => [], 'Extel' => [], 'Bticino' => [],
        ],
        'Portail motorisé' => [
            'Somfy' => ['Axovia', 'Elixo', 'Ixengo'], 'Nice' => ['Wingo', 'Robus'], 'Came' => [], 'BFT' => [], 'Faac' => [],
        ],
        'Porte de garage motorisée' => [
            'Somfy' => ['Dexxo'], 'Hörmann' => ['SupraMatic', 'ProMatic'], 'Nice' => [], 'Came' => [], 'Chamberlain' => [],
        ],
        'Volet roulant électrique' => [
            'Somfy' => ['Oximo'], 'Bubendorff' => [], 'Nice' => [], 'Simu' => ['T5'], 'Profalux' => [], 'Franciaflex' => [],
        ],
        'VMC' => [
            'Aldes'      => ['EasyHome', 'Bahia', 'Dee Fly Cube'],
            'Atlantic'   => ['Duocosy', 'Autocosy'],
            'Unelvent' => [], 'France Air' => [], 'Helios' => [],
        ],
        'Borne de recharge' => [
            'Schneider Electric' => ['EVlink'], 'Legrand' => ['Green\'up'], 'Hager' => ['witty'], 'Wallbox' => ['Pulsar'], 'Easee' => [],
        ],
        'Ascenseur électrique' => [
            'Otis' => ['Gen2'], 'Schindler' => ['3300', '5500'], 'Kone' => ['MonoSpace'], 'TK Elevator' => [], 'Orona' => [],
        ],
        'Ascenseur hydraulique' => [
            'Otis' => [], 'Schindler' => [], 'Kone' => [], 'TK Elevator' => [], 'Orona' => [],
        ],
    ],

    // Types de panne par famille (catégorie « métier|famille »). Ceux par métier restent en repli.
    'pannes' => [
        'chauffage|Chaudière' => ['Plus de chauffage ni d\'eau chaude', 'Plus de chauffage (eau chaude OK)', 'Plus d\'eau chaude (chauffage OK)',
            'Chaudière en défaut (code erreur)', 'Pression basse / perte de pression', 'Pression trop haute / soupape qui coule',
            'Chaudière qui se met en sécurité', 'Chaudière qui ne s\'allume pas', 'Brûleur qui s\'allume puis s\'éteint',
            'Eau chaude tiède ou irrégulière', 'Bruit anormal (claquements, sifflements)', 'Fuite d\'eau sous la chaudière',
            'Odeur de gaz (urgence)', 'Odeur de fumée / refoulement', 'Radiateurs froids ou à purger', 'Certains radiateurs ne chauffent pas',
            'Thermostat qui ne répond plus', 'Entretien annuel', 'Ramonage'],
        'chauffage|Pompe à chaleur' => ['Pompe à chaleur qui ne chauffe plus', 'Code erreur sur la pompe à chaleur', 'Unité extérieure qui givre / ne dégivre pas',
            'Unité extérieure qui ne démarre pas', 'Bruit anormal sur l\'unité extérieure', 'Disjoncteur de la pompe à chaleur qui saute',
            'Eau chaude insuffisante', 'Pression basse du circuit', 'Fuite d\'eau', 'Consommation électrique anormale',
            'Entretien annuel', 'Contrôle d\'étanchéité (fluide frigorigène)'],
        'chauffage|Poêle et insert' => ['Poêle qui ne s\'allume pas', 'Poêle qui s\'éteint tout seul', 'Code erreur / alarme sur le poêle',
            'Granulés qui ne descendent plus', 'Fumée dans la pièce', 'Vitre qui noircit vite', 'Bruit du ventilateur', 'Ramonage', 'Entretien annuel'],
        'chauffage|Radiateurs et plancher chauffant' => ['Radiateur froid', 'Radiateur froid en haut (air à purger)', 'Radiateur qui fuit',
            'Robinet de radiateur bloqué', 'Plancher chauffant qui ne chauffe plus', 'Pièce qui ne chauffe pas', 'Désembouage à prévoir',
            'Radiateur électrique hors service'],
        'chauffage|Régulation' => ['Thermostat qui ne répond plus', 'Thermostat sans piles / écran éteint', 'Thermostat connecté déconnecté',
            'Température demandée non atteinte', 'Programmation à régler', 'Robinet thermostatique bloqué'],
        'plomberie|Chauffe-eau' => ['Plus d\'eau chaude (chauffe-eau)', 'Eau tiède', 'Groupe de sécurité qui fuit en continu', 'Chauffe-eau qui fuit',
            'Disjoncteur du chauffe-eau qui saute', 'Bruit / grésillement du chauffe-eau', 'Eau chaude qui sent mauvais',
            'Chauffe-bain qui ne s\'allume pas', 'Code erreur (chauffe-eau thermodynamique)', 'Chauffe-eau à remplacer'],
        'plomberie|Sanitaires' => ['Chasse d\'eau qui coule en continu', 'Chasse d\'eau qui ne se remplit plus', 'WC qui fuit au sol',
            'Broyeur qui ne s\'arrête plus ou bruyant', 'Broyeur bouché', 'Joints de douche / baignoire à refaire', 'Évacuation lente',
            'Fuite sous lavabo ou évier'],
        'plomberie|Robinetterie' => ['Robinet qui goutte', 'Mitigeur dur ou bloqué', 'Fuite sous le robinet', 'Débit faible au robinet',
            'Flexible de douche qui fuit', 'Robinet à remplacer'],
        'plomberie|Réseau d\'eau' => ['Fuite d\'eau visible', 'Compteur qui tourne sans consommation (recherche de fuite)', 'Dégât des eaux',
            'Pression d\'eau faible', 'Pression trop forte / coups de bélier', 'Vanne d\'arrêt bloquée ou qui fuit', 'Canalisation gelée',
            'Pompe de relevage en panne'],
        'plomberie|Traitement de l\'eau' => ['Adoucisseur qui ne régénère plus', 'Eau calcaire malgré l\'adoucisseur', 'Bac à sel plein d\'eau',
            'Fuite sur l\'adoucisseur', 'Entretien annuel de l\'adoucisseur'],
        'electricite|Tableau électrique' => ['Disjoncteur général qui saute', 'Disjoncteur divisionnaire qui saute', 'Différentiel qui déclenche',
            'Coupure totale de courant', 'Une partie du logement sans courant', 'Odeur de brûlé / échauffement au tableau',
            'Tableau vétuste à remplacer', 'Mise en sécurité / mise aux normes', 'Ajout d\'un circuit'],
        'electricite|Prises et éclairage' => ['Prise hors service', 'Interrupteur hors service', 'Prise qui chauffe ou noircie', 'Éclairage hors service',
            'Lumière qui clignote', 'Va-et-vient qui ne fonctionne plus', 'Ajout de prises', 'Pose de luminaires'],
        'electricite|Motorisation' => ['Volet roulant bloqué', 'Volet qui ne répond plus à la télécommande', 'Volet qui descend de travers',
            'Portail qui ne s\'ouvre plus', 'Portail qui s\'arrête en cours de course', 'Télécommande à reprogrammer', 'Porte de garage bloquée'],
        'electricite|Contrôle d\'accès' => ['Interphone sans son', 'Visiophone sans image', 'Gâche électrique qui n\'ouvre plus', 'Sonnette hors service',
            'Badge non reconnu'],
        'electricite|Chauffage électrique' => ['Radiateur qui ne chauffe plus', 'Radiateur qui chauffe en permanence', 'Fil pilote / programmation à vérifier',
            'Sèche-serviettes hors service', 'Disjoncteur du chauffage qui saute'],
        'electricite|Ventilation' => ['VMC à l\'arrêt', 'VMC bruyante', 'Bouches encrassées', 'Condensation / humidité dans le logement', 'Entretien VMC'],
        'electricite|Recharge véhicule électrique' => ['Borne qui ne charge plus', 'Disjoncteur de la borne qui saute', 'Voyant d\'erreur sur la borne',
            'Installation d\'une borne'],
        'climatisation|Climatisation' => ['Ne refroidit plus', 'Ne chauffe plus (réversible)', 'Fuite d\'eau sur l\'unité intérieure', 'Code erreur affiché',
            'Bruit anormal', 'Télécommande hors service', 'Mauvaises odeurs', 'Givre sur l\'unité', 'Unité extérieure qui ne démarre pas',
            'Entretien annuel', 'Contrôle d\'étanchéité (fluide frigorigène)'],
        'climatisation|Pompe à chaleur' => ['Pompe à chaleur qui ne chauffe plus', 'Code erreur sur la pompe à chaleur', 'Unité extérieure qui givre / ne dégivre pas',
            'Bruit anormal sur l\'unité extérieure', 'Entretien annuel', 'Contrôle d\'étanchéité (fluide frigorigène)'],
        'climatisation|Ventilation' => ['VMC à l\'arrêt', 'VMC bruyante', 'Bouches encrassées', 'Entretien VMC'],
        'debouchage|Intérieur' => ['WC bouché', 'Évier bouché', 'Lavabo bouché', 'Douche ou baignoire bouchée', 'Évacuation lente', 'Mauvaises odeurs',
            'Bruits de glouglou dans les évacuations'],
        'debouchage|Extérieur et réseau' => ['Canalisation principale bouchée', 'Remontée d\'eaux usées', 'Regard plein', 'Colonne d\'immeuble bouchée',
            'Racines dans la canalisation', 'Fosse septique pleine / à vidanger', 'Inspection caméra à prévoir'],
        'ascenseur|Ascenseur' => ['Ascenseur à l\'arrêt', 'Personne bloquée (urgence)', 'Porte qui ne se ferme pas', 'Arrêt hors niveau', 'Bruit anormal',
            'Bouton d\'appel hors service', 'Visite d\'entretien'],
    ],

    // Intitulés précis proposés selon la famille (catégorie « métier|famille »).
    'intitules' => [
        'chauffage|Chaudière' => ['Dépannage chaudière gaz', 'Dépannage chaudière fioul', 'Entretien annuel chaudière gaz', 'Entretien annuel chaudière fioul',
            'Entretien chaudière à granulés', 'Remplacement de chaudière', 'Mise en service de chaudière', 'Remise en pression et purge du circuit',
            'Remplacement du circulateur', 'Remplacement de la vanne 3 voies', 'Remplacement de la carte électronique', 'Remplacement du vase d\'expansion',
            'Désembouage du circuit de chauffage', 'Ramonage de conduit', 'Contrôle du conduit de fumée / ventouse'],
        'chauffage|Pompe à chaleur' => ['Dépannage pompe à chaleur', 'Entretien annuel pompe à chaleur', 'Contrôle d\'étanchéité (fluide frigorigène)',
            'Mise en service de pompe à chaleur', 'Installation de pompe à chaleur', 'Remplacement de pompe à chaleur'],
        'chauffage|Poêle et insert' => ['Dépannage poêle à granulés', 'Entretien annuel poêle à granulés', 'Ramonage poêle / insert', 'Installation de poêle'],
        'chauffage|Radiateurs et plancher chauffant' => ['Purge des radiateurs', 'Remplacement de radiateur', 'Remplacement de robinet thermostatique',
            'Désembouage plancher chauffant', 'Recherche de fuite sur radiateur', 'Dépannage plancher chauffant'],
        'chauffage|Régulation' => ['Remplacement du thermostat d\'ambiance', 'Installation d\'un thermostat connecté', 'Réglage de la programmation'],
        'plomberie|Chauffe-eau' => ['Dépannage chauffe-eau électrique', 'Remplacement de chauffe-eau', 'Remplacement du groupe de sécurité',
            'Remplacement de la résistance', 'Détartrage du chauffe-eau', 'Dépannage chauffe-bain gaz', 'Entretien chauffe-bain gaz',
            'Installation chauffe-eau thermodynamique'],
        'plomberie|Sanitaires' => ['Remplacement du mécanisme de chasse', 'Remplacement du robinet flotteur', 'Remplacement de WC', 'Dépannage broyeur',
            'Remplacement de broyeur', 'Réfection des joints silicone', 'Remplacement de lavabo / évier'],
        'plomberie|Robinetterie' => ['Remplacement de robinet / mitigeur', 'Remplacement de cartouche de mitigeur', 'Remplacement de flexible',
            'Réparation de fuite sous évier'],
        'plomberie|Réseau d\'eau' => ['Recherche de fuite', 'Réparation de fuite sur canalisation', 'Remplacement de vanne d\'arrêt',
            'Pose d\'un réducteur de pression', 'Dégel de canalisation', 'Remplacement de pompe de relevage'],
        'plomberie|Traitement de l\'eau' => ['Entretien adoucisseur', 'Installation adoucisseur', 'Dépannage adoucisseur'],
        'electricite|Tableau électrique' => ['Recherche de panne électrique', 'Remplacement de disjoncteur', 'Remplacement d\'interrupteur différentiel',
            'Remplacement de tableau électrique', 'Mise en sécurité électrique', 'Mise aux normes NF C 15-100', 'Création d\'un circuit'],
        'electricite|Prises et éclairage' => ['Remplacement de prise', 'Remplacement d\'interrupteur', 'Ajout de prise', 'Pose de luminaire', 'Dépannage éclairage'],
        'electricite|Motorisation' => ['Dépannage volet roulant', 'Remplacement moteur de volet roulant', 'Dépannage portail motorisé',
            'Programmation de télécommande', 'Dépannage porte de garage'],
        'electricite|Contrôle d\'accès' => ['Dépannage interphone / visiophone', 'Remplacement de visiophone', 'Remplacement de gâche électrique'],
        'electricite|Chauffage électrique' => ['Remplacement de radiateur électrique', 'Dépannage radiateur électrique', 'Installation de sèche-serviettes'],
        'electricite|Ventilation' => ['Dépannage VMC', 'Entretien VMC', 'Remplacement du groupe VMC'],
        'electricite|Recharge véhicule électrique' => ['Installation borne de recharge', 'Dépannage borne de recharge'],
        'climatisation|Climatisation' => ['Dépannage climatisation', 'Entretien annuel climatisation', 'Contrôle d\'étanchéité (fluide frigorigène)',
            'Recharge en fluide frigorigène', 'Installation de climatisation', 'Débouchage de l\'évacuation des condensats'],
        'climatisation|Pompe à chaleur' => ['Dépannage pompe à chaleur', 'Entretien annuel pompe à chaleur'],
        'climatisation|Ventilation' => ['Dépannage VMC', 'Entretien VMC'],
        'debouchage|Intérieur' => ['Débouchage WC', 'Débouchage évier', 'Débouchage lavabo', 'Débouchage douche / baignoire'],
        'debouchage|Extérieur et réseau' => ['Débouchage canalisation principale', 'Hydrocurage', 'Inspection caméra', 'Curage de regard',
            'Débouchage de colonne', 'Vidange fosse septique'],
        'ascenseur|Ascenseur' => ['Dépannage ascenseur', 'Désincarcération (personne bloquée)', 'Visite d\'entretien ascenseur', 'Remplacement de pièce ascenseur'],
    ],
];
