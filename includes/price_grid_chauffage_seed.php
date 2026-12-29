<?php
declare(strict_types=1);
// Prestations de chauffage ajoutées le 29/12/2026 (demande du propriétaire : environ 30 prestations
// en chauffage). SANS PRIX pour l'instant (0 = « prix à définir ») : le bureau les chiffre dans
// Dispatcher > Tarifs. Tant qu'une prestation déclarée n'a pas de prix, aucune facture n'est
// préparée automatiquement (review_finish()). Seuls les codes absents de la grille sont ajoutés.
// [métier, code, désignation, unité, prix HT]
return [
    ['chauffage', 'CH-MISE-SERVICE', 'Mise en service de chaudière', 'forfait', 0],
    ['chauffage', 'CH-ANALYSE', 'Analyse de combustion et réglage (CO / CO₂)', 'forfait', 0],
    ['chauffage', 'CH-CORPS-CHAUFFE', 'Nettoyage du corps de chauffe (échangeur principal)', 'forfait', 0],
    ['chauffage', 'CH-BRULEUR', 'Nettoyage ou remplacement du brûleur', 'forfait', 0],
    ['chauffage', 'CH-SIPHON', 'Nettoyage du siphon de condensats', 'forfait', 0],
    ['chauffage', 'CH-ECH-SANIT', 'Remplacement de l\'échangeur à plaques sanitaire', 'unite', 0],
    ['chauffage', 'CH-DETARTRAGE-ECH', 'Détartrage de l\'échangeur à plaques sanitaire', 'forfait', 0],
    ['chauffage', 'CH-VENTILATEUR', 'Remplacement du ventilateur / extracteur', 'unite', 0],
    ['chauffage', 'CH-PRESSOSTAT', 'Remplacement du pressostat (air ou eau)', 'unite', 0],
    ['chauffage', 'CH-BLOC-GAZ', 'Remplacement du bloc gaz (mécanisme gaz)', 'unite', 0],
    ['chauffage', 'CH-SOUPAPE', 'Remplacement de la soupape de sécurité chauffage 3 bar', 'unite', 0],
    ['chauffage', 'CH-PURGEUR', 'Remplacement du purgeur automatique', 'unite', 0],
    ['chauffage', 'CH-CAPTEUR-PRESSION', 'Remplacement du capteur de pression / manomètre', 'unite', 0],
    ['chauffage', 'CH-RADIATEUR', 'Remplacement de radiateur (chauffage central)', 'unite', 0],
    ['chauffage', 'CH-CONDUIT', 'Contrôle du conduit de fumée ou de la ventouse', 'forfait', 0],
];
