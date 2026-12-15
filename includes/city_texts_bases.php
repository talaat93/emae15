<?php
declare(strict_types=1);

/* ═══════════════════════════════════════════════════
   TROIS BASES (15/12/2026) : textes des pages ville et métier × ville
   Les pages de Besançon, Saône, Saint-Vit, Dijon, Chenôve, Fontaine-lès-Dijon, Quetigny,
   Genlis et Nuits-Saint-Georges citent désormais leur base (Besançon ou Dijon). Les textes
   d'origine (city_trade_content*.php) sont déjà corrigés ; ce lot corrige aussi les textes
   déjà recopiés en base, passage par passage : un passage modifié dans l'admin n'est pas touché.
═══════════════════════════════════════════════════ */

/** @return list<array{0:string,1:string,2:string,3:string,4:string}> [ville, métier ('' = page ville), champ, ancien, nouveau] */
function city_texts_bases_patch(): array
{
    return [
        ['besancon', '', 'intro', 'Appelez-nous : nous faisons le point, puis nous vous annonçons le créneau et le prix du déplacement avant de partir, à Besançon comme à École-Valentin, Thise ou Franois.',
         'Notre base de Besançon est sur place : appelez-nous, nous faisons le point, puis nous vous annonçons le créneau et le prix du déplacement avant de partir, à Besançon comme à École-Valentin, Thise ou Franois.'],
        ['besancon', '', 'meta', 'électricien, plombier, chauffagiste, prix annoncé.',
         'électricien, plombier, chauffagiste, base sur place.'],
        ['besancon', 'electricien', 'intro', 'Nous intervenons à Besançon et dans le Grand Besançon.',
         'Notre base de Besançon est sur place : nous intervenons dans toute la ville et dans le Grand Besançon.'],
        ['besancon', 'plombier', 'intro', 'Nous intervenons à Besançon et dans le Grand Besançon, en appartement comme en maison.',
         'Depuis notre base de Besançon, nous intervenons dans toute la ville et dans le Grand Besançon, en appartement comme en maison.'],
        ['besancon', 'chauffagiste', 'intro', 'Nous intervenons à Besançon et dans le Grand Besançon, où nous avons déjà',
         'Depuis notre base de Besançon, nous intervenons dans toute la ville et dans le Grand Besançon, où nous avons déjà'],
        ['besancon', 'climatisation', 'intro', 'Nous intervenons à Besançon et autour pour',
         'Depuis notre base de Besançon, nous intervenons dans la ville et autour pour'],
        ['saone', '', 'intro', 'Sur le plateau à l\'est de Besançon, Saône',
         'Sur le plateau juste à l\'est de notre base de Besançon, Saône'],
        ['saone', 'chauffagiste', 'intro', 'à Saône et sur le plateau, appelez-nous',
         'à Saône et sur le plateau, tout près de notre base de Besançon, appelez-nous'],
        ['saone', 'electricien', 'intro', 'à Saône et dans les villages du plateau, appelez-nous',
         'à Saône et dans les villages du plateau, tout près de notre base de Besançon, appelez-nous'],
        ['saone', 'climatisation', 'intro', 'à Saône et sur le plateau, appelez-nous',
         'à Saône et sur le plateau, tout près de notre base de Besançon, appelez-nous'],
        ['saint-vit', '', 'intro', 'Saint-Vit est à une vingtaine de kilomètres de notre base de Dole, sur la route de Besançon, au bord du Doubs.',
         'Saint-Vit, au bord du Doubs, est entre nos bases de Besançon et de Dole, à une vingtaine de kilomètres de chacune.'],
        ['saint-vit', '', 'meta', 'Base de Dole à une vingtaine de km, prix annoncé.',
         'Bases de Besançon et Dole à 20 km, prix annoncé.'],
        ['saint-vit', '', 'faq', 'De Dole, où est notre base, à une vingtaine de kilomètres.',
         'Des deux : nous avons une base à Besançon et une à Dole, chacune à une vingtaine de kilomètres.'],
        ['saint-vit', 'electricien', 'intro', 'à Saint-Vit, notre base de Dole est à une vingtaine de kilomètres.',
         'à Saint-Vit, entre nos bases de Besançon et de Dole, à une vingtaine de kilomètres de chacune.'],
        ['saint-vit', 'plombier', 'intro', 'à Saint-Vit, notre base de Dole est à une vingtaine de kilomètres.',
         'à Saint-Vit, entre nos bases de Besançon et de Dole, à une vingtaine de kilomètres de chacune.'],
        ['saint-vit', 'chauffagiste', 'intro', 'à Saint-Vit, notre base de Dole est à une vingtaine de kilomètres.',
         'à Saint-Vit, entre nos bases de Besançon et de Dole, à une vingtaine de kilomètres de chacune.'],
        ['saint-vit', 'climatisation', 'intro', 'à Saint-Vit, notre base de Dole est à une vingtaine de kilomètres.',
         'à Saint-Vit, entre nos bases de Besançon et de Dole, à une vingtaine de kilomètres de chacune.'],
        ['saint-vit', 'electricien', 'meta', 'électricien basé à Dole, prix annoncé avant de partir.',
         'électricien basé à Besançon et Dole, prix annoncé.'],
        ['saint-vit', 'plombier', 'meta', 'plombier basé à Dole, à une vingtaine de km. Prix annoncé avant.',
         'plombier basé à Besançon et Dole, à 20 km. Prix annoncé.'],
        ['saint-vit', 'chauffagiste', 'meta', 'chauffagiste basé à Dole, à une vingtaine de km. Prix annoncé.',
         'chauffagiste basé à Besançon et Dole, à 20 km. Prix annoncé.'],
        ['saint-vit', 'climatisation', 'meta', 'Base de Dole, prix annoncé avant de partir.',
         'Bases de Besançon et Dole, prix annoncé.'],
        ['dijon', '', 'intro', 'Appelez-nous : nous faisons le point, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.',
         'Notre base de Dijon est sur place : appelez-nous, nous faisons le point, puis nous vous annonçons le créneau et le prix du déplacement avant de partir.'],
        ['dijon', '', 'meta', 'Du centre historique aux Grésilles, prix du déplacement annoncé avant de partir.',
         'Du centre historique aux Grésilles, base sur place, prix annoncé avant de partir.'],
        ['dijon', 'electricien', 'intro', 'Nous intervenons à Dijon et dans la métropole, de Quetigny à Longvic.',
         'Depuis notre base de Dijon, nous intervenons dans toute la ville et la métropole, de Quetigny à Longvic.'],
        ['dijon', 'plombier', 'intro', 'Nous intervenons à Dijon et dans la métropole, de Fontaine-lès-Dijon à Chevigny-Saint-Sauveur.',
         'Depuis notre base de Dijon, nous intervenons dans toute la ville et la métropole, de Fontaine-lès-Dijon à Chevigny-Saint-Sauveur.'],
        ['dijon', 'chauffagiste', 'intro', 'Nous intervenons à Dijon et dans la métropole, en appartement',
         'Depuis notre base de Dijon, nous intervenons dans toute la ville et la métropole, en appartement'],
        ['dijon', 'climatisation', 'intro', 'Nous intervenons à Dijon et dans la métropole pour',
         'Depuis notre base de Dijon, nous intervenons dans toute la ville et la métropole pour'],
        ['chenove', '', 'intro', 'Chenôve, au sud de Dijon, mêle',
         'Chenôve, juste au sud de notre base de Dijon, mêle'],
        ['chenove', 'chauffagiste', 'intro', 'à Chenôve et dans le sud de la métropole dijonnaise, appelez-nous',
         'à Chenôve et dans le sud de la métropole, tout près de notre base de Dijon, appelez-nous'],
        ['chenove', 'electricien', 'intro', 'à Chenôve, appelez-nous',
         'à Chenôve, tout près de notre base de Dijon, appelez-nous'],
        ['chenove', 'climatisation', 'intro', 'à Chenôve, appelez-nous',
         'à Chenôve, tout près de notre base de Dijon, appelez-nous'],
        ['fontaine-les-dijon', '', 'intro', 'Sur sa colline au nord-ouest de Dijon, Fontaine-lès-Dijon,',
         'Sur sa colline au nord-ouest de Dijon, où se trouve l\'une de nos bases, Fontaine-lès-Dijon,'],
        ['fontaine-les-dijon', 'chauffagiste', 'intro', 'sur les communes de la colline, appelez-nous',
         'sur les communes de la colline, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['fontaine-les-dijon', 'electricien', 'intro', 'à Fontaine-lès-Dijon, appelez-nous',
         'à Fontaine-lès-Dijon, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['fontaine-les-dijon', 'climatisation', 'intro', 'à Fontaine-lès-Dijon, appelez-nous',
         'à Fontaine-lès-Dijon, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['quetigny', '', 'intro', 'Appelez-nous : nous faisons le point, puis',
         'Notre base de Dijon est à quelques kilomètres : appelez-nous, nous faisons le point, puis'],
        ['quetigny', 'electricien', 'intro', 'à Quetigny et dans l\'est de la métropole, appelez-nous',
         'à Quetigny et dans l\'est de la métropole, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['quetigny', 'plombier', 'intro', 'à Quetigny et dans l\'est de la métropole, appelez-nous',
         'à Quetigny et dans l\'est de la métropole, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['quetigny', 'chauffagiste', 'intro', 'à Quetigny et dans l\'est de la métropole, appelez-nous',
         'à Quetigny et dans l\'est de la métropole, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['quetigny', 'climatisation', 'intro', 'à Quetigny et dans l\'est de la métropole, appelez-nous',
         'à Quetigny et dans l\'est de la métropole, à quelques kilomètres de notre base de Dijon, appelez-nous'],
        ['genlis', '', 'intro', 'Genlis, traversée par la Tille et desservie par le train depuis Dijon, est entourée',
         'Genlis, traversée par la Tille et desservie par le train depuis Dijon, où se trouve l\'une de nos bases, est entourée'],
        ['genlis', 'electricien', 'intro', 'à Genlis et dans les villages de la plaine, appelez-nous',
         'à Genlis et dans les villages de la plaine, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['genlis', 'plombier', 'intro', 'à Genlis et dans les villages autour, appelez-nous',
         'à Genlis et dans les villages autour, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['genlis', 'chauffagiste', 'intro', 'à Genlis et autour, appelez-nous',
         'à Genlis et autour, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['genlis', 'climatisation', 'intro', 'à Genlis et dans les villages autour, appelez-nous',
         'à Genlis et dans les villages autour, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['nuits-saint-georges', '', 'intro', 'Entre Dijon et Beaune, Nuits-Saint-Georges',
         'Entre Dijon, où se trouve l\'une de nos bases, et Beaune, Nuits-Saint-Georges'],
        ['nuits-saint-georges', 'chauffagiste', 'intro', 'dans les villages de la Côte, appelez-nous',
         'dans les villages de la Côte, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['nuits-saint-georges', 'electricien', 'intro', 'dans les villages de la Côte de Nuits, appelez-nous',
         'dans les villages de la Côte de Nuits, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
        ['nuits-saint-georges', 'climatisation', 'intro', 'à Nuits-Saint-Georges, appelez-nous',
         'à Nuits-Saint-Georges, à une vingtaine de kilomètres de notre base de Dijon, appelez-nous'],
    ];
}

/** Applique le lot aux textes en base ; renvoie le nombre de pages modifiées. */
function city_texts_bases_apply(): int
{
    $pages = [];
    foreach (city_texts_bases_patch() as [$v, $m, $champ, $old, $new]) {
        $t = $pages[$v.'|'.$m] ?? (city_text_all()[$v.'|'.$m] ?? null);
        if ($t === null) continue;
        if ($champ === 'faq') {
            $faq = (array)($t['faq'] ?? []);
            foreach ($faq as $i => $qa) if (is_array($qa)) $faq[$i] = array_map(static fn($x) => is_string($x) ? str_replace($old, $new, $x) : $x, $qa);
            if ($faq === $t['faq']) continue;
            $t['faq'] = $faq;
        } else {
            $cur = (string)($t[$champ] ?? '');
            if (substr_count($cur, $old) !== 1) continue;
            $t[$champ] = str_replace($old, $new, $cur);
        }
        $pages[$v.'|'.$m] = $t;
    }
    foreach ($pages as $k => $t) {
        [$v, $m] = explode('|', $k, 2);
        city_text_save($v, $m, $t, (string)($t['updated_by'] ?? '') === 'admin' ? 'admin' : 'site');
    }
    return count($pages);
}
