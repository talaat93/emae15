<?php
declare(strict_types=1);
/**
 * Matériel par métier, classé par partie (29/12/2026, demande du propriétaire : sur une
 * intervention de chauffage, seulement des pièces de chauffage, rangées par partie).
 * [métier => [partie => [pièces]]]. Le matériel ajouté par le bureau dans Listes prédéfinies
 * (type « material ») et absent d'ici est montré dans « Autres (ajoutés par le bureau) ».
 * '' = consommables communs à tous les métiers.
 */
return [
    'chauffage' => [
        'Chaudière gaz — gaz et flamme' => [
            'Électrode d\'allumage', 'Électrode d\'ionisation', 'Électrode d\'allumage et d\'ionisation', 'Câble d\'allumage',
            'Allumeur / transformateur d\'allumage', 'Bloc gaz (mécanisme gaz)', 'Robinet gaz de chaudière', 'Injecteur gaz',
            'Brûleur', 'Joint de brûleur', 'Joint de porte foyer', 'Isolant de chambre de combustion',
            'Thermocouple', 'Veilleuse', 'Kit de transformation propane', 'Diaphragme gaz',
        ],
        'Chaudière gaz — hydraulique' => [
            'Circulateur', 'Moteur de circulateur', 'Vanne 3 voies', 'Moteur de vanne 3 voies', 'Cartouche de vanne 3 voies',
            'Vase d\'expansion', 'Soupape de sécurité 3 bars', 'Purgeur automatique', 'Capteur de pression d\'eau',
            'Manomètre', 'Débitmètre / détecteur de débit sanitaire', 'Échangeur à plaques sanitaire', 'Corps de chauffe (échangeur principal)',
            'By-pass', 'Robinet de remplissage', 'Disconnecteur', 'Flexible de chaudière', 'Joint fibre', 'Joint torique',
        ],
        'Chaudière gaz — air et fumées' => [
            'Ventilateur / extracteur', 'Pressostat air', 'Venturi', 'Siphon de condensats', 'Tuyau de condensats',
            'Ventouse (terminal)', 'Conduit ventouse 60/100', 'Conduit ventouse 80/125', 'Coude de ventouse', 'Collier de ventouse',
            'Joint de conduit de fumée', 'Thermostat de sécurité fumées',
        ],
        'Chaudière gaz — électrique et régulation' => [
            'Carte électronique chaudière', 'Carte d\'affichage', 'Fusible de carte', 'Sonde de température départ',
            'Sonde de température retour', 'Sonde de température sanitaire', 'Sonde extérieure', 'Thermostat de sécurité (surchauffe)',
            'Thermostat d\'ambiance filaire', 'Thermostat d\'ambiance sans fil', 'Thermostat d\'ambiance connecté', 'Récepteur de thermostat',
            'Faisceau électrique', 'Interrupteur marche / arrêt',
        ],
        'Radiateurs et réseau de chauffage' => [
            'Radiateur', 'Robinet thermostatique', 'Tête thermostatique', 'Robinet de radiateur', 'Té de réglage',
            'Purgeur de radiateur', 'Bouchon de radiateur', 'Filtre à boues magnétique', 'Pot à boues', 'Vanne d\'isolement',
            'Tube multicouche', 'Tube cuivre', 'Raccord à sertir', 'Raccord laiton', 'Collecteur de plancher chauffant',
        ],
        'Pompe à chaleur' => [
            'Sonde PAC (départ / retour)', 'Sonde extérieure PAC', 'Carte électronique PAC', 'Ventilateur d\'unité extérieure',
            'Condensateur', 'Détendeur électronique', 'Contrôleur de débit (flow switch)', 'Résistance d\'appoint', 'Filtre hydraulique PAC',
        ],
        'Entretien et produits' => [
            'Kit d\'entretien chaudière', 'Désembouant', 'Inhibiteur / protecteur de circuit', 'Antigel chauffage',
            'Détartrant', 'Brosse nylon', 'Produit de recherche de fuite gaz', 'Graisse silicone', 'Pâte à joint', 'Téflon', 'Filasse',
        ],
    ],
    'climatisation' => [
        'Frigorifique' => [
            'Gaz R32 (kg)', 'Gaz R410A (kg)', 'Liaison frigorifique 1/4-3/8', 'Liaison frigorifique 1/4-1/2', 'Liaison frigorifique 3/8-5/8',
            'Raccord flare', 'Écrou flare', 'Raccord union', 'Isolant de liaison (manchon)', 'Vanne de service', 'Bouchon de vanne',
            'Filtre déshydrateur', 'Détendeur', 'Brasure / baguette', 'Azote (essai d\'étanchéité)',
        ],
        'Électrique et commande' => [
            'Condensateur de démarrage', 'Condensateur de ventilateur', 'Carte électronique unité intérieure', 'Carte électronique unité extérieure',
            'Sonde de température', 'Télécommande', 'Récepteur infrarouge', 'Câble de liaison', 'Disjoncteur dédié', 'Moteur de volet (swing)',
        ],
        'Ventilation et condensats' => [
            'Ventilateur d\'unité intérieure (turbine)', 'Moteur de ventilateur unité extérieure', 'Hélice d\'unité extérieure',
            'Pompe de relevage', 'Tuyau d\'évacuation condensats', 'Bac à condensats', 'Filtre unité intérieure',
        ],
        'Pose et supports' => [
            'Support mural unité extérieure', 'Support au sol unité extérieure', 'Plots anti-vibratiles', 'Goulotte climatisation',
            'Couvre-joint de goulotte', 'Fourreau de traversée de mur', 'Mastic d\'étanchéité',
        ],
        'Entretien et produits' => [
            'Nettoyant évaporateur', 'Nettoyant condenseur', 'Désinfectant antibactérien', 'Produit de recherche de fuite',
        ],
    ],
    'electricite' => [
        'Protection' => [
            'Disjoncteur 10A', 'Disjoncteur 16A', 'Disjoncteur 20A', 'Disjoncteur 32A', 'Interrupteur différentiel 30mA 40A',
            'Interrupteur différentiel 30mA 63A type A', 'Disjoncteur de branchement', 'Parafoudre', 'Fusible',
        ],
        'Tableau et commande' => [
            'Tableau électrique 1 rangée', 'Tableau électrique 2 rangées', 'Tableau électrique 3 rangées', 'Bornier / répartiteur',
            'Peigne de raccordement', 'Contacteur jour/nuit', 'Télérupteur', 'Minuterie', 'Barrette de terre',
        ],
        'Câbles et conduits' => [
            'Câble R2V 3G1,5', 'Câble R2V 3G2,5', 'Câble R2V 3G6', 'Fil H07V-U 1,5 mm²', 'Fil H07V-U 2,5 mm²',
            'Gaine ICTA 20', 'Gaine ICTA 25', 'Goulotte', 'Boîte de dérivation', 'Boîte d\'encastrement', 'Connecteur Wago', 'Domino',
        ],
        'Appareillage et éclairage' => [
            'Prise de courant 16A', 'Prise 32A (cuisson)', 'Interrupteur simple', 'Interrupteur va-et-vient', 'Bouton poussoir',
            'Douille / point lumineux', 'Ampoule LED', 'Spot LED encastrable', 'Réglette LED', 'Détecteur de mouvement', 'Détecteur de fumée',
        ],
        'Terre' => ['Piquet de terre', 'Câble de terre 16 mm²'],
    ],
    'plomberie' => [
        'Robinetterie' => [
            'Mitigeur évier', 'Mitigeur lavabo', 'Mitigeur douche', 'Mitigeur thermostatique', 'Cartouche de mitigeur',
            'Robinet d\'arrêt 1/4 de tour', 'Vanne d\'arrêt', 'Flexible d\'alimentation', 'Flexible de douche',
        ],
        'WC et évacuation' => [
            'Mécanisme de chasse d\'eau', 'Robinet flotteur', 'Pipe WC', 'Abattant WC', 'Siphon lavabo', 'Siphon évier', 'Bonde',
            'Tube PVC 32', 'Tube PVC 40', 'Tube PVC 100', 'Coude PVC', 'Colle PVC', 'Déboucheur / furet',
        ],
        'Alimentation' => [
            'Tube PER 16', 'Tube multicouche 16', 'Tube cuivre 14', 'Raccord à sertir', 'Raccord laiton', 'Collier de fixation',
        ],
        'Chauffe-eau' => [
            'Groupe de sécurité', 'Réducteur de pression', 'Résistance de chauffe-eau', 'Thermostat de chauffe-eau', 'Anode magnésium',
        ],
        'Étanchéité' => ['Joint fibre', 'Joint torique', 'Joint caoutchouc', 'Téflon', 'Filasse', 'Pâte à joint', 'Silicone sanitaire'],
    ],
    '' => [
        'Consommables' => [
            'Cheville', 'Vis', 'Collier Rilsan', 'Ruban adhésif isolant', 'Mastic', 'Mousse expansive', 'Consommables divers',
        ],
    ],
];
