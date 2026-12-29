<?php
declare(strict_types=1);
/**
 * Livraison 28 : le débouchage devient une famille de la plomberie (le métier « Débouchage »
 * n'est plus proposé à la création). Ajouté une fois (migration v15.82), ajouts seulement.
 * Même format que includes/referentiel_v2_seed.php.
 */
return [
    'familles' => [
        'plomberie' => [
            'Débouchage' => ['Évacuation WC', 'Évacuation évier / lavabo', 'Évacuation douche / baignoire',
                             'Canalisation extérieure / regard', 'Colonne d\'évacuation', 'Fosse septique / micro-station'],
        ],
    ],
    'marques' => [],
    'pannes' => [
        'plomberie|Débouchage' => ['WC bouché', 'Évier bouché', 'Lavabo bouché', 'Douche ou baignoire bouchée', 'Évacuation lente',
            'Mauvaises odeurs', 'Bruits de glouglou dans les évacuations', 'Canalisation principale bouchée', 'Remontée d\'eaux usées',
            'Regard plein', 'Colonne d\'immeuble bouchée', 'Racines dans la canalisation', 'Fosse septique pleine / à vidanger',
            'Inspection caméra à prévoir'],
    ],
    'intitules' => [
        'plomberie|Débouchage' => ['Débouchage WC', 'Débouchage évier', 'Débouchage lavabo', 'Débouchage douche / baignoire',
            'Débouchage canalisation principale', 'Hydrocurage', 'Inspection caméra', 'Curage de regard', 'Débouchage de colonne',
            'Vidange fosse septique'],
    ],
];
