<?php
declare(strict_types=1);
/**
 * Fiches SAV de départ (livraison 16, 29/11/2026).
 *
 * Chaque valeur a été relevée dans la notice officielle indiquée (lien et page « p »). Rien
 * n'est complété de mémoire : une valeur absente de la notice n'apparaît pas. Les fiches sans
 * notice professionnelle accessible en ligne sont marquées « a_completer » et ne contiennent
 * que le rappel de sécurité. Les fiches sont copiées en base une seule fois (sav_seed_missing()) ;
 * le bureau les corrige ensuite depuis Dispatcher → SAV.
 *
 * Format d'une ligne : [libellé, valeur, page]. Codes : [code, signification, page].
 */
function sav_seed_fiches(): array
{
    return [
        [
            'slug' => 'reperes-communs', 'categorie' => 'Repères communs', 'marque' => 'Toutes marques', 'modele' => 'Repères communs',
            'statut' => 'complete',
            'source_titre' => 'Valeurs reprises des notices officielles des fiches de cette section (page indiquée par ligne)',
            'source_url' => '',
            'contenu' => [
                'modeles' => 'Valable pour les chaudières gaz domestiques ; toujours vérifier la plaque signalétique et la notice de l\'appareil.',
                'sections' => [
                    ['titre' => 'Pressions de gaz en France (pression d\'alimentation nominale)', 'lignes' => [
                        ['Gaz naturel G20 (gaz H, « Lacq »)', '20 mbar', 'ThemaPlus p39 · Naema 2 p27'],
                        ['Gaz naturel G25 (gaz L, « Groningue »)', '25 mbar', 'ThemaPlus p39 · Naema 2 p27'],
                        ['Propane G31', '37 mbar', 'ThemaPlus p39 · Naema 2 p27'],
                        ['Plage admise Vitodens 100 (gaz naturel H)', '17 à 25 mbar', 'Vitodens 100-W p46'],
                        ['Plage admise Vitodens 100 (propane)', '32 à 45 mbar', 'Vitodens 100-W p46'],
                    ]],
                    ['titre' => 'Entretien annuel obligatoire', 'lignes' => [
                        ['Texte', 'Décret n° 2009-649 du 9 juin 2009', 'Frisquet Prestige p26'],
                        ['Chaudières concernées', 'Puissance nominale entre 4 et 400 kW, combustible gazeux, liquide ou solide', 'Frisquet Prestige p26'],
                        ['Fréquence', 'Une fois par an, à l\'initiative de l\'occupant', 'Frisquet Prestige p26'],
                    ]],
                ],
                'codes' => [],
                'entretien' => [],
                'remarque' => 'Les pressions et valeurs de combustion propres à chaque appareil sont dans sa fiche.',
            ],
        ],
        [
            'slug' => 'saunier-duval-themaplus-condens', 'categorie' => 'Chaudière gaz', 'marque' => 'Saunier Duval', 'modele' => 'ThemaPlus Condens',
            'statut' => 'complete',
            'source_titre' => 'Notice d\'installation et de maintenance ThemaPlus Condens, réf. 0020238207_08 (10.07.2023)',
            'source_url' => 'https://saunierduval.fr/france/produit/chaudiere-1/condensation/thema/themaplus-condens/2025-1/ancienne-gamme/saunier-duval-themaplus-condens-notice-installation-et-maintenance-0020238207-08-08-2023-2968673.pdf',
            'contenu' => [
                'modeles' => 'ThemaPlus Condens 25-A, 30-A, 30-B, 35-A, 35-B (H-FR)',
                'sections' => [
                    ['titre' => 'Gaz', 'lignes' => [
                        ['Pression d\'alimentation G20', '20 mbar', '39'],
                        ['Pression d\'alimentation G25', '25 mbar', '39'],
                        ['Pression d\'alimentation G31 (propane)', '37 mbar (pas sur 30-B et 35-B)', '39'],
                    ]],
                    ['titre' => 'Analyse de combustion (CO₂, programme de contrôle P.01 réglé à 100, attendre 2 min)', 'lignes' => [
                        ['Panneau avant démonté — gaz naturel G20', '9 % ±0,2', '20'],
                        ['Panneau avant démonté — gaz naturel G25', '8,8 % ±0,2', '20'],
                        ['Panneau avant démonté — propane', '10,1 % ±0,2', '20'],
                        ['Panneau avant installé — gaz naturel G20', '9,2 % ±0,3', '20'],
                        ['Panneau avant installé — gaz naturel G25', '9 % ±0,3', '20'],
                        ['Panneau avant installé — propane', '10,3 % ±0,3', '20'],
                        ['Réglage', 'Vis de réglage CO₂ : vers la droite = baisse, vers la gauche = hausse ; gaz naturel 1 tour à la fois, propane ½ tour', '20'],
                        ['Interdit', 'Ne pas toucher la vis Offset « réglage du zéro » du mécanisme gaz (scellée en usine)', '20'],
                    ]],
                    ['titre' => 'Circuit de chauffage', 'lignes' => [
                        ['Pression de remplissage', '1,0 à 1,5 bar', '18'],
                        ['Pression d\'alerte', '≤ 0,5 bar', '18'],
                        ['Pression minimale de fonctionnement', '0,3 bar', '18'],
                        ['Pression maximale (PMS)', '3 bar', '38'],
                        ['Vase d\'expansion', '8 l, prégonflage 0,75 bar', '13 · 25'],
                    ]],
                ],
                'codes' => [
                    ['F.00', 'Coupure de la sonde de température de départ', '33'],
                    ['F.01', 'Coupure du capteur de température de retour', '33'],
                    ['F.20', 'Arrêt de sécurité : limiteur de température', '33'],
                    ['F.22', 'Arrêt de sécurité : manque d\'eau', '34'],
                    ['F.23', 'Arrêt de sécurité : écart de température trop important', '34'],
                    ['F.24', 'Arrêt de sécurité : montée en température trop rapide', '34'],
                    ['F.27', 'Arrêt de sécurité : simulation de flamme', '34'],
                    ['F.28', 'Échec d\'allumage au démarrage (vérifier robinet gaz, pression dynamique du gaz)', '34'],
                    ['F.29', 'Perte de flamme en fonctionnement (alimentation gaz coupée, recirculation des fumées)', '34'],
                    ['F.32', 'Défaut ventilateur', '34'],
                    ['F.54', 'Pression d\'entrée du gaz nulle ou insuffisante', '34'],
                    ['F.61', 'Défaut de commande du mécanisme gaz', '34'],
                    ['F.63', 'Défaut EEPROM (remplacer le circuit imprimé)', '34'],
                    ['F.73', 'Défaut du capteur de pression d\'eau', '35'],
                    ['F.74', 'Pression d\'eau trop élevée', '35'],
                ],
                'entretien' => [
                    ['Étanchéité et fixation du conduit ventouse (tous les ans)', '29'],
                    ['Nettoyage du produit et de la chambre de combustion (tous les ans)', '29'],
                    ['Contrôle de la pression de gaz à charge maximale (tous les ans)', '29'],
                    ['Contrôle et consignation de la teneur en CO₂ (tous les ans)', '29'],
                    ['Nettoyage du siphon des condensats (tous les ans)', '29'],
                    ['Pression du vase d\'expansion, échangeur, brûleur (au moins tous les 2 ans si nécessaire)', '29'],
                ],
                'remarque' => 'Historique : les 10 derniers codes défaut sont en mémoire (p27).',
            ],
        ],
        [
            'slug' => 'saunier-duval-isotwin-condens', 'categorie' => 'Chaudière gaz', 'marque' => 'Saunier Duval', 'modele' => 'Isotwin Condens',
            'statut' => 'complete',
            'source_titre' => 'Notice d\'installation et de maintenance Isotwin Condens 25-A (H-FR), réf. 0020201093_00',
            'source_url' => 'https://cdn.shopify.com/s/files/1/0517/1894/6971/files/Chaudiere_a_gaz_ISOTWIN_F25_25kW_murale_avec_ballon_a_condensation_-_SAUNIER_DUVAL-notice-d_installation.pdf',
            'contenu' => [
                'modeles' => 'Isotwin Condens 25-A (H-FR), ballon 42 l, catégorie gaz II2Esi3P',
                'sections' => [
                    ['titre' => 'Gaz', 'lignes' => [
                        ['Pression d\'alimentation G20', '20 mbar', '38'],
                        ['Pression d\'alimentation G25', '25 mbar', '38'],
                        ['Pression d\'alimentation G31 (propane)', '37 mbar', '38'],
                    ]],
                    ['titre' => 'Analyse de combustion (CO₂)', 'lignes' => [
                        ['Panneau avant démonté — G20', '9 % ±0,2', '18'],
                        ['Panneau avant démonté — G25', '8,8 % ±0,2', '18'],
                        ['Panneau avant démonté — G31 (propane)', '10,1 % ±0,2', '18'],
                        ['Panneau avant installé — G20', '9,2 % ±0,3', '18'],
                    ]],
                    ['titre' => 'Circuit de chauffage', 'lignes' => [
                        ['Pression de remplissage recommandée', '1 à 1,5 bar', '17'],
                        ['Pression d\'alerte', '≤ 0,5 bar', '17'],
                        ['Pression minimale de fonctionnement', '0,3 bar', '17'],
                        ['Pression maximale (PMS)', '3 bar (0,3 MPa)', '37'],
                        ['Vase d\'expansion', '12 l, prégonflage 0,75 bar', '11 · 22'],
                    ]],
                    ['titre' => 'Puissances utiles', 'lignes' => [
                        ['Chauffage 80/60 °C', '4,9 à 18,1 kW', '37'],
                        ['Eau chaude sanitaire', '5,1 à 25,5 kW', '37'],
                    ]],
                ],
                'codes' => [
                    ['F.00', 'Coupure de la sonde de température de départ', '31'],
                    ['F.20', 'Arrêt de sécurité : limiteur de température', '31'],
                    ['F.22', 'Arrêt de sécurité : manque d\'eau', '31'],
                    ['F.23', 'Arrêt de sécurité : écart de température (pompe bloquée)', '31'],
                    ['F.24', 'Arrêt de sécurité : montée en température trop rapide', '31'],
                    ['F.27', 'Arrêt de sécurité : détection de flamme', '31'],
                    ['F.28', 'Défaut au démarrage : échec de l\'allumage', '32'],
                    ['F.29', 'Panne en fonctionnement (alimentation gaz temporairement coupée, recirculation des fumées)', '32'],
                    ['F.32', 'Défaut ventilateur', '32'],
                    ['F.54', 'Défaut de pression gaz (pression d\'entrée nulle ou insuffisante)', '32'],
                    ['F.63', 'Défaut EEPROM', '32'],
                    ['F.73', 'Signal de la sonde de pression d\'eau incorrect', '33'],
                    ['F.81', 'Surchauffe sur le circuit sanitaire (air dans le circuit)', '33'],
                ],
                'entretien' => [],
                'remarque' => 'Pour les valeurs de CO₂ panneau installé en G25 et propane, voir la notice p18-19.',
            ],
        ],
        [
            'slug' => 'frisquet-prestige-condensation', 'categorie' => 'Chaudière gaz', 'marque' => 'Frisquet', 'modele' => 'Prestige Condensation',
            'statut' => 'complete',
            'source_titre' => 'Notice d\'installation Hydromotrix – Prestige Condensation 25/32/45 kW (310685_13, 2016)',
            'source_url' => 'https://res.cloudinary.com/afdb/raw/upload/s--sTwiQ-zU--/v1/documents/3793567_notice_chaudiere_au_.pdf',
            'contenu' => [
                'modeles' => 'Prestige Condensation et Hydromotrix Condensation 25, 32 et 45 kW (Visio). La Prestige 45 kW n\'a pas de vase d\'expansion (p4).',
                'sections' => [
                    ['titre' => 'Gaz', 'lignes' => [
                        ['Gaz naturel G20 (Lacq)', '20 mbar', '28'],
                        ['Gaz naturel G25 (Groningue)', '25 mbar', '28'],
                        ['Propane G31', '37 mbar', '28'],
                        ['Livraison', 'Réglée en gaz naturel H ; passage en propane par simple remplacement de l\'injecteur (attaché au capteur de pression d\'air)', '26'],
                        ['Injecteur 25 kW (G20 / G25 / G31)', '620 / 680 / 485', '26'],
                        ['Injecteur 32 kW (G20 / G25 / G31)', '695 / 780 / 550', '26'],
                    ]],
                    ['titre' => 'Circuit de chauffage', 'lignes' => [
                        ['Pression normale de fonctionnement', '1,2 à 1,5 bar', '12'],
                        ['Pression maximale chauffage (PMS)', '3 bar', '28'],
                        ['Pression maximale eau chaude (PMW)', '10 bar (7 bar si mixte avec UPEC)', '28'],
                        ['Groupe de sécurité sanitaire', 'Taré à 7 bar si clapet anti-retour ou réducteur de pression sur l\'eau froide', '26'],
                    ]],
                    ['titre' => 'Combustion', 'lignes' => [
                        ['Valeur de CO₂ de réglage', 'Non indiquée dans cette notice', ''],
                    ]],
                ],
                'codes' => [],
                'entretien' => [
                    ['Entretien annuel obligatoire (décret 2009-649)', '26'],
                    ['Historique des 15 dernières anomalies : Fonctions avancées / SAV → Historique anomalies', '25'],
                    ['Historique de pression des 15 derniers jours : Fonctions avancées / SAV → Historique pression', '25'],
                ],
                'remarque' => 'Les codes d\'anomalie ne sont pas listés dans cette notice d\'installation.',
            ],
        ],
        [
            'slug' => 'viessmann-vitodens-100-w', 'categorie' => 'Chaudière gaz', 'marque' => 'Viessmann', 'modele' => 'Vitodens 100-W',
            'statut' => 'complete',
            'source_titre' => 'Notice de montage et de maintenance Vitodens 100-W type B1HG, B1KG (3,2 à 32 kW)',
            'source_url' => 'https://files.izi-by-edf-renov.fr/files/catalogue/produits/notice-installation-chaudiere-Viessmann-Vitodens-100-W.pdf',
            'contenu' => [
                'modeles' => 'Vitodens 100-W type B1HG, B1KG (3,2 à 32 kW) ; B1HG-M, B1KG-M (conduit collectif 3CEp)',
                'sections' => [
                    ['titre' => 'Gaz (pression d\'alimentation)', 'lignes' => [
                        ['Gaz naturel H : mise en service possible', '17 à 25 mbar', '46'],
                        ['Gaz naturel L : mise en service possible', '22 à 31 mbar', '46'],
                        ['Propane : mise en service possible', '32 à 45 mbar', '46'],
                        ['Sous ces valeurs', 'Ne pas mettre en service, prévenir le fournisseur de gaz', '46'],
                        ['Au-dessus', 'Monter un réducteur de pression réglé sur 20/25 mbar (gaz naturel) ou 37 mbar (propane)', '46'],
                        ['Pression d\'épreuve maximale', '150 mbar', '25'],
                    ]],
                    ['titre' => 'Analyse de combustion (attendre environ 50 s après le démarrage du brûleur)', 'lignes' => [
                        ['CO dans les fumées', 'Inférieur à 100 ppm', '64'],
                        ['Gaz naturel 11 et 19 kW — CO₂', '7,5 à 10,5 % (puissance supérieure et inférieure)', '64'],
                        ['Gaz naturel 25 kW — CO₂', '7,3 à 10,0 % (sup.) · 7,5 à 10,5 % (inf.)', '64'],
                        ['Gaz naturel 32 kW — CO₂', '7,3 à 10,0 % (sup.) · 7,3 à 10,5 % (inf.)', '64'],
                        ['Propane — CO₂', '8,4 à 11,8 %', '64'],
                        ['Propane — O₂', '3,1 à 8,1 %', '64'],
                        ['Hors plage', 'Contrôler l\'étanchéité de la ventouse (p51) et l\'électrode d\'ionisation / d\'allumage (p57)', '64'],
                        ['Régulation', 'Combustion régulée électroniquement, calibrage automatique à la mise en service', '64'],
                    ]],
                    ['titre' => 'Circuit de chauffage', 'lignes' => [
                        ['Pression de service admissible', '3 bar (0,3 MPa)', '63'],
                        ['Pression minimale de l\'installation', '> 1,0 bar', '41'],
                        ['Vase d\'expansion', '8 l, prégonflage usine 0,7 bar', '12 · 63'],
                        ['Pression de remplissage', 'Au moins 1,0 bar et 0,1 à 0,2 bar au-dessus du prégonflage du vase', '63'],
                    ]],
                ],
                'codes' => [
                    ['59, 457', 'La turbine (ventilateur) ne démarre pas : contrôler câbles et alimentation de la turbine', '46'],
                    ['359', 'Pas d\'allumage : contrôler l\'allumeur', '46'],
                    ['62, 373', 'Calibrage de la combustion impossible : assurer une dissipation de chaleur, réarmer', '47'],
                    ['346, 377', 'Calibrage : contrôler la distance électrode / grille de brûleur et l\'évacuation des fumées, réarmer', '47'],
                ],
                'entretien' => [
                    ['Mesurer la pression au repos et la pression d\'alimentation gaz', '44'],
                    ['Contrôler la qualité de combustion (CO, CO₂ ou O₂) et la consigner', '64'],
                    ['Contrôler le vase d\'expansion et la pression de l\'installation', '62'],
                    ['Contrôler l\'étanchéité des parcours de gaz à la pression de service', '63'],
                ],
                'remarque' => '',
            ],
        ],
        [
            'slug' => 'atlantic-naema-2', 'categorie' => 'Chaudière gaz', 'marque' => 'Atlantic', 'modele' => 'Naema 2',
            'statut' => 'complete',
            'source_titre' => 'Notice d\'installation Naema 2 (chauffage seul), U0619433_1902_FR_34',
            'source_url' => 'https://res.cloudinary.com/sonepar-fr/raw/upload/s--W_skgMPD--/v1/documents/1760/1902-34-fr-naema-2-u0619433-notice-ins-atlantic.pdf',
            'contenu' => [
                'modeles' => 'Naema 2 - 12 (021240), Naema 2 - 20 (021241), Naema 2 - 30 (021248)',
                'sections' => [
                    ['titre' => 'Gaz', 'lignes' => [
                        ['Gaz naturel G20', '≥ 20 mbar ; diaphragme repère 20', '27 · 29'],
                        ['Gaz naturel G25', '≥ 25 mbar ; retirer le diaphragme (impératif)', '23 · 27'],
                        ['Propane G31', '≥ 37 mbar ; diaphragme conique', '23 · 27'],
                    ]],
                    ['titre' => 'Analyse de combustion (façade ouverte ; façade fermée : +0,2 %)', 'lignes' => [
                        ['G20 — CO₂ au mini / au maxi', '8,6 % / 9,1 % (±0,3)', '29'],
                        ['G25 — CO₂ au mini / au maxi', '8,6 % / 9,1 % (±0,3)', '29'],
                        ['G31 — CO₂ au mini / au maxi', '9,6 % / 10,1 % (±0,3)', '29'],
                        ['Règle', 'CO₂ au maxi toujours ≥ CO₂ au mini + 0,5 %', '29'],
                        ['Réglage', 'R1 = débit gaz au brûleur (1 clic ≈ 0,15 % CO₂) ; R2 = consigne du régulateur de pression', '29'],
                    ]],
                    ['titre' => 'Circuit de chauffage', 'lignes' => [
                        ['Pression d\'eau — logement sur un seul niveau', 'Vase 0,7 bar · eau 1,0 bar', '27'],
                        ['Pression d\'eau — un niveau au-dessus de la chaudière', 'Vase 1,0 bar · eau 1,3 bar', '27'],
                        ['Pression d\'eau — deux niveaux', 'Vase 1,3 bar · eau 1,6 bar', '27'],
                        ['Pression maximale (PMS)', '3 bar', '8'],
                        ['Soupape de sécurité', '3 bar', '13'],
                        ['Vase d\'expansion', '7 l (Naema 2-12) · 8 l (20 et 30), prégonflage 1 bar', '8 · 9'],
                    ]],
                    ['titre' => 'Puissances', 'lignes' => [
                        ['Puissance utile minimale (retour 60 °C)', '2 / 4 / 5,8 kW (12 / 20 / 30)', '8'],
                        ['Puissance utile nominale en condensation', '13,4 / 20 / 32,3 kW (12 / 20 / 30)', '8'],
                    ]],
                ],
                'codes' => [
                    ['59', 'Avertissement : pression d\'eau sous 0,7 bar (ajuster à 1 bar)', '40'],
                    ['57', 'Pression d\'eau sous 0,4 bar', '40'],
                    ['58', 'Pression d\'eau au-dessus de 2,7 bar', '40'],
                    ['7', 'Température des fumées trop haute (> 145 °C)', '40'],
                    ['34', 'Tension d\'alimentation sous 170 V', '40'],
                    ['50', 'Capteur de pression non détecté', '40'],
                    ['101', '3 démarrages successifs en échec (câble d\'allumage, alimentation et pression gaz) — reset manuel', '41'],
                    ['102', 'Faux signal de flamme', '41'],
                    ['104', 'Trop de pertes de flamme en modulation', '41'],
                    ['105', 'Vitesse du ventilateur incorrecte', '41'],
                    ['107', 'Plusieurs surchauffes des fumées', '41'],
                    ['117', 'Température retour inchangée : vérifier la circulation dans l\'installation', '41'],
                ],
                'entretien' => [
                    ['Contrôler la pression du vase d\'expansion (mesurer la pression du vase)', '44'],
                ],
                'remarque' => 'Erreurs N° < 100 : réarmement automatique ; N° > 100 : mise en sécurité, réarmement manuel (p40).',
            ],
        ],
        [
            'slug' => 'atlantic-alfea-excellia', 'categorie' => 'Pompe à chaleur air/eau', 'marque' => 'Atlantic', 'modele' => 'Alféa Excellia',
            'statut' => 'complete',
            'source_titre' => 'Notice d\'installation Excellia M (module hydraulique 024160), U0763833_2478_FR_2 (03/04/2024)',
            'source_url' => 'https://res.cloudinary.com/sonepar-fr/raw/upload/s--xKxyFdiv--/v1/documents/1760/2478-1-FR__EXCELLIA_M__NOTICE_INS__ATLANTIC.pdf',
            'contenu' => [
                'modeles' => 'Excellia M, pompe à chaleur air/eau monobloc, 1 service, module hydraulique 024160',
                'sections' => [
                    ['titre' => 'Circuit hydraulique', 'lignes' => [
                        ['Pression maximale d\'utilisation', '3 bar (0,3 MPa)', '7'],
                        ['Vase d\'expansion', '12 l, prégonflage 1 bar', '7 · 13'],
                        ['Remplissage', 'Jusqu\'à 1 bar ; adapter à la hauteur de l\'installation', '13'],
                        ['Contenance en eau du module', '16 l', '7'],
                        ['Départ max. plancher chauffant / radiateurs', '45 °C / 60 °C', '7'],
                    ]],
                    ['titre' => 'Fluide frigorigène', 'lignes' => [
                        ['Type et charge', 'Non indiqués dans cette notice : voir la plaque signalétique de l\'unité extérieure', '46'],
                    ]],
                    ['titre' => 'Électrique', 'lignes' => [
                        ['Tension', '230 V 50 Hz', '7'],
                        ['Circulateur', '75 W', '7'],
                    ]],
                ],
                'codes' => [
                    ['G1', 'Sonde de température extérieure défaillante', '36'],
                    ['G2', 'Entrée sécurité externe déclenchée', '36'],
                    ['G6.XX', 'Erreur de l\'unité extérieure (voir le détail XX)', '36 · 37'],
                    ['G7 / G8', 'Sonde de départ / de retour défaillante', '36'],
                    ['G11', 'Pression d\'eau trop basse : rajouter de l\'eau', '36'],
                    ['G12', 'Pression d\'eau trop élevée : vider légèrement', '36'],
                    ['G14 / G15.XX', 'Circulateur système défaillant', '36'],
                    ['G16', 'Vanne directionnelle défaillante', '36'],
                    ['G6.20 (A5)', 'Unité extérieure : basse pression anormale', '37'],
                    ['G6.17 (97)', 'Unité extérieure : erreur ventilateur', '37'],
                    ['G6.27 (AE)', 'Unité extérieure : erreur débit hydraulique', '37'],
                    ['G6.14 (86)', 'Unité extérieure : capteur haute pression / pressostat', '37'],
                ],
                'entretien' => [
                    ['Contrôler la pression du vase d\'expansion (à mesurer vide d\'eau)', '38'],
                ],
                'remarque' => 'Les codes G6.XX correspondent aux voyants de la carte interface (vert / rouge) : tableau p37.',
            ],
        ],
        [
            'slug' => 'daikin-altherma-3-r', 'categorie' => 'Pompe à chaleur air/eau', 'marque' => 'Daikin', 'modele' => 'Altherma 3 R',
            'statut' => 'complete',
            'source_titre' => 'Manuel d\'installation ERLA03DAV3 (4PFR596797-1B) et Guide de référence installateur ERLA03D + EHFH03S18D (4P596806-1C, 2022.09)',
            'source_url' => 'https://www.daikin.eu/content/dam/document-library/Installer-reference-guide/heat/air-to-water-heat-pump-low-temperature/ehfh-d3v/ERLA-DV.EHFH-D3V_Installer%20reference%20guide_4PFR596806-1C_French.pdf',
            'contenu' => [
                'modeles' => 'Daikin Altherma 3 R F : unité extérieure ERLA03D, unité intérieure EHFH03S18D',
                'sections' => [
                    ['titre' => 'Fluide frigorigène', 'lignes' => [
                        ['Type', 'R32 (sans odeur, inflammable)', 'Manuel p6 · Guide p17'],
                        ['Potentiel de réchauffement global (GWP)', '675', 'Manuel p6'],
                        ['Charge totale du système', '≤ 1,842 kg', 'Guide p64'],
                        ['Charge en usine', 'Voir la plaque signalétique de l\'unité', 'Manuel p6'],
                        ['Essai d\'étanchéité (azote)', 'Au moins 2 bar ; 30 bar recommandés pour les petites fuites', 'Manuel p5'],
                        ['Tirage au vide', '−1 bar (−0,1 MPa) au manifold, à tenir 1 heure', 'Manuel p5-6'],
                    ]],
                    ['titre' => 'Circuit hydraulique', 'lignes' => [
                        ['Pression d\'eau chauffage maxi', '3 bar (0,3 MPa)', 'Guide p89'],
                        ['Pression d\'eau mini pour fonctionner', '1 bar (0,1 MPa)', 'Guide p89'],
                        ['Prégonflage du vase (calcul, H = hauteur de l\'installation en m)', 'Pg = 0,3 + (H/10) bar', 'Guide p90'],
                    ]],
                ],
                'codes' => [
                    ['7H-01', 'Problème de débit d\'eau', 'Guide p204'],
                    ['7H-04', 'Débit d\'eau en production d\'eau chaude sanitaire (réarmement manuel)', 'Guide p204'],
                    ['7H-05', 'Débit d\'eau en chauffage (réarmement manuel)', 'Guide p204'],
                    ['A5-00', 'Unité extérieure : haute pression / protection gel', 'Guide p202'],
                    ['E1-00', 'Unité extérieure : défaut carte (redémarrage requis)', 'Guide p202'],
                    ['E3-00', 'Unité extérieure : commutateur haute pression activé', 'Guide p202'],
                    ['E5-00', 'Unité extérieure : surchauffe du moteur inverter du compresseur', 'Guide p202'],
                    ['E6-00', 'Unité extérieure : défaut de démarrage du compresseur', 'Guide p202'],
                    ['E7-00', 'Unité extérieure : anomalie du moteur de ventilateur', 'Guide p202'],
                    ['H3-00', 'Unité extérieure : anomalie du commutateur haute pression', 'Guide p202'],
                    ['F3-00', 'Unité extérieure : température de refoulement anormale', 'Guide p203'],
                    ['U0-00', 'Unité extérieure : manque de réfrigérant', 'Guide p204'],
                    ['U2-00', 'Unité extérieure : défaut de tension d\'alimentation', 'Guide p204'],
                ],
                'entretien' => [],
                'remarque' => 'Liste complète des codes : Guide de référence installateur, chapitre 14.4 (p201 et suivantes).',
            ],
        ],
        // Notices professionnelles non accessibles en ligne : fiches à compléter par le bureau.
        ['slug' => 'frisquet-hydroconfort', 'categorie' => 'Chaudière gaz', 'marque' => 'Frisquet', 'modele' => 'Hydroconfort', 'statut' => 'a_completer', 'source_titre' => '', 'source_url' => '', 'contenu' => ['modeles' => '', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '']],
        ['slug' => 'elm-leblanc-megalis-condens', 'categorie' => 'Chaudière gaz', 'marque' => 'ELM Leblanc', 'modele' => 'Mégalis Condens', 'statut' => 'a_completer', 'source_titre' => 'Notice d\'utilisation Mégalis / Égalis Condens, réf. 6720811753 (2022/10) — notice destinée à l\'utilisateur, sans valeurs de réglage', 'source_url' => 'https://www.elmleblanc.fr/ocsmedia/optimized/full/o222794v47_6720811753.pdf', 'contenu' => ['modeles' => 'GVAC21-5M, GVAC24-5M, GVSC24-5M, GVSC14-5M', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '']],
        ['slug' => 'chaffoteaux-pigma-ultra', 'categorie' => 'Chaudière gaz', 'marque' => 'Chaffoteaux', 'modele' => 'Pigma Ultra', 'statut' => 'a_completer', 'source_titre' => '', 'source_url' => '', 'contenu' => ['modeles' => '', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '']],
        ['slug' => 'de-dietrich-naneo', 'categorie' => 'Chaudière gaz', 'marque' => 'De Dietrich', 'modele' => 'Naneo', 'statut' => 'a_completer', 'source_titre' => '', 'source_url' => '', 'contenu' => ['modeles' => '', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '']],
        ['slug' => 'vaillant-ecotec-plus', 'categorie' => 'Chaudière gaz', 'marque' => 'Vaillant', 'modele' => 'ecoTEC plus', 'statut' => 'a_completer', 'source_titre' => 'Notices professionnelles sur l\'espace pro Vaillant (myvaillantpro.fr, compte requis)', 'source_url' => '', 'contenu' => ['modeles' => '', 'sections' => [], 'codes' => [], 'entretien' => [], 'remarque' => '']],
    ];
}
