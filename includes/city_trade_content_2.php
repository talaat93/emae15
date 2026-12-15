<?php
declare(strict_types=1);

/* ═══════════════════════════════════════════════════
   TEXTES D'ORIGINE DES 11 VILLES AJOUTÉES LE 04/12/2026
   Mêmes règles que includes/city_trade_content.php (faits vérifiables, aucun délai chiffré,
   aucune note, aucun prix, pas de « base de Dole » : aucune de ces villes n'est à moins
   d'une vingtaine de km). Pas de page plombier pour ces villes (city_sans_plomberie()).
   Fusionnés dans city_texts_seed().
═══════════════════════════════════════════════════ */
function city_texts_seed_dec2026(): array
{
    return [
        /* ─── Côte-d'Or ─── */
        'chenove' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Chenôve (21), sud de Dijon | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Chenôve, au sud de Dijon",
                'meta' => "Chenôve, Marsannay-la-Côte, Longvic, Perrigny-lès-Dijon : panne de courant, chaudière, pompe à chaleur, clim. Prix annoncé avant de partir.",
                'intro' => "Chenôve, juste au sud de notre base de Dijon, mêle les immeubles du quartier du Mail, construits dans les années 1960 et 1970, le vieux bourg au pied de la côte et des quartiers de maisons plus récents. Une panne de courant dans un appartement, une chaudière qui se met en sécurité dans une maison, une pompe à chaleur qui affiche un code d'erreur : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons aussi à Marsannay-la-Côte, Longvic, Perrigny-lès-Dijon et Ouges.",
                'local' => [
                    ["Appartements et chauffage collectif", "Dans beaucoup d'immeubles de Chenôve, le chauffage est collectif : nous intervenons sur ce qui dépend de votre logement (tableau électrique, radiateurs, robinets thermostatiques, climatisation), et nous vous disons franchement quand la panne relève du syndic ou du bailleur."],
                    ["Maisons du vieux bourg", "Au pied de la côte, autour des anciens pressoirs des ducs de Bourgogne, les maisons anciennes ont souvent une électricité refaite par morceaux et une chaudière d'un autre âge : nous faisons le point et vous remettons un devis gratuit, poste par poste."],
                ],
                'faq' => [
                    ["Intervenez-vous dans les immeubles du Mail ?", "Oui, pour tout ce qui concerne votre logement : électricité, radiateurs, chauffe-eau électrique, climatisation. Pour une panne de la chaufferie collective, prévenez votre syndic ou votre bailleur : c'est lui qui fait intervenir son prestataire."],
                    ["Faites-vous l'entretien des chaudières à Chenôve ?", "Oui, l'entretien annuel des chaudières gaz et fioul et des pompes à chaleur. Le prix (hors déplacement) est affiché sur notre page Tarifs, et vous pouvez choisir un créneau en ligne depuis la page chauffagiste."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Chenôve (21) – chaudière gaz, PAC, entretien | EMAE",
                'h1' => "Chauffagiste à Chenôve : chaudières, pompes à chaleur et entretien",
                'meta' => "Chaudière gaz en panne, pompe à chaleur en défaut, entretien annuel à Chenôve, Marsannay, Longvic : chauffagiste, prix annoncé avant de partir.",
                'intro' => "Une chaudière gaz murale qui se met en sécurité, une pression qui chute, des radiateurs tièdes dans une maison au pied de la côte : à Chenôve et dans le sud de la métropole, tout près de notre base de Dijon, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons s'il faut couper quelque chose en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Pour l'entretien annuel, vous pouvez aussi choisir un créneau en ligne. Nous intervenons sur chaudières gaz et fioul, pompes à chaleur et circuits de radiateurs, à Chenôve comme à Marsannay-la-Côte, Longvic ou Perrigny-lès-Dijon.",
                'local' => [
                    ["Chaudières gaz murales", "Dans les maisons et les appartements à chauffage individuel, la chaudière gaz murale reste l'appareil le plus courant. Une mise en sécurité répétée vient souvent de la pression, de l'évacuation des fumées ou de l'allumage : le diagnostic dit lequel."],
                    ["Passer à la pompe à chaleur", "En maison, remplacer une vieille chaudière par une pompe à chaleur air-eau se prépare : dimensionnement, emplacement de l'unité extérieure, radiateurs existants. Nous vous disons franchement si votre maison s'y prête avant de faire un devis."],
                ],
                'faq' => [
                    ["Ma chaudière affiche un code d'erreur : que faire ?", "Notez le code et la marque, puis essayez un seul réarmement en suivant la notice. Si le défaut revient, ne réarmez pas en boucle : appelez-nous avec ces informations, cela aide à venir avec la bonne pièce."],
                    ["Mes radiateurs chauffent en bas mais pas en haut : pourquoi ?", "C'est souvent de l'air dans le circuit. Purgez les radiateurs chaudière arrêtée, puis remettez la pression au niveau indiqué sur la notice. Si cela revient souvent, une fuite ou un vase d'expansion est à vérifier."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Chenôve (21) – panne, tableau, mise aux normes | EMAE",
                'h1' => "Électricien à Chenôve : pannes, tableaux et mises en sécurité",
                'meta' => "Panne de courant, disjoncteur qui saute, tableau ancien à Chenôve, Marsannay-la-Côte, Longvic : électricien, prix du déplacement annoncé avant.",
                'intro' => "Un disjoncteur qui saute dès qu'on branche le four, une pièce sans lumière, une prise qui chauffe dans un appartement des années 1970 : à Chenôve, tout près de notre base de Dijon, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier et s'il faut couper le courant en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien cherche la cause et vous donne le prix de la réparation avant de commencer. Nous intervenons en appartement comme en maison, à Chenôve, Marsannay-la-Côte, Longvic et dans les communes voisines.",
                'local' => [
                    ["Tableaux d'origine en appartement", "Dans les immeubles construits dans les années 1960 et 1970, le tableau d'origine a souvent peu de circuits et pas de protection différentielle 30 mA sur toutes les lignes. Nous proposons une mise en sécurité adaptée au logement, avec un devis gratuit."],
                    ["Avant une location ou une vente", "Propriétaire bailleur ou vendeur : nous corrigeons les points relevés par le diagnostic électrique et vous remettons une facture détaillée des travaux réalisés."],
                ],
                'faq' => [
                    ["Le disjoncteur saute quand plusieurs appareils tournent : pourquoi ?", "Soit l'abonnement est trop juste, soit un circuit est surchargé. Notez ce qui fonctionnait au moment de la coupure : nous vérifions la répartition des circuits et vous proposons la solution la plus simple."],
                    ["Intervenez-vous pour les parties communes d'un immeuble ?", "Pour les parties communes, c'est le syndic qui commande les travaux. Nous intervenons sur l'installation de votre logement, depuis votre tableau."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Chenôve (21) – dépannage, entretien, pose | EMAE",
                'h1' => "Climatisation à Chenôve : dépannage, entretien et installation",
                'meta' => "Clim en panne ou à installer à Chenôve, Marsannay-la-Côte, Longvic : dépannage, entretien, pompe à chaleur air-air réversible. Prix annoncé avant.",
                'intro' => "Un appartement en étage élevé qui devient une étuve en juillet, une climatisation qui goutte sur le parquet, un appareil qui ne démarre plus : à Chenôve, tout près de notre base de Dijon, appelez-nous avec la marque et le message affiché. Nous faisons le point au téléphone, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien et l'installation de climatisations et de pompes à chaleur air-air réversibles, en appartement comme en maison, à Chenôve et dans les communes voisines du sud de Dijon.",
                'local' => [
                    ["Climatiser un appartement", "En immeuble, l'unité extérieure se pose sur un balcon ou une façade avec l'accord de la copropriété. Nous vous fournissons les caractéristiques de l'appareil et du bruit pour votre demande."],
                    ["Une seule machine pour l'été et l'hiver", "Une pompe à chaleur air-air réversible rafraîchit l'été et chauffe à la mi-saison, souvent pour moins cher que des convecteurs électriques. Nous dimensionnons l'appareil selon la pièce et son exposition."],
                ],
                'faq' => [
                    ["Ma clim goutte à l'intérieur : que faire ?", "Arrêtez-la : l'évacuation des condensats est souvent bouchée ou la pente mauvaise. Ne la remettez pas en route avant le passage du technicien, pour éviter un dégât des eaux."],
                    ["Faut-il l'accord de la copropriété pour installer une clim ?", "Oui, dès que l'unité extérieure est visible ou posée sur une partie commune. Nous vous donnons les informations à joindre à votre demande au syndic."],
                ],
            ],
        ],
        'fontaine-les-dijon' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Fontaine-lès-Dijon (21) | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Fontaine-lès-Dijon",
                'meta' => "Fontaine-lès-Dijon, Talant, Daix, Ahuy, Hauteville : panne de courant, chaudière, pompe à chaleur, clim. Prix annoncé avant de partir.",
                'intro' => "Sur sa colline au nord-ouest de Dijon, où se trouve l'une de nos bases, Fontaine-lès-Dijon, où est né saint Bernard, est une commune surtout résidentielle : vieux village autour de l'église, maisons des années 1970 à 1990 et petites résidences. Quand le courant saute, que la chaudière s'arrête ou que la pompe à chaleur se met en défaut, appelez-nous et décrivez la panne. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons aussi à Talant, Daix, Ahuy, Hauteville-lès-Dijon et Messigny-et-Vantoux.",
                'local' => [
                    ["Pavillons à rénover", "Beaucoup de maisons de Fontaine ont gardé leur tableau électrique et leur chaudière d'origine. Lors d'une rénovation, nous vous aidons à décider quoi remplacer en premier, avec un devis gratuit pour chaque poste."],
                    ["Maisons du vieux village", "Dans les maisons anciennes du haut de la colline, murs épais et pièces en enfilade compliquent le passage des câbles et des tuyaux : nous vous expliquons le tracé prévu avant de commencer."],
                ],
                'faq' => [
                    ["Intervenez-vous à Fontaine-lès-Dijon et à Talant ?", "Oui, ainsi qu'à Daix, Ahuy, Hauteville-lès-Dijon, Messigny-et-Vantoux, Asnières-lès-Dijon et dans les communes voisines. Votre adresse n'est pas citée ? Appelez-nous pour vérifier."],
                    ["Pouvez-vous remplacer ma vieille chaudière par une pompe à chaleur ?", "Oui, si la maison s'y prête : nous regardons l'isolation, les radiateurs et l'emplacement de l'unité extérieure avant de vous remettre un devis gratuit."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Fontaine-lès-Dijon (21) – chaudière, PAC | EMAE",
                'h1' => "Chauffagiste à Fontaine-lès-Dijon : dépannage, entretien, remplacement",
                'meta' => "Chaudière gaz ou fioul en panne, pompe à chaleur, entretien annuel à Fontaine-lès-Dijon, Talant, Daix, Ahuy : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière qui ne redémarre plus un soir de novembre, un ballon qui ne donne plus d'eau chaude, une pompe à chaleur qui givre : à Fontaine-lès-Dijon et sur les communes de la colline, à quelques kilomètres de notre base de Dijon, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons sur chaudières gaz et fioul, pompes à chaleur air-eau, radiateurs et thermostats, pour le dépannage, l'entretien annuel et le remplacement, à Fontaine comme à Talant, Daix ou Ahuy.",
                'local' => [
                    ["Chaudières des années 1990", "Dans les pavillons construits il y a trente ans, beaucoup de chaudières arrivent en fin de vie : pièces difficiles à trouver, rendement en baisse. Nous vous disons franchement si une réparation vaut encore le coup."],
                    ["L'entretien, avant l'hiver", "L'entretien annuel est obligatoire et évite la panne aux premiers froids. Prenez rendez-vous en ligne en septembre ou en octobre, quand les créneaux sont plus faciles à trouver."],
                ],
                'faq' => [
                    ["Ma chaudière démarre puis s'arrête : que faire ?", "Notez le code affiché, vérifiez la pression et, pour le gaz, que le robinet d'arrivée est ouvert. Après un réarmement sans succès, appelez-nous plutôt que d'insister."],
                    ["Intervenez-vous sur les chaudières fioul ?", "Oui : dépannage, entretien et remplacement, y compris pour passer du fioul à une pompe à chaleur ou à une chaudière à granulés."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Fontaine-lès-Dijon (21) – panne, tableau | EMAE",
                'h1' => "Électricien à Fontaine-lès-Dijon : pannes, tableaux et rénovation",
                'meta' => "Panne de courant, disjoncteur, tableau à remplacer, prises à ajouter à Fontaine-lès-Dijon, Talant, Daix : électricien, prix annoncé avant de partir.",
                'intro' => "Le différentiel qui saute la nuit, une prise qui grésille, un tableau à fusibles à remplacer avant de refaire la cuisine : à Fontaine-lès-Dijon, à quelques kilomètres de notre base de Dijon, appelez-nous et décrivez ce qui se passe. Nous vous disons s'il faut couper un circuit en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer. Nous intervenons en maison comme en appartement, à Fontaine, Talant, Daix, Ahuy et Hauteville-lès-Dijon, pour les pannes, les mises en sécurité et les rénovations.",
                'local' => [
                    ["Rénover sans tout casser", "Dans une maison habitée, nous passons les nouveaux circuits par les combles, les plinthes ou des goulottes discrètes quand c'est possible, et nous vous montrons le tracé avant de commencer."],
                    ["Extérieurs et garages", "Éclairage de jardin, prise de terrasse, portail ou garage : ces circuits exposés à l'humidité sont une cause fréquente de différentiel qui saute. Nous les contrôlons et les protégeons."],
                ],
                'faq' => [
                    ["Le différentiel saute la nuit sans raison : pourquoi ?", "Souvent un appareil qui se met en route seul (chauffe-eau en heures creuses, congélateur, pompe) ou un défaut d'isolement dehors. Notez l'heure des coupures : cela aide beaucoup au diagnostic."],
                    ["Pouvez-vous ajouter des prises dans une pièce ?", "Oui, avec un circuit adapté et protégé au tableau. Nous vous donnons le prix avant de commencer."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Fontaine-lès-Dijon (21) – pose, entretien | EMAE",
                'h1' => "Climatisation à Fontaine-lès-Dijon : installation, entretien et dépannage",
                'meta' => "Climatisation ou pompe à chaleur air-air à installer, entretenir ou dépanner à Fontaine-lès-Dijon, Talant, Daix, Ahuy. Prix annoncé avant de partir.",
                'intro' => "Des chambres sous les toits où l'on ne dort plus en été, une climatisation qui souffle tiède, une unité extérieure bruyante : à Fontaine-lès-Dijon, à quelques kilomètres de notre base de Dijon, appelez-nous avec la marque de l'appareil ou la surface à rafraîchir. Pour une panne, nous vous annonçons le créneau et le prix du déplacement avant de partir ; pour une installation, nous venons voir la maison avant de vous remettre un devis gratuit. Nous posons, entretenons et dépannons climatisations et pompes à chaleur air-air réversibles, à Fontaine comme à Talant, Daix, Ahuy et Hauteville-lès-Dijon.",
                'local' => [
                    ["Combles et étages", "Les chambres aménagées sous la toiture chauffent vite l'été. Un appareil bien placé, avec une unité intérieure par pièce ou une gainable dans les combles, règle le problème sans bruit la nuit."],
                    ["Voisinage et bruit", "En lotissement, l'unité extérieure doit être placée loin des fenêtres voisines et posée sur des supports antivibratiles. Nous en tenons compte dès la visite."],
                ],
                'faq' => [
                    ["Une clim peut-elle aussi chauffer ?", "Oui : une pompe à chaleur air-air réversible chauffe l'hiver et rafraîchit l'été. Elle complète bien un chauffage existant ou remplace des convecteurs électriques."],
                    ["Quand faire entretenir ma climatisation ?", "Une fois par an, au printemps de préférence, avant la saison chaude. Entre deux visites, nettoyez les filtres vous-même régulièrement."],
                ],
            ],
        ],
        'is-sur-tille' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Is-sur-Tille (21) et environs | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Is-sur-Tille et dans la vallée de la Tille",
                'meta' => "Is-sur-Tille, Marcilly-sur-Tille, Til-Châtel, Gemeaux, Diénay : panne de courant, chaudière fioul ou gaz, PAC, clim. Prix annoncé avant de partir.",
                'intro' => "À environ 25 kilomètres au nord de Dijon, Is-sur-Tille est une petite ville traversée par la Tille et connue pour sa gare, longtemps carrefour ferroviaire. Autour, de Marcilly-sur-Tille à Til-Châtel et Gemeaux, les villages comptent beaucoup de maisons anciennes en pierre et de pavillons plus récents. Une panne de courant, une chaudière fioul qui ne redémarre plus, une pompe à chaleur en défaut : appelez-nous et décrivez la panne. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Fioul, bois et pompes à chaleur", "Dans les villages de la vallée de la Tille, loin du réseau de gaz, on se chauffe souvent au fioul, au bois ou à la pompe à chaleur. Nous dépannons, entretenons et remplaçons ces trois types d'équipements."],
                    ["Maisons de village en pierre", "Grandes pièces, murs épais, installations électriques reprises au fil des générations : nous adaptons le diagnostic à ce bâti et vous remettons un devis gratuit, poste par poste."],
                ],
                'faq' => [
                    ["Venez-vous jusqu'à Is-sur-Tille ?", "Oui, ainsi qu'à Marcilly-sur-Tille, Til-Châtel, Gemeaux, Diénay, Villecomte, Spoy, Échevannes et dans les communes voisines. Le délai réel dépend des interventions en cours ; nous vous le confirmons au téléphone avant de partir."],
                    ["Pouvez-vous remplacer une chaudière fioul ?", "Oui : par une nouvelle chaudière, une pompe à chaleur ou une chaudière à granulés, selon la maison. Nous venons voir l'installation avant de vous remettre un devis gratuit."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Is-sur-Tille (21) – fioul, granulés, PAC | EMAE",
                'h1' => "Chauffagiste à Is-sur-Tille : chaudières fioul, granulés et pompes à chaleur",
                'meta' => "Chaudière fioul ou granulés en panne, pompe à chaleur, entretien annuel à Is-sur-Tille, Til-Châtel, Gemeaux, Marcilly : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière fioul qui se met en sécurité, une chaudière à granulés qui s'encrasse, une pompe à chaleur qui givre par grand froid : à Is-sur-Tille et dans les villages de la Tille, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons s'il faut couper quelque chose en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières fioul, gaz, bois et granulés et des pompes à chaleur, à Is-sur-Tille comme à Til-Châtel, Gemeaux ou Marcilly-sur-Tille.",
                'local' => [
                    ["Chaudières fioul", "Une chaudière fioul qui se met en sécurité, c'est souvent le brûleur, le filtre ou une cuve presque vide. Vérifiez le niveau de la cuve avant d'appeler : cela peut vous éviter un déplacement."],
                    ["Chaudières à granulés et à bois", "Une chaudière à granulés demande un ramonage, un nettoyage du foyer et un entretien annuel. Nous intervenons sur les chaudières à granulés et à bois, en dépannage comme en entretien."],
                ],
                'faq' => [
                    ["Ma chaudière fioul ne démarre plus : que faire ?", "Vérifiez le niveau de la cuve et faites un seul réarmement en suivant la notice. Si le brûleur se remet en défaut, appelez-nous : ne réarmez pas en boucle, le fioul peut s'accumuler dans le foyer."],
                    ["Entretenez-vous les chaudières à granulés ?", "Oui : nettoyage du foyer et de l'échangeur, contrôle de la combustion et des sécurités, attestation d'entretien. Prenez rendez-vous de préférence avant l'hiver."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Is-sur-Tille (21) – panne, tableau, rénovation | EMAE",
                'h1' => "Électricien à Is-sur-Tille : pannes, tableaux et maisons anciennes",
                'meta' => "Panne de courant, disjoncteur qui saute, tableau ancien à Is-sur-Tille, Til-Châtel, Gemeaux, Marcilly-sur-Tille : électricien, prix annoncé avant.",
                'intro' => "Une maison de village sans courant après un orage, un tableau à fusibles qui fait encore tourner tout le logement, un disjoncteur qui saute quand le chauffage se met en route : à Is-sur-Tille et dans la vallée de la Tille, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer, en maison ancienne comme en pavillon récent.",
                'local' => [
                    ["Après un orage", "En campagne, les orages font sauter les protections et peuvent abîmer les appareils. Nous vérifions l'installation, remplaçons ce qui a souffert et vous conseillons sur la pose d'un parafoudre."],
                    ["Dépendances et ateliers", "Granges, ateliers, garages : ces bâtiments ont souvent une électricité ajoutée après coup. Nous la remettons en sécurité avec une protection adaptée aux outils et à l'humidité."],
                ],
                'faq' => [
                    ["Faut-il un parafoudre dans ma maison ?", "Il est conseillé, et parfois obligatoire selon la zone et le type de ligne. Nous vérifions votre installation et vous disons si un parafoudre est utile chez vous."],
                    ["Le courant a sauté après l'orage et ne revient pas : que faire ?", "Vérifiez le disjoncteur général et le tableau. S'il ne se réarme pas, ou si un appareil sent le brûlé, coupez tout et appelez-nous."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Is-sur-Tille (21) – PAC air-air, entretien | EMAE",
                'h1' => "Climatisation et pompe à chaleur air-air à Is-sur-Tille",
                'meta' => "Pompe à chaleur air-air réversible, clim en panne ou à installer à Is-sur-Tille, Til-Châtel, Gemeaux : dépannage, entretien, pose. Prix annoncé avant.",
                'intro' => "À Is-sur-Tille, une climatisation sert souvent deux fois : une pompe à chaleur air-air réversible chauffe la maison en hiver, à côté d'un poêle ou d'une chaudière, et la rafraîchit pendant les étés de plus en plus chauds. Un appareil qui ne démarre plus, qui goutte ou qui affiche un code d'erreur ? Appelez-nous avec la marque : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons ces appareils à Is-sur-Tille et dans les villages de la Tille.",
                'local' => [
                    ["En complément d'un chauffage existant", "Dans une maison chauffée au fioul ou au bois, une pompe à chaleur air-air dans la pièce de vie réduit la consommation à la mi-saison. Nous vous aidons à choisir la puissance utile."],
                    ["Grandes pièces de maisons anciennes", "Plafonds hauts, murs épais : une pièce de maison ancienne se climatise autrement qu'un pavillon. Nous venons mesurer avant de proposer un appareil."],
                ],
                'faq' => [
                    ["Une pompe à chaleur air-air suffit-elle pour chauffer ?", "Pour une pièce ou un niveau bien isolé, oui ; pour une grande maison ancienne, elle complète plutôt le chauffage principal. Nous vous le disons franchement avant le devis."],
                    ["Ma clim ne fait plus de froid : est-ce le gaz ?", "Pas forcément : un filtre très encrassé ou une unité extérieure obstruée donnent le même symptôme. Nettoyez les filtres ; si rien ne change, appelez-nous."],
                ],
            ],
        ],
        'nuits-saint-georges' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Nuits-Saint-Georges (21) | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Nuits-Saint-Georges",
                'meta' => "Nuits-Saint-Georges, Premeaux-Prissey, Vosne-Romanée, Quincey, Agencourt : panne de courant, chaudière, PAC, clim. Prix annoncé avant de partir.",
                'intro' => "Entre Dijon, où se trouve l'une de nos bases, et Beaune, Nuits-Saint-Georges a donné son nom aux vins de la Côte de Nuits : maisons vigneronnes en pierre avec leurs caves, centre ancien, quartiers plus récents vers la plaine. Une panne de courant, une chaudière qui s'arrête, une climatisation en défaut en pleine chaleur : appelez-nous et décrivez la panne. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons aussi à Premeaux-Prissey, Vosne-Romanée, Quincey, Agencourt et Comblanchien.",
                'local' => [
                    ["Maisons vigneronnes", "Murs de pierre épais, caves voûtées, pièces hautes : l'électricité et le chauffage y ont souvent été refaits par morceaux. Nous faisons le point et vous remettons un devis gratuit, poste par poste."],
                    ["Domaines et locaux professionnels", "Caves, cuveries, bureaux, boutiques : nous intervenons aussi pour les professionnels de la Côte, en électricité, chauffage et climatisation, avec une facture au nom de l'entreprise."],
                ],
                'faq' => [
                    ["Intervenez-vous dans les villages de la Côte de Nuits ?", "Oui : Premeaux-Prissey, Vosne-Romanée, Quincey, Agencourt, Boncourt-le-Bois, Comblanchien, Villars-Fontaine, Chaux et les communes voisines. Votre adresse n'est pas citée ? Appelez-nous pour vérifier."],
                    ["Travaillez-vous pour les domaines viticoles ?", "Oui, pour l'électricité, le chauffage et la climatisation des bâtiments : bureaux, caveaux de dégustation, locaux du personnel, avec une facture au nom du domaine."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Nuits-Saint-Georges (21) – chaudière, PAC | EMAE",
                'h1' => "Chauffagiste à Nuits-Saint-Georges : chaudières, pompes à chaleur, entretien",
                'meta' => "Chaudière gaz ou fioul en panne, pompe à chaleur, entretien annuel à Nuits-Saint-Georges, Premeaux, Quincey, Agencourt : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière qui se met en sécurité dans une maison de pierre, des radiateurs froids à l'étage, une pompe à chaleur qui affiche un code d'erreur : à Nuits-Saint-Georges et dans les villages de la Côte, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons sur chaudières gaz, fioul et granulés, pompes à chaleur et radiateurs, pour le dépannage, l'entretien annuel et le remplacement, à Nuits comme à Premeaux-Prissey, Quincey ou Agencourt.",
                'local' => [
                    ["Chauffer une maison de pierre", "Les murs épais gardent la fraîcheur et mettent longtemps à chauffer : une régulation bien réglée, avec une température stable, est souvent plus efficace que de relancer le chauffage à fond."],
                    ["Gaz en ville, fioul dans les villages", "Le gaz est courant dans le centre de Nuits ; dans les villages de la Côte et de la plaine, on trouve davantage de chaudières fioul et de pompes à chaleur. Nous intervenons sur toutes."],
                ],
                'faq' => [
                    ["Faut-il purger mes radiateurs chaque année ?", "C'est utile en début de saison, surtout aux étages. Purgez chaudière arrêtée, puis remettez la pression au niveau indiqué par la notice."],
                    ["Pouvez-vous installer une pompe à chaleur dans une maison ancienne ?", "Souvent oui, avec des radiateurs adaptés ou un appoint prévu. Nous venons voir la maison avant de vous remettre un devis gratuit, sans promesse de rendement qui ne tiendrait pas."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Nuits-Saint-Georges (21) – panne, rénovation | EMAE",
                'h1' => "Électricien à Nuits-Saint-Georges : pannes, mises aux normes, rénovation",
                'meta' => "Panne de courant, tableau ancien, mise aux normes à Nuits-Saint-Georges, Premeaux-Prissey, Quincey, Comblanchien : électricien, prix annoncé avant.",
                'intro' => "Une cave sans lumière, un disjoncteur qui saute dans une vieille maison du centre, un tableau à remplacer avant une location : à Nuits-Saint-Georges et dans les villages de la Côte de Nuits, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer, pour les particuliers comme pour les domaines et les commerces.",
                'local' => [
                    ["Caves et pièces humides", "Dans les caves voûtées, l'humidité attaque les câbles, les boîtiers et les luminaires : nous posons du matériel étanche et une protection différentielle adaptée."],
                    ["Avant une location saisonnière", "Gîtes et chambres d'hôtes sont nombreux sur la Côte : nous remettons l'installation en sécurité et vous remettons une facture détaillée des travaux."],
                ],
                'faq' => [
                    ["La lumière de la cave ne marche plus : que faire ?", "Vérifiez le circuit au tableau. S'il saute dès que vous le réarmez, l'humidité a probablement atteint un boîtier : laissez-le coupé et appelez-nous."],
                    ["Intervenez-vous pour les commerces du centre ?", "Oui : boutiques, bureaux, caveaux de dégustation. Nous pouvons intervenir en dehors des heures d'ouverture si vous le demandez à l'avance."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Nuits-Saint-Georges (21) – dépannage, pose | EMAE",
                'h1' => "Climatisation à Nuits-Saint-Georges : dépannage, entretien et installation",
                'meta' => "Clim en panne, entretien ou installation à Nuits-Saint-Georges, Premeaux-Prissey, Vosne-Romanée : particuliers et domaines. Prix annoncé avant de partir.",
                'intro' => "Un caveau de dégustation qui monte en température l'été, une chambre d'hôtes qui doit rester agréable en juillet, une climatisation de maison qui ne refroidit plus : à Nuits-Saint-Georges, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous avec la marque de l'appareil et ce qu'il affiche. Nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous dépannons, entretenons et installons climatisations et pompes à chaleur air-air réversibles, chez les particuliers comme dans les locaux professionnels de la Côte de Nuits.",
                'local' => [
                    ["Locaux recevant du public", "Boutiques, caveaux, gîtes : une climatisation silencieuse et bien entretenue compte pour vos clients. Nous planifions l'entretien avant la saison touristique."],
                    ["Façades anciennes", "Dans le centre ancien, l'unité extérieure doit rester discrète : cour intérieure, toiture ou habillage. Nous vous proposons l'emplacement le moins visible."],
                ],
                'faq' => [
                    ["Peut-on climatiser une cave ?", "Une cave à vin demande un appareil spécifique qui garde la température et l'humidité stables : une climatisation de maison n'est pas adaptée. Nous vous orientons selon l'usage."],
                    ["Faut-il une autorisation pour poser une unité extérieure ?", "Souvent une déclaration en mairie si la façade change d'aspect, et plus de contraintes près des monuments protégés. Nous vous donnons les caractéristiques à joindre à la demande."],
                ],
            ],
        ],

        /* ─── Jura ─── */
        'arbois' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Arbois (39) et environs | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Arbois et dans le vignoble",
                'meta' => "Arbois, Mesnay, Pupillin, Montigny-lès-Arsures, Les Planches : panne de courant, chaudière fioul ou granulés, PAC, clim. Prix annoncé avant.",
                'intro' => "Capitale des vins du Jura, Arbois s'étire le long de la Cuisance, avec ses maisons vigneronnes, ses caves et la maison d'enfance de Louis Pasteur. Autour, de Pupillin à Montigny-lès-Arsures et aux Planches-près-Arbois, beaucoup de maisons sont anciennes et loin du gaz de ville. Une panne de courant, une chaudière fioul ou à granulés qui s'arrête, une pompe à chaleur en défaut : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Maisons vigneronnes", "Pièces hautes, murs épais, caves voûtées : l'électricité et le chauffage y ont été repris au fil des générations. Nous faisons le point et vous remettons un devis gratuit, poste par poste."],
                    ["Viticulteurs et commerces", "Caves, chais, boutiques de la Grande-Rue : nous intervenons aussi pour les professionnels, avec une facture au nom de l'entreprise."],
                ],
                'faq' => [
                    ["Intervenez-vous dans les villages autour d'Arbois ?", "Oui : Mesnay, Pupillin, Montigny-lès-Arsures, Villette-lès-Arbois, Les Planches-près-Arbois, Vadans, Mathenay, Saint-Cyr-Montmalin et les communes voisines. Pour un village plus éloigné, appelez-nous."],
                    ["Intervenez-vous sur les chaudières à granulés ?", "Oui : dépannage, entretien annuel et remplacement des chaudières à granulés et à bois, comme des chaudières fioul et des pompes à chaleur."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Arbois (39) – fioul, granulés, PAC, entretien | EMAE",
                'h1' => "Chauffagiste à Arbois : chaudières fioul, bois, granulés et pompes à chaleur",
                'meta' => "Chaudière fioul, bois ou granulés en panne, pompe à chaleur, entretien à Arbois, Pupillin, Mesnay, Montigny-lès-Arsures : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière fioul qui se met en sécurité, une chaudière à granulés qui ne s'allume plus, des radiateurs tièdes dans une grande maison de vigneron : à Arbois et dans les villages du vignoble, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières fioul, gaz, bois et granulés et des pompes à chaleur.",
                'local' => [
                    ["Loin du gaz de ville", "Dans le vignoble autour d'Arbois, la plupart des maisons se chauffent au fioul, au bois, aux granulés ou à la pompe à chaleur. Nous connaissons ces équipements et leurs pannes courantes."],
                    ["Granulés : l'entretien compte", "Une chaudière à granulés s'encrasse plus vite qu'une chaudière fioul : nettoyage régulier par vos soins, entretien annuel par un professionnel, et des granulés de bonne qualité limitent les pannes."],
                ],
                'faq' => [
                    ["Ma chaudière à granulés s'arrête en défaut d'allumage : que faire ?", "Vérifiez le niveau du silo ou du réservoir et le nettoyage du creuset. Si le défaut revient, notez le code affiché et appelez-nous."],
                    ["Quelle solution pour remplacer une vieille chaudière fioul ?", "Selon la maison : chaudière à granulés, pompe à chaleur ou nouvelle chaudière. Nous venons voir l'installation et vous présentons les options avec un devis gratuit."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Arbois (39) – panne, tableau, maisons anciennes | EMAE",
                'h1' => "Électricien à Arbois : pannes, mises en sécurité et rénovation",
                'meta' => "Panne de courant, tableau ancien, mise en sécurité à Arbois, Pupillin, Mesnay, Les Planches-près-Arbois : électricien, prix du déplacement annoncé avant.",
                'intro' => "Un disjoncteur qui saute dans une maison de la vieille ville, une cave sans lumière, un tableau à fusibles à remplacer avant de louer : à Arbois et dans les villages du vignoble, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier et s'il faut couper un circuit en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer.",
                'local' => [
                    ["Caves et humidité", "Dans les caves et les chais, l'humidité abîme câbles et appareillage : nous posons du matériel étanche et une protection différentielle adaptée."],
                    ["Gîtes et locations", "Beaucoup de maisons d'Arbois accueillent des visiteurs : nous remettons l'installation en sécurité avant la saison et vous remettons une facture détaillée."],
                ],
                'faq' => [
                    ["Mon tableau a encore des fusibles : est-ce dangereux ?", "Sans protection différentielle 30 mA, les personnes ne sont pas protégées en cas de défaut. Nous vous proposons une mise en sécurité ou un remplacement du tableau, avec un devis gratuit."],
                    ["Intervenez-vous pour les caves et les chais ?", "Oui : éclairage, prises, alimentation des équipements, avec du matériel adapté à l'humidité."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Arbois (39) – PAC air-air, dépannage, pose | EMAE",
                'h1' => "Climatisation et pompe à chaleur air-air à Arbois",
                'meta' => "Clim ou pompe à chaleur air-air à installer, entretenir ou dépanner à Arbois, Pupillin, Mesnay : particuliers, gîtes et commerces. Prix annoncé avant.",
                'intro' => "Les étés chauds dans la vallée de la Cuisance rendent les chambres sous les toits difficiles à vivre, et les gîtes doivent rester agréables pour les visiteurs du vignoble. À Arbois, une climatisation qui souffle tiède, qui goutte ou qui ne démarre plus ? Appelez-nous avec la marque de l'appareil : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons climatisations et pompes à chaleur air-air réversibles, qui chauffent aussi à la mi-saison.",
                'local' => [
                    ["Discrétion en vieille ville", "Dans le centre ancien, l'unité extérieure doit rester discrète : cour, arrière de la maison ou habillage. Nous vous proposons l'emplacement le moins visible."],
                    ["Gîtes et chambres d'hôtes", "Un appareil entretenu avant la saison évite la panne en plein mois de juillet, quand vos hôtes sont là. Nous planifions l'entretien au printemps."],
                ],
                'faq' => [
                    ["Une pompe à chaleur air-air chauffe-t-elle l'hiver ?", "Oui, elle est réversible : elle chauffe à la mi-saison et une partie de l'hiver, et complète bien un chauffage au fioul ou au bois."],
                    ["Faut-il une autorisation pour une unité extérieure ?", "Souvent une déclaration en mairie si la façade change d'aspect, avec plus de contraintes près des monuments protégés. Nous vous donnons les caractéristiques à joindre."],
                ],
            ],
        ],
        'poligny' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Poligny (39) et environs | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Poligny, au pied du premier plateau",
                'meta' => "Poligny, Barretaine, Chamole, Tourmont, Saint-Lothain : panne de courant, chaudière fioul ou granulés, PAC, clim. Prix annoncé avant de partir.",
                'intro' => "Au pied du premier plateau, au débouché de la reculée de la Culée de Vaux, Poligny est connue comme la capitale du comté. La ville ancienne, ses maisons de pierre et les villages autour, de Barretaine à Tourmont et Saint-Lothain, se chauffent souvent au fioul, au bois ou aux granulés. Une panne de courant, une chaudière qui ne redémarre plus, une pompe à chaleur en défaut : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Maisons de pierre du centre", "Murs épais, plafonds hauts, électricité reprise par étapes : nous faisons le point sur l'installation et vous remettons un devis gratuit, poste par poste."],
                    ["Entre plaine et plateau", "Les hameaux sur les hauteurs ont des hivers plus rudes que la plaine : chauffage bien entretenu et canalisations protégées évitent les pannes au cœur de l'hiver."],
                ],
                'faq' => [
                    ["Intervenez-vous dans les villages autour de Poligny ?", "Oui : Barretaine, Chamole, Tourmont, Grozon, Miéry, Saint-Lothain, Plasne, Buvilly et les communes voisines. Pour un village plus éloigné, appelez-nous pour vérifier."],
                    ["Faites-vous l'entretien des chaudières fioul ?", "Oui, ainsi que des chaudières à granulés, à bois, gaz et des pompes à chaleur. Vous pouvez choisir un créneau en ligne depuis la page chauffagiste."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Poligny (39) – chaudière fioul, bois, PAC | EMAE",
                'h1' => "Chauffagiste à Poligny : dépannage et entretien de chaudières et pompes à chaleur",
                'meta' => "Chaudière fioul, bois ou granulés en panne, pompe à chaleur, entretien annuel à Poligny, Barretaine, Tourmont, Grozon : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière fioul en sécurité un matin de gel, une chaudière à bois qui tire mal, une pompe à chaleur qui ne suit plus par grand froid : à Poligny et dans les villages entre plaine et plateau, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières fioul, gaz, bois et granulés et des pompes à chaleur.",
                'local' => [
                    ["Le bois reste très présent", "Dans le secteur, beaucoup de maisons ont une chaudière à bois ou un poêle en complément. Nous intervenons sur les chaudières à bois et à granulés et sur leur raccordement au circuit de radiateurs."],
                    ["Pompes à chaleur sur les hauteurs", "Sur le plateau, une pompe à chaleur doit être dimensionnée pour le froid et avoir un appoint. Nous vous le disons franchement avant de faire un devis."],
                ],
                'faq' => [
                    ["Ma chaudière fioul fume ou sent mauvais : que faire ?", "Arrêtez-la et aérez : une mauvaise combustion doit être vérifiée rapidement. Appelez-nous et ne la remettez pas en route en attendant."],
                    ["Une chaudière à granulés est-elle adaptée à ma maison ?", "Il faut de la place pour le stockage et un conduit adapté. Nous venons voir la maison et vous présentons les options avec un devis gratuit."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Poligny (39) – panne, tableau, mise en sécurité | EMAE",
                'h1' => "Électricien à Poligny : pannes, tableaux et rénovation",
                'meta' => "Panne de courant, disjoncteur qui saute, tableau ancien à Poligny, Barretaine, Chamole, Saint-Lothain : électricien, prix du déplacement annoncé avant.",
                'intro' => "Un disjoncteur qui saute quand le chauffage électrique démarre, une maison ancienne avec encore des fusibles, une coupure après un orage sur le plateau : à Poligny et dans les villages voisins, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer, en maison comme dans les commerces et les ateliers.",
                'local' => [
                    ["Installations reprises par étapes", "Dans les maisons de pierre du centre, l'électricité a souvent été complétée sans revoir le tableau. Nous proposons une mise en sécurité par étapes, avec un devis gratuit pour chacune."],
                    ["Commerces et ateliers", "Boutiques, fromageries, ateliers : nous intervenons aussi pour les professionnels, avec une facture au nom de l'entreprise."],
                ],
                'faq' => [
                    ["Le courant saute quand il gèle : pourquoi ?", "Souvent un câble chauffant antigel, une prise extérieure ou un circuit de garage touché par l'humidité. Coupez ce circuit si vous le repérez, puis appelez-nous."],
                    ["Pouvez-vous refaire l'électricité d'une maison ancienne ?", "Oui, en totalité ou pièce par pièce. Nous vous montrons le tracé prévu et le prix de chaque étape avant de commencer."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Poligny (39) – PAC air-air, entretien, pose | EMAE",
                'h1' => "Climatisation et pompe à chaleur air-air à Poligny",
                'meta' => "Pompe à chaleur air-air réversible, clim à installer, entretenir ou dépanner à Poligny, Tourmont, Grozon, Barretaine. Prix annoncé avant.",
                'intro' => "À Poligny, une pompe à chaleur air-air réversible sert autant l'hiver que l'été : elle chauffe la pièce de vie à la mi-saison, à côté d'une chaudière fioul ou d'un poêle, et la rafraîchit quand la chaleur s'installe en plaine. Un appareil qui givre, qui goutte ou qui affiche un code d'erreur ? Appelez-nous avec la marque : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons climatisations et pompes à chaleur air-air à Poligny et dans les villages voisins.",
                'local' => [
                    ["Réduire la facture de fioul", "Une pompe à chaleur air-air bien placée prend le relais de la chaudière à la mi-saison et réduit la consommation de fioul. Nous vous aidons à choisir la puissance utile."],
                    ["Unité extérieure et hiver", "L'unité extérieure doit être surélevée et à l'abri des chutes de neige du toit, pour que le dégivrage se fasse bien. Nous en tenons compte à l'installation."],
                ],
                'faq' => [
                    ["Ma pompe à chaleur air-air s'arrête quand il fait très froid : est-ce normal ?", "En dessous d'une certaine température, le rendement baisse et certains modèles s'arrêtent : c'est indiqué par le fabricant. Si elle s'arrête plus tôt que prévu, appelez-nous."],
                    ["Faut-il entretenir une climatisation chaque année ?", "Oui : nettoyage des filtres par vous-même régulièrement et une visite d'entretien par an pour garder un bon rendement."],
                ],
            ],
        ],
        'champagnole' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Champagnole (39) et environs | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Champagnole et sur le plateau",
                'meta' => "Champagnole, Équevillon, Ney, Sirod, Cize, Le Pasquier : panne de courant, chaudière fioul ou bois, PAC, gel. Prix annoncé avant de partir.",
                'intro' => "Sur le plateau, au bord de l'Ain et non loin de la forêt de la Joux, Champagnole connaît des hivers longs et froids. Entre les immeubles du centre, les maisons des années 1960 à 1980 et les villages autour, d'Équevillon à Sirod et Ney, le chauffage tourne une grande partie de l'année. Une panne de courant, une chaudière fioul ou à bois qui s'arrête, une pompe à chaleur qui givre : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Hivers du plateau", "Le froid sollicite les chaudières, les pompes à chaleur et les installations électriques : un entretien avant l'hiver et des circuits bien protégés évitent la panne au pire moment."],
                    ["Le bois, chauffage du pays", "Avec la forêt toute proche, beaucoup de maisons se chauffent au bois ou aux granulés, souvent avec une chaudière fioul en appoint. Nous intervenons sur ces équipements."],
                ],
                'faq' => [
                    ["Intervenez-vous autour de Champagnole ?", "Oui : Équevillon, Ney, Sirod, Cize, Le Pasquier, Vannoz, Syam, Crotenay et les communes voisines. En hiver, prévenez-nous des conditions d'accès ; le délai réel vous est confirmé au téléphone."],
                    ["Faites-vous l'entretien avant l'hiver ?", "Oui, chaudières fioul, gaz, bois et granulés et pompes à chaleur. Prenez rendez-vous en septembre ou en octobre, avant les premiers froids."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Champagnole (39) – fioul, bois, granulés, PAC | EMAE",
                'h1' => "Chauffagiste à Champagnole : chaudières fioul, bois, granulés et pompes à chaleur",
                'meta' => "Chaudière fioul, bois ou granulés en panne, PAC qui givre, entretien à Champagnole, Équevillon, Sirod, Ney : chauffagiste, prix annoncé avant de partir.",
                'intro' => "À Champagnole, une panne de chauffage en plein hiver ne peut pas attendre : chaudière fioul en sécurité, chaudière à granulés en défaut d'allumage, pompe à chaleur prise dans la glace. Appelez-nous avec la marque de l'appareil et le message affiché : nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières fioul, gaz, bois et granulés et des pompes à chaleur, à Champagnole et dans les villages du plateau.",
                'local' => [
                    ["Pompe à chaleur et grand froid", "Sur le plateau, une pompe à chaleur doit être choisie pour fonctionner par basse température, avec un appoint pour les jours les plus froids. Nous vous le disons franchement avant de faire un devis."],
                    ["Chaudières à granulés", "Silo, vis d'alimentation, creuset, ramonage : une chaudière à granulés demande un suivi régulier. Nous assurons l'entretien annuel et le dépannage."],
                ],
                'faq' => [
                    ["Ma pompe à chaleur est couverte de glace : que faire ?", "Un givrage léger suivi d'un dégivrage est normal. Si l'unité reste prise dans la glace ou s'arrête en défaut, coupez-la et appelez-nous : ne cassez pas la glace vous-même."],
                    ["Que faire si la chaudière s'arrête pendant une vague de froid ?", "Notez le code, vérifiez le combustible et la pression, faites un seul réarmement. Si elle ne repart pas, appelez-nous et protégez les canalisations exposées au gel."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Champagnole (39) – panne, chauffage électrique | EMAE",
                'h1' => "Électricien à Champagnole : pannes, tableaux et chauffage électrique",
                'meta' => "Panne de courant, disjoncteur qui saute par grand froid, tableau à Champagnole, Équevillon, Sirod : électricien, prix du déplacement annoncé avant.",
                'intro' => "Quand tous les radiateurs électriques tournent par grand froid, le disjoncteur général saute ; une maison sans courant en hiver sur le plateau se refroidit vite. À Champagnole et dans les villages voisins, appelez-nous et décrivez ce qui se passe : nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer.",
                'local' => [
                    ["Chauffage électrique et puissance", "Avec beaucoup de chauffage électrique, l'abonnement ou un circuit est vite dépassé. Nous vérifions la répartition et proposons des solutions, comme un délesteur ou un gestionnaire d'énergie."],
                    ["Câbles antigel et extérieurs", "Câbles chauffants sur les canalisations, garages, éclairage extérieur : ces circuits exposés au froid doivent être bien protégés. Nous les contrôlons et les remettons aux normes."],
                ],
                'faq' => [
                    ["Le disjoncteur saute dès qu'il fait très froid : pourquoi ?", "Souvent parce que tous les chauffages tournent en même temps et dépassent la puissance de l'abonnement. Un délesteur ou une meilleure répartition règle le problème."],
                    ["Mon câble chauffant antigel ne chauffe plus : que faire ?", "Vérifiez sa protection au tableau et sa prise. S'il est alimenté mais reste froid, il faut le remplacer avant les prochaines gelées."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Champagnole (39) – PAC air-air, entretien | EMAE",
                'h1' => "Pompe à chaleur air-air et climatisation à Champagnole",
                'meta' => "Pompe à chaleur air-air réversible adaptée au froid, clim en panne, entretien à Champagnole, Équevillon, Sirod, Ney. Prix annoncé avant de partir.",
                'intro' => "À Champagnole, une climatisation sert surtout de chauffage : une pompe à chaleur air-air réversible chauffe pendant les longs hivers du plateau et rafraîchit pendant les quelques semaines chaudes de l'été. Un appareil qui ne chauffe plus, qui givre ou qui affiche un code d'erreur ? Appelez-nous et décrivez la panne : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons pompes à chaleur air-air et climatisations à Champagnole et dans les villages voisins.",
                'local' => [
                    ["Choisir un appareil pour le froid", "Tous les modèles ne se valent pas par basse température : nous vous proposons des appareils prévus pour fonctionner l'hiver sur le plateau, et vous disons quand un appoint reste nécessaire."],
                    ["Unité extérieure et neige", "Surélevée, à l'abri des chutes de neige du toit, avec une évacuation des condensats qui ne gèle pas : nous en tenons compte dès l'installation."],
                ],
                'faq' => [
                    ["Une pompe à chaleur air-air peut-elle chauffer toute la maison ?", "Dans une maison bien isolée, elle peut chauffer les pièces principales ; sur le plateau, elle complète le plus souvent un chauffage au bois ou au fioul. Nous vous conseillons selon votre maison."],
                    ["Ma pompe à chaleur fait de l'eau sous l'unité extérieure : est-ce normal ?", "Oui, c'est l'eau du dégivrage. Elle doit pouvoir s'écouler sans former de bloc de glace sous l'appareil : si c'est le cas, appelez-nous."],
                ],
            ],
        ],
        'clairvaux-les-lacs' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Clairvaux-les-Lacs (39) | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Clairvaux-les-Lacs et dans la région des Lacs",
                'meta' => "Clairvaux-les-Lacs, Cogna, Charézier, Vertamboz, Pont-de-Poitte : panne de courant, chaudière, PAC, maisons secondaires. Prix annoncé avant.",
                'intro' => "Au cœur de la région des Lacs du Jura, Clairvaux-les-Lacs vit au rythme de ses deux lacs : maisons à l'année, résidences secondaires, gîtes et campings qui s'animent l'été. Autour, de Cogna à Vertamboz et Pont-de-Poitte, les villages sont loin du gaz de ville. Une panne de courant, une chaudière fioul ou à granulés qui s'arrête, une maison à remettre en route avant l'arrivée des vacanciers : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Résidences secondaires et gîtes", "Une maison inoccupée l'hiver doit être protégée du gel et remise en route avant la saison : nous pouvons vérifier le chauffage et l'électricité avant l'arrivée de vos hôtes."],
                    ["Chauffage sans gaz de ville", "Fioul, bois, granulés, pompes à chaleur et chauffage électrique : dans la région des Lacs, nous intervenons sur tous ces équipements."],
                ],
                'faq' => [
                    ["Intervenez-vous dans les villages autour des lacs ?", "Oui : Cogna, Charézier, Vertamboz, Soucia, Pont-de-Poitte, Saugeot, Bonlieu, Patornay et les communes voisines. Pour un hameau plus isolé, appelez-nous pour vérifier."],
                    ["Pouvez-vous intervenir pour une maison secondaire en mon absence ?", "Oui, si quelqu'un peut nous ouvrir ou si une boîte à clés est prévue. Nous vous envoyons le compte rendu et la facture après l'intervention."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Clairvaux-les-Lacs (39) – fioul, granulés, PAC | EMAE",
                'h1' => "Chauffagiste à Clairvaux-les-Lacs : dépannage, entretien et remplacement",
                'meta' => "Chaudière fioul ou granulés, pompe à chaleur, entretien annuel à Clairvaux-les-Lacs, Cogna, Soucia, Pont-de-Poitte : chauffagiste, prix annoncé avant.",
                'intro' => "Une chaudière fioul qui ne repart pas après un hiver d'absence, une chaudière à granulés en défaut, une pompe à chaleur qui givre par grand froid : à Clairvaux-les-Lacs et dans les villages autour des lacs, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières fioul, bois et granulés et des pompes à chaleur, pour les maisons à l'année comme pour les résidences secondaires.",
                'local' => [
                    ["Remise en route après l'hiver", "Une chaudière arrêtée plusieurs mois peut se bloquer au redémarrage : pompe collée, brûleur encrassé, pression tombée. Nous faisons la remise en service et l'entretien en une seule visite."],
                    ["Mettre une maison hors gel", "Pour une maison vide l'hiver, nous réglons le chauffage en mode hors gel ou vidangeons l'installation, selon ce qui convient le mieux."],
                ],
                'faq' => [
                    ["Ma chaudière ne redémarre pas après plusieurs mois d'arrêt : que faire ?", "Vérifiez la pression, le combustible et que l'alimentation électrique est bien rétablie. Si elle ne repart pas après un réarmement, appelez-nous plutôt que d'insister."],
                    ["Faut-il laisser le chauffage allumé dans une maison inoccupée l'hiver ?", "En mode hors gel, oui, ou bien il faut vidanger l'installation. Nous vous conseillons selon la maison et sa durée d'inoccupation."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Clairvaux-les-Lacs (39) – panne, gîtes, tableau | EMAE",
                'h1' => "Électricien à Clairvaux-les-Lacs : pannes, mises en sécurité, gîtes",
                'meta' => "Panne de courant, tableau ancien, mise en sécurité de gîtes à Clairvaux-les-Lacs, Cogna, Vertamboz, Pont-de-Poitte : électricien, prix annoncé avant.",
                'intro' => "Une coupure après un orage d'été au-dessus des lacs, un disjoncteur qui saute dans un gîte plein, une maison ancienne à remettre aux normes avant de la louer : à Clairvaux-les-Lacs et dans les villages voisins, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer.",
                'local' => [
                    ["Avant la saison", "Gîtes, chambres d'hôtes, mobil-homes : nous vérifions et remettons en sécurité les installations avant l'arrivée des vacanciers, avec une facture détaillée."],
                    ["Orages et parafoudre", "Les orages d'été sont fréquents dans le secteur : un parafoudre protège les appareils, et nous vérifions l'installation après un coup de foudre."],
                ],
                'faq' => [
                    ["Le courant a sauté après l'orage : que faire ?", "Vérifiez le disjoncteur général et le tableau. S'il ne se réarme pas, ou si un appareil sent le brûlé, laissez tout coupé et appelez-nous."],
                    ["Intervenez-vous pour les gîtes et les campings ?", "Oui, pour les installations électriques des bâtiments et des hébergements, avec une facture au nom de l'entreprise ou du propriétaire."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Clairvaux-les-Lacs (39) – PAC air-air, pose | EMAE",
                'h1' => "Climatisation et pompe à chaleur air-air à Clairvaux-les-Lacs",
                'meta' => "Pompe à chaleur air-air, clim pour maison ou gîte à Clairvaux-les-Lacs, Cogna, Soucia : pose, entretien, dépannage. Prix annoncé avant.",
                'intro' => "À Clairvaux-les-Lacs, une pompe à chaleur air-air réversible chauffe une maison ou un gîte à la mi-saison et la rafraîchit pendant les semaines chaudes de l'été, quand les vacanciers sont là. Un appareil qui ne démarre plus, qui goutte ou qui affiche un code d'erreur ? Appelez-nous avec la marque : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons climatisations et pompes à chaleur air-air à Clairvaux et dans les villages autour des lacs.",
                'local' => [
                    ["Pour les hébergements", "Un gîte ou une chambre d'hôtes climatisé se loue mieux en plein été. Nous posons des appareils silencieux, avec une télécommande simple pour vos hôtes."],
                    ["Chauffer sans gaz de ville", "Dans une maison chauffée à l'électricité ou au fioul, une pompe à chaleur air-air réduit la consommation à la mi-saison. Nous vous aidons à choisir la puissance utile."],
                ],
                'faq' => [
                    ["Peut-on piloter la clim d'un gîte à distance ?", "Oui, beaucoup d'appareils se commandent depuis un téléphone : vous pouvez lancer le chauffage ou la clim avant l'arrivée de vos hôtes."],
                    ["Quand faire l'entretien d'une clim de gîte ?", "Au printemps, avant la saison : nettoyage complet, contrôle et vérification de l'évacuation des condensats."],
                ],
            ],
        ],
        'saint-claude' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Saint-Claude (39), Haut-Jura | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Saint-Claude et dans le Haut-Jura",
                'meta' => "Saint-Claude, Villard-Saint-Sauveur, Avignon-lès-Saint-Claude, Lavans : panne de courant, chaudière, PAC, gel. Prix annoncé avant de partir.",
                'intro' => "Bâtie à flanc de montagne, au fond des vallées de la Bienne et du Tacon, Saint-Claude est connue pour ses pipes et son passé de diamantaires. Immeubles anciens à plusieurs étages, maisons en pente, hameaux sur les hauteurs : ici, les hivers sont longs et le chauffage compte. Une panne de courant, une chaudière qui s'arrête, une pompe à chaleur qui givre : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Immeubles anciens du centre", "Dans les immeubles serrés du centre, l'électricité et le chauffage ont souvent été repris appartement par appartement. Nous faisons le point sur votre logement et vous remettons un devis gratuit."],
                    ["Hameaux et hauteurs", "Sur les hauteurs, l'hiver est plus rude et l'accès plus long : prévenez-nous des conditions de route, nous vous confirmons le délai réel au téléphone avant de partir."],
                ],
                'faq' => [
                    ["Intervenez-vous autour de Saint-Claude ?", "Oui : Villard-Saint-Sauveur, Avignon-lès-Saint-Claude, Lavans-lès-Saint-Claude, Chassal-Molinges, Septmoncel les Molunes, Coteaux du Lizon, Ravilloles, La Rixouse et les communes voisines."],
                    ["Venez-vous même en hiver ?", "Oui. En cas de neige, prévenez-nous des conditions d'accès ; le délai réel dépend de la route et des interventions en cours, et nous vous le confirmons au téléphone avant de partir."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Saint-Claude (39) – chaudière, PAC, entretien | EMAE",
                'h1' => "Chauffagiste à Saint-Claude : chaudières, pompes à chaleur et entretien",
                'meta' => "Chaudière fioul, gaz ou granulés en panne, PAC par grand froid, entretien à Saint-Claude et dans le Haut-Jura : chauffagiste, prix annoncé avant de partir.",
                'intro' => "À Saint-Claude, une panne de chauffage en hiver ne peut pas attendre : chaudière qui se met en sécurité, radiateurs froids dans un appartement en étage, pompe à chaleur prise dans le givre sur les hauteurs. Appelez-nous avec la marque de l'appareil et le message affiché : nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières gaz, fioul et granulés et des pompes à chaleur, à Saint-Claude et dans les villages voisins.",
                'local' => [
                    ["Appartements en étage", "Dans les immeubles anciens, les radiateurs des étages hauts chauffent parfois mal : air dans le circuit, pression trop basse, équilibrage à revoir. Le diagnostic dit lequel."],
                    ["Pompe à chaleur en montagne", "Sur les hauteurs, une pompe à chaleur doit être choisie pour le froid et accompagnée d'un appoint. Nous vous le disons franchement avant de faire un devis."],
                ],
                'faq' => [
                    ["Mes radiateurs du haut restent froids : que faire ?", "Purgez-les chaudière arrêtée, puis remettez la pression au niveau indiqué sur la notice. Si le problème revient, appelez-nous pour vérifier le circuit."],
                    ["Quand faire l'entretien de ma chaudière ?", "Avant l'hiver, en septembre ou en octobre : vous évitez la panne quand le chauffage tourne en continu, et les créneaux sont plus faciles à trouver."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Saint-Claude (39) – panne, tableau, rénovation | EMAE",
                'h1' => "Électricien à Saint-Claude : pannes, tableaux et logements anciens",
                'meta' => "Panne de courant, disjoncteur qui saute par grand froid, tableau ancien à Saint-Claude, Villard-Saint-Sauveur, Lavans : électricien, prix annoncé avant.",
                'intro' => "Un disjoncteur qui saute quand tous les chauffages tournent, un appartement ancien avec encore des fusibles, une prise qui noircit : à Saint-Claude et dans les villages voisins, appelez-nous et décrivez ce qui se passe. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer, en appartement comme en maison, pour les particuliers et les artisans.",
                'local' => [
                    ["Logements anciens", "Beaucoup de logements du centre ont une installation complétée au fil des années, sans protection différentielle partout. Nous proposons une mise en sécurité adaptée, avec un devis gratuit."],
                    ["Ateliers et artisans", "Saint-Claude garde une tradition d'ateliers : nous intervenons pour l'électricité des locaux professionnels, avec une facture au nom de l'entreprise."],
                ],
                'faq' => [
                    ["Le disjoncteur saute quand il fait très froid : pourquoi ?", "Le plus souvent, trop de chauffages électriques tournent en même temps. Un délesteur ou une meilleure répartition des circuits évite les coupures."],
                    ["Pouvez-vous remplacer un tableau dans un appartement ?", "Oui, avec la protection différentielle et les circuits adaptés au logement. Nous vous donnons le prix avant de commencer."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Saint-Claude (39) – PAC air-air, entretien | EMAE",
                'h1' => "Pompe à chaleur air-air et climatisation à Saint-Claude",
                'meta' => "Pompe à chaleur air-air réversible adaptée au froid, climatisation, entretien et dépannage à Saint-Claude et dans le Haut-Jura. Prix annoncé avant.",
                'intro' => "Dans le Haut-Jura, une climatisation sert d'abord à chauffer : une pompe à chaleur air-air réversible réduit la facture de chauffage pendant les longs hivers et rafraîchit les quelques journées chaudes de l'été en fond de vallée. À Saint-Claude, un appareil qui ne chauffe plus, qui givre ou qui affiche un code d'erreur ? Appelez-nous et décrivez la panne : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons ces appareils à Saint-Claude et dans les villages voisins.",
                'local' => [
                    ["Un appareil adapté au froid", "Nous proposons des modèles prévus pour fonctionner par basse température, et nous vous disons franchement quand un appoint reste nécessaire."],
                    ["Pose en ville ancienne", "En immeuble, l'unité extérieure se pose avec l'accord de la copropriété et à l'abri de la neige : nous vous aidons à trouver le bon emplacement."],
                ],
                'faq' => [
                    ["Une pompe à chaleur air-air convient-elle à Saint-Claude ?", "Oui, si elle est choisie pour le froid et bien placée. Elle complète le plus souvent le chauffage principal pendant les jours les plus froids."],
                    ["Mon appareil dégivre souvent : est-ce normal ?", "Par temps froid et humide, oui. Si l'unité reste prise dans la glace ou s'arrête en défaut, appelez-nous."],
                ],
            ],
        ],

        /* ─── Doubs ─── */
        'saone' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Saône (25), près de Besançon | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Saône et sur le plateau",
                'meta' => "Saône, Mamirolle, La Vèze, Morre, Gennes, Montfaucon : panne de courant, chaudière, pompe à chaleur, clim. Prix annoncé avant de partir.",
                'intro' => "Sur le plateau juste à l'est de notre base de Besançon, Saône s'est agrandie avec des lotissements de maisons individuelles, autour du vieux village et en bordure du marais de Saône. Ici comme à Mamirolle, La Vèze, Morre ou Gennes, beaucoup de maisons se chauffent à la pompe à chaleur, au fioul ou à l'électricité. Une panne de courant, une chaudière qui ne redémarre plus, une pompe à chaleur en défaut : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Pavillons des années 1980 à 2000", "Dans ces maisons, le tableau électrique et la chaudière d'origine arrivent souvent en fin de vie. Nous vous aidons à décider quoi remplacer en premier, avec un devis gratuit pour chaque poste."],
                    ["Hivers du plateau", "Le plateau est plus froid que la vallée du Doubs : un entretien du chauffage avant l'hiver évite la panne aux premières gelées."],
                ],
                'faq' => [
                    ["Intervenez-vous autour de Saône ?", "Oui : Mamirolle, La Vèze, Morre, Gennes, Montfaucon, Nancray, Fontain, Naisey-les-Granges et les communes voisines. Votre adresse n'est pas citée ? Appelez-nous pour vérifier."],
                    ["Faites-vous l'entretien des pompes à chaleur ?", "Oui, pompes à chaleur air-eau et air-air, ainsi que les chaudières gaz, fioul et granulés. Vous pouvez choisir un créneau en ligne depuis la page chauffagiste."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Saône (25) – pompe à chaleur, chaudière | EMAE",
                'h1' => "Chauffagiste à Saône : pompes à chaleur, chaudières et entretien",
                'meta' => "Pompe à chaleur en défaut, chaudière fioul ou gaz en panne, entretien annuel à Saône, Mamirolle, La Vèze, Morre : chauffagiste, prix annoncé avant.",
                'intro' => "Une pompe à chaleur qui affiche un code d'erreur, une chaudière fioul qui se met en sécurité, un plancher chauffant qui reste tiède : à Saône et sur le plateau, tout près de notre base de Besançon, appelez-nous avec la marque de l'appareil et le message affiché. Nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des pompes à chaleur et des chaudières gaz, fioul et granulés, à Saône comme à Mamirolle, La Vèze ou Gennes.",
                'local' => [
                    ["Pompes à chaleur des lotissements", "Beaucoup de maisons récentes du plateau sont équipées d'une pompe à chaleur air-eau. Un entretien régulier garde son rendement et allonge sa durée de vie."],
                    ["Planchers chauffants", "Un plancher chauffant qui chauffe mal vient souvent de l'équilibrage, de la régulation ou d'un circuit encrassé par les boues. Nous faisons le diagnostic avant de proposer une solution."],
                ],
                'faq' => [
                    ["Ma pompe à chaleur affiche un code d'erreur : que faire ?", "Notez le code, la marque et le modèle, puis coupez et remettez l'appareil sous tension une fois. Si le défaut revient, appelez-nous avec ces informations."],
                    ["Une pompe à chaleur doit-elle être entretenue ?", "Oui : un contrôle est obligatoire tous les deux ans pour la plupart des pompes à chaleur, et un entretien annuel est conseillé pour garder un bon rendement."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Saône (25) – panne, tableau, rénovation | EMAE",
                'h1' => "Électricien à Saône : pannes, tableaux et travaux en maison",
                'meta' => "Panne de courant, disjoncteur qui saute, tableau à remplacer, prises à ajouter à Saône, Mamirolle, La Vèze, Gennes : électricien, prix annoncé avant.",
                'intro' => "Le différentiel qui saute sans raison, une partie de la maison sans courant, un tableau à remplacer avant d'aménager les combles : à Saône et dans les villages du plateau, tout près de notre base de Besançon, appelez-nous et décrivez ce qui se passe. Nous vous disons s'il faut couper un circuit en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer.",
                'local' => [
                    ["Aménagements et extensions", "Combles aménagés, garage transformé, extension : nous créons les circuits nécessaires et adaptons le tableau, avec un devis gratuit."],
                    ["Extérieurs exposés", "Éclairage de jardin, portail, pompe de puits, abri : ces circuits sont une cause fréquente de coupure par temps humide. Nous les contrôlons et les protégeons."],
                ],
                'faq' => [
                    ["Le différentiel saute quand il pleut : pourquoi ?", "Souvent un circuit extérieur touché par l'humidité. Coupez-le au tableau si vous le repérez, puis appelez-nous pour trouver le défaut."],
                    ["Pouvez-vous préparer l'électricité d'une extension ?", "Oui : circuits, prises, éclairage et adaptation du tableau, avec un devis gratuit avant les travaux."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Saône (25) – dépannage, entretien, pose | EMAE",
                'h1' => "Climatisation à Saône : installation, entretien et dépannage",
                'meta' => "Climatisation ou pompe à chaleur air-air à installer, entretenir ou dépanner à Saône, Mamirolle, La Vèze, Morre, Gennes. Prix annoncé avant de partir.",
                'intro' => "Des chambres à l'étage qui deviennent étouffantes en été, une climatisation qui goutte ou ne démarre plus, une pompe à chaleur air-air à ajouter pour chauffer à la mi-saison : à Saône et sur le plateau, tout près de notre base de Besançon, appelez-nous avec la marque de l'appareil ou la surface à traiter. Pour une panne, nous vous annonçons le créneau et le prix du déplacement avant de partir ; pour une installation, nous venons voir la maison avant de vous remettre un devis gratuit.",
                'local' => [
                    ["Maisons à étage", "Les chambres sous la toiture chauffent vite l'été : une unité par pièce ou un appareil gainable dans les combles rafraîchit sans bruit la nuit."],
                    ["Voisinage", "En lotissement, nous plaçons l'unité extérieure loin des fenêtres voisines, sur des supports antivibratiles."],
                ],
                'faq' => [
                    ["Ma clim ne refroidit plus : que vérifier ?", "Les filtres de l'unité intérieure et l'unité extérieure, qui ne doit pas être obstruée. Si rien ne change après nettoyage, appelez-nous."],
                    ["Une clim réversible peut-elle remplacer mes convecteurs ?", "Dans les pièces principales, oui, souvent avec une consommation plus faible. Nous vous conseillons selon l'isolation et la surface."],
                ],
            ],
        ],
        'morteau' => [
            'ville' => [
                'title' => "Électricien, chauffagiste à Morteau (25), Haut-Doubs | EMAE",
                'h1' => "Électricité, chauffage et climatisation à Morteau et dans le val de Morteau",
                'meta' => "Morteau, Les Fins, Montlebon, Villers-le-Lac, Grand'Combe-Châteleu : chauffage, gel, panne de courant, PAC. Prix annoncé avant de partir.",
                'intro' => "À près de 750 mètres d'altitude, dans le val de Morteau, au bord du Doubs et à quelques kilomètres de la Suisse, les hivers sont longs et froids. Des fermes à tuyé aux maisons récentes des Fins et de Montlebon, en passant par les immeubles du centre, on se chauffe au bois, au fioul, à la pompe à chaleur ou à l'électricité. Une panne de courant, une chaudière qui s'arrête, une canalisation qui gèle : appelez-nous et décrivez ce qui se passe. Nous vous disons quoi faire en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.",
                'local' => [
                    ["Des hivers de montagne", "Le froid sollicite les chaudières, les pompes à chaleur et les installations électriques : un entretien avant l'hiver et des circuits bien protégés évitent la panne au cœur de l'hiver."],
                    ["Maisons récentes et fermes anciennes", "Le val s'est beaucoup construit ces dernières années, à côté des fermes traditionnelles aux grands volumes. Nous adaptons le diagnostic à chaque type de maison."],
                ],
                'faq' => [
                    ["Intervenez-vous dans le val de Morteau ?", "Oui : Les Fins, Montlebon, Villers-le-Lac, Grand'Combe-Châteleu, Les Combes, Les Gras, Noël-Cerneux, Le Bélieu et les communes voisines."],
                    ["Venez-vous même quand il neige ?", "Oui. Prévenez-nous des conditions d'accès ; le délai réel dépend de la route et des interventions en cours, et nous vous le confirmons au téléphone avant de partir."],
                ],
            ],
            'chauffagiste' => [
                'title' => "Chauffagiste à Morteau (25) – fioul, bois, PAC, entretien | EMAE",
                'h1' => "Chauffagiste à Morteau : chaudières fioul, bois, granulés et pompes à chaleur",
                'meta' => "Chaudière fioul, bois ou granulés en panne, PAC par grand froid, entretien à Morteau, Les Fins, Montlebon : chauffagiste, prix annoncé avant.",
                'intro' => "Dans le val de Morteau, une panne de chauffage en hiver ne peut pas attendre : chaudière fioul en sécurité, chaudière à granulés en défaut, pompe à chaleur qui givre et s'arrête par grand froid. Appelez-nous avec la marque de l'appareil et le message affiché : nous vous disons quoi vérifier et comment protéger les canalisations en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous intervenons pour le dépannage, l'entretien annuel et le remplacement des chaudières et des pompes à chaleur, à Morteau, aux Fins, à Montlebon ou à Villers-le-Lac.",
                'local' => [
                    ["Bois, fioul et pompes à chaleur", "Dans le Haut-Doubs, la chaudière fioul ou à bois reste courante, souvent avec un poêle en complément, et les pompes à chaleur équipent les maisons récentes. Nous intervenons sur toutes."],
                    ["Pompe à chaleur et grand froid", "Par très grand froid, le rendement d'une pompe à chaleur baisse : un bon dimensionnement et un appoint prévu dès l'installation évitent d'avoir froid. Nous vous le disons franchement."],
                ],
                'faq' => [
                    ["Ma chaudière s'arrête par grand froid : que faire en attendant ?", "Notez le code affiché, vérifiez le combustible et la pression, faites un seul réarmement. Si elle ne repart pas, appelez-nous et protégez du gel les canalisations exposées."],
                    ["Quand faire l'entretien de ma chaudière dans le Haut-Doubs ?", "En septembre ou en octobre, avant que le chauffage ne tourne en continu : les créneaux sont plus faciles à trouver et vous évitez la panne au premier froid."],
                ],
            ],
            'electricien' => [
                'title' => "Électricien à Morteau (25) – panne, chauffage électrique | EMAE",
                'h1' => "Électricien à Morteau : pannes, tableaux et chauffage électrique",
                'meta' => "Panne de courant, disjoncteur qui saute par grand froid, câble antigel, tableau à Morteau, Les Fins, Montlebon : électricien, prix annoncé avant.",
                'intro' => "Par grand froid, quand tous les chauffages électriques tournent, le disjoncteur général saute ; une maison sans courant dans le Haut-Doubs se refroidit vite. À Morteau et dans le val, appelez-nous et décrivez ce qui se passe : nous vous disons quoi vérifier en attendant, puis nous vous annonçons le créneau et le prix du déplacement avant de partir. Sur place, le technicien trouve la cause et vous donne le prix de la réparation avant de commencer, en maison, en appartement ou dans les locaux professionnels.",
                'local' => [
                    ["Chauffage électrique et puissance", "Avec beaucoup de chauffage électrique, l'abonnement ou un circuit est vite dépassé. Nous vérifions la répartition et proposons des solutions, comme un délesteur."],
                    ["Câbles chauffants et extérieurs", "Câbles antigel, garages, éclairage extérieur : ces circuits exposés au froid et à l'humidité doivent être bien protégés. Nous les contrôlons et les remettons aux normes."],
                ],
                'faq' => [
                    ["Qu'est-ce qu'un délesteur ?", "Un appareil qui coupe brièvement certains chauffages quand la consommation approche de la limite de l'abonnement, pour éviter que le disjoncteur saute."],
                    ["Mon câble antigel ne chauffe plus : que faire ?", "Vérifiez sa protection au tableau et sa prise. S'il est alimenté mais reste froid, il faut le remplacer avant les prochaines gelées."],
                ],
            ],
            'climatisation' => [
                'title' => "Climatisation à Morteau (25) – PAC air-air, entretien | EMAE",
                'h1' => "Pompe à chaleur air-air et climatisation à Morteau",
                'meta' => "Pompe à chaleur air-air adaptée au froid, clim, entretien et dépannage à Morteau, Les Fins, Montlebon, Villers-le-Lac. Prix annoncé avant.",
                'intro' => "Dans le val de Morteau, une climatisation sert surtout de chauffage : une pompe à chaleur air-air réversible réduit la facture pendant les longs hivers et rafraîchit les journées chaudes de l'été. Un appareil qui ne chauffe plus, qui reste pris dans la glace ou qui affiche un code d'erreur ? Appelez-nous et décrivez la panne : nous vous annonçons le créneau et le prix du déplacement avant de partir. Nous installons, entretenons et dépannons pompes à chaleur air-air et climatisations à Morteau et dans les villages du val.",
                'local' => [
                    ["Choisir un appareil pour le froid", "Nous proposons des modèles prévus pour fonctionner par basse température, et nous vous disons quand un appoint reste nécessaire pour les jours les plus froids."],
                    ["Unité extérieure et neige", "Surélevée, à l'abri des chutes de neige du toit, avec un écoulement des condensats qui ne gèle pas : nous en tenons compte dès l'installation."],
                ],
                'faq' => [
                    ["Une pompe à chaleur air-air convient-elle au Haut-Doubs ?", "Oui, si elle est choisie pour le froid et bien placée ; elle complète le plus souvent un chauffage au bois, au fioul ou électrique."],
                    ["Mon unité extérieure est prise dans la glace : que faire ?", "Coupez l'appareil et ne cassez pas la glace vous-même : vous risquez d'abîmer les ailettes. Appelez-nous pour trouver la cause."],
                ],
            ],
        ],
    ];
}
