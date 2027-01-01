<?php
declare(strict_types=1);
// Ne jamais exposer d'erreurs PHP (trace, chemins serveur) à un visiteur ;
// tout est tout de même journalisé côté serveur pour le débogage.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
if (file_exists(__DIR__.'/../vendor/autoload.php')) {
    require_once __DIR__.'/../vendor/autoload.php';
}
require_once __DIR__ . '/helpers.php';
if (!app_installed() && basename($_SERVER['PHP_SELF'] ?? '') !== 'install.php') { redirect_to('install.php'); }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_team.php';
require_once __DIR__ . '/tech_accounts.php';
require_once __DIR__ . '/tech_position.php';
require_once __DIR__ . '/tech_bilan.php';
require_once __DIR__ . '/zone_vars.php';
require_once __DIR__ . '/zones_core.php';
require_once __DIR__ . '/geo_secteurs.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/workflow.php';
require_once __DIR__ . '/integrations.php';
require_once __DIR__ . '/claude.php';
require_once __DIR__ . '/pennylane.php';
require_once __DIR__ . '/pricing.php';
require_once __DIR__ . '/qualification.php';
require_once __DIR__ . '/assignment.php';
require_once __DIR__ . '/referentiel.php';
require_once __DIR__ . '/nouvelle_intervention.php';
require_once __DIR__ . '/codes_postaux.php';
require_once __DIR__ . '/saisie.php';
require_once __DIR__ . '/recherche.php';
require_once __DIR__ . '/journal.php';
require_once __DIR__ . '/messagerie.php';
require_once __DIR__ . '/absences.php';
require_once __DIR__ . '/tableau.php';
require_once __DIR__ . '/liste_interventions.php';
require_once __DIR__ . '/clients_ui.php';
require_once __DIR__ . '/team.php';
require_once __DIR__ . '/correction.php';
require_once __DIR__ . '/disp_notify.php';
require_once __DIR__ . '/assist.php';
require_once __DIR__ . '/review.php';
require_once __DIR__ . '/pc_jobs.php';
require_once __DIR__ . '/sav_seed.php';
require_once __DIR__ . '/sav.php';
require_once __DIR__ . '/fault_guide.php';
require_once __DIR__ . '/device_history.php';
require_once __DIR__ . '/nameplate.php';
require_once __DIR__ . '/dictation.php';
require_once __DIR__ . '/profitability.php';
require_once __DIR__ . '/invoice_auto.php';
require_once __DIR__ . '/tech_pay.php';
require_once __DIR__ . '/tech_offline.php';
require_once __DIR__ . '/vehicle_stock.php';
require_once __DIR__ . '/expenses.php';
require_once __DIR__ . '/expenses_qonto.php';
require_once __DIR__ . '/fault_learned.php';
require_once __DIR__ . '/invoicing.php';
require_once __DIR__ . '/yousign.php';
require_once __DIR__ . '/client360.php';
require_once __DIR__ . '/finance.php';
require_once __DIR__ . '/growth.php';
require_once __DIR__ . '/google_api.php';
require_once __DIR__ . '/google_contacts.php';
require_once __DIR__ . '/coherence.php';
require_once __DIR__ . '/city_pages.php';
require_once __DIR__ . '/city_trade_pages.php';
require_once __DIR__ . '/city_trade_content.php';
require_once __DIR__ . '/city_texts.php';
require_once __DIR__ . '/city_texts_bases.php';
require_once __DIR__ . '/zone_map.php';
require_once __DIR__ . '/content_pages.php';
require_once __DIR__ . '/automations.php';
require_once __DIR__ . '/client_space.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/contracts.php';
require_once __DIR__ . '/mailbox.php';
require_once __DIR__ . '/agent_client.php';
boot_session();
// Auto-migration v15.1 — address & postal_code on quotes
$_mf = __DIR__.'/../storage/.mig_v15_addr';
if (!file_exists($_mf)) {
    try { db_execute("ALTER TABLE quotes ADD COLUMN address VARCHAR(255) NULL AFTER city"); } catch (Throwable $_me) {}
    try { db_execute("ALTER TABLE quotes ADD COLUMN postal_code VARCHAR(10) NULL AFTER address"); } catch (Throwable $_me) {}
    @file_put_contents($_mf, date('c'));
    unset($_me);
}
unset($_mf);
// Auto-migration v15.2 — champs intervention & archivage sur quotes
$_mf2 = __DIR__.'/../storage/.mig_v15_intervention';
if (!file_exists($_mf2)) {
    $__sqls = [
        "ALTER TABLE quotes ADD COLUMN intervention_date DATETIME NULL",
        "ALTER TABLE quotes ADD COLUMN technician VARCHAR(120) NULL",
        "ALTER TABLE quotes ADD COLUMN duration VARCHAR(60) NULL",
        "ALTER TABLE quotes ADD COLUMN amount_ht DECIMAL(10,2) NULL",
        "ALTER TABLE quotes ADD COLUMN solution TEXT NULL",
        "ALTER TABLE quotes ADD COLUMN materials TEXT NULL",
        "ALTER TABLE quotes ADD COLUMN notes_admin TEXT NULL",
        "ALTER TABLE quotes ADD COLUMN archived TINYINT(1) NOT NULL DEFAULT 0",
    ];
    foreach ($__sqls as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf2, date('c'));
    unset($_me, $__sqls, $__sql);
}
unset($_mf2);
// Auto-migration v15.3 — table techniciens + colonnes suivi
$_mf3 = __DIR__.'/../storage/.mig_v15_tech';
if (!file_exists($_mf3)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS technicians (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(80) NULL,
            password_hash VARCHAR(255) NOT NULL,
            status VARCHAR(40) NOT NULL DEFAULT 'actif',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    foreach ([
        "ALTER TABLE quotes ADD COLUMN technician_id INT NULL",
        "ALTER TABLE quotes ADD COLUMN tech_report TEXT NULL",
        "ALTER TABLE quotes ADD COLUMN tech_photos TEXT NULL",
        "ALTER TABLE quotes ADD COLUMN tech_completed_at DATETIME NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf3, date('c'));
    unset($_me, $__sql);
}
unset($_mf3);
// Auto-migration v15.4 — checklist technicien (réalisable, mauvaise utilisation)
$_mf4 = __DIR__.'/../storage/.mig_v15_checklist';
if (!file_exists($_mf4)) {
    foreach ([
        "ALTER TABLE quotes ADD COLUMN tech_realizable TINYINT(1) NULL",
        "ALTER TABLE quotes ADD COLUMN tech_bad_use TINYINT(1) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf4, date('c'));
    unset($_me, $__sql);
}
unset($_mf4);
// Auto-migration v15.5 — table dispatchers
$_mf5 = __DIR__.'/../storage/.mig_v15_disp';
if (!file_exists($_mf5)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS dispatchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            phone VARCHAR(80) NULL,
            password_hash VARCHAR(255) NOT NULL,
            status VARCHAR(40) NOT NULL DEFAULT 'actif',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf5, date('c'));
    unset($_me);
}
unset($_mf5);
// Auto-migration v15.6 — table clients
$_mf6 = __DIR__.'/../storage/.mig_v15_clients';
if (!file_exists($_mf6)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS clients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lastname VARCHAR(120) NOT NULL,
            firstname VARCHAR(120) NULL,
            phone VARCHAR(80) NOT NULL,
            email VARCHAR(190) NULL,
            address VARCHAR(255) NULL,
            postal_code VARCHAR(10) NULL,
            city VARCHAR(190) NULL,
            floor VARCHAR(40) NULL,
            digicode VARCHAR(60) NULL,
            access_info TEXT NULL,
            notes TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf6, date('c'));
    unset($_me);
}
unset($_mf6);
// Auto-migration v15.7 — table interventions (système dispatcher)
$_mf7 = __DIR__.'/../storage/.mig_v15_interv';
if (!file_exists($_mf7)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS interventions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ref VARCHAR(20) NULL,
            client_id INT NOT NULL,
            dispatcher_id INT NULL,
            technician_id INT NULL,
            scheduled_date DATE NULL,
            scheduled_time TIME NULL,
            duration_estimate INT NULL DEFAULT 60,
            urgency TINYINT(1) NOT NULL DEFAULT 0,
            priority VARCHAR(40) NOT NULL DEFAULT 'normale',
            category VARCHAR(60) NULL,
            type_label VARCHAR(120) NULL,
            installation_type VARCHAR(120) NULL,
            description TEXT NULL,
            fault_reported TEXT NULL,
            materials_needed TEXT NULL,
            notes_admin TEXT NULL,
            quote_accepted TINYINT(1) NOT NULL DEFAULT 0,
            amount_ht DECIMAL(10,2) NULL,
            amount_ttc DECIMAL(10,2) NULL,
            deposit DECIMAL(10,2) NULL,
            remaining DECIMAL(10,2) NULL,
            payment_method VARCHAR(60) NULL,
            status VARCHAR(60) NOT NULL DEFAULT 'nouveau',
            tech_report TEXT NULL,
            tech_photos TEXT NULL,
            tech_materials_used TEXT NULL,
            tech_time_spent INT NULL,
            tech_signature TEXT NULL,
            tech_client_name VARCHAR(120) NULL,
            tech_started_at DATETIME NULL,
            tech_arrived_at DATETIME NULL,
            tech_completed_at DATETIME NULL,
            latitude DECIMAL(10,6) NULL,
            longitude DECIMAL(10,6) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf7, date('c'));
    unset($_me);
}
unset($_mf7);
// Auto-migration v15.8 — table intervention_history
$_mf8 = __DIR__.'/../storage/.mig_v15_hist';
if (!file_exists($_mf8)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS intervention_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            intervention_id INT NOT NULL,
            status_from VARCHAR(60) NULL,
            status_to VARCHAR(60) NOT NULL,
            actor_type VARCHAR(20) NOT NULL DEFAULT 'system',
            actor_id INT NULL,
            actor_name VARCHAR(120) NULL,
            note TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf8, date('c'));
    unset($_me);
}
unset($_mf8);
// Auto-migration v15.9 — champs compte rendu technicien (Praxedo-style)
$_mf9 = __DIR__.'/../storage/.mig_v15_cr';
if (!file_exists($_mf9)) {
    foreach ([
        "ALTER TABLE interventions ADD COLUMN tech_fault_label VARCHAR(255) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_realizable TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_bad_use TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_device_number VARCHAR(120) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_elevator_restored TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_ticket_time TIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_close_time TIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_notes_extra TEXT NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf9, date('c'));
    unset($_me, $__sql);
}
unset($_mf9);
// Auto-migration v15.10 — table tasks (rappels/tâches dispatcher)
$_mf10 = __DIR__.'/../storage/.mig_v15_tasks';
if (!file_exists($_mf10)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            dispatcher_id INT NULL,
            technician_id INT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            due_date DATE NULL,
            due_time TIME NULL,
            urgent TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(40) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf10, date('c'));
    unset($_me);
}
unset($_mf10);
// Auto-migration v15.11 — preset_items (types interventions, matériaux, photos)
$_mf11 = __DIR__.'/../storage/.mig_v15_presets';
if (!file_exists($_mf11)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS preset_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(60) NOT NULL,
            category VARCHAR(60) NULL,
            label VARCHAR(255) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_type_cat (type, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $seeds = [
            ['intervention_type','ascenseur','Dépannage urgent'],
            ['intervention_type','ascenseur','Maintenance préventive'],
            ['intervention_type','ascenseur','Remplacement pièces'],
            ['intervention_type','electricite','Remplacement disjoncteur'],
            ['intervention_type','electricite','Mise aux normes tableau'],
            ['intervention_type','electricite','Installation prise/éclairage'],
            ['intervention_type','plomberie','Fuite d\'eau'],
            ['intervention_type','plomberie','Débouchage canalisation'],
            ['intervention_type','chauffage','Entretien chaudière'],
            ['intervention_type','chauffage','Remplacement vanne'],
            ['material','','Câble électrique'],
            ['material','','Disjoncteur'],
            ['material','','Joint'],
            ['material','','Vanne'],
            ['material','','Courroi'],
            ['photo_type','','Photo plaque signalétique'],
            ['photo_type','','Photo avant intervention'],
            ['photo_type','','Photo après intervention'],
            ['photo_type','','Photo tableau électrique'],
            ['photo_type','','Photo pièce défectueuse'],
        ];
        foreach ($seeds as [$_st,$_sc,$_sl]) {
            try { db_execute("INSERT INTO preset_items (type,category,label) VALUES (?,?,?)", [$_st,$_sc,$_sl]); } catch (Throwable $_me) {}
        }
        unset($_st,$_sc,$_sl,$seeds);
    } catch (Throwable $_me) {}
    @file_put_contents($_mf11, date('c'));
    unset($_me);
}
unset($_mf11);
// Auto-migration v15.12 — table zones (système multi-zones)
$_mf12 = __DIR__.'/../storage/.mig_v15_zones';
if (!file_exists($_mf12)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS zones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(80) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            status TINYINT(1) NOT NULL DEFAULT 1,
            meta_title VARCHAR(160) NULL,
            meta_description VARCHAR(320) NULL,
            hero_h1 VARCHAR(255) NULL,
            hero_subtitle TEXT NULL,
            hero_cta_label VARCHAR(80) NULL,
            cities TEXT NULL,
            postal_codes TEXT NULL,
            faq JSON NULL,
            mentions_legales TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $__zd = [
            ['paris-ile-de-france','Paris / Île-de-France','Paris (75)|Meaux (77)|Versailles (78)|Évry (91)|Nanterre (92)|Saint-Denis (93)|Créteil (94)|Cergy (95)','75,77,78,91,92,93,94,95',0],
            ['cote-dor','Côte-d\'Or','Dijon|Beaune|Auxonne|Montbard|Nuits-Saint-Georges','21',1],
            ['jura','Jura','Lons-le-Saunier|Dole|Saint-Claude|Morez|Champagnole','39',2],
            ['doubs','Doubs','Besançon|Pontarlier|Morteau|Baume-les-Dames','25',3],
            ['seine-saint-denis','Seine-Saint-Denis','Saint-Denis|Bobigny|Montreuil|Aubervilliers|Pantin|Noisy-le-Grand','93',4],
        ];
        foreach ($__zd as [$__sl,$__nm,$__ci,$__pc,$__so]) {
            try { db_execute("INSERT IGNORE INTO zones (slug,name,status,cities,postal_codes,sort_order) VALUES (?,?,1,?,?,?)",[$__sl,$__nm,$__ci,$__pc,$__so]); } catch (Throwable $_me) {}
        }
        unset($__zd,$__sl,$__nm,$__ci,$__pc,$__so);
    } catch (Throwable $_me) {}
    @file_put_contents($_mf12, date('c'));
    unset($_me);
}
unset($_mf12);
// Auto-migration v15.13 — rattachement des contenus à une zone (NULL = toutes les zones)
$_mf13 = __DIR__.'/../storage/.mig_v15_zone_content';
if (!file_exists($_mf13)) {
    foreach ([
        "ALTER TABLE pages ADD COLUMN zone_id INT NULL",
        "ALTER TABLE realisations ADD COLUMN zone_id INT NULL",
        "ALTER TABLE reviews ADD COLUMN zone_id INT NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf13, date('c'));
    unset($_me, $__sql);
}
unset($_mf13);
// Auto-migration v15.14 — table login_attempts (anti brute-force)
$_mf14 = __DIR__.'/../storage/.mig_v15_login_attempts';
if (!file_exists($_mf14)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            scope VARCHAR(20) NOT NULL,
            identifier VARCHAR(191) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            success TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_scope_identifier (scope, identifier, created_at),
            INDEX idx_scope_ip (scope, ip, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf14, date('c'));
    unset($_me);
}
unset($_mf14);
// Auto-migration v15.15 — comptes multiples, journal d'activité et statistiques
$_mf15 = __DIR__.'/../storage/.mig_v15_equipe_stats';
if (!file_exists($_mf15)) {
    foreach ([
        "ALTER TABLE admins ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin'",
        "ALTER TABLE admins ADD COLUMN permissions TEXT NULL",
        "ALTER TABLE admins ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 1",
        "ALTER TABLE admins ADD COLUMN last_login_at DATETIME NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    try {
        // Le plus ancien compte devient le compte principal.
        db_execute("UPDATE admins SET role = 'super' WHERE id = (SELECT * FROM (SELECT MIN(id) FROM admins) AS t)");
    } catch (Throwable $_me) {}
    try {
        db_execute("CREATE TABLE IF NOT EXISTS admin_activity (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NULL,
            admin_name VARCHAR(120) NOT NULL,
            action VARCHAR(40) NOT NULL,
            resource VARCHAR(120) NULL,
            detail VARCHAR(255) NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_date (created_at),
            INDEX idx_admin (admin_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    try {
        // Trafic agrégé : une ligne par jour et par page, jamais de donnée personnelle.
        db_execute("CREATE TABLE IF NOT EXISTS site_stats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            stat_date DATE NOT NULL,
            zone_slug VARCHAR(80) NOT NULL DEFAULT '',
            page_key VARCHAR(120) NOT NULL DEFAULT '',
            views INT NOT NULL DEFAULT 0,
            UNIQUE KEY uniq_jour_page (stat_date, zone_slug, page_key),
            INDEX idx_date (stat_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    try {
        db_execute("CREATE TABLE IF NOT EXISTS site_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            stat_date DATE NOT NULL,
            zone_slug VARCHAR(80) NOT NULL DEFAULT '',
            event_key VARCHAR(60) NOT NULL,
            total INT NOT NULL DEFAULT 0,
            UNIQUE KEY uniq_jour_event (stat_date, zone_slug, event_key),
            INDEX idx_date (stat_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Throwable $_me) {}
    @file_put_contents($_mf15, date('c'));
    unset($_me, $__sql);
}
unset($_mf15);
// Édition visuelle du site — réservée à un administrateur connecté, en consultation
// simple (jamais sur un envoi de formulaire, pour ne pas polluer les e-mails).
if (isset($_GET['admin_edit'])
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/')
    && admin_logged_in()) {
    require_once __DIR__ . '/admin_fields.php';
    require_once __DIR__ . '/inline_edit.php';
    inline_edit_active(true);
    ob_start('inline_edit_postprocess');
}
// Auto-migration v15.16 — variables de lieu par zone
$_mf16 = __DIR__.'/../storage/.mig_v15_zone_vars';
if (!file_exists($_mf16)) {
    try {
        // Les anciens réglages de repli deviennent les valeurs globales.
        foreach ([
            'geo_default_region' => 'zvar_region',
            'geo_default_ville'  => 'zvar_ville',
            'geo_default_dept'   => 'zvar_departement',
        ] as $__ancien => $__nouveau) {
            $__v = db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?', [$__ancien]);
            $__v = trim((string)($__v['setting_value'] ?? ''));
            if ($__v !== '') {
                db_execute('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                            ON DUPLICATE KEY UPDATE setting_value = setting_value', [$__nouveau, $__v]);
            }
        }
        // Amorce chaque zone avec son nom : valeur modifiable, jamais imposée.
        foreach (db_fetch_all('SELECT slug, name, cities FROM zones') as $__z) {
            $__pre  = 'z:'.$__z['slug'].':zvar_';
            $__vill = trim(explode('|', (string)($__z['cities'] ?? ''))[0]);
            foreach (['region' => (string)$__z['name'], 'ville' => $__vill] as $__n => $__val) {
                if ($__val === '') continue;
                db_execute('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                            ON DUPLICATE KEY UPDATE setting_value = setting_value', [$__pre.$__n, $__val]);
            }
        }
    } catch (Throwable $_me) {}
    @file_put_contents($_mf16, date('c'));
    unset($_me, $__ancien, $__nouveau, $__v, $__z, $__pre, $__vill, $__n, $__val);
}
unset($_mf16);
// Auto-migration v15.17 — la table zones devient la source unique des zones
// d'intervention. On lui ajoute les champs de présentation qui n'existaient
// que dans les réglages, puis on y rapatrie les anciennes saisies.
$_mf17 = __DIR__.'/../storage/.mig_v15_zones_unique';
if (!file_exists($_mf17)) {
    foreach ([
        "ALTER TABLE zones ADD COLUMN depts TEXT NULL",
        "ALTER TABLE zones ADD COLUMN `delay` VARCHAR(80) NULL",
        "ALTER TABLE zones ADD COLUMN color VARCHAR(16) NULL",
        "ALTER TABLE zones ADD COLUMN intro VARCHAR(255) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    try {
        $__old = json_decode((string)(db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?',
                    ['zones_page_settings'])['setting_value'] ?? ''), true);
        $__crd = json_decode((string)(db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?',
                    ['home_zone_cards'])['setting_value'] ?? ''), true);
        zones_import_legacy(
            is_array($__old['regions'] ?? null) ? $__old['regions'] : [],
            is_array($__crd) ? $__crd : []
        );
        intervention_zones_flush();
    } catch (Throwable $_me) {}
    @file_put_contents($_mf17, date('c'));
    unset($_me, $__sql, $__old, $__crd);
}
unset($_mf17);
// Auto-migration v15.18 — colonnes du rapport technicien. Rejoue la v15.9
// (perdue un temps lors d'un import) : sans elles, le rapport ne s'enregistre pas.
$_mf18 = __DIR__.'/../storage/.mig_v15_rapport_tech';
if (!file_exists($_mf18)) {
    foreach ([
        "ALTER TABLE interventions ADD COLUMN tech_fault_label VARCHAR(255) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_realizable TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_bad_use TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_device_number VARCHAR(120) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_elevator_restored TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_ticket_time TIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_close_time TIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_notes_extra TEXT NULL",
        "ALTER TABLE interventions MODIFY COLUMN tech_signature MEDIUMTEXT NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf18, date('c'));
    unset($_me, $__sql);
}
unset($_mf18);
// Auto-migration v15.19 — catalogue de matériel par métier (sans doublon).
$_mf19 = __DIR__.'/../storage/.mig_v15_materiaux';
if (!file_exists($_mf19)) {
    try {
        db_execute("UPDATE preset_items SET label = 'Courroie' WHERE type = 'material' AND label = 'Courroi'");
        $__order = 10;
        foreach ((array)require __DIR__.'/materials_catalog.php' as $__cat => $__labels) {
            foreach ($__labels as $__label) {
                $__order++;
                if (!db_fetch("SELECT id FROM preset_items WHERE type = 'material' AND label = ?", [$__label])) {
                    db_execute("INSERT INTO preset_items (type, category, label, sort_order) VALUES ('material', ?, ?, ?)", [$__cat, $__label, $__order]);
                }
            }
        }
    } catch (Throwable $_me) {}
    @file_put_contents($_mf19, date('c'));
    unset($_me, $__order, $__cat, $__labels, $__label);
}
unset($_mf19);
// Auto-migration v15.20 — signature du client distincte de celle du technicien,
// photos demandées par le dispatcher, statut de paiement.
$_mf20 = __DIR__.'/../storage/.mig_v15_rapport_v2';
if (!file_exists($_mf20)) {
    foreach ([
        "ALTER TABLE interventions ADD COLUMN client_signature MEDIUMTEXT NULL",
        "ALTER TABLE interventions ADD COLUMN photos_required TEXT NULL",
        "ALTER TABLE interventions ADD COLUMN payment_status VARCHAR(20) NULL",
        "ALTER TABLE interventions ADD COLUMN paid_at DATETIME NULL",
        "ALTER TABLE interventions MODIFY COLUMN tech_signature MEDIUMTEXT NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    // Jusqu'ici, la signature enregistrée avec un nom de signataire était celle du client.
    try {
        db_execute("UPDATE interventions SET client_signature = tech_signature, tech_signature = NULL
                    WHERE client_signature IS NULL AND tech_signature IS NOT NULL
                      AND tech_client_name IS NOT NULL AND tech_client_name <> ''");
    } catch (Throwable $_me) {}
    try { db_execute("UPDATE interventions SET payment_status = 'payé' WHERE status = 'payé' AND payment_status IS NULL"); } catch (Throwable $_me) {}
    @file_put_contents($_mf20, date('c'));
    unset($_me, $__sql);
}
unset($_mf20);
// Auto-migration v15.21 — grille tarifaire, type de client et TVA de la fiche.
$_mf21 = __DIR__.'/../storage/.mig_v15_price_grid';
if (!file_exists($_mf21)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS price_grid (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(40) NOT NULL DEFAULT 'commun',
            code VARCHAR(40) NOT NULL UNIQUE,
            label VARCHAR(255) NOT NULL,
            unit VARCHAR(20) NOT NULL DEFAULT 'forfait',
            price_ht DECIMAL(10,2) NOT NULL DEFAULT 0,
            is_percent TINYINT(1) NOT NULL DEFAULT 0,
            vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20.00,
            pennylane_product_id VARCHAR(40) NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $__order = 0;
        foreach ((array)require __DIR__.'/price_grid_seed.php' as $__row) {
            $__order += 10;
            [$__cat, $__code, $__label, $__unit, $__price] = $__row;
            db_execute("INSERT IGNORE INTO price_grid (category, code, label, unit, price_ht, is_percent, sort_order) VALUES (?,?,?,?,?,?,?)",
                [$__cat, $__code, $__label, $__unit, $__price, $__unit === 'pourcent' ? 1 : 0, $__order]);
        }
    } catch (Throwable $_me) {}
    foreach ([
        "ALTER TABLE clients ADD COLUMN client_type VARCHAR(20) NULL",
        "ALTER TABLE interventions ADD COLUMN housing_over_2y TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN vat_rate DECIMAL(5,2) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf21, date('c'));
    unset($_me, $__sql, $__order, $__row, $__cat, $__code, $__label, $__unit, $__price);
}
unset($_mf21);
// Auto-migration v15.22 — qualification des appels (phase 2)
$_mf22 = __DIR__.'/../storage/.mig_v15_qualification';
if (!file_exists($_mf22)) {
    try { qual_table(); } catch (Throwable $_me) {}
    foreach ([
        "ALTER TABLE interventions ADD COLUMN quote_id INT NULL",
        "ALTER TABLE interventions ADD COLUMN qualification_id INT NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf22, date('c'));
    unset($_me, $__sql);
}
unset($_mf22);
// Auto-migration v15.23 — assignation (phase 3) : profil technicien et réponse à l'attribution
$_mf23 = __DIR__.'/../storage/.mig_v15_assignment';
if (!file_exists($_mf23)) {
    foreach ([
        "ALTER TABLE technicians ADD COLUMN skills VARCHAR(255) NULL",
        "ALTER TABLE technicians ADD COLUMN base_address VARCHAR(255) NULL",
        "ALTER TABLE technicians ADD COLUMN base_lat DECIMAL(10,7) NULL",
        "ALTER TABLE technicians ADD COLUMN base_lng DECIMAL(10,7) NULL",
        "ALTER TABLE technicians ADD COLUMN max_per_day INT NULL",
        "ALTER TABLE technicians ADD COLUMN work_start TIME NULL",
        "ALTER TABLE technicians ADD COLUMN work_end TIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_response VARCHAR(20) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_response_at DATETIME NULL",
        "ALTER TABLE interventions ADD COLUMN tech_refusal_reason VARCHAR(255) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf23, date('c'));
    unset($_me, $__sql);
}
unset($_mf23);
// Auto-migration v15.24 — rapport technicien structuré (phase 4)
$_mf24 = __DIR__.'/../storage/.mig_v15_tech_report';
if (!file_exists($_mf24)) {
    foreach ([
        "ALTER TABLE interventions ADD COLUMN tech_diagnostic TEXT NULL",
        "ALTER TABLE interventions ADD COLUMN tech_lines MEDIUMTEXT NULL",
        "ALTER TABLE interventions ADD COLUMN tech_job_completed TINYINT(1) NULL",
        "ALTER TABLE interventions ADD COLUMN tech_incomplete_reason TEXT NULL",
        "ALTER TABLE interventions ADD COLUMN tech_return_visit TINYINT(1) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf24, date('c'));
    unset($_me, $__sql);
}
unset($_mf24);
// Auto-migration v15.25 — relecture des rapports et brouillons de facture (phase 5)
$_mf25 = __DIR__.'/../storage/.mig_v15_review';
if (!file_exists($_mf25)) {
    try { review_tables(); } catch (Throwable $_me) {}
    try { db_execute("ALTER TABLE interventions ADD COLUMN review_message TEXT NULL"); } catch (Throwable $_me) {}
    @file_put_contents($_mf25, date('c'));
    unset($_me);
}
unset($_mf25);
// Auto-migration v15.26 — Pennylane (phase 6) : liens clients et produits, doublons à vérifier
$_mf26 = __DIR__.'/../storage/.mig_v15_pennylane';
if (!file_exists($_mf26)) {
    foreach ([
        "ALTER TABLE clients ADD COLUMN pennylane_customer_id VARCHAR(40) NULL",
        "ALTER TABLE clients ADD COLUMN pennylane_synced_at DATETIME NULL",
        "ALTER TABLE clients ADD INDEX idx_pennylane (pennylane_customer_id)",
        "ALTER TABLE price_grid ADD COLUMN pennylane_price VARCHAR(20) NULL",
        "CREATE TABLE IF NOT EXISTS pennylane_duplicates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pennylane_customer_id VARCHAR(40) NOT NULL,
            client_id INT NOT NULL,
            reason VARCHAR(190) NULL,
            data TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'a_verifier',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pair (pennylane_customer_id, client_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf26, date('c'));
    unset($_me, $__sql);
}
unset($_mf26);
// Auto-migration v15.27 — relances de factures (phase 7)
$_mf27 = __DIR__.'/../storage/.mig_v15_reminders';
if (!file_exists($_mf27)) {
    try { reminders_table(); } catch (Throwable $_me) {}
    @file_put_contents($_mf27, date('c'));
    unset($_me);
}
unset($_mf27);
// Auto-migration v15.28 — devis et signature Yousign (phase 8)
$_mf28 = __DIR__.'/../storage/.mig_v15_devis';
if (!file_exists($_mf28)) {
    try { devis_table(); } catch (Throwable $_me) {}
    @file_put_contents($_mf28, date('c'));
    unset($_me);
}
unset($_mf28);
// Auto-migration v15.29 — notes datées des clients (phase 9)
$_mf29 = __DIR__.'/../storage/.mig_v15_client_notes';
if (!file_exists($_mf29)) {
    try { client_notes_table(); } catch (Throwable $_me) {}
    @file_put_contents($_mf29, date('c'));
    unset($_me);
}
unset($_mf29);
// Auto-migration v15.30 — réglages et journal des intégrations (Pennylane…) en base
$_mf30 = __DIR__.'/../storage/.mig_v15_integration_tables';
if (!file_exists($_mf30)) {
    foreach ([
        "CREATE TABLE IF NOT EXISTS integration_settings (
            cle VARCHAR(100) NOT NULL PRIMARY KEY,
            valeur TEXT NULL,
            secret TINYINT(1) NOT NULL DEFAULT 0,
            updated_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS integration_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            canal VARCHAR(40) NOT NULL,
            action VARCHAR(255) NOT NULL,
            detail TEXT NULL,
            INDEX idx_canal (canal, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf30, date('c'));
    unset($_me, $__sql);
}
unset($_mf30);
// Auto-migration v15.31 — droit « Accès aux finances » par compte dispatcher (désactivé par défaut)
$_mf31 = __DIR__.'/../storage/.mig_v15_can_finance';
if (!file_exists($_mf31)) {
    try { db_execute("ALTER TABLE dispatchers ADD COLUMN can_finance TINYINT(1) NOT NULL DEFAULT 0"); } catch (Throwable $_me) {}
    @file_put_contents($_mf31, date('c'));
    unset($_me);
}
unset($_mf31);
// Auto-migration v15.32 — le site global couvre le Doubs, le Jura et la Côte-d'Or ;
// chaque zone reçoit ses variables de lieu et perd les textes qui citent un autre
// secteur. Tout est sauvegardé et s'annule depuis « Diagnostic des zones ».
$_mf32 = __DIR__.'/../storage/.mig_v15_secteurs_bfc';
if (!file_exists($_mf32)) {
    // Témoin posé avant le travail : une erreur ne doit pas relancer la mise à jour à chaque visite.
    @file_put_contents($_mf32, date('c'));
    try {
        require_once __DIR__ . '/admin_fields.php';
        geo_appliquer();
    } catch (Throwable $_me) { error_log('Migration v15.32 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf32);
// Auto-migration v15.33 — type de demande (rappel ou devis), photos envoyées par
// le client, photo « avant » des réalisations.
$_mf33 = __DIR__.'/../storage/.mig_v15_demandes_photos';
if (!file_exists($_mf33)) {
    foreach ([
        "ALTER TABLE quotes ADD COLUMN request_type VARCHAR(20) NULL",
        "ALTER TABLE quotes ADD COLUMN client_photos TEXT NULL",
        "ALTER TABLE realisations ADD COLUMN before_image_path VARCHAR(255) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    quote_photo_dir();
    @file_put_contents($_mf33, date('c'));
    unset($_me, $__sql);
}
unset($_mf33);
// Auto-migration v15.34 — rendez-vous en ligne, alertes, demandes d'avis, suivi
// d'intervention, saisies non terminées, espace client, paiements, contrats d'entretien.
$_mf34 = __DIR__.'/../storage/.mig_v15_croissance';
if (!file_exists($_mf34)) {
    foreach ([
        "ALTER TABLE quotes ADD COLUMN preferred_date DATE NULL",
        "ALTER TABLE quotes ADD COLUMN preferred_slot VARCHAR(40) NULL",
        "ALTER TABLE quotes ADD COLUMN alerted_at DATETIME NULL",
        "ALTER TABLE quotes ADD COLUMN review_requested_at DATETIME NULL",
        "ALTER TABLE quotes ADD COLUMN tech_completed_at DATETIME NULL",
        "ALTER TABLE quotes ADD INDEX idx_rdv (request_type, preferred_date)",
        "ALTER TABLE interventions ADD COLUMN track_token VARCHAR(24) NULL",
        "ALTER TABLE interventions ADD COLUMN review_requested_at DATETIME NULL",
        "ALTER TABLE interventions ADD INDEX idx_track (track_token)",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    auto_messages_table(); partial_table(); client_codes_table(); payments_table(); contracts_table();
    @file_put_contents($_mf34, date('c'));
    unset($_me, $__sql);
}
unset($_mf34);
// Auto-migration v15.35 — pages d'arrivée Google Ads (08/11/2026) : Montbéliard, exclu
// des annonces, disparaît des textes et des villes ; le délai de rappel annoncé
// passe partout à 5 minutes, comme dans l'encart des pages métier.
$_mf35 = __DIR__.'/../storage/.mig_v15_pages_ads';
if (!file_exists($_mf35)) {
    @file_put_contents($_mf35, date('c'));
    try {
        $__rep = [
            'Montbéliard, Quetigny' => 'Quetigny', ' et Montbéliard' => ' et Chenôve', ', Montbéliard' => '',
            'Montbéliard, ' => '', '|Montbéliard' => '', 'Montbéliard|' => '',
            'sous 30 minutes' => 'sous 5 minutes', 'sous 30 min' => 'sous 5 min',
            'en 30 minutes' => 'en 5 minutes', 'en 30 min' => 'en 5 min',
        ];
        foreach (db_fetch_all("SELECT setting_key, setting_value FROM settings WHERE setting_value LIKE '%Montbéliard%' OR setting_value LIKE '%30 min%'") as $__r) {
            $__v = strtr((string)$__r['setting_value'], $__rep);
            if ($__v !== (string)$__r['setting_value']) {
                db_execute('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$__v, $__r['setting_key']]);
            }
        }
        foreach (db_fetch_all("SELECT id, cities FROM zones WHERE cities LIKE '%Montbéliard%'") as $__r) {
            $__v = trim((string)preg_replace(['/\s*Montbéliard\s*([|,\n])/u', '/([|,\n])\s*Montbéliard\s*$/u'], ['', ''], (string)$__r['cities']));
            db_execute('UPDATE zones SET cities = ? WHERE id = ?', [$__v, (int)$__r['id']]);
        }
        settings_cache(true);
    } catch (Throwable $_me) { error_log('Migration v15.35 : '.$_me->getMessage()); }
    unset($_me, $__rep, $__r, $__v);
}
unset($_mf35);
// Auto-migration v15.36 — agent relation client : messages traités, journal des actions
// et de leur coût, liens « suite à votre appel » ; champs utiles au futur devis Pennylane.
$_mf36 = __DIR__.'/../storage/.mig_v15_agent';
if (!file_exists($_mf36)) {
    agent_tables();
    foreach ([
        "ALTER TABLE quotes ADD COLUMN address VARCHAR(255) NULL",        // déjà là sur la plupart des bases
        "ALTER TABLE quotes ADD COLUMN postal_code VARCHAR(10) NULL",
        "ALTER TABLE quotes ADD COLUMN customer_kind VARCHAR(12) NULL",
        "ALTER TABLE quotes ADD COLUMN company_name VARCHAR(190) NULL",
        "ALTER TABLE quotes ADD COLUMN company_siret VARCHAR(20) NULL",
        "ALTER TABLE quotes ADD COLUMN availability VARCHAR(500) NULL",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf36, date('c'));
    unset($_me, $__sql);
}
unset($_mf36);
// Auto-migration v15.37 — agent : mails envoyés par le propriétaire (table agent_sent).
$_mf37 = __DIR__.'/../storage/.mig_v15_agent_sent';
if (!file_exists($_mf37)) {
    agent_tables();
    @file_put_contents($_mf37, date('c'));
}
unset($_mf37);
// Auto-migration v15.38 — mise en cohérence des contenus (novembre 2026) : provenance des
// témoignages (un avis sans provenance n'est plus publié), puis textes enregistrés qui citent
// un autre secteur ou une promesse non documentée (voir includes/coherence.php). Tout est
// sauvegardé et s'annule depuis « Diagnostic des zones ».
$_mf38 = __DIR__.'/../storage/.mig_v15_coherence';
if (!file_exists($_mf38)) {
    @file_put_contents($_mf38, date('c'));   // posé avant : une erreur ne relance pas à chaque visite
    try { db_execute('ALTER TABLE reviews ADD COLUMN source_note VARCHAR(190) NULL'); } catch (Throwable $_me) {}
    try {
        require_once __DIR__ . '/admin_fields.php';
        coherence_appliquer();
    } catch (Throwable $_me) { error_log('Migration v15.38 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf38);
// Auto-migration v15.39 — textes globaux figés par la modification sur la page (« autour de
// Quetigny, Dijon et Genlis » repris tel quel par les zones Jura et Doubs) : modèle à variables
// remis quand le texte en est exactement la version résolue. Annulable avec la v15.38.
$_mf39 = __DIR__.'/../storage/.mig_v15_coherence_textes';
if (!file_exists($_mf39)) {
    @file_put_contents($_mf39, date('c'));
    try { require_once __DIR__ . '/admin_fields.php'; coherence_degeler(); }
    catch (Throwable $_me) { error_log('Migration v15.39 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf39);
// Auto-migration v15.40 — page Tarifs publiée (grille de base reprise de Pennylane, 10/11/2026),
// sauf si le propriétaire l'a déjà réglée lui-même.
$_mf40 = __DIR__.'/../storage/.mig_v15_tarifs_publies';
if (!file_exists($_mf40)) {
    @file_put_contents($_mf40, date('c'));
    try { if (!db_fetch("SELECT id FROM settings WHERE setting_key = 'tarifs_enabled'")) db_execute("INSERT INTO settings (setting_key, setting_value) VALUES ('tarifs_enabled', '1')"); settings_cache(true); }
    catch (Throwable $_me) { error_log('Migration v15.40 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf40);
// Auto-migration v15.41 (10/11/2026, décisions du propriétaire) : numéro WhatsApp complet ;
// zone /idf/ désactivée (l'Île-de-France sera recréée proprement plus tard). Valeurs d'avant
// sauvegardées (lot « proprietaire-… », annulable depuis Diagnostic des zones).
$_mf41 = __DIR__.'/../storage/.mig_v15_whatsapp_idf';
if (!file_exists($_mf41)) {
    @file_put_contents($_mf41, date('c'));
    try {
        geo_sauvegarde_table();
        $_lot = 'proprietaire-'.date('Ymd-His');
        foreach (db_fetch_all("SELECT setting_key, setting_value FROM settings WHERE setting_key = 'company_whatsapp' OR setting_key LIKE 'z:%:company_whatsapp'") as $_r) {
            geo_sauvegarder($_lot, 'setting:'.$_r['setting_key'], (string)$_r['setting_value']);
            if ($_r['setting_key'] !== 'company_whatsapp') db_execute('DELETE FROM settings WHERE setting_key = ?', [$_r['setting_key']]);
        }
        geo_ecrire_brut('company_whatsapp', '+33767968333');
        foreach (db_fetch_all("SELECT id, status FROM zones WHERE slug = 'idf'") as $_z) {
            geo_sauvegarder($_lot, 'zone_status:'.(int)$_z['id'], (string)$_z['status']);
            db_execute('UPDATE zones SET status = 0 WHERE id = ?', [(int)$_z['id']]);
        }
        settings_cache(true);
        if (function_exists('intervention_zones_flush')) intervention_zones_flush();
    } catch (Throwable $_me) { error_log('Migration v15.41 : '.$_me->getMessage()); }
    unset($_me, $_lot, $_r, $_z);
}
unset($_mf41);
// Auto-migration v15.42 (11/11/2026) : textes de l'accueil rendus locaux et vérifiables.
// - haut de page et « Pourquoi nous choisir » réécrits (Dole, 21/39/25, prix avant déplacement) ;
// - arguments chiffrés sans preuve retirés (« + de 20 techniciens », « +1500 interventions / an ») :
//   le texte par défaut reprend la place ;
// - doublon « 24/7 Disponibilités » remplacé par « 3 Départements » ; « Dôle » → « Dole » ;
//   accents de « Dépannage » et « Réalisations ».
// Valeurs d'avant sauvegardées dans geo_sauvegarde (lot « credibilite-… », geo_annuler()).
$_mf42 = __DIR__.'/../storage/.mig_v15_credibilite';
if (!file_exists($_mf42)) {
    @file_put_contents($_mf42, date('c'));
    try {
        geo_sauvegarde_table();
        $_lot = 'credibilite-'.date('Ymd-His').'-'.bin2hex(random_bytes(2));
        $_get = static function (string $k): ?string { $r = db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?', [$k]); return $r ? (string)$r['setting_value'] : null; };
        $_set = static function (string $k, string $v) use ($_lot, $_get): void {
            $old = $_get($k);
            if ($old === $v) return;
            geo_sauvegarder($_lot, 'setting:'.$k, $old);
            geo_ecrire_brut($k, $v);
        };
        $_set('home_title', 'Électricien, plombier, chauffagiste');
        $_set('home_title_hl', 'en Côte-d\'Or, Jura et Doubs');
        $_set('home_lead', 'Dépannage et installation à Dole, Dijon, Besançon, Lons-le-Saunier et dans les villages autour. Nous partons de Dole : disponibilité, délai et prix du déplacement confirmés au téléphone avant de venir. Devis gratuit.');
        $_why = json_decode((string)$_get('why_us_settings'), true);
        $_why = is_array($_why) ? $_why : [];
        $_why['title'] = 'Un dépanneur local, basé à Dole';
        $_why['lead']  = 'Électricité, plomberie, chauffage, climatisation : un seul numéro pour Dole, Dijon, Besançon, Lons-le-Saunier et les villages autour. Avant de partir, nous vous disons ce que nous allons faire et combien coûte le déplacement.';
        $_why['items'] = [
            ['icon_type'=>'emoji','icon'=>'📍','icon_img'=>'','title'=>'Basés à Dole',                   'text'=>'Nous partons de Dole vers le Jura, la Côte-d\'Or et le Doubs : de Beaune à Pontarlier, de Dijon à Lons-le-Saunier. Pour un village, appelez : nous vous disons tout de suite si nous venons.'],
            ['icon_type'=>'emoji','icon'=>'📋','icon_img'=>'','title'=>'Le prix avant le déplacement',    'text'=>'Déplacement, diagnostic et taux horaire sont publiés sur notre page Tarifs. Pour les travaux, devis gratuit : rien n\'est fait sans votre accord.'],
            ['icon_type'=>'emoji','icon'=>'📞','icon_img'=>'','title'=>'Une vraie personne au téléphone', 'text'=>'Vous décrivez la panne, nous posons les bonnes questions et confirmons disponibilité et délai avant de partir. Vous préférez être rappelé ? Laissez simplement votre numéro.'],
            ['icon_type'=>'emoji','icon'=>'🔥','icon_img'=>'','title'=>'Chauffage et pompes à chaleur',   'text'=>'Les hivers sont longs dans le Jura et le Doubs : chaudières gaz et fioul, pompes à chaleur, radiateurs. Nous dépannons, entretenons et remplaçons, avec un devis clair.'],
            ['icon_type'=>'emoji','icon'=>'🛠️','icon_img'=>'','title'=>'Une panne, plusieurs métiers',    'text'=>'Une fuite qui a touché le tableau électrique, une pompe à chaleur qui fait disjoncter : nous traitons l\'ensemble, sans vous renvoyer d\'un artisan à l\'autre.'],
            ['icon_type'=>'emoji','icon'=>'🧾','icon_img'=>'','title'=>'Facture détaillée',               'text'=>'Déplacement, pièces et main-d\'œuvre (comptée à la demi-heure) détaillés sur la facture, remise en fin d\'intervention.'],
        ];
        $_set('why_us_settings', (string)json_encode($_why, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        // Arguments chiffrés sans preuve et doublon 24/7 : réglage retiré, le texte par défaut reprend la place.
        foreach (db_fetch_all("SELECT setting_key, setting_value FROM settings WHERE setting_key REGEXP '^(z:[^:]+:)?(trust_[1-4]_(title|sub)|stat_[1-4]_(number|label))$'") as $_r) {
            $_k = (string)$_r['setting_key']; $_v = (string)$_r['setting_value'];
            $_retirer = claim_unsupported($_v) || preg_match('/techniciens|interventions\s*\/\s*an/iu', $_v);
            if (!$_retirer && preg_match('/stat_4_label$/', $_k) && preg_match('/disponibilit/iu', $_v)) {
                $_retirer = true;
                $_n = str_replace('label', 'number', $_k);
                if (($_nv = $_get($_n)) !== null) { geo_sauvegarder($_lot, 'setting:'.$_n, $_nv); geo_ecrire_brut($_n, ''); }
            }
            if ($_retirer) { geo_sauvegarder($_lot, 'setting:'.$_k, $_v); geo_ecrire_brut($_k, ''); }
        }
        // Orthographe : « Dôle » (la ville s'écrit Dole), accents manquants.
        foreach (db_fetch_all("SELECT setting_key, setting_value FROM settings WHERE setting_value LIKE '%Dôle%' OR setting_value LIKE '%Depannage%' OR setting_value = 'Realisations'") as $_r) {
            $_v = (string)$_r['setting_value'];
            $_nv = $_v === 'Realisations' ? 'Réalisations' : str_replace(['Dôle', 'Depannage'], ['Dole', 'Dépannage'], $_v);
            if ($_nv !== $_v) { geo_sauvegarder($_lot, 'setting:'.$_r['setting_key'], $_v); geo_ecrire_brut((string)$_r['setting_key'], $_nv); }
        }
        settings_cache(true);
    } catch (Throwable $_me) { error_log('Migration v15.42 : '.$_me->getMessage()); }
    unset($_me, $_lot, $_get, $_set, $_why, $_r, $_k, $_v, $_n, $_nv, $_retirer);
}
unset($_mf42);
// Auto-migration v15.43 (11/11/2026) : fiche Google validée, lien fourni par le propriétaire
// (share.google/bcbkgvlzCNZO7OL7g → fiche « Emae », kgmid /g/11z_dyx41_). Adresse stable de
// la fiche, utilisée en sameAs ; écrite seulement si aucun lien n'est déjà réglé dans l'admin.
$_mf43 = __DIR__.'/../storage/.mig_v15_fiche_google';
if (!file_exists($_mf43)) {
    @file_put_contents($_mf43, date('c'));
    try {
        if (trim(global_setting('google_mybusiness_url', '')) === '') {
            geo_sauvegarde_table();
            geo_sauvegarder('proprietaire-'.date('Ymd-His').'-'.bin2hex(random_bytes(2)), 'setting:google_mybusiness_url', null);
            geo_ecrire_brut('google_mybusiness_url', 'https://www.google.com/search?kgmid=/g/11z_dyx41_');
        }
    } catch (Throwable $_me) { error_log('Migration v15.43 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf43);
// Auto-migration v15.44 (11/11/2026) : lien « Demander des avis » et note de la fiche Google,
// relevés par le propriétaire sur sa fiche (capture du 11/11/2026 : 5,0 ★, 1 avis).
$_mf44 = __DIR__.'/../storage/.mig_v15_avis_google';
if (!file_exists($_mf44)) {
    @file_put_contents($_mf44, date('c'));
    try {
        geo_sauvegarde_table();
        $_lot = 'proprietaire-'.date('Ymd-His').'-'.bin2hex(random_bytes(2));
        foreach (['google_reviews_url' => 'https://g.page/r/CUSbX6hewFclEBM/review', 'google_rating' => '5',
                  'google_review_count' => '1', 'google_rating_updated_at' => '2026-11-11 03:35:00'] as $_k => $_v) {
            $_r = db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?', [$_k]);
            geo_sauvegarder($_lot, 'setting:'.$_k, $_r ? (string)$_r['setting_value'] : null);
            geo_ecrire_brut($_k, $_v);
        }
    } catch (Throwable $_me) { error_log('Migration v15.44 : '.$_me->getMessage()); }
    unset($_me, $_lot, $_k, $_v, $_r);
}
unset($_mf44);
// Auto-migration v15.45 (11/11/2026) : fourchette « Entretien annuel de chaudière » donnée par le
// propriétaire (109 € à 239 € TTC). Seulement si la ligne est vide : un prix saisi dans l'admin reste.
$_mf45 = __DIR__.'/../storage/.mig_v15_entretien_chaudiere';
if (!file_exists($_mf45)) {
    @file_put_contents($_mf45, date('c'));
    try {
        $_r = db_fetch('SELECT setting_value FROM settings WHERE setting_key = ?', ['tarifs_chauffage']);
        $_rows = $_r ? json_decode((string)$_r['setting_value'], true) : null;
        if (is_array($_rows) && $_rows !== []) {
            $_chg = false;
            foreach ($_rows as $_i => $_row) {
                $_row = array_pad(array_values((array)$_row), 3, '');
                if (text_ascii_lower(trim((string)$_row[0])) === 'entretien annuel de chaudiere' && trim((string)$_row[1]) === '') {
                    $_rows[$_i] = [$_row[0], '109 € à 239 € TTC', trim((string)$_row[2]) !== '' ? $_row[2] : ENTRETIEN_CHAUDIERE_PRECISION];
                    $_chg = true;
                }
            }
            if ($_chg) {
                geo_sauvegarde_table();
                $_lot = 'proprietaire-'.date('Ymd-His').'-'.bin2hex(random_bytes(2));
                geo_sauvegarder($_lot, 'setting:tarifs_chauffage', (string)$_r['setting_value']);
                geo_ecrire_brut('tarifs_chauffage', json_encode(array_values($_rows), JSON_UNESCAPED_UNICODE));
            }
        }
        // Sans grille enregistrée, les lignes par défaut (tarifs_default_rows) portent déjà la fourchette.
    } catch (Throwable $_me) { error_log('Migration v15.45 : '.$_me->getMessage()); }
    unset($_me, $_lot, $_r, $_rows, $_chg, $_i, $_row);
}
unset($_mf45);
// Auto-migration v15.46 (11/11/2026) : date de l'avis et date du chantier, saisies dans l'admin.
// Un avis dont la provenance donne une date (« avis Google du 12/03/2026 ») la reçoit d'office.
$_mf46 = __DIR__.'/../storage/.mig_v15_dates';
if (!file_exists($_mf46)) {
    @file_put_contents($_mf46, date('c'));
    try { db_execute('ALTER TABLE reviews ADD COLUMN review_date DATE NULL'); } catch (Throwable $_me) {}
    try { db_execute('ALTER TABLE realisations ADD COLUMN done_at DATE NULL'); } catch (Throwable $_me) {}
    try {
        foreach (db_fetch_all("SELECT id, source_note FROM reviews WHERE review_date IS NULL AND COALESCE(source_note, '') <> ''") as $_r) {
            if (preg_match('#\b(\d{1,2})/(\d{1,2})/(\d{4})\b#', (string)$_r['source_note'], $_m) && checkdate((int)$_m[2], (int)$_m[1], (int)$_m[3])) {
                db_execute('UPDATE reviews SET review_date = ? WHERE id = ?', [sprintf('%04d-%02d-%02d', $_m[3], $_m[2], $_m[1]), (int)$_r['id']]);
            }
        }
    } catch (Throwable $_me) { error_log('Migration v15.46 : '.$_me->getMessage()); }
    unset($_me, $_r, $_m);
}
unset($_mf46);
// Auto-migration v15.47 (11/11/2026) : suivi de la création des contacts Google (includes/google_contacts.php).
$_mf47 = __DIR__.'/../storage/.mig_v15_google_contacts';
if (!file_exists($_mf47)) {
    @file_put_contents($_mf47, date('c'));
    try { db_execute('ALTER TABLE quotes ADD COLUMN google_contact VARCHAR(120) NULL'); } catch (Throwable $_me) {}
    try { db_execute('CREATE INDEX idx_quotes_google_contact ON quotes (google_contact)'); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf47);
// Auto-migration v15.48 — fin estimée par le technicien sur place : heure de fin prévue,
// moment où il l'a indiquée, avancement (début, milieu, fin). Colonnes vides par défaut.
$_mf48 = __DIR__.'/../storage/.mig_v15_tech_eta';
if (!file_exists($_mf48)) {
    foreach (["ALTER TABLE interventions ADD COLUMN tech_eta_end DATETIME NULL",
              "ALTER TABLE interventions ADD COLUMN tech_eta_at DATETIME NULL",
              "ALTER TABLE interventions ADD COLUMN tech_progress VARCHAR(10) NULL"] as $_sql) {
        try { db_execute($_sql); } catch (Throwable $_me) {}
    }
    @file_put_contents($_mf48, date('c'));
    unset($_me, $_sql);
}
unset($_mf48);
// Auto-migration v15.49 — référentiel de départ (appareils, marques, modèles, pannes, phrases
// toutes prêtes) chargé dans preset_items, modifiable ensuite dans « Listes prédéfinies ».
// Un type déjà rempli n'est pas touché.
$_mf49 = __DIR__.'/../storage/.mig_v15_referentiel';
if (!file_exists($_mf49)) {
    @file_put_contents($_mf49, date('c'));
    try { ref_seed_db(); } catch (Throwable $_me) { error_log('Migration v15.49 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf49);
// Auto-migration v15.50 — prestations pour tous les métiers (prix moyens de départ,
// includes/price_grid_extra_seed.php). Seuls les codes absents de la grille sont ajoutés.
$_mf50 = __DIR__.'/../storage/.mig_v15_grille_metiers';
if (!file_exists($_mf50)) {
    @file_put_contents($_mf50, date('c'));
    try { price_grid_add_missing((array)require __DIR__.'/price_grid_extra_seed.php'); }
    catch (Throwable $_me) { error_log('Migration v15.50 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf50);
// Auto-migration v15.51 — plusieurs techniciens sur une intervention : table des renforts et
// choix du rapport (un seul ou un par technicien). Par défaut : un seul rapport, comme avant.
$_mf51 = __DIR__.'/../storage/.mig_v15_equipe';
if (!file_exists($_mf51)) {
    @file_put_contents($_mf51, date('c'));
    try { team_table(); } catch (Throwable $_me) {}
    try { db_execute("ALTER TABLE interventions ADD COLUMN report_mode VARCHAR(12) NOT NULL DEFAULT 'principal'"); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf51);
// Auto-migration v15.52 — remarque de paiement (« le propriétaire paie », assurance…).
$_mf52 = __DIR__.'/../storage/.mig_v15_payment_note';
if (!file_exists($_mf52)) {
    @file_put_contents($_mf52, date('c'));
    try { db_execute("ALTER TABLE interventions ADD COLUMN payment_note VARCHAR(500) NULL"); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf52);
// Auto-migration v15.53 — rapport corrigé par Claude (le texte du technicien reste à part, intact).
$_mf53 = __DIR__.'/../storage/.mig_v15_correction';
if (!file_exists($_mf53)) {
    @file_put_contents($_mf53, date('c'));
    foreach (["ALTER TABLE interventions ADD COLUMN tech_diagnostic_corrige TEXT NULL",
              "ALTER TABLE interventions ADD COLUMN tech_report_corrige TEXT NULL",
              "ALTER TABLE interventions ADD COLUMN correction_at DATETIME NULL",
              "ALTER TABLE interventions ADD COLUMN correction_source VARCHAR(20) NULL"] as $_sql) {
        try { db_execute($_sql); } catch (Throwable $_me) {}
    }
    unset($_me, $_sql);
}
unset($_mf53);
// Auto-migration v15.54 — « devis à faire pour plus tard » demandé par le technicien dans son rapport.
$_mf54 = __DIR__.'/../storage/.mig_v15_devis_tech';
if (!file_exists($_mf54)) {
    // Témoin posé APRÈS le travail : si la base tombe pendant la mise à jour, elle sera rejouée
    // (chaque ALTER déjà fait échoue sans dommage).
    try { devis_table(); } catch (Throwable $_me) {}
    foreach (["ALTER TABLE interventions ADD COLUMN tech_quote_needed TINYINT(1) NULL",
              "ALTER TABLE interventions ADD COLUMN tech_quote_text TEXT NULL",
              "ALTER TABLE devis ADD COLUMN source VARCHAR(20) NULL"] as $_sql) {
        try { db_execute($_sql); } catch (Throwable $_me) {}
    }
    @file_put_contents($_mf54, date('c'));
    unset($_me, $_sql);
}
unset($_mf54);
// Auto-migration v15.55 — notifications du dispatcher (cloche). Témoin posé après le travail.
$_mf55 = __DIR__.'/../storage/.mig_v15_disp_notif';
if (!file_exists($_mf55)) {
    try { disp_notif_table(); @file_put_contents($_mf55, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf55);
// Auto-migration v15.56 — aide au technicien (questions traitées par Claude Code sur le PC du
// propriétaire, relais par l'API Claude). Témoin posé après le travail.
$_mf56 = __DIR__.'/../storage/.mig_v15_assist';
if (!file_exists($_mf56)) {
    try { assist_table(); @file_put_contents($_mf56, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf56);
// Auto-migration v15.57 (21/11/2026) : fourchettes de prix des grilles climatisation, VMC, portail et
// automatismes. Seulement les grilles sans aucun prix saisi ; l'ancienne valeur est sauvegardée.
$_mf57 = __DIR__.'/../storage/.mig_v15_tarifs_fourchettes';
if (!file_exists($_mf57)) {
    @file_put_contents($_mf57, date('c'));
    try { tarifs_fill_empty_grids(tarifs_fourchettes_rows()); }
    catch (Throwable $_me) { error_log('Migration v15.57 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf57);
// Auto-migration v15.58 (24/11/2026) : en-tête sur une seule ligne, choix du propriétaire. Le bandeau
// « Urgence ? » (Conversion & avis › Afficher le bandeau) et la barre téléphone/e-mail (Header & menu ›
// Afficher la topbar) sont coupés une fois ; tous deux se rallument depuis l'admin.
$_mf58 = __DIR__.'/../storage/.mig_v15_entete_une_ligne';
if (!file_exists($_mf58)) {
    @file_put_contents($_mf58, date('c'));
    try {
        foreach (['avail_enabled', 'topbar_visible'] as $_k)
            db_execute('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$_k, '0']);
        settings_cache(true);
    }
    catch (Throwable $_me) { error_log('Migration v15.58 : '.$_me->getMessage()); }
    unset($_me, $_k);
}
unset($_mf58);
// Auto-migration v15.59 (24/11/2026) : nouvelles prestations chiffrées ajoutées à la fin des grilles
// électricité, plomberie et chauffage déjà enregistrées ; lignes et prix existants inchangés, sauvegardés.
$_mf59 = __DIR__.'/../storage/.mig_v15_tarifs_ajouts';
if (!file_exists($_mf59)) {
    @file_put_contents($_mf59, date('c'));
    try { tarifs_ajouter_lignes(tarifs_lignes_ajoutees()); }
    catch (Throwable $_me) { error_log('Migration v15.59 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf59);
// Auto-migration v15.60 — travaux confiés au PC du bureau (correction et relecture des rapports).
// Témoin posé après le travail.
$_mf60 = __DIR__.'/../storage/.mig_v15_pc_jobs';
if (!file_exists($_mf60)) {
    try { pc_jobs_table(); @file_put_contents($_mf60, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf60);
// Auto-migration v15.61 (29/11/2026, demande du propriétaire) : le bandeau de disponibilité tout en haut
// du site, coupé par la v15.58, est rallumé. Le propriétaire travaille 24h/24 et 7j/7 : ouvert tous les
// jours de 00:00 à 23:59 (il reste réglable dans Conversion & avis). La barre téléphone/e-mail reste coupée.
$_mf61 = __DIR__.'/../storage/.mig_v15_dispo_24h';
if (!file_exists($_mf61)) {
    try {
        foreach (['avail_enabled' => '1', 'avail_days' => '1,2,3,4,5,6,7', 'avail_start' => '00:00', 'avail_end' => '23:59'] as $_k => $_v)
            db_execute('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$_k, $_v]);
        settings_cache(true);
        @file_put_contents($_mf61, date('c'));
    }
    catch (Throwable $_me) { error_log('Migration v15.61 : '.$_me->getMessage()); }
    unset($_me, $_k, $_v);
}
unset($_mf61);
// Auto-migration v15.62 (29/11/2026, décision du propriétaire) : page Tarifs alignée sur le bloc
// « Prix annoncés » des pages ville — diagnostic 76 € HT avec 30 min de main-d'œuvre incluses,
// main-d'œuvre urgence en semaine 69 €/h HT. Anciennes grilles sauvegardées.
$_mf62 = __DIR__.'/../storage/.mig_v15_tarifs_diag_76';
if (!file_exists($_mf62)) {
    @file_put_contents($_mf62, date('c'));
    try { tarifs_corriger_lignes(tarifs_corrections_v1562()); settings_cache(true); }
    catch (Throwable $_me) { error_log('Migration v15.62 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf62);
// Auto-migration v15.63 — section SAV : fiches techniques par appareil (fiches de départ copiées
// une seule fois). Témoin posé après le travail.
$_mf63 = __DIR__.'/../storage/.mig_v15_sav';
if (!file_exists($_mf63)) {
    try { sav_table(); sav_seed_missing(); @file_put_contents($_mf63, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf63);
// Auto-migration v15.64 (30/11/2026, décision du propriétaire) : prix TTC de la grille de base avec
// la TVA à 10 % (logement de plus de 2 ans) ; mention « attestation à remplir » retirée. Seules les
// lignes qui ont encore le prix à 20 % changent ; anciennes grilles sauvegardées.
$_mf64 = __DIR__.'/../storage/.mig_v15_tarifs_tva10';
if (!file_exists($_mf64)) {
    @file_put_contents($_mf64, date('c'));
    try { tarifs_corriger_lignes(tarifs_corrections_v1564()); settings_cache(true); }
    catch (Throwable $_me) { error_log('Migration v15.64 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf64);
// Auto-migration v15.65 (30/11/2026, décision du propriétaire) : tarifs de l'agent mail alignés sur
// la page Tarifs (diagnostic 76 € HT, main-d'œuvre urgence 69 €/h HT, TVA 10 %).
$_mf65 = __DIR__.'/../storage/.mig_v15_agent_prix';
if (!file_exists($_mf65)) {
    @file_put_contents($_mf65, date('c'));
    try {
        $_ap = integration_setting('agent_prices', '');
        if (trim($_ap) !== '' && agent_prices_corriger($_ap) !== $_ap) integration_settings_put('agent_prices', agent_prices_corriger($_ap), false);
    } catch (Throwable $_me) { error_log('Migration v15.65 : '.$_me->getMessage()); }
    unset($_me, $_ap);
}
unset($_mf65);
// Auto-migration v15.66 — fiches SAV : les 5 fiches « à compléter » remplies (notices trouvées chez
// des distributeurs). Seules les fiches jamais modifiées par le bureau sont remplacées.
$_mf66 = __DIR__.'/../storage/.mig_v15_sav_complements';
if (!file_exists($_mf66)) {
    try { sav_seed_refresh(); @file_put_contents($_mf66, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf66);
// Auto-migration v15.67 — fiches SAV : une notice d'entretien pas à pas par appareil. Seules les
// fiches jamais modifiées par le bureau sont remplacées.
$_mf67 = __DIR__.'/../storage/.mig_v15_sav_entretien';
if (!file_exists($_mf67)) {
    try { sav_seed_refresh(true); @file_put_contents($_mf67, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf67);
// Auto-migration v15.68 (02/12/2026, demande du propriétaire) : identifiant Google Analytics 4
// (flux web emaee.fr) enregistré s'il n'y en a pas encore. Il reste modifiable dans l'admin (SEO),
// et Analytics ne se charge qu'après l'accord « Mesure d'audience » du bandeau cookies.
$_mf68 = __DIR__.'/../storage/.mig_v15_ga4';
if (!file_exists($_mf68)) {
    try {
        db_execute("INSERT INTO settings (setting_key, setting_value) VALUES ('google_analytics_id', 'G-W051XEZZBZ')
                    ON DUPLICATE KEY UPDATE setting_value = IF(TRIM(COALESCE(setting_value, '')) = '', VALUES(setting_value), setting_value)");
        settings_cache(true);
        @file_put_contents($_mf68, date('c'));
    }
    catch (Throwable $_me) { error_log('Migration v15.68 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf68);
// Auto-migration v15.69 (10/12/2026, demande du propriétaire) : les clics sur un numéro du site
// sont envoyés à la nouvelle action Google Ads « Appel depuis le site (clic sur le numéro) »
// (id 7939301218, secondaire) au lieu de « Annonce Appel Direct », une action de type « clic
// sur le numéro de l'annonce ». Remplacé seulement si le réglage est vide ou garde l'ancien libellé.
$_mf69 = __DIR__.'/../storage/.mig_v15_appel_site';
if (!file_exists($_mf69)) {
    try {
        db_execute("INSERT INTO settings (setting_key, setting_value) VALUES ('google_ads_conversion_label', 'z5zICOK-4MkdENeNhLFD')
                    ON DUPLICATE KEY UPDATE setting_value = IF(TRIM(COALESCE(setting_value, '')) IN ('', 'A6nGCOCx4bIcENeNhLFD'), VALUES(setting_value), setting_value)");
        settings_cache(true);
        @file_put_contents($_mf69, date('c'));
    }
    catch (Throwable $_me) { error_log('Migration v15.69 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf69);
// Auto-migration v15.70 (10/12/2026, demande du propriétaire) : parcours du visiteur sur le
// site (arrivée, provenance, pages, clics) joint à sa demande — voir journey_take().
$_mf70 = __DIR__.'/../storage/.mig_v15_parcours';
if (!file_exists($_mf70)) {
    try { db_execute('ALTER TABLE quotes ADD COLUMN journey MEDIUMTEXT NULL'); } catch (Throwable $_me) {}
    @file_put_contents($_mf70, date('c'));
    unset($_me);
}
unset($_mf70);
// Auto-migration v15.71 (10/12/2026, demande du propriétaire) : une ligne par visite, anonyme,
// pour voir sur quelle page partent les visiteurs qui ne contactent pas — voir visit_add().
$_mf71 = __DIR__.'/../storage/.mig_v15_visites';
if (!file_exists($_mf71)) {
    try {
        db_execute("CREATE TABLE IF NOT EXISTS site_visits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            started_at DATETIME NOT NULL,
            last_at DATETIME NOT NULL,
            source VARCHAR(120) NOT NULL DEFAULT '',
            campaign VARCHAR(80) NOT NULL DEFAULT '',
            keyword VARCHAR(80) NOT NULL DEFAULT '',
            device VARCHAR(20) NOT NULL DEFAULT '',
            entry_page VARCHAR(150) NOT NULL DEFAULT '',
            exit_page VARCHAR(150) NOT NULL DEFAULT '',
            pages INT NOT NULL DEFAULT 0,
            outcome VARCHAR(20) NOT NULL DEFAULT 'rien',
            quote_id INT NULL,
            events MEDIUMTEXT NULL,
            INDEX idx_debut (started_at),
            INDEX idx_resultat (outcome, started_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @file_put_contents($_mf71, date('c'));
    } catch (Throwable $_me) { error_log('Migration v15.71 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf71);
// Auto-migration v15.72 (10/12/2026) : identifiant anonyme du navigateur, pour regrouper les
// visites d'une même personne sur une seule ligne (cookie « emae_v », voir visitor_id()).
$_mf72 = __DIR__.'/../storage/.mig_v15_visiteur';
if (!file_exists($_mf72)) {
    try { db_execute('ALTER TABLE site_visits ADD COLUMN visitor CHAR(16) NULL'); } catch (Throwable $_me) {}
    try { db_execute('ALTER TABLE site_visits ADD INDEX idx_visiteur (visitor, last_at)'); } catch (Throwable $_me) {}
    @file_put_contents($_mf72, date('c'));
    unset($_me);
}
unset($_mf72);
// Auto-migration v15.73 (11/12/2026, décision du gérant) : grille « Déplacement et main-d'œuvre » de la
// page Tarifs remplacée par celle du bloc « Prix annoncés » (forfait déplacement + diagnostic en urgence,
// main-d'œuvre 69 €/h HT à la demi-heure, pièces sur devis, suppléments annoncés). Anciennes grilles sauvegardées.
$_mf73 = __DIR__.'/../storage/.mig_v15_tarifs_forfait';
if (!file_exists($_mf73)) {
    @file_put_contents($_mf73, date('c'));
    try { tarifs_remplacer_grille('base', tarifs_base_rows()); settings_cache(true); }
    catch (Throwable $_me) { error_log('Migration v15.73 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf73);
// Auto-migration v15.74 (15/12/2026, demande du propriétaire) : trois bases d'intervention, Dole,
// Besançon et Dijon. Les textes de l'accueil écrits par la v15.42 (« basés à Dole », « Nous partons
// de Dole ») sont remplacés, seulement s'ils n'ont pas été modifiés depuis dans l'admin (zones comprises).
// Valeurs d'avant sauvegardées dans geo_sauvegarde (lot « trois-bases-… », geo_annuler()).
$_mf74 = __DIR__.'/../storage/.mig_v15_trois_bases';
if (!file_exists($_mf74)) {
    @file_put_contents($_mf74, date('c'));
    try {
        geo_sauvegarde_table();
        $_lot = 'trois-bases-'.date('Ymd-His').'-'.bin2hex(random_bytes(2));
        $_old_lead = 'Dépannage et installation à Dole, Dijon, Besançon, Lons-le-Saunier et dans les villages autour. Nous partons de Dole : disponibilité, délai et prix du déplacement confirmés au téléphone avant de venir. Devis gratuit.';
        $_new_lead = 'Dépannage et installation à Dole, Dijon, Besançon, Lons-le-Saunier et dans les villages autour. Nous partons de nos bases de Dole, Besançon et Dijon : disponibilité, délai et prix du déplacement confirmés au téléphone avant de venir. Devis gratuit.';
        foreach (db_fetch_all("SELECT setting_key, setting_value FROM settings WHERE setting_key REGEXP '^(z:[^:]+:)?(home_lead|why_us_settings)$'") as $_r) {
            $_k = (string)$_r['setting_key']; $_v = (string)$_r['setting_value']; $_nv = $_v;
            if (str_ends_with($_k, 'home_lead')) {
                if ($_v === $_old_lead) $_nv = $_new_lead;
            } else {
                $_why = json_decode($_v, true);
                if (is_array($_why)) {
                    if (($_why['title'] ?? '') === 'Un dépanneur local, basé à Dole') $_why['title'] = 'Un dépanneur local, basé à Dole, Besançon et Dijon';
                    if (($_why['items'][0]['title'] ?? '') === 'Basés à Dole' && str_starts_with((string)($_why['items'][0]['text'] ?? ''), 'Nous partons de Dole vers')) {
                        $_why['items'][0]['title'] = 'Trois bases : Dole, Besançon, Dijon';
                        $_why['items'][0]['text']  = 'Nous partons de nos bases de Dole, Besançon et Dijon vers le Jura, la Côte-d\'Or et le Doubs : de Beaune à Pontarlier, de Dijon à Lons-le-Saunier. Pour un village, appelez : nous vous disons tout de suite si nous venons.';
                    }
                    $_nv = (string)json_encode($_why, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if (json_decode($_nv, true) == json_decode($_v, true)) $_nv = $_v;
                }
            }
            if ($_nv !== $_v) { geo_sauvegarder($_lot, 'setting:'.$_k, $_v); geo_ecrire_brut($_k, $_nv); }
        }
        settings_cache(true);
    } catch (Throwable $_me) { error_log('Migration v15.74 : '.$_me->getMessage()); }
    unset($_me, $_lot, $_old_lead, $_new_lead, $_r, $_k, $_v, $_nv, $_why);
}
unset($_mf74);
// Textes des pages ville et métier × ville en base (table city_texts) : les pages des textes
// d'origine absentes de la base y sont créées ; une page modifiée dans l'admin n'est pas touchée.
if ((int)global_setting('city_texts_seed_v', '0') < CITY_TEXTS_SEED_V) {
    try {
        $_n = city_texts_seed_missing();
        db_execute('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', ['city_texts_seed_v', (string)CITY_TEXTS_SEED_V]);
        settings_cache(true);
        if ($_n > 0) error_log('[EMAE] textes des pages ville : '.$_n.' page(s) créée(s) en base');
    } catch (Throwable $_me) { error_log('Textes des pages ville : '.$_me->getMessage()); }
    unset($_n, $_me);
}
// Auto-migration v15.75 (15/12/2026) : trois bases, textes des pages ville déjà en base
// (Besançon, Saône, Saint-Vit, Dijon, Chenôve, Fontaine-lès-Dijon, Quetigny, Genlis, Nuits).
// Passage par passage : un passage réécrit dans l'admin n'est pas touché (city_texts_bases.php).
$_mf75 = __DIR__.'/../storage/.mig_v15_trois_bases_textes';
if (!file_exists($_mf75)) {
    @file_put_contents($_mf75, date('c'));
    try { $_n = city_texts_bases_apply(); if ($_n > 0) error_log('[EMAE] trois bases : '.$_n.' page(s) ville mise(s) à jour'); }
    catch (Throwable $_me) { error_log('Migration v15.75 : '.$_me->getMessage()); }
    unset($_n, $_me);
}
unset($_mf75);
// Auto-migration v15.76 (17/12/2026, demande du propriétaire) : un même client apparaissait sur
// plusieurs lignes quand son navigateur ne renvoie pas le cookie « emae_v ». Empreinte du jour
// (ni adresse IP ni navigateur en clair, change chaque nuit) pour le rattacher : voir visit_fingerprint().
$_mf76 = __DIR__.'/../storage/.mig_v15_empreinte';
if (!file_exists($_mf76)) {
    try { db_execute('ALTER TABLE site_visits ADD COLUMN fp CHAR(16) NULL'); } catch (Throwable $_me) {}
    try { db_execute('ALTER TABLE site_visits ADD INDEX idx_empreinte (fp, last_at)'); } catch (Throwable $_me) {}
    @file_put_contents($_mf76, date('c'));
    unset($_me);
}
unset($_mf76);
// Auto-migration v15.77 (28/12/2026) : comptes techniciens gérés par l'admin principal —
// changement de mot de passe obligatoire, coupure des sessions, historique sans mot de passe.
$_mf77 = __DIR__.'/../storage/.mig_v15_77_tech_admin';
if (!file_exists($_mf77)) {
    foreach ([
        'ALTER TABLE technicians ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0',
        'ALTER TABLE technicians ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1',
        'ALTER TABLE technicians ADD COLUMN password_changed_at DATETIME NULL',
        'ALTER TABLE technicians ADD COLUMN updated_at DATETIME NULL',
        "CREATE TABLE IF NOT EXISTS technician_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            technician_id INT NOT NULL,
            admin_id INT NULL,
            admin_name VARCHAR(120) NOT NULL,
            action VARCHAR(40) NOT NULL,
            changes TEXT NULL,
            ip VARCHAR(45) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tech (technician_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    // E-mail unique : déjà le cas sur une installation normale. Ajouté seulement s'il manque,
    // et sans effet en cas de doublons existants (l'unicité reste vérifiée en PHP).
    try {
        if (!db_fetch("SHOW INDEX FROM technicians WHERE Column_name = 'email' AND Non_unique = 0")) {
            db_execute('ALTER TABLE technicians ADD UNIQUE INDEX uniq_tech_email (email)');
        }
    } catch (Throwable $_me) {}
    @file_put_contents($_mf77, date('c'));
    unset($_me, $__sql);
}
unset($_mf77);
// Auto-migration v15.78 — aide au technicien : photos jointes aux questions. Témoin posé après le travail.
$_mf78 = __DIR__.'/../storage/.mig_v15_assist_photos';
if (!file_exists($_mf78)) {
    try { assist_table(); assist_add_photos_column(); @file_put_contents($_mf78, date('c')); } catch (Throwable $_me) {}
    unset($_me);
}
unset($_mf78);
// Auto-migration v15.79 — environ 30 prestations de chauffage : nouvelles lignes SANS PRIX (à définir
// dans Tarifs), includes/price_grid_chauffage_seed.php. Seuls les codes absents sont ajoutés.
$_mf79 = __DIR__.'/../storage/.mig_v15_grille_chauffage_30';
if (!file_exists($_mf79)) {
    try { price_grid_add_missing((array)require __DIR__.'/price_grid_chauffage_seed.php'); @file_put_contents($_mf79, date('c')); }
    catch (Throwable $_me) { error_log('Migration grille chauffage : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf79);

// v15.80 — Nouvelle intervention : « tarif annoncé au client » et « accord du client » (distincts du devis accepté).
$_mf80 = __DIR__.'/../storage/.mig_v15_tarif_annonce';
if (!file_exists($_mf80)) {
    try { db_execute('ALTER TABLE interventions ADD COLUMN price_announced TINYINT(1) NOT NULL DEFAULT 0'); } catch (Throwable $_me) {}
    try { db_execute('ALTER TABLE interventions ADD COLUMN client_agreed TINYINT(1) NOT NULL DEFAULT 0'); } catch (Throwable $_me) {}
    @file_put_contents($_mf80, date('c'));
}
unset($_mf80);

// v15.81 — Base complète en cascade (famille → type → marque → modèle → pannes, intitulés) :
// includes/referentiel_v2_seed.php. Seuls les éléments absents sont ajoutés ; rien n'est supprimé.
$_mf81 = __DIR__.'/../storage/.mig_v15_referentiel_v2';
if (!file_exists($_mf81)) {
    // Catégories « type d'appareil|marque » plus longues : le champ passe de 60 à 120 caractères.
    try { db_execute('ALTER TABLE preset_items MODIFY category VARCHAR(120) NULL'); } catch (Throwable $_me) {}
    try { ref_seed_v2_db(); @file_put_contents($_mf81, date('c')); }
    catch (Throwable $_me) { error_log('Migration référentiel v2 : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf81);

// v15.82 — Le débouchage devient une famille de la plomberie (includes/referentiel_v3_seed.php).
$_mf82 = __DIR__.'/../storage/.mig_v15_debouchage_plomberie';
if (!file_exists($_mf82)) {
    // Rangé après les familles existantes (ordre 5000 et plus).
    try { ref_seed_v2_db('referentiel_v3_seed.php', 5000); @file_put_contents($_mf82, date('c')); }
    catch (Throwable $_me) { error_log('Migration débouchage : '.$_me->getMessage()); }
    unset($_me);
}
unset($_mf82);

// v15.83 — Mots appris (saisie intelligente) : nombre d'utilisations de chaque élément des listes.
$_mf83 = __DIR__.'/../storage/.mig_v15_mots_appris';
if (!file_exists($_mf83)) {
    try { db_execute('ALTER TABLE preset_items ADD COLUMN uses INT NOT NULL DEFAULT 0'); } catch (Throwable $_me) {}
    @file_put_contents($_mf83, date('c'));
}
unset($_mf83);
// Auto-migration v15.84 (29/12/2026) : position du technicien pendant le trajet (partage
// désactivable par le technicien) et bilan de l'intervention (résultat, état, origine).
$_mf84 = __DIR__.'/../storage/.mig_v15_84_position_bilan';
if (!file_exists($_mf84)) {
    foreach ([
        'ALTER TABLE technicians ADD COLUMN share_location TINYINT(1) NOT NULL DEFAULT 1',
        'ALTER TABLE technicians ADD COLUMN pos_lat DECIMAL(10,6) NULL',
        'ALTER TABLE technicians ADD COLUMN pos_lng DECIMAL(10,6) NULL',
        'ALTER TABLE technicians ADD COLUMN pos_accuracy INT NULL',
        'ALTER TABLE technicians ADD COLUMN pos_at DATETIME NULL',
        'ALTER TABLE technicians ADD COLUMN pos_intervention_id INT NULL',
        'ALTER TABLE interventions ADD COLUMN tech_outcome VARCHAR(20) NULL',
        'ALTER TABLE interventions ADD COLUMN tech_install_state VARCHAR(20) NULL',
        'ALTER TABLE interventions ADD COLUMN tech_fault_origin VARCHAR(30) NULL',
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf84, date('c'));
    unset($_me, $__sql);
}
unset($_mf84);
// Auto-migration v15.85 (30/12/2026) : explication du défaut préparée par l'IA à la création du ticket.
$_mf85 = __DIR__.'/../storage/.mig_v15_85_explication_defaut';
if (!file_exists($_mf85)) {
    foreach ([
        'ALTER TABLE interventions ADD COLUMN ai_fault_status VARCHAR(20) NULL',
        'ALTER TABLE interventions ADD COLUMN ai_fault_hash CHAR(40) NULL',
        'ALTER TABLE interventions ADD COLUMN ai_fault_guide MEDIUMTEXT NULL',
        'ALTER TABLE interventions ADD COLUMN ai_fault_at DATETIME NULL',
        'ALTER TABLE interventions ADD INDEX idx_ai_fault_hash (ai_fault_hash)',
    ] as $__sql) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf85, date('c'));
    unset($_me, $__sql);
}
unset($_mf85);
// Auto-migration v15.86 (31/12/2026) : plaque signalétique lue par l'IA, codes défaut appris sur le terrain.
$_mf86 = __DIR__.'/../storage/.mig_v15_86_plaque_codes_appris';
if (!file_exists($_mf86)) {
    try { db_execute('ALTER TABLE interventions ADD COLUMN tech_nameplate TEXT NULL'); } catch (Throwable $_me) {}
    fault_learned_table();
    @file_put_contents($_mf86, date('c'));
    unset($_me);
}
unset($_mf86);
// Auto-migration v15.87 (31/12/2026) : coût horaire chargé par technicien (rentabilité, Pilotage).
$_mf87 = __DIR__.'/../storage/.mig_v15_87_cout_horaire';
if (!file_exists($_mf87)) {
    try { db_execute('ALTER TABLE technicians ADD COLUMN cout_horaire DECIMAL(8,2) NULL'); } catch (Throwable $_me) {}
    @file_put_contents($_mf87, date('c'));
    unset($_me);
}
unset($_mf87);
// Auto-migration v15.88 (31/12/2026) : stock du véhicule des techniciens.
$_mf88 = __DIR__.'/../storage/.mig_v15_88_stock_vehicule';
if (!file_exists($_mf88)) {
    stock_tables();
    @file_put_contents($_mf88, date('c'));
}
unset($_mf88);
// Auto-migration v15.89 (01/01/2027) : rendez-vous en créneaux de 2 h, 3 ouverts par jour sur 5 (demande du gérant).
$_mf89 = __DIR__.'/../storage/.mig_v15_89_creneaux_2h';
if (!file_exists($_mf89)) {
    try {
        growth_save('booking_slots', growth_defaults()['booking_slots']);
        growth_save('booking_per_day', growth_defaults()['booking_per_day']);
        @file_put_contents($_mf89, date('c'));
    } catch (Throwable $_me) { unset($_me); }   // base indisponible : nouvel essai au prochain chargement
}
unset($_mf89);
// Contexte zone de l'admin — défini avant toute logique de page (traitements POST inclus)
if (str_contains(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '')), '/admin/')) {
    boot_session();
    if (isset($_GET['admin_zone'])) $_SESSION['admin_zone_id'] = max(0, (int)$_GET['admin_zone']);
    $_azid = (int)($_SESSION['admin_zone_id'] ?? 0);
    if ($_azid > 0) {
        $_az = get_zone_by_id($_azid);
        if ($_az) set_zone_context($_az); else $_SESSION['admin_zone_id'] = 0;
        unset($_az);
    }
    unset($_azid);
}