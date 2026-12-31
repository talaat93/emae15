<?php
declare(strict_types=1);
/**
 * Quiz notés de la formation. Une question : [énoncé, [bonne réponse, autres…], explication].
 * La PREMIÈRE réponse écrite ici est la bonne ; l'écran les mélange et n'envoie jamais laquelle
 * est juste. Seuil de réussite : FORMATION_SEUIL %.
 */
const FORMATION_SEUIL = 80;

function formation_quiz(): array
{
    return [
        'securite' => ['Sécurité', [
            ['Vous entrez chez un client : forte odeur de gaz. Que faites-vous en premier ?', ['Je ne touche à aucun interrupteur, j\'aère et je fais sortir tout le monde', 'J\'allume la lumière pour chercher la fuite', 'J\'appelle le bureau depuis la cuisine'], 'Une étincelle suffit : ni lumière, ni sonnette, ni téléphone à l\'intérieur.'],
            ['D\'où appelle-t-on les secours en cas de fuite de gaz ?', ['De l\'extérieur, loin de la fuite', 'De la pièce la plus éloignée', 'Du palier, dans l\'ascenseur'], 'On sort d\'abord, on appelle ensuite : 0 800 47 33 33 (GRDF) ou 18 / 112.'],
            ['Comment reconnaît-on le monoxyde de carbone (CO) ?', ['On ne le voit pas et on ne le sent pas : il faut un appareil de mesure', 'À son odeur d\'œuf pourri', 'À une fumée bleue près du brûleur'], 'Il est incolore et inodore. L\'odeur d\'œuf pourri est celle ajoutée au gaz.'],
            ['Un client et ses enfants ont mal à la tête et des nausées, chaudière en marche. Que faites-vous ?', ['J\'aère, j\'arrête l\'appareil si possible, je fais sortir tout le monde et j\'appelle le 15, le 18 ou le 112', 'Je termine le dépannage puis je leur conseille un médecin', 'Je baisse la température du chauffage'], 'Plusieurs personnes avec les mêmes signes au même endroit : pensez au CO.'],
            ['Vous mesurez 60 ppm de CO dans la pièce. Que dit la règle ?', ['Danger grave et immédiat : la chaudière reste à l\'arrêt', 'C\'est normal pour une chaudière ancienne', 'On note la valeur et on revient dans un an'], 'À partir de 50 ppm, la chaudière reste arrêtée jusqu\'à une remise en service dans des conditions normales (arrêté du 15 septembre 2009).'],
            ['Et si vous mesurez 25 ppm ?', ['Situation anormale : le tirage et la ventilation doivent être examinés', 'Situation normale, rien à signaler', 'La chaudière doit être remplacée'], 'Entre 10 et 50 ppm, la situation est anormale : le client doit être informé et des recherches sont nécessaires.'],
            ['Avant de toucher à une partie électrique, que faut-il avoir fait ?', ['Couper, empêcher la remise sous tension, puis vérifier l\'absence de tension', 'Éteindre la chaudière avec son bouton', 'Mettre des gants de jardinage'], 'Le bouton de la chaudière ne coupe pas toute la carte. Et seul un technicien habilité intervient.'],
            ['Une sécurité empêche la chaudière de démarrer. Peut-on la ponter pour dépanner le client ?', ['Non, jamais : on cherche la cause', 'Oui, juste pour la nuit', 'Oui, si le client signe un papier'], 'Une sécurité pontée peut provoquer une explosion ou une intoxication.'],
        ]],
        'lecon1' => ['Leçon 1', [
            ['Quels sont les trois éléments nécessaires à la combustion ?', ['Du gaz, de l\'air et une étincelle', 'Du gaz, de l\'eau et une étincelle', 'De l\'air, de l\'eau et du gaz'], 'Sans l\'un des trois, pas de flamme.'],
            ['Dans le corps de chauffe (échangeur fumées/eau), la flamme touche-t-elle l\'eau ?', ['Non : elle chauffe le métal, et le métal chauffe l\'eau', 'Oui, directement', 'Oui, mais seulement au démarrage'], 'L\'eau reste toujours à l\'intérieur des tubes.'],
            ['Quel est le rôle du bloc gaz ?', ['Ouvrir, fermer et doser le gaz', 'Mesurer la consommation de gaz', 'Mélanger le gaz et l\'eau'], 'Mesurer la consommation, c\'est le travail du compteur.'],
            ['À quoi sert le circulateur ?', ['À pousser l\'eau dans le circuit', 'À chauffer l\'eau', 'À augmenter la pression du gaz'], 'Sans lui, l\'eau n\'avance presque pas.'],
            ['Le circulateur est en panne. Que se passe-t-il ?', ['Le radiateur reste froid et le corps de chauffe surchauffe', 'Le radiateur devient brûlant', 'Rien : l\'eau avance toute seule'], 'La chaleur reste bloquée dans la chaudière, qui finit par se mettre en sécurité.'],
            ['Quand l\'eau sort du radiateur, elle est…', ['Plus froide qu\'à l\'entrée', 'Plus chaude qu\'à l\'entrée', 'À la même température'], 'Elle a donné une partie de sa chaleur à la pièce.'],
            ['Où va l\'eau après le radiateur ?', ['Elle retourne à la chaudière pour être chauffée à nouveau', 'À l\'égout', 'Au robinet de la cuisine'], 'Le chauffage est un circuit fermé.'],
        ]],
        'lecon2' => ['Leçon 2', [
            ['Pourquoi ne met-on pas l\'eau du chauffage dans la douche ?', ['Elle est sale et tourne toujours dans le même circuit', 'Elle est trop froide', 'Elle contient du gaz'], 'La douche a besoin d\'eau potable.'],
            ['À quoi sert l\'échangeur à plaques (eau/eau) ?', ['À passer la chaleur d\'une eau à l\'autre sans les mélanger', 'À filtrer l\'eau du robinet', 'À mélanger l\'eau chaude et l\'eau froide'], 'Les deux eaux passent de chaque côté de plaques en métal.'],
            ['Que fait la vanne 3 voies ?', ['Elle envoie l\'eau chaude vers les radiateurs ou vers l\'échangeur à plaques', 'Elle coupe le gaz', 'Elle vidange l\'installation'], 'C\'est un aiguillage.'],
            ['Quelle pièce prévient la carte qu\'un robinet d\'eau chaude est ouvert ?', ['Le détecteur de débit', 'Le thermostat d\'ambiance', 'Le manomètre'], 'On l\'appelle aussi fluxostat.'],
            ['Pendant la douche, que deviennent les radiateurs ?', ['Ils attendent : l\'eau chaude passe en priorité', 'Ils chauffent deux fois plus', 'Ils se vident'], 'Une douche dure peu : la maison n\'a pas le temps de refroidir.'],
            ['Les radiateurs chauffent, mais la douche est froide. Que vérifier en premier ?', ['Le détecteur de débit et la vanne 3 voies', 'Le circulateur et le brûleur', 'La ventouse'], 'Si les radiateurs chauffent, la flamme et le circulateur marchent.'],
            ['La pression du chauffage monte toute seule, robinet de remplissage bien fermé. Que soupçonner ?', ['Un échangeur à plaques percé', 'Un thermostat déréglé', 'Des piles usées'], 'L\'eau de ville a plus de pression : elle passe dans le chauffage par la plaque percée.'],
        ]],
        'lecon3' => ['Leçon 3', [
            ['Le circulateur est-il un capteur ou un actionneur ?', ['Un actionneur : il agit', 'Un capteur : il mesure', 'Ni l\'un ni l\'autre'], 'Il reçoit un ordre de la carte et pousse l\'eau.'],
            ['Laquelle de ces pièces est un capteur ?', ['Le pressostat d\'air', 'L\'extracteur', 'Le bloc gaz'], 'Il informe la carte que l\'air circule.'],
            ['Pourquoi l\'extracteur démarre-t-il avant la flamme ?', ['Pour que les fumées puissent sortir dès le début', 'Pour refroidir la carte', 'Pour faire monter la pression d\'eau'], 'La carte attend la preuve que l\'air passe.'],
            ['Dans quel ordre se fait l\'allumage ?', ['Extracteur, pressostat, étincelle et gaz, puis contrôle de la flamme', 'Gaz, étincelle, extracteur, puis pressostat', 'Étincelle, extracteur, gaz, puis circulateur'], 'On prouve d\'abord que l\'air passe, ensuite seulement on envoie le gaz.'],
            ['La carte envoie le gaz, mais ne détecte pas de flamme. Que fait-elle ?', ['Elle coupe le gaz en quelques secondes', 'Elle augmente le gaz', 'Elle attend une minute'], 'Sinon, le gaz s\'accumulerait.'],
            ['Quelle pièce prouve que la flamme existe ?', ['La sonde d\'ionisation', 'La sonde de départ', 'Le manomètre'], 'Un très faible courant passe dans la flamme.'],
            ['L\'extracteur tourne, mais il n\'y a pas d\'étincelle. Quelle sécurité bloque ?', ['Le pressostat d\'air', 'La soupape', 'Le thermostat d\'ambiance'], 'Il n\'a pas confirmé que l\'air passe.'],
        ]],
        'entretien' => ['Entretien annuel', [
            ['À quel rythme l\'entretien d\'une chaudière de 4 à 400 kW est-il obligatoire ?', ['Une fois par année civile', 'Tous les deux ans', 'Seulement en cas de panne'], 'C\'est vrai pour le gaz, le fioul, le bois et les granulés.'],
            ['Dans quel ordre travaille-t-on ?', ['Sécuriser, nettoyer, régler, puis mesurer', 'Mesurer, régler, nettoyer, puis sécuriser', 'Nettoyer, mesurer, puis sécuriser'], 'Une mesure faite sur une chaudière sale ne vaut rien après nettoyage.'],
            ['Que faites-vous avant d\'ouvrir la chaudière ?', ['J\'arrête, je laisse refroidir, je coupe le courant et le combustible', 'J\'appuie seulement sur le bouton arrêt', 'Je démarre à pleine puissance pour bien chauffer'], 'Le bouton ne coupe ni le courant partout, ni le combustible.'],
            ['Comment contrôle-t-on le vase d\'expansion ?', ['Avec l\'eau à 0 bar, à la valve', 'Avec le circuit en pression', 'En tapant dessus'], 'En pression, on mesurerait l\'eau à travers la membrane.'],
            ['Quand mesure-t-on le CO dans la pièce ?', ['À la fin, après les réglages', 'En premier, avant de nettoyer', 'Seulement si le client le demande'], 'On vérifie la chaudière dans l\'état où on la laisse au client.'],
            ['Quel contrôle est propre à une chaudière à condensation ?', ['Le siphon et l\'évacuation des condensats', 'Le gicleur', 'Le décendrage'], 'Un siphon bouché peut arrêter la chaudière ou laisser passer des fumées.'],
            ['Sur quelle chaudière trouve-t-on un gicleur ?', ['La chaudière à fioul', 'La chaudière à granulés', 'La chaudière électrique'], 'Le gicleur pulvérise le fioul en fines gouttes.'],
            ['Dans quel délai l\'attestation d\'entretien est-elle établie ?', ['Dans les 15 jours après la visite', 'Dans les 6 mois', 'Il n\'y a pas de délai'], 'Le client la garde ensuite au moins 2 ans.'],
            ['Vous n\'avez pas pu faire un contrôle. Que notez-vous ?', ['Que le contrôle n\'a pas été fait, et pourquoi', 'Qu\'il est bon, comme l\'an dernier', 'Rien, le client ne le verra pas'], 'L\'attestation engage votre responsabilité.'],
        ]],
        'pannes' => ['30 pannes', [
            ['L\'écran est éteint. Premier suspect ?', ['Le disjoncteur', 'Le bloc gaz', 'Le circulateur'], 'On commence toujours par le plus simple : le courant.'],
            ['La flamme s\'allume puis s\'éteint au bout de quelques secondes. Premier suspect ?', ['La sonde d\'ionisation', 'Le vase d\'expansion', 'Le thermostat d\'ambiance'], 'La carte n\'a pas la preuve de la flamme : elle coupe.'],
            ['La pression monte fort à chaud et la soupape coule. Premier suspect ?', ['Le vase d\'expansion', 'La sonde d\'ionisation', 'La vanne 3 voies'], 'Sans air dans le vase, l\'eau qui se dilate n\'a plus de place.'],
            ['Un radiateur est chaud en bas et froid en haut. Que contient-il ?', ['De l\'air', 'De la boue', 'Du calcaire'], 'L\'air monte : on purge, puis on contrôle la pression.'],
            ['Un radiateur est chaud en haut et froid en bas, au milieu. Que contient-il ?', ['De la boue', 'De l\'air', 'Du gaz'], 'La boue est lourde : elle se dépose en bas.'],
            ['Un seul radiateur reste froid après l\'été. Premier suspect ?', ['La tige du robinet thermostatique', 'La carte électronique', 'Le circulateur'], 'Les autres radiateurs chauffent : la chaudière et le circulateur marchent.'],
            ['À froid, quelle pression attend-on en général sur une installation de maison ?', ['Entre 1 et 1,5 bar', 'Entre 3 et 4 bar', 'Moins de 0,5 bar'], 'À 3 bar, la soupape s\'ouvre. La notice donne la valeur exacte.'],
            ['La chaudière démarre et s\'arrête sans cesse. Que vérifier d\'abord ?', ['Que l\'eau circule bien et que les radiateurs sont ouverts', 'La couleur de la façade', 'Le débit de la douche'], 'La chaleur ne part pas assez vite : la température monte et la chaudière s\'arrête.'],
            ['Un code défaut s\'affiche. Que faire avant de réarmer ?', ['Le noter ou le photographier, puis lire la notice', 'Réarmer plusieurs fois de suite', 'Couper le gaz et partir'], 'Le code oriente la recherche ; il peut disparaître au réarmement.'],
            ['Quand soupçonne-t-on la carte électronique ?', ['En dernier, quand tout le reste a été contrôlé', 'En premier, elle est souvent en cause', 'Dès que l\'eau est tiède'], 'C\'est une pièce chère, souvent changée à tort.'],
        ]],
    ] + formation_ce_quiz() + formation_fi_quiz() + formation_cd_quiz();
}

/** Repère stable et muet d'une réponse : ne dit pas laquelle est la bonne. */
function formation_quiz_cle(string $quiz, int $q, string $reponse): string
{
    return substr(hash('sha256', $quiz.'|'.$q.'|'.$reponse), 0, 10);
}

/** Réponses d'une question dans un ordre mélangé mais toujours le même. */
function formation_quiz_reponses(string $quiz, int $q): array
{
    $out = [];
    foreach (formation_quiz()[$quiz][1][$q][1] as $r) $out[formation_quiz_cle($quiz, $q, $r)] = $r;
    ksort($out, SORT_STRING);
    return $out;
}

/** Correction. $donnees : [n° de question => clé]. Retour : ['score', 'total', 'fautes' => n° des questions ratées]. */
function formation_quiz_corriger(string $quiz, array $donnees): array
{
    $qs = formation_quiz()[$quiz][1]; $fautes = [];
    foreach ($qs as $i => $q) {
        if (!hash_equals(formation_quiz_cle($quiz, $i, $q[1][0]), (string)($donnees[$i] ?? ''))) $fautes[] = $i;
    }
    return ['score' => count($qs) - count($fautes), 'total' => count($qs), 'fautes' => $fautes];
}
