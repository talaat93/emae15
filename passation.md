# Passation — emaee.fr

Document de reprise. À lire en entier avant de toucher au code : il contient
plusieurs pièges qui ont déjà coûté du temps.

Dernière mise à jour : 10 novembre 2026.

---

## 1. Le site en une page

Site vitrine et back-office d'une entreprise multitechnique (électricité,
plomberie, chauffage, climatisation, VMC, portail/visiophone, automatismes).

| | |
|---|---|
| **Langage** | PHP 8.4, `declare(strict_types=1)`, **aucun framework** |
| **Base** | MySQL, accès par PDO (`includes/db.php`) |
| **Hébergement** | o2switch, dossier `/public_html/` |
| **Déploiement** | automatique par FTP à chaque `push` sur `main` (`.github/workflows/deploy.yml`) |
| **Langue** | tout est en français : interface, messages, commentaires, noms de variables métier |

### Attention au déploiement

Un `push` sur `main` **met le site en production immédiatement**. Il n'y a
pas d'étape de validation. Conséquences :

- Toujours faire tourner `bash tests/run.sh` avant de pousser.
- Ne jamais pousser un fichier à moitié fini.
- Les fichiers qui vivent sur le serveur et ne doivent pas être écrasés sont
  listés dans `exclude:` du workflow : `config/config.local.php`,
  `storage/uploads/`, `storage/logs/`, les marqueurs `storage/.mig_*`, plus
  `tests/` et ce document.

---

## 2. Arborescence

```
index.php              Tout le site public : routage + gabarits de chaque page
includes/              Le moteur — deux familles, voir ci-dessous
  ── Site vitrine et back-office ──
  bootstrap.php          Amorçage + migrations automatiques
  helpers.php            ~2000 lignes : réglages, zones, société, routage
  zones_core.php         Source unique des zones d'intervention
  geo_secteurs.php       Secteur de chaque page : lieux cités, mise en conformité
  zone_vars.php          Variables {ville} {region} {departement}…
  admin_fields.php       Catalogue des textes modifiables
  admin_replace.php      Chercher / remplacer
  admin_team.php         Comptes admin, droits par écran, journal
  inline_edit.php        Modification directement sur la page
  stats.php              Compteurs de visites et de clics
  zone_content.php       Textes pré-rédigés par zone
  render.php             En-tête et pied de page du site public
  db.php auth.php schema.sql pdf_generator.php
  ── Circuit d'intervention automatisé (voir §4bis) ──
  workflow.php qualification.php assignment.php review.php
  pricing.php price_grid_seed.php materials_catalog.php
  invoicing.php pennylane.php yousign.php client360.php
  integrations.php notifications.php claude.php simple_pdf.php
admin/                 Back-office (une page = un fichier)
tech/                  Espace technicien (application installable, hors ligne)
dispatcher/            Espace dispatcher
cron/                  Tâches planifiées (synchronisation Pennylane)
docs/AUTOMATISATION.md Mise en service du circuit automatisé
assets/css|js          style.css (site) et admin.css (back-office)
storage/               Téléversements, journaux, marqueurs de migration
tests/                 Suite de tests — voir §6
api/                   ⚠️ Dossier mort, voir §8
```

`cron/` et `docs/` sont protégés par un `.htaccess` en `Require all denied` :
ils ne doivent jamais être servis par le web.

---

## 3. Les cinq mécanismes à comprendre

Tout le reste en découle. Les comprendre évite de réécrire ce qui existe.

### 3.1 Héritage par préfixe de clé — le cœur du système

Un réglage se lit avec `setting('ma_cle', 'valeur par défaut')`. La fonction
cherche dans cet ordre :

1. `z:{zone}:ma_cle` — la version propre à la zone en cours
2. `ma_cle` — la version globale
3. la valeur par défaut écrite dans le code

**Une valeur vide dans une zone signifie « hérite du global ».** C'est
volontaire : on ne saisit que les différences.

Ce seul mécanisme fait tourner trois fonctionnalités : les zones
géographiques, les variables de lieu (`zvar_ville`, `zvar_region`…) et le
catalogue de contenu. Ne pas en ajouter un quatrième à côté.

### 3.2 Le catalogue — une seule liste de référence

`admin_page_catalog()` dans `includes/admin_fields.php` décrit chaque texte
modifiable du site : sa clé, son libellé en français, son type, sa valeur par
défaut, son aide. Cette liste alimente **à elle seule** :

- les écrans de modification (`admin/page_content.php`)
- la recherche et le remplacement (`admin/search.php`)
- la modification directe sur la page
- la conversion en variables

Ajouter un texte modifiable = l'ajouter au catalogue. Rien d'autre.

### 3.3 Modification directe sur la page

Quand un admin connecté ouvre une page du site avec `?admin_edit=1`,
`setting()` enrobe chaque valeur de marqueurs invisibles (`\x02clé\x03valeur\x04`).
Ces marqueurs survivent à `htmlspecialchars()`. Un `ob_start()` posé dans
`bootstrap.php` les transforme en zones éditables — y compris quand la page
se termine par `exit`.

Un champ dont la valeur contient `{` est exclu : on ne modifie pas un texte
à variables directement sur la page, sinon on écraserait la variable par sa
valeur résolue.

### 3.4 Migrations automatiques

Il n'y a pas d'outil de migration. Le schéma évolue dans `bootstrap.php`,
chaque bloc gardé par un fichier témoin dans `storage/` :

```php
$_mf17 = __DIR__.'/../storage/.mig_v15_zones_unique';
if (!file_exists($_mf17)) {
    foreach ([...]) { try { db_execute($__sql); } catch (Throwable $_me) {} }
    @file_put_contents($_mf17, date('c'));
}
```

Règles : toujours dans un `try/catch` silencieux (un `ALTER` déjà appliqué ne
doit pas casser le site), toujours idempotent, toujours un nouveau numéro.
Les témoins sont exclus du déploiement, donc chaque migration s'exécute une
fois sur le serveur, à la première visite après la mise en ligne.

### 3.5 Droits par écran

`admin_screens()` (`includes/admin_team.php`) est le registre du menu.
`require_admin()` vérifie l'accès tout seul : une nouvelle page d'admin est
protégée dès qu'elle est déclarée dans le registre.

`admin_hidden_screens()` liste les écrans retirés du menu mais toujours
actifs. Chacun est rattaché à un écran parent **qui décide de ses droits** :
ranger le menu ne retire donc jamais un accès à un compte secondaire.

⚠️ **Un fichier d'admin non déclaré est inaccessible aux comptes non
principaux.** `test_menu.php` vérifie qu'aucun fichier n'est oublié.

---

## 4. La source unique des zones

C'est le chantier le plus récent et le plus structurant.

**Le problème d'origine.** La même information était saisie à quatre endroits
sans lien entre eux : la table `zones` pour les sous-sites, le réglage
`zones_page_settings` pour la page Nos zones, `home_zone_cards` pour le bas
des pages Service, `contact_zone_tags` pour la page Contact. Les villes de
Paris étaient écrites quatre fois. Modifier l'une n'en changeait aucune autre.

**La règle maintenant.** La table `zones` est la seule référence.
`intervention_zones()` (`includes/zones_core.php`) la lit, et les quatre
emplacements du site en découlent.

```
table zones ─┬─► accueil, section Zones
             ├─► page Nos zones      (zones_page_settings()['regions'])
             ├─► bas des pages Service
             └─► page Contact        (intervention_cities())
```

Un seul écran l'alimente : `admin/zones.php`.

**À ne pas faire :** réintroduire un réglage qui duplique ces données. Si un
nouvel emplacement doit afficher des zones, il appelle `intervention_zones()`.

Colonnes de présentation ajoutées à la table : `depts`, `delay`, `color`,
`intro`. `delay` est entre accents graves dans les requêtes, par prudence.

`test_zones_unique.php` verrouille ce comportement : il change une ville et
vérifie qu'elle change bien aux quatre endroits.

---

## 4.1 Les secteurs géographiques — qui couvre quoi

**Décision du propriétaire (20 octobre 2026).** Le site global couvre le
**Doubs, le Jura et la Côte-d'Or** (Bourgogne-Franche-Comté). Les sous-sites
gardent chacun leur zone. Les villes mises en avant sont les plus peuplées :
Besançon, Dijon, Dole pour le global ; une par zone (`geo_departements()`).

**Le bug d'origine.** Une zone hérite des textes globaux tant qu'elle n'a pas
les siens. Les titres globaux étaient écrits en dur (« en Île-de-France et en
Occitanie ») : la zone Jura les affichait tels quels. Des textes recopiés d'une
zone à l'autre gardaient aussi le nom de la première. Et les zones créées en
v15.16 n'avaient reçu que `{region}` et `{ville}` : `{en_region}` retombait sur
la valeur globale.

**La règle maintenant.** Un titre ou une description qui nomme un lieu s'écrit
avec les variables de lieu (`{en_region}`, `{ville}`, `{region}`…). Le global et
chaque zone renseignent les sept variables standard ; le même texte est donc
juste partout. Les textes par défaut du code suivent la même règle, ou ne
nomment aucun lieu quand le champ est modifiable directement sur la page
(l'édition sur la page figerait la valeur résolue).

**`includes/geo_secteurs.php`.**

| Fonction | Rôle |
|---|---|
| `geo_profil_global()` / `geo_profil_zone($zone)` | départements, région et variables d'une portée ; une zone est reconnue par ses codes postaux, sinon par son nom |
| `geo_lieux_cites($texte)` | lieux nommés dans un texte (sans accents ni tirets ; « Saône-et-Loire » ne compte pas pour « Loire ») |
| `geo_hors_secteur()` / `geo_erreur_certaine()` | lieu étranger au secteur ; erreur *certaine* = autre région, ou voisin cité sans jamais nommer le sien |
| `geo_appliquer()` | migration v15.32 : variables, titres globaux, retrait des textes de zone en erreur certaine. Idempotente |
| `geo_annuler($lot)` | remet chaque valeur sauvegardée (table `geo_sauvegarde`) |
| `geo_controle()` | ce que le visiteur lit réellement, par portée, quand un lieu sort du secteur |

**Pages métier.** Grand titre, titre et description Google viennent de
`service_trade_seo_defaults()` (clés `svc_{métier}_h1`, `_meta_title`,
`_meta_desc`, modifiables par zone dans Contenu du site → page du métier). Le
titre, l'extrait et les balises de la fiche `pages` ne sont plus lus pour ces
pages : ils ignoraient la zone. Chaque page a aussi une présentation en deux paragraphes
(`service_trade_intros()`, clé `svc_{métier}_intro`) et un texte sous chaque
titre de section (`svc_offer_lead`, `svc_interv_lead`, `svc_process_lead`,
`svc_faq_lead`, `svc_zones_lead`, communs aux métiers). En haut à droite, l'encart « Être rappelé » (`render_quote_form`, source
`service_{métier}`, métier présélectionné ; textes `svc_quote_eyebrow`,
`svc_quote_title`). Seul `content_html` (texte en bas de page)
l'est encore, et le diagnostic le contrôle. Sur un sous-site, la section
« Zones couvertes » ne montre que la zone.

Écran : `admin/zones_diag.php`, section 4 — bilan, bouton d'annulation, liste
des textes à relire avec un lien « Corriger » vers le bon champ et la bonne
zone. Les mentions légales et coordonnées sont exclues (`geo_cle_exclue()`).

`test_secteurs.php` rejoue la mise en conformité sur une base reproduisant les
erreurs constatées, vérifie le texte affiché zone par zone, puis l'annulation.

---

## 4bis. Le circuit d'intervention automatisé

**Ce sous-système a été construit par d'autres sessions, pas par celle qui
rédige ce document.** Ce qui suit décrit son périmètre et où le trouver ; il
ne remplace pas une lecture du code avant d'y toucher.

Il couvre la vie d'une intervention, de l'appel à la facture encaissée :

| Étape | Fichier principal |
|---|---|
| Grille tarifaire et TVA | `includes/pricing.php`, `price_grid_seed.php` |
| Qualification de l'appel assistée par Claude | `includes/qualification.php`, `claude.php` |
| Assignation, technicien suggéré | `includes/assignment.php` |
| Fin estimée par le technicien sur place | `includes/assignment.php` (`eta_*`), `tech/disp_intervention.php` |
| Rapport du technicien, chiffré par la grille | `tech/`, `includes/review.php` |
| Relecture et brouillon de facture | `includes/review.php`, `invoicing.php` |
| Comptabilité Pennylane | `includes/pennylane.php`, `cron/pennylane_sync.php` |
| Devis signés à distance (Yousign) | `includes/yousign.php` |
| Fiche client 360°, mauvais payeurs | `includes/client360.php` |
| Enchaînement des statuts | `includes/workflow.php` |

**Sa mise en service est documentée à part**, dans
`docs/AUTOMATISATION.md` : clés d'API à saisir, tâche cron o2switch toutes
les 15 minutes, webhook Yousign, vérifications avant production, journaux.
Ne pas dupliquer ces instructions ici — les tenir à jour là-bas.

Points d'attention : ce circuit appelle des services externes payants
(Claude, Pennylane, Yousign) et manipule des données clients et des
montants. La suite de tests ne couvre encore que ses fondations Pennylane
et les relances (voir §4ter et §6).

---

## 4ter. Fondations des intégrations (Pennylane, relances) — référence

But : qu'un prochain chantier (par exemple le tableau de bord financier)
puisse écrire « réutilise `pennylane_request()`, `reminder_draft()`… » et que
ce soit vrai. Signatures exactes au 1er octobre 2026 :

### Réglages, secrets, journal — `includes/integrations.php`

| Fonction | Rôle |
|---|---|
| `integration_secret(string $cle): string` | secret ('' si absent). Ordre : `config.local.php` (`'secrets'`), table `integration_settings`, ancienne table `settings` |
| `set_integration_secret(string $cle, string $valeur)` | enregistre ou efface (valeur vide) un secret |
| `integration_secret_configured(string $cle): bool` | **seule** information affichable sur un secret |
| `integration_setting(string $cle, string $defaut)` / `set_integration_setting()` | réglages non secrets (`mode_simulation`, `adresse_test`…) |
| `integration_log(string $canal, string $message, array $contexte)` | trace dans `storage/logs/{canal}-AAAA-MM.log` **et** table `integration_log` ; masque automatiquement tout secret |
| `integration_log_recent(string $canal, int $n)` | dernières lignes (écran Réglages) |
| `integration_http(…)` | **seule porte vers le réseau** ; compte les appels (`integration_http_calls()`) ; coupée si `EMAE_TESTS_SANS_RESEAU` est défini |

Tables (migration v15.30) : `integration_settings (cle, valeur, secret, updated_at)`,
`integration_log (id, created_at, canal, action, detail)`.

**Règle absolue** : le jeton Pennylane n'apparaît jamais dans le HTML, le JS,
une réponse JSON, un journal ou le dépôt. Les écrans affichent « configuré »
ou « non configuré », rien d'autre.

### Pennylane — `includes/pennylane.php`

| Fonction | Rôle |
|---|---|
| `pennylane_simulated(): bool` | vrai sans jeton, ou si `mode_simulation` = 1 (ancien nom `pennylane_simulation` encore lu) |
| `pennylane_request(string $methode, string $chemin, array $query = [], ?array $corps = null): array` | `['ok','status','data','error']` ; en simulation renvoie des données fictives (`'simulated' => true`), **aucun appel réseau** ; réessaie sur 429/502/503/504 (attente `Retry-After` ou `ratelimit-reset`, sinon 1, 2, 4 s) |
| `pennylane_each(string $chemin, array $params = []): Generator` | parcourt toutes les pages (curseur) ; bilan par `->getReturn()` |
| `pennylane_walk($chemin, $params, callable $f)` | même chose avec une fonction de rappel |
| `pennylane_test_connection(): array` | teste 6 routes de lecture, état de chacune (`accessible` / `refusée` / `erreur` / `simulation`) |
| `pennylane_send_email(int $factureId, array $destinataires)` | envoi par Pennylane ; 409 : réessais puis message clair (`'conflict' => true`) |
| `pennylane_mark_paid(int $factureId, ?array $acteur)` | l'écran appelant **doit** demander une confirmation (voir `dispatcher/factures.php`) |
| `pennylane_sync_run(string $origine)` | synchronisation complète ou incrémentale (cron toutes les 15 min) |

Routes utilisées (API v2 « external », vérifiées sur la spécification
OpenAPI officielle « Accounting 2.0 » ; `pennylane.readme.io` est bloqué
depuis l'environnement des sessions) : `GET /me`, `GET /customers`,
`GET /customers/{id}`, `POST /individual_customers`, `POST /company_customers`,
`GET|POST|PUT /products`, `GET|POST /customer_invoices`,
`GET|DELETE /customer_invoices/{id}`, `PUT /customer_invoices/{id}/finalize`,
`POST /customer_invoices/{id}/send_by_email`,
`PUT /customer_invoices/{id}/mark_as_paid`, `GET /changelogs/customer_invoices`,
`GET /changelogs/customers`. En-tête envoyé : `X-Use-2026-API-Changes: true`.

### Factures et relances — `includes/invoicing.php`

| Fonction | Rôle |
|---|---|
| `reminder_draft(array $facture, int $niveau): array` | texte de relance (`subject`, `body`, `niveau`) **sans base, sans réseau, sans Claude** ; 1 = rappel, 2 = relance, 3+ = dernière avant recouvrement ; `{{client}}` remplacé à l'envoi |
| `reminder_draft_ia(int $factureId): array` | version rédigée par Claude, repli sur `reminder_draft()` |
| `reminder_send(array $facture, int $niveau, string $destinataire): bool` | envoi par `mail()` (via `notif_mail`) + traces `invoice_reminders` et `integration_log` |
| `reminder_send_texte(…)` | envoi d'un texte relu par le dispatcher (écran Factures) |
| `reminder_recipient(string $dest): ?string` | en simulation : `adresse_test` ou `null` (rien ne part chez le client) |

Table `invoice_reminders` : `invoice_id`, `level`, `recipient`, `subject`,
`body`, `source`, `sent_by`, `sent_at`.

### Fiche client — `includes/client360.php`

`client_finance(int $clientId): array` lit le **cache local** `invoices`
(synchronisé toutes les 15 min), pas Pennylane en direct : rapidité,
disponibilité si Pennylane est en panne, limite de requêtes, badge
« mauvais payeur » pendant un appel. Justification complète en commentaire.

### Tableau de bord financier — `includes/finance.php`, `dispatcher/finances.php`

Réservé aux comptes dispatcher ayant la case **« Accès aux finances »**
(Administration → Dispatchers ; colonne `dispatchers.can_finance`, migration
v15.31, désactivée par défaut). Contrôle : `dispatcher_can_finance($disp)`,
`require_finance_access($disp)` (403).

`finance_load()` lit le cache une fois ; les calculs sont **purs** (liste de
factures + date du jour, sans base ni réseau) et testés par
`tests/test_finances.php` : `finance_kpis()`, `finance_aging()` (non échu,
1-30, 31-60, 60+ jours), `finance_reminders_due()` (sans relance depuis 7 j,
niveau suggéré 1 à 3), `finance_top_debtors()`, `finance_monthly()`,
`finance_payment_delay()`, `finance_breakdown($factures, 'iv_category' | 'tech_name')`.
Conventions : TTC ; brouillons et annulées exclus ; « encaissé » = factures
payées à leur date de paiement (un paiement partiel n'apparaît que dans le
reste dû).

### Application technicien — lisibilité (`tech/dashboard.php`, `tech/disp_intervention.php`)

- « Carte de ma journée » (`tech/_day_map.php`) : `ta_day_map_today()` ne garde que les
  interventions prévues ou commencées aujourd'hui ; les retards restent dans la liste.
- « Aujourd'hui » rangé par journée : `day_section_label()` / `day_section_key()`
  (`includes/helpers.php`) ; une intervention sans date ou commencée en avance
  est rangée avec aujourd'hui. Chaque carte affiche `created_label()`.
- Fiche : bloc « La panne » en tête (`type_label`, `fault_reported`,
  `description`, date de création) ; e-mail du client modifiable par le
  technicien (feuille « Modifier ») ; « Remarques sur le client » écrites dans
  `client_notes` avec l'auteur « Nom (technicien) ». Le technicien ne voit que
  les remarques des techniciens (les notes du bureau peuvent être internes) ;
  le bureau les voit toutes sur la fiche client.

### Référentiel : appareils, marques, modèles, pannes, phrases — `includes/referentiel.php`

Rangé dans `preset_items` (types `equipement`, `marque`, `modele`, `panne`,
`phrase_diag`, `phrase_travaux`), donc modifiable dans « Listes prédéfinies ».
Liste de départ : `includes/referentiel_seed.php`, chargée une seule fois par la
migration v15.49 (`ref_seed_db()`, un type déjà rempli n'est pas touché) ;
modifier ce fichier ensuite ne change plus rien en base.

- Dispatcher : `ref_picker_html()` sur la saisie manuelle, la modification d'une
  intervention et la qualification d'appel. Appareil → marque → modèle remplit
  « Type d'installation » (`Appareil · Marque · Modèle`) ; un clic sur un type
  de panne l'ajoute à la panne signalée (ou remplace le « Type de panne » court
  de la qualification). La qualification enregistre l'appareil dans
  `installation_type` (avant : toujours vide).
- Technicien : `ref_phrases_html()` sous « Diagnostic » et « Travaux réalisés »,
  phrases du métier de l'intervention ; un appui ajoute la phrase, modifiable.
  L'appareil est rappelé dans le bloc « La panne ».

### Prestations : import Pennylane et grille élargie — `includes/pricing.php`, `dispatcher/tarifs.php`

- « Importer mes produits Pennylane » (Tarifs) : `pennylane_products_for_import()`
  lit `GET /products` (lecture seule), `pennylane_product_for_grid()` met chaque
  produit au format de la grille (code = référence, sinon `PL-<id>` ; TVA depuis
  le code `FR_xxx` ; unité ; métier deviné par `price_guess_category()`). Les
  noms contenant « VVV » sont décochés d'office (choix du propriétaire,
  17/11/2026), les produits déjà liés ou de même code ne sont pas proposés.
  Liste gardée en session le temps du choix ; `price_grid_import_products()`
  ajoute les lignes cochées avec `pennylane_product_id`, pour que
  `pennylane_sync_products()` ne crée pas de doublon.
- Migration v15.50 : 54 prestations de plus (`price_grid_extra_seed.php`),
  prix HT de départ = milieu des fourchettes de sites de prix de travaux, à
  vérifier par le propriétaire. Seuls les codes absents sont ajoutés.

### Validation avec ou sans facture — `includes/review.php`

- Les prestations sont facultatives : ni le technicien (`tech/disp_intervention.php`),
  ni la relecture (`review_rule_missing()`) ne bloquent sans prestation ; la
  relecture l'indique dans les incohérences.
- `review_invoice_auto()` (Réglages → Pennylane → « Facture automatique »,
  `integration_setting('facture_auto')`, activée par défaut) : rapport complet
  avec prestations → brouillon de facture tout de suite. Désactivée, ou sans
  prestation → « Rapport vérifié », le dispatcher décide.
- Fiche intervention : case « Facture Pennylane automatique » + bouton.
  `review_accept(..., $withInvoice = false)` passe la fiche en « Clôturée »,
  annule un brouillon local éventuel (un brouillon déjà poussé dans Pennylane
  y reste) et ne touche jamais une facture validée ou envoyée. Depuis
  « Facture à valider » : bouton « Clôturer sans facture ».

### Plusieurs techniciens sur une intervention — `includes/team.php`

- Le principal reste `interventions.technician_id` et garde tout (acceptation,
  statuts, rapport, photos, signature, paiement, prestations). Les renforts sont
  dans `intervention_team` (migration v15.51), avec leur propre rapport :
  diagnostic, travaux, heures, remarques, `submitted_at`.
- `interventions.report_mode` : `principal` (un seul rapport, par défaut) ou
  `chacun` (chaque renfort rédige le sien). Choisi sur la fiche dispatcher,
  ligne « Renforts » (ajout, retrait, mode). Un renfort ajouté est prévenu
  (`team_notify_added()`, mêmes réglages que les notifications technicien).
- Technicien : un renfort voit l'intervention (badge « Renfort »), ne pilote
  aucun statut ; en mode `chacun`, « Mon rapport » jusqu'à la facture validée
  (`team_report_open()`). Toute autre action est refusée côté serveur.
- Dispatcher : carte « Rapports des renforts » ; rapport PDF : les rapports des
  renforts sont ajoutés après les travaux du principal ; un renfort peut ouvrir
  le PDF.

### Aide au technicien (Claude Code sur le PC du propriétaire) — `includes/assist.php`

- Fiche technicien : carte « Besoin d'aide ? » (`tech/assist.php`, JSON :
  poser une question, suivre la réponse toutes les 5 s). Principal et renforts.
- File `assist_requests` (migration v15.56). Le PC du propriétaire vient
  chercher les questions : `api/assist.php` (`Authorization: Bearer <clé>`,
  clé `assist_token` créée dans Réglages → Aide, montrée une seule fois),
  `?action=next&format=plain` puis `POST ?action=answer`. Script du PC :
  `outils/aide-locale/aide.sh` + `LISEZMOI.md` (exclus du déploiement, accès
  web refusé) ; Claude Code y tourne en **réponse seule**
  (`claude -p --tools "" --strict-mcp-config`), choix du propriétaire
  17/11/2026 : ne jamais lui donner d'outils.
- `assist_prompt()` : consignes (sécurité, pas d'invention), contexte technique,
  question encadrée comme une donnée ; ni nom, ni téléphone, ni adresse.
- Relais (`assist_process_overdue()`, au suivi par le technicien) : après
  `assist_relay_seconds` (120 s), réponse par l'API Claude ; sinon
  « sans réponse », notification « aide » et e-mail au dispatcher. Le bureau
  peut répondre depuis la fiche (carte « Demandes d'aide du technicien »).
- **Livraison 13 — correction et relecture par le PC** (`includes/pc_jobs.php`,
  table `pc_jobs`, migration v15.60) : si `pc_jobs_enabled()` (case
  `assist_pc_jobs` cochée, clé du PC créée, script à jour — paramètre `v=2` —
  passé il y a moins de 2 min), `correction_run()` et `review_run()` créent un
  travail texte seul (sans photo ni coordonnées) au lieu d'appeler l'API, et
  renvoient `pending`. `api/assist.php` sert d'abord les questions (`aide-N`),
  puis les travaux (`travail-N`, seulement avec `v=2` : un ancien script les
  prendrait pour des questions). Réponse du PC : JSON extrait
  (`pc_json_extract()`), vérifié par `json_schema_errors()` contre le même
  schéma que l'API, puis `correction_apply()` ou `review_finish()`. Illisible,
  ou pas de réponse en 3 min (`pc_jobs_process_overdue()` : tâche automatique
  « pc » et fin des pages dispatcher) : relais par l'API (`$allowPc = false`).
  Une relecture devenue inutile (rapport déjà validé) est abandonnée.
- `api/chat.php` (chatbot du site) lit maintenant la clé des Réglages →
  Claude (`integration_secret('claude_api_key')`) : l'ancien emplacement est
  vidé à chaque enregistrement de la clé.

### Notifications du dispatcher — `includes/disp_notify.php`, `dispatcher/notifications.php`

Table `disp_notifications` (migration v15.55), un seul fil pour le bureau.
`disp_notify(type, titre, texte, lien interne, intervention, clé)` ; la clé
évite les doublons. Menu « Notifications » avec compteur des non lues ; ouvrir
une alerte la marque lue et mène à la fiche (`disp_notif_safe_url()` refuse
tout lien extérieur). Branchées : devis à faire (`devis_from_tech`), rapport
rendu (`notify_report_submitted`), refus (`notify_dispatcher_refusal`),
réponse à un devis (`devis_notify_dispatcher`), paiement constaté dans
Pennylane (`pennylane_sync_intervention_status`), fin estimée dépassée de
plus de 30 min (`disp_notif_check_eta()`, à chaque page dispatcher), demande
d'aide sans réponse (livraison 12). Les urgentes partent aussi par e-mail.

### Devis à faire pour plus tard — `devis_from_tech()` (`includes/yousign.php`)

Case « Un devis est à faire pour plus tard ? » dans les Contrôles du rapport
(`interventions.tech_quote_needed`, `tech_quote_text`, migration v15.54).
À la remise du rapport : brouillon `devis` sans ligne (`source = 'technicien'`,
numéro DEV-année-id), e-mail au dispatcher ; une nouvelle remise met à jour le
même brouillon. Fiche dispatcher : « Demandé par le technicien », formulaire
« Compléter le devis » (même `devis_save()`), envoi impossible tant qu'il n'a
pas de ligne. La migration v15.54 pose son témoin après le travail (si la base
tombe pendant la mise à jour, elle est rejouée).

### Rapport corrigé par Claude — `includes/correction.php`

- Lancé en arrière-plan à la remise du rapport, avant la relecture
  (`review_run_after_response()`), relançable par le dispatcher. Corrige
  diagnostic et travaux : orthographe, français, vocabulaire du métier.
- Le texte du technicien n'est jamais réécrit : versions corrigées dans
  `tech_diagnostic_corrige` / `tech_report_corrige` (migration v15.53),
  `correction_source` = `claude` ou `dispatcher`. `correction_text()` donne
  la version corrigée sinon l'original : écrans dispatcher et technicien,
  rapport PDF.
- Garde-fous (`correction_acceptable()`) : correction écartée si un nombre
  apparaît, disparaît ou change, ou si la longueur varie trop ; le texte
  d'origine reste alors utilisé et l'historique le signale.
- Dispatcher : texte d'origine consultable, « Modifier la version corrigée »,
  « Relancer la correction », « Revenir au texte d'origine ». Technicien :
  notification (si activée) et « Mon texte d'origine » sur sa fiche.
- Sans clé Claude : aucune correction. Les rapports des renforts ne sont pas
  corrigés.

### Rechercher au lieu de défiler — `assets/js/filtre.js`

Chargé par `dispatcher/partials/footer.php` et `tech/_ui.php` (`ta_head()`).
- Listes : une page pose `$listFilter = true` (lignes des tableaux `.d-table`)
  ou `['items' => sélecteur, 'groups' => blocs masqués s'ils sont vides]` avant
  `header.php` ; une case « Rechercher » apparaît dès 6 éléments. Tous les mots
  tapés, sans majuscules ni accents, valeurs des champs comprises (tarifs).
  Masquage par la classe `emae-cache` : ne jamais filtrer en changeant le style,
  les chips des listes prédéfinies dépendent de leur `display:inline`.
  Pages : interventions, clients, factures, finances, techniciens, tâches,
  tarifs, listes prédéfinies ; technicien : « Aujourd'hui ».
- Menus déroulants de plus de 15 choix (ou `data-recherche`) : case
  « Rechercher… » au-dessus ; `window.emaeSelectRecherche(select)` pour un menu
  créé après coup (prestations du rapport technicien).

### Paiement : remarque et facture reliée après coup — `includes/invoicing.php`

- `interventions.payment_note` (migration v15.52) : saisie par le technicien
  (carte Paiement, raccourcis `payment_note_presets()`) et par le dispatcher
  à tout moment (carte Financier). Reprise dans le rapport PDF.
- « Relier une facture Pennylane » (fiche dispatcher, après remise du rapport,
  tant qu'aucune vraie facture n'est liée) : `invoice_link_number()` cherche
  le numéro dans le cache local `invoices` ; absent → `pennylane_sync_run('liaison')`
  puis nouvelle recherche. Aucun filtre ni écriture Pennylane (pas de route non
  vérifiée). Refus : brouillon, déjà reliée ailleurs, intervention ayant déjà
  une vraie facture. Payée → « Payée » puis « Clôturée » ; sinon « Facture
  envoyée », et la synchronisation clôture au paiement. Un brouillon préparé
  par le site est annulé. `invoice_unlink()` ne détache que les factures
  reliées à la main (`review_id` vide). Le technicien voit numéro, montant et
  état ; le numéro figure dans le PDF.

### Carte de l'intervention (fiche technicien) — `includes/zone_map.php`

`render_tech_zone_map()` reprend les tracés de la carte du site (21, 39, 25),
sans liens, avec un point rouge à l'adresse et « À environ N km de <ville> »
(`zone_map_nearest_city()`). Les tracés n'ayant pas de coordonnées GPS,
`zone_map_project()` est une correspondance linéaire calculée sur 8 villes
(écart ≤ 4 unités sur 400) ; à recalculer si les tracés sont regénérés.
Hors carte : point au bord, « Hors zone habituelle ». La position vient de
`interventions.latitude/longitude` ; si elle manque, la fiche la calcule une
fois (`geocode_address()`) et la garde (0/0 = introuvable, plus de carte).

### Fin estimée par le technicien sur place — `includes/assignment.php`

Une fois « Sur place », le technicien indique dans la barre « Quand pensez-vous
finir ? » son avancement (début, milieu, fin) et le temps restant (15 min à
3 h et +). Colonnes `interventions.tech_eta_end`, `tech_eta_at`,
`tech_progress` (migration v15.48). Chaque estimation est aussi notée dans
l'historique de l'intervention.

| Fonction | Rôle |
|---|---|
| `eta_status($iv, $now)` | texte « milieu — libre vers 15 h 40 » ou « fin prévue 15 h 40, dépassée de 25 min » ; null hors « Sur place » |
| `eta_busy_end($job, $now)` | fin d'occupation utilisée par `assign_suggestions()` ; estimation dépassée = maintenant + 15 min |

Affichée au dispatcher dans le planning du jour (sous le nom du technicien,
orange si dépassée), sur la fiche de l'intervention et dans les suggestions
de technicien. Aucune notification : l'information se lit à l'écran.

### Écrans

- `dispatcher/settings.php?tab=pennylane` : jeton configuré oui/non, mode
  simulation, adresse de test, test route par route, journal récent.
- `dispatcher/factures.php` : suivi (cache local) ; `?vue=pennylane` :
  lecture directe, seule, via `pennylane_each()`.

---

## 4quater. Outils de croissance (novembre 2026)

Vingt améliorations ajoutées d'un coup. Rubrique « Croissance » du menu admin.
Réglages **globaux** (zones comprises) : lire avec `growth_get()` /
`global_setting()`, écrire avec `growth_save()`, jamais avec `set_setting()`
(qui écrirait dans la zone choisie dans l'admin).

| Fichier | Contenu |
|---|---|
| `includes/growth.php` | bandeau de disponibilité, note Google (affichée seulement si lien + note + nombre saisis), WhatsApp (`whatsapp_digits()`), SMS automatiques et leurs garde-fous (`auto_messages` : 1 par numéro et par jour, plafond quotidien), demandes non terminées (`quote_partials`), créneaux de rendez-vous |
| `includes/content_pages.php` | textes par défaut des pages panne, aides, estimation, rendez-vous, entretien + leurs sections du catalogue (`content_pages_catalog()`) |
| `includes/pages_extra.php` | gabarits de ces pages (appelés par `index.php`) |
| `includes/client_space.php` | lien de suivi d'intervention (`interventions.track_token`), espace client avec code à 6 chiffres (`client_login_codes`) |
| `includes/payments.php` + `api/stripe_webhook.php` | paiement par carte via Stripe Checkout (`online_payments`), webhook signé, montant revérifié ; Pennylane n'est jamais modifié |
| `includes/contracts.php` | contrats d'entretien (`maintenance_contracts`) |
| `includes/automations.php` + `cron/automations.php` | tâches toutes les 5 min : alerte demande sans réponse, demande d'avis, rappels d'entretien, suppression des photos, réduction des photos, note Google. Lancées après l'affichage d'une page **et** par le cron Pennylane existant |
| `admin/growth.php`, `leads.php`, `contracts.php`, `payments.php` | écrans |

Règles : une page désactivée renvoie 404 (sinon « chaudiere-en-panne » tomberait
sur la page Chauffage par `service_detect_trade`) ; un admin connecté la
prévisualise. Une adresse inconnue renvoie maintenant une vraie 404 ; une
ancienne adresse propre d'une page existante (`/plomberie`) est redirigée (301).
`picture_html()` sert une copie réduite (`-w1200.jpg` + `.webp`, créée au premier
besoin, GD requis, sinon l'original). Les adresses dans les messages envoyés par
le cron utilisent `site_public_origin`, retenu quand un admin ouvre l'admin.

---

## 4quinquies. Agent relation client (phase 1 du brief des agents, novembre 2026)

Cahier des charges : `brief-agents-emae.md` (non versionné, à la racine du dossier
local). Phase 1 = tri des deux boîtes, brouillons, validation sur Telegram,
formulaire « suite à votre appel ». Écran : Croissance → 🤖 Agent relation client.

**Choix d'architecture (validé par le propriétaire le 10/11/2026)** : l'agent tourne
sur o2switch, dans les tâches automatiques existantes (`agent_run()` dans
`automations_run()`), et non sur l'ordinateur du propriétaire. La boîte du domaine
est sur le même serveur (MX `mail.emaee.fr` = IP du site, **pas OVH**).

| Fichier | Contenu |
|---|---|
| `includes/mailbox.php` | IMAP (`ImapLite`) et SMTP (`SmtpLite`) écrits à la main, **sans extension PHP** (imap / mailparse peuvent manquer chez l'hébergeur), lecture MIME (`mime_parse()`), fabrication d'un message (`mime_build()`) |
| `includes/agent_client.php` | réglages (`agent_get/agent_set`, table `integration_settings`), tables `agent_items` / `agent_log` / `agent_links`, tri sans IA (`agent_prefilter()`), tri par Haiku et rédaction par Sonnet (via `claude_structured()`, consignes en cache), garde-fou `agent_guard()`, envoi (`agent_send_reply()`), Telegram (`agent_tg_*`), formulaire (`agent_followup_*`) |
| `api/telegram.php` | webhook du bot (en-tête secret obligatoire, seul le téléphone relié agit). **Attention** : ne pas supprimer avec le reste de `api/` (voir §8, décisions en attente) |
| `admin/agent.php` | écran : marche/arrêt, mode test / envoi activé, boîtes, Telegram, dossiers, lien « suite à votre appel », bilan, journal et coûts |
| `includes/pages_extra.php` → `render_page_suite_appel()` | page `?route=suite-appel[&t=jeton]`, noindex ; crée une demande `source = 'suite-appel'` avec `customer_kind`, `company_name`, `company_siret`, `availability` (pour le futur devis Pennylane, phase 4) |

Règles à ne pas casser :
- **Rien ne part sans un appui sur « Envoyer » dans Telegram**, et jamais en mode
  test. Par choix du propriétaire (10/11/2026), le mode par défaut est « envoi
  activé » (`agent_mode = live`), sans semaine d'essai. Verrou `status = 'sending'` :
  un double appui ou une relance de Telegram n'envoie qu'une fois.
- Prix, dates et délais **autorisés** (choix du propriétaire, 10/11/2026), mais
  seulement ceux des réglages `agent_prices` (pré-rempli avec les « tarifs
  habituels » de l'outil Pennylane, différents de la grille dispatcher) et
  `agent_delays`. `agent_guard()` les **signale** dans la note du brouillon sans
  bloquer. Ce qui manque est écrit `[à compléter : …]` ou `[…, à confirmer]` :
  `agent_blocker()` retire alors le bouton Envoyer jusqu'à correction (« Modifier »).
- Mails lus : depuis la mise en marche (`agent_start`), moins `agent_history_days`
  jours si le propriétaire demande ses anciens mails ; au-delà de
  `agent_history_reply_days` jours, un mail est trié et rangé sans brouillon ni
  message Telegram. Jamais marqués comme lus (`BODY.PEEK`). Rangement par copie par défaut
  (`agent_filing = copy`) dans `EMAE/<catégorie>` (`INBOX.EMAE.…` chez cPanel).
- Mails envoyés : `agent_fetch_sent()` lit le dossier \Sent (au moins 90 jours, sans IA)
  dans la table `agent_sent` (`by_agent = 1` pour ceux de l'agent). Un mail auquel le
  propriétaire a déjà répondu depuis sa messagerie (`In-Reply-To`, ou mail envoyé à
  l'expéditeur après réception) passe en statut `answered`, sans brouillon ; les 3
  derniers envoyés au correspondant sont joints à la consigne de rédaction.
  Migration `.mig_v15_agent_sent`.
- Les mails envoyés par le site portent `X-EMAE-Source: site` et ceux de l'agent
  `X-EMAE-Item: <id>` : ils sont ignorés au tri. Les demandes `suite-appel` ne sont
  pas reprises comme demandes du site.
- Coût réel de chaque appel dans `agent_log.cost_usd` (prix par million de jetons
  dans `AGENT_PRICES`, cache écrit ×1,25, lu ×0,1), plafond par jour
  `agent_daily_cap` (le tri sans IA continue au-delà). Un seul passage à la fois
  (`storage/.agent_lock`).
- Mots de passe des boîtes et jeton du bot : `integration_secret()`, jamais
  réaffichés, masqués dans les journaux (`integration_redact()`). Gmail exige un
  **mot de passe d'application** (validation en deux étapes).

Essai de bout en bout fait sur une copie locale avec de faux serveurs IMAP (façon
Dovecot/cPanel), SMTP, Claude et Telegram : 80 vérifications. **Pas encore essayé
contre les vrais serveurs** (Gmail, o2switch, Telegram, API Claude).

---

## 4sexies. Cohérence, preuves et consentement (10 novembre 2026)

Règles posées par la mission de mise en cohérence du site. À respecter dans tout nouveau texte.

- **Promesses** : `claim_unsupported()` / `claim_clean()` (`includes/helpers.php`) écartent à
  l'affichage note ou nombre d'avis sans source, « 1000+ », délai d'arrivée chiffré, « garanti »,
  certifications (RGE, Qualifelec…), « technicien disponible ». Seul le délai de **rappel**
  `callback_delay()` (« 5 minutes », décision du 8/11) est permis, dans une phrase sur le rappel.
  Phrases uniques : `intervention_terms_text()`, `hours_text()`, `callback_promise_short()` —
  réglables dans Identité & coordonnées → « Engagements publiés ».
- **Avis** : note publiée seulement via `review_summary()` (fiche Google : lien + note + nombre +
  date). Un témoignage n'est publié que s'il a une provenance (`reviews.source_note`).
- **Données structurées** : une seule entité `ElectricalContractor`, `@id` = `/#entreprise`, sans
  adresse ni `aggregateRating` ; `areaServed` = départements du secteur réel ; `sameAs` = fiche Google.
- **Mentions légales** : `legal_info()` (réglages globaux `ml_*`), siège parisien ≠ bases d'intervention (Dole, Besançon, Dijon : `company_bases()`, réglage `seo_bases`, Admin → Identité → Référencement).
- **Cookies** : `consent_head_script()` / `render_consent_banner()` (`includes/render.php`).
  Depuis le 10/12/2026 (choix du propriétaire : Google Ads ne voyait plus les conversions des
  visiteurs qui refusent), **mode consentement v2 avancé** : gtag.js chargé pour tous, quatre
  signaux « refusé » par défaut, `url_passthrough`, puis « update » selon le choix (cookie
  `emae_consent`, 6 mois) ; retrait = cookies Google supprimés. Sans accord : aucun cookie Google,
  signaux sans cookie seulement (Google modélise les conversions). Conversions : clic `tel:` →
  libellés « appel » ; demande enregistrée → libellé « demande » sur la page suivante, une fois,
  quel que soit le choix. Mentions légales mises à jour. Retiré quelques heures le 11/12 sur un
  malentendu, remis le jour même : le propriétaire veut que Google reçoive le maximum.
  Bandeau refait le 11/12/2026 pour obtenir plus d'accords : encart blanc avec titre et bénéfice
  client, « Tout accepter » orange et « Tout refuser » bleu foncé, deux boutons pleins de même
  taille au même niveau (règle CNIL, vérifiée par `test_coherence.php`). Réponses comptées
  (`ck_accepte`, `ck_refuse`, `ck_choix`) et affichées dans Parcours des visiteurs.
  Polices hébergées sur le site (`assets/fonts`, `assets/css/fonts.css`) : plus de Google Fonts.
- **Formulaires** : plus aucun envoi avant le clic (`partial_enabled()` renvoie false, le serveur
  répond 410 aux anciens envois). Encart « Être rappelé » = rappel express (téléphone + code postal).
- **Zones** : `intervention_zones_listed()` = zones avec département ou ville ; `/idf/` (vide,
  renommée « Bourgogne-Franche-Comté ») n'est plus listée et passe en `noindex` — décision en attente.
- **SEO** : ancienne page métier (« ?route=Électricité ») → 301 vers la page métier ; page métier
  de zone identique à la globale → canonical vers la globale ; sitemap sans `lastmod`, avec les
  pages des départements et Automatismes.
- **Migration v15.38** (`.mig_v15_coherence`, `includes/coherence.php`) : nettoie la base portée
  par portée, sauvegarde tout (lot `coherence-…`), annulable dans Diagnostic des zones.
  `geo_appliquer(false)` ne réécrit plus les variables et titres globaux du propriétaire.
  Migration v15.39 (`.mig_v15_coherence_textes`, `coherence_degeler()`) : un texte global figé
  par la modification sur la page (« autour de Quetigny, Dijon et Genlis », hérité par /jura/)
  retrouve son modèle à variables quand il en est la version résolue. Annulée avec la v15.38.
- Texte libre des pages (`content_html`) : `page_html_without_third_party()` retire à l'affichage
  les feuilles Google Fonts et scripts externes collés dans l'éditeur (page Chauffage).
- Tests : `test_coherence.php`, `test_coherence_migration.php` (base reproduisant le site du
  10/11/2026), et dans le bac à sable : `cdp_consent.mjs` (navigateur, requêtes réseau).

## 4septies. Demandes : export CSV et blocage des robots (10 décembre 2026)

- **Export CSV** : `admin/quotes_export.php` (droits de `quotes.php`), fichier construit par
  `quotes_csv()` dans `includes/helpers.php` (UTF-8 avec BOM, séparateur « ; », cellules
  commençant par = + - @ neutralisées). Bouton en haut de **Demandes & interventions**.
- **Robots et hameçonnage** : des robots glissaient un lien dans le nom ou le message avec
  l'e-mail d'une victime ; le mail de confirmation (« Bonjour [nom] ») et le SMS d'accusé
  relayaient alors le lien depuis notre adresse. `quote_spam_reason()` repère un lien web
  (`text_has_link()`), le champ piège `website`, un nom de plus de 80 caractères, ou un envoi
  moins de 2 s après l'affichage (champ caché `ft` signé avec le jeton CSRF, `quote_time_field()`).
- Une demande bloquée est **enregistrée quand même** (statut `spam`, archivée, raison dans
  `notes_admin`, via `quote_mark_spam()`), sans mail, SMS, alerte ni contact Google ; le
  visiteur voit le message de succès habituel. `send_quote_confirmation_to_client()` et le SMS
  client refusent aussi tout contenu suspect, quel que soit l'appelant.
- Admin : section « Demandes indésirables bloquées » (récupération, suppression après 30 jours)
  et bandeau « Mettre de côté » pour les anciennes demandes suspectes. Le tableau de bord et
  `admin/leads.php` ignorent le statut `spam`. Test : `tests/test_anti_spam.php`.
- Si les robots passent quand même : ajouter Cloudflare Turnstile au formulaire.

## 4octies. Parcours du visiteur joint à sa demande (10 décembre 2026)

- `includes/stats.php` (fin du fichier) : `journey_track_view()` à chaque page publique
  (`index.php`, pages ville), `journey_track_click()` depuis `api/track.php` (clic sur le numéro,
  WhatsApp, bouton `.btn`/`button`, premier caractère tapé dans un formulaire de demande).
- Le parcours vit dans `$_SESSION['jr']` (60 évènements au plus, nouvelle visite après 30 min) ;
  provenance calculée à l'arrivée par `journey_source()` (gclid / utm / page `landing_*` →
  Google Ads, référent Google, Bing, Facebook, annuaires, accès direct). Robots et
  administrateurs connectés exclus (`stats_should_count()`).
- À l'envoi d'une demande, `journey_take()` l'enregistre dans `quotes.journey` (JSON, migration
  v15.70 `.mig_v15_parcours`) puis vide la session. Rien n'est gardé sans demande.
- Affichage : colonne « Origine » de `admin/quotes.php`, encart « 🧭 Parcours sur le site » de
  `admin/dossier.php`, 4 colonnes en fin d'export CSV. Mentions légales : paragraphe ajouté.
- **Toutes les visites, anonymes** (même sans contact) : `visit_add()` tient la visite en cours
  dans `$_SESSION['vis']` et l'écrit dans `site_visits` (migration v15.71 `.mig_v15_visites`) à
  chaque évènement : provenance, appareil, page d'entrée et de sortie, nombre de pages, résultat
  (`demande`, `appel`, `whatsapp`, `abandon` = formulaire commencé, `rien`), `quote_id`, frise JSON.
  Ni nom, ni numéro, ni IP. Effacées après 90 jours (`VISIT_KEEP_DAYS`, ménage aléatoire à
  l'insertion). Opposition : lien « Ne pas mesurer mes visites » des mentions légales (cookie
  `emae_nomesure=1`, `visit_opted_out()`).
- Regroupement par personne : cookie anonyme `emae_v` (16 caractères au hasard, 6 mois,
  `visitor_id()`, colonne `site_visits.visitor`, migration v15.72). Si la session est perdue,
  `visit_resume()` continue la visite de moins de 30 min du même navigateur au lieu d'en créer une.
- Écran **Croissance → 🧭 Parcours des visiteurs** (une ligne par visiteur, ses visites au clic) (`admin/visits.php`) : pages où l'on part sans
  contact (taux de sortie), provenance, pages d'arrivée, visites une par une (heure du clic sur le
  numéro pour retrouver un appelant).
- Test : `tests/test_parcours.php`.

## 5. Conventions de travail

Elles viennent du propriétaire du site et ont été confirmées plusieurs fois.

1. **Donner la liste des fichiers à remplacer à chaque livraison**, plus une
   archive `.zip`. C'est une demande explicite et répétée. Le `.gitignore`
   exclut les `.zip` : une archive versionnée serait publiée dans
   `public_html` et rendrait le code source téléchargeable.
2. **Tout en français**, y compris les commentaires et les messages de
   commit. Le propriétaire n'est pas développeur : expliquer le *pourquoi*
   avant le *comment*, sans jargon.
3. **Ne jamais écrire d'identifiant de modèle d'IA** dans un commit, un
   commentaire de code, ou quoi que ce soit de versionné.
4. **Vérifier plutôt qu'affirmer.** Le proxy de l'environnement bloque
   l'accès sortant à emaee.fr : impossible de contrôler le site en ligne.
   D'où l'importance des tests et des rendus dans Chromium (voir §6).
5. **Une session ne voit pas les autres.** Chaque conversation repart de
   zéro. C'est la raison d'être de ce document : tout ce qui doit survivre
   s'écrit ici.

---

## 6. Tester

```bash
bash tests/run.sh
```

1426 assertions, aucune base de données nécessaire : chaque test remplace
`db_fetch` / `db_fetch_all` / `db_execute` par une base en mémoire, puis
charge les vrais fichiers de `includes/`. Le lanceur enchaîne avec `php -l`
sur les 231 fichiers PHP.

| Fichier | Ce qu'il protège |
|---|---|
| `test_catalog.php` | le catalogue couvre bien tous les textes des pages |
| `test_equipe.php` | comptes admin, droits, journal d'activité |
| `test_inline.php` | modification directe sur la page, marqueurs invisibles |
| `test_menu.php` | menu, écrans masqués, aucun fichier d'admin oublié |
| `test_replace.php` | chercher / remplacer, et l'annulation |
| `test_routing.php` | adresses des pages et des zones |
| `test_services.php` | les 7 métiers, leurs textes, leurs adresses |
| `test_zonecontent.php` | textes pré-rédigés par zone |
| `test_zoneflow.php` | héritage, renommage, suppression d'une zone |
| `test_zones.php` | filtrage des contenus par zone |
| `test_zones_unique.php` | **la synchronisation des quatre emplacements** |
| `test_secteurs.php` | lieux cités, variables par zone, mise en conformité des secteurs et son annulation |
| `test_pennylane_simulation.php` | **en simulation, aucune requête ne part vers Pennylane** ; le jeton n'apparaît dans aucun journal |
| `test_relances.php` | texte des relances selon le niveau, chiffres exacts, rien d'inventé |
| `test_demandes.php` | mails rappel / devis, photos des clients (vraies images seulement, aucun autre fichier accessible), avant / après, couleur des boutons |
| `test_croissance.php` | outils de conversion : numéro WhatsApp, horaires du bandeau, note Google jamais inventée, SMS automatiques, créneaux de rendez-vous, pages panne, 404, signature Stripe, échéances d'entretien, espace client, suivi |
| `test_agent.php` | agent relation client : lecture des mails (encodages, pièces jointes, réponses citées), tri sans IA, garde-fou prix / dates / délais, coût, boutons Telegram selon le mode, **aucun envoi en mode test ni en double** |
| `test_finances.php` | calculs du tableau de bord financier (chiffres clés, ancienneté, relances à faire, débiteurs, 12 mois, délai de paiement) |
| `test_fin_estimee.php` | fin estimée du technicien : texte affiché, retard, créneaux libres proposés à l'assignation |
| `test_carte_journee.php` | carte de la journée du technicien : prévues ou commencées aujourd'hui, sans les retards |
| `test_dates_tech.php` | application technicien : séparations Aujourd'hui / Hier / Avant-hier / date, « Créée hier à 18 h 12 » |
| `test_referentiel.php` | référentiel de départ : tient dans `preset_items`, marques et modèles rattachés à un appareil, structure envoyée aux écrans |
| `test_import_produits.php` | import des produits Pennylane (TVA, unité, métier deviné, « VVV » écartés, déjà présents) et prestations ajoutées pour tous les métiers |
| `test_validation.php` | validation sans prestation, « valider sans facture » (clôture, brouillon annulé, facture partie jamais touchée), facture automatique |
| `test_renforts.php` | plusieurs techniciens : mode de rapport, état du rapport d'un renfort, ajout refusé (principal, inactif, doublon), rapport enregistré ou envoyé |
| `test_carte_tech.php` | carte de l'intervention (fiche technicien) : GPS → carte, ville repère la plus proche, hors zone |
| `test_facture_liee.php` | facture Pennylane reliée après coup (recherche par numéro, refus, suivi du paiement, brouillon remplacé, lien retiré), remarques de paiement |
| `test_recherche.php` | recherche dans les listes : pages qui l'activent, script chargé (dispatcher et technicien) |
| `test_correction.php` | rapport corrigé par Claude : garde-fous (nombres, longueur), texte d'origine jamais réécrit, correction écartée signalée |
| `test_devis_tech.php` | devis à faire demandé par le technicien : brouillon sans prix, numéro, pas de doublon, dispatcher prévenu |
| `test_notifications_disp.php` | notifications du dispatcher : ajout, dédoublonnage, liens sûrs, fin estimée dépassée |
| `test_aide.php` | aide au technicien : texte envoyé à Claude (sans données personnelles, question encadrée), clé du PC, file d'attente, relais, bureau prévenu |

Le reste du circuit d'intervention automatisé (§4bis : qualification,
assignation hors fin estimée, relecture, Yousign) n'est pas encore couvert.

**Rendu visuel.** Chromium et Playwright sont installés
(`/opt/node22/lib/node_modules/playwright`, ne pas lancer
`playwright install`). Pour contrôler une page d'admin sans base de données :
reconstruire la page en HTML statique avec le vrai CSS, puis
`page.screenshot({fullPage:true})`. C'est ainsi qu'ont été validés le menu ☰
du site et les deux nouveaux écrans d'admin.

---

## 7. Pièges déjà rencontrés

À lire avant de déboguer quoi que ce soit de similaire.

**Le dossier local peut être très en retard sur GitHub.** Le 7 novembre 2026,
`C:\xampp\htdocs\emae15` avait 72 commits de retard sur `origin/main`. Toujours
faire `git fetch` et comparer avant de commencer : pousser une vieille base
écraserait le site en ligne.

**`backdrop-filter` casse `position: fixed`.** Un élément qui porte un
`backdrop-filter` devient le bloc conteneur de ses descendants en
`position: fixed`. Le menu ☰ est un enfant de `.site-header`, qui est flouté :
son `top:70px; bottom:68px` se calculait par rapport à l'en-tête, pas à
l'écran, et le panneau s'ouvrait en bandeau de 36 px. Corrigé en l'ancrant
sous l'en-tête (`position:absolute; top:100%`).

**Priorité des opérateurs en PHP.** `'+'.count($x)-4 .' autres'` est une
erreur fatale d'analyse. Mettre les calculs entre parenthèses dans une
concaténation.

**Ne pas minifier `style.css`.** Une minification a déjà détruit les sources
(3 lignes, dont une de 51 289 caractères) pour un gain mesuré de 2 856 octets
une fois gzippé, soit 22 %. Le serveur gzippe déjà. Garder les sources
lisibles.

**Les tests aussi ont des bugs.** Un test écrit avec des numéros de ligne en
dur a longtemps masqué trois champs non modifiables. Faire dépendre un test
de repères stables, pas de positions.

**Renommer une zone déplace ses textes.** `update_zone()` appelle
`zone_move_settings()`. Une écriture directe en base sur `zones.slug`
orpheline toutes les clés `z:ancien-slug:*`.

**« Dupliquer depuis Global » casse l'héritage.** Le bouton copie chaque
valeur dans la zone, qui n'hérite alors plus de rien. 164 textes avaient été
copiés ainsi. Le bouton « 🧹 Nettoyer » de `admin/zones_diag.php` supprime
les valeurs identiques au global et rétablit l'héritage.

**Un formulaire d'admin doit lire la valeur brute.** `setting()` et
`get_json_setting()` remplacent les variables de lieu. Un écran qui affiche leur
résultat dans un champ, puis l'enregistre, écrit « dans le Doubs… » en dur à la
place de `{en_region}` : toutes les zones affichent alors le Doubs. Lire avec
`setting_plain()`, `admin_field_raw()` ou `admin_json_block_plain()`. Corrigé
dans `seo.php`, `site_identity.php`, `home_hero.php`, `zones.php` et les blocs
JSON du catalogue. `faq_contact.php` relit encore la FAQ avec
`get_json_setting()` : sans conséquence tant que la FAQ ne contient pas de
variable.

**`setting()` pose des marqueurs invisibles.** Pour comparer ou traiter une
valeur, utiliser `setting_plain()` ou `raw_setting()`, jamais `setting()`.

---

## 8. Ce qui reste à faire

### Côté propriétaire du site

- [ ] Après la mise en ligne des secteurs : ouvrir **Diagnostic des zones**
      (`admin/zones_diag.php`), relire la section 4 et corriger ce qui reste
      signalé. Tout ce qui a été changé automatiquement s'annule d'un clic.
- [ ] Vérifier dans **Variables de lieu** la ville mise en avant de chaque
      zone (choisie d'après la population, faute de chiffre d'affaires par ville).
- [ ] **Changer le mot de passe MySQL.** Il a été exposé dans l'historique
      Git. À faire dans cPanel, puis reporter dans `config/config.local.php`
      sur le serveur. **Point de sécurité le plus urgent.**
- [ ] Ouvrir `admin/zones.php` après la mise en ligne et faire le ménage :
      masquer les doublons `77` et `Paris / Île-de-France`, renommer `Idf`
      en « Île-de-France ». Ce qui s'affiche là est exactement ce que le site
      affichera.
- [ ] Passer « 🧹 Nettoyer » sur la zone Idf (`admin/zones_diag.php`).
- [ ] Ajouter les cartes d'accueil des trois nouveaux métiers (VMC,
      portail/visiophone, automatismes) et relire leurs textes.
- [ ] Vérifier les villes reprises automatiquement sur la page Contact
      (4 par zone, 18 au maximum).

### Outils de croissance — à faire par le propriétaire (novembre 2026)

- [ ] Corriger le numéro WhatsApp (Identité & coordonnées) : celui en ligne a
      un chiffre de moins qu'un mobile, le bouton ne fonctionne pas.
- [ ] Conversion & avis : coller le lien « Demander des avis » de la fiche
      Google, la note et le nombre d'avis (sinon ni badge ni demandes d'avis).
- [ ] Saisir les identifiants OVH (Notifications SMS) : sans eux, aucun SMS.
- [ ] Relire les 8 pages panne (actives dès la mise en ligne).
- [ ] Avant d'activer : prix des grilles Tarifs (Estimation), certification
      RGE (Aides), prix des offres (Entretien), créneaux (Rendez-vous),
      clé Stripe et webhook (Paiements), espace client, demandes non terminées.
- [ ] Ajouter ses clients sous contrat dans Contrats d'entretien.

### Agent relation client — à faire par le propriétaire (novembre 2026)

- [ ] Créer le bot Telegram (@BotFather), coller le jeton dans l'écran de l'agent,
      puis « Relier mon téléphone » **depuis le site en ligne** (Telegram exige https).
- [ ] Saisir le mot de passe de contact@emaee.fr et le mot de passe d'application
      Gmail (entreprisemultitechniqueavance@gmail.com), puis « Tester la connexion ».
- [ ] Vérifier que la clé de l'API Claude est saisie et fixer une limite de
      dépense mensuelle sur console.anthropic.com.
- [ ] Vérifier la liste « Tarifs que l'agent peut annoncer » et compléter les
      délais, puis choisir combien de jours d'anciens mails relire.
- [ ] Mettre l'agent en marche, corriger les catégories fausses dans l'écran.

### Pennylane — à faire par le propriétaire

- [ ] Générer le jeton Pennylane avec les droits : clients, produits,
      factures clients (lecture **et** écriture), journaux de modifications.
      Le saisir dans Dispatcher → Réglages → Pennylane, puis « Tester la
      connexion » : les 6 routes doivent être « Accessible ».
- [ ] Laisser le mode simulation activé et renseigner une adresse de test
      tant que les premiers essais ne sont pas concluants.
- [ ] Confirmer, sur la documentation Pennylane, la signification exacte du
      code 409 de `send_by_email` et le délai à respecter après un 429.

- [ ] Cocher « Accès aux finances » sur les comptes dispatcher autorisés
      (Administration → Dispatchers) : personne n'y a accès par défaut.

### Décisions en attente

- **Île-de-France** : la zone `/idf/` (renommée « Bourgogne-Franche-Comté », sans ville) est
  masquée des listes et en `noindex` ; les 48 pages d'arrivée Seine-et-Marne / Essonne restent au
  sitemap. À trancher : activité réelle en IDF ou non (campagnes Ads liées ?).
- **Données à fournir** (Identité & coordonnées → Mentions légales / Engagements) : numéro
  WhatsApp complet (l'actuel a 8 chiffres après +33 ; le code contenait autrefois
  06 67 83 03 76, non confirmé), directeur de la publication (nom), RCS et TVA d'après le Kbis,
  médiateur de la consommation, assurance, adresse exacte de l'hébergeur, fiche Google (lien,
  note, nombre d'avis) et provenance de chaque témoignage, tarifs TTC et majorations validés,
  justificatifs de qualification avant tout badge.

- **`api/`** — 36 fichiers PHP, copie périmée de `admin/`. Rien n'y mène, aucun
  risque de sécurité identifié, mais c'est du poids mort qui trompe les
  recherches dans le code. En attente d'un feu vert pour suppression.
  **Ne pas supprimer** `api/stripe_webhook.php` ni `api/telegram.php` (webhooks
  utilisés), ni `api/chat.php`, `api/track.php`, `api/yousign_webhook.php` sans
  vérifier leur usage.
- **`tech/index.php`** — copie de la page publique faite sans corriger les
  chemins : elle charge `tech/includes/bootstrap.php`, dossier qui n'existe
  pas, donc elle plante à chaque appel. Plus référencée nulle part depuis que
  les redirections d'erreur de `intervention.php` et `pdf.php` pointent vers
  `dashboard.php`. En attente d'un feu vert pour suppression.

### Pistes proposées, jamais commencées

- Un éditeur visuel pour `pages.content_html` (aujourd'hui du HTML brut).
- Migrer les dernières listes répétables vers le type de champ `list` du
  catalogue : les 8 arguments « Pourquoi nous choisir », les cartes de
  services, les régions de la page Zones.

---

## 9. Journal des changements récents

Du plus récent au plus ancien.

| Commit | Objet |
|---|---|
| *(voir `git log`)* | Fin estimée 3 — affichage dispatcher : planning, fiche, suggestions |
| `6f1c48d` | Fin estimée 2 — barre « Quand pensez-vous finir ? » côté technicien |
| `22edcaf` | Fin estimée 1 — colonnes, calculs, prise en compte dans l'assignation |
| *(voir `git log`)* | Mise en cohérence (§4sexies) : bandeau cookies et consentement v2, plus de collecte sans clic, rappel express, promesses non sourcées filtrées, avis avec provenance, JSON-LD réparé, mentions légales, WhatsApp incomplet masqué, rendez-vous lundi-samedi hors fériés, ancienne page « Électricité » redirigée, sitemap, polices locales. Migration `.mig_v15_coherence` |
| *(voir `git log`)* | Mention du logo plus discrète ; cartes volets et portails retirées de la page électricité (ils ont leur page métier) ; anciennes listes de prestations enregistrées par l'admin reconnues par `service_offer_legacy()` (elles s'affichaient sans texte ni dessin) ; page Réalisations filtrable par métier (`?metier=electricite`, pastilles dessinées), le bouton d'une page métier y mène filtré |
| *(voir `git log`)* | Pages métier : « Nos interventions » supprimé (doublon de « Notre offre ») ; prestations en cartes défilantes (dessin + titre + texte court, `offer_items` = `[dessin, titre, texte]`, `service_offer_cards()` lit aussi l'ancien format phrase) ; dessins PNG au trait orange dans `assets/img/icons/` (Tabler Icons, licence MIT, + dessins maison), liste dans `service_icons()` ; cartes volets, portails et chauffe-eau dessinées ; bandeau défilant des marques (`svc_<métier>_brands`, `_brands_title`, `_brands_on`), rempli pour chauffage et climatisation, noms en texte, sans logos de fabricants. Logo EMAE : mention en texte sous « EMAE » (`assets/img/logo-emae-mark.png`, `site_logo_is_emae()`). Corrigé au passage : les tuiles débordaient de l'écran sur téléphone, ce qui faisait dézoomer toute la page |
| *(voir `git log`)* | Agent : lecture des mails envoyés (`agent_sent`, statut `answered` « répondu par vous », fil des échanges dans les brouillons) ; refus de connexion IMAP accompagné de la raison donnée par le serveur |
| *(voir `git log`)* | Agent relation client, phase 1 (§4quinquies) : lecture des boîtes du domaine et Gmail sans extension PHP, tri sans IA puis par Haiku, rangement dans `EMAE/<catégorie>`, brouillons par Sonnet déposés dans la boîte, garde-fou prix / dates, validation sur Telegram (`api/telegram.php`), formulaire « suite à votre appel », journal et coût réel, plafond par jour. Migration `.mig_v15_agent`. Les mails du site portent `X-EMAE-Source: site`. `claude_structured()` accepte `model`, `cache_system` et renvoie `usage` |
| *(voir `git log`)* | Photos fournies avec le site (`assets/img/services/`, photos Unsplash, licence Unsplash : usage commercial libre, sans crédit obligatoire) : cartes VMC (`vmc.jpg`), Portail & Visiophone (`portail.jpg`), Automatismes & Électroménager (`electromenager.jpg`) quand l'admin n'a pas d'image ; fond des pages métier par `service_hero_image()` : vmc, portail (`visiophone.jpg`), automatisme. Une image envoyée dans l'admin reste prioritaire ; les trois métiers ajoutés à « Images hero services ». Sources : unsplash.com/photos/RAliDqgJKbE, 6vVEd4LOxl0, A9wbeTxMBeU, 23coWmkTNSg. Accueil sur téléphone : titre avant l'encart de rappel (`d32720f`) |
| `fba9194` | 20 outils de croissance (§4quater) : bandeau de disponibilité, note Google, demande d'avis, SMS d'accusé de réception, vraie 404, WhatsApp, réalisations près de la ville, 8 pages panne, suivi des demandes, alerte sans réponse, conservation des photos, rendez-vous, estimation, demandes non terminées, contrats d'entretien, espace client, suivi d'intervention, paiement Stripe, aides et primes, photos réduites. Migration `.mig_v15_croissance`. Corrigé au passage : la case « SMS à l'admin à chaque demande » n'envoyait rien ; un caractère mal encodé faisait perdre une demande |
| `b20f827` | Rappel ou devis distingués (`quotes.request_type`, objet, expéditeur et bandeau du mail), photos client (`quotes.client_photos`, dossier fermé `storage/uploads/demandes`, lecture par `admin/quote_photo.php` après connexion : admin, dispatcher, et technicien seulement pour ses propres demandes, allégées dans le navigateur par `site.js`, jointes au mail jusqu'à 10 Mo), photo avant des réalisations (`before_image_path`, `render_realisation_media()`), bouton d'appel en orange et bouton devis dans son ancienne couleur. Migration automatique `.mig_v15_demandes_photos` |
| `19cd3c7` | Les 7 métiers partout : page Nos services générée depuis les fiches métier (le bloc HTML de la page `services` en base n'est plus affiché), cartes de l'accueil avec tuile « Tous nos services », pied de page |
| `cf858e8` | Page Tarifs activable depuis l'admin (`tarifs_enabled`, valeur globale), réalisations sur les pages métier (`realisation_trades()`), modification des réalisations et des avis (`?edit=ID`), chantiers masqués retirés de la page publique, vrai code 404 |
| `e7a2d4c` | Secteurs : site global sur Doubs, Jura et Côte-d'Or ; titres des zones corrigés |
| *(suivant)* | Pages métier : encart « Être rappelé » en haut de page, comme l'accueil |
| `d660dd8` | Pages métier : présentation du métier et textes sous chaque titre de section |
| `f30e523` | Pages métier : grand titre, titre et description Google adaptés à chaque zone |
| `96cea4a` | Landing Google Ads sur le Doubs par défaut ; plan du site : pages par ville 25, 39, 21 |
| `f0177a3` | Finances 3 — page « Finances » du dispatcher |
| `c6c5356` | Finances 2 — calculs du tableau de bord financier, avec tests |
| `222d66d` | Finances 1 — droit « Accès aux finances » par compte dispatcher |
| `ae54ce1` | Fondations F — tests : simulation Pennylane étanche, texte des relances |
| `cd4d916` | Fondations E — Réglages : état de la connexion ; Factures : Pennylane en direct |
| `f969b81` | Fondations D — fiche client : choix du cache local expliqué |
| `c4d72f3` | Fondations C — relances testables, envoi sûr en simulation, confirmation du paiement |
| `8a861ea` | Fondations B — simulation étanche, générateur de pages, test route par route |
| `a4b8462` | Fondations A — réglages et journal des intégrations en base |
| `4fc450a` | Circuit automatisé, phases 0 à 9 — autre session, voir §4bis |
| `74d4f80` | Espace technicien : 4 redirections d'erreur menaient à une page qui plante |
| `9595701` | Zones : une seule liste pour tout le site ; menu d'admin de 38 à 20 liens |
| `8695ba3` | Ne plus versionner les archives de livraison (`*.zip`) |
| `a818aea` | Menu ☰ du site : le panneau s'ouvrait en bandeau de 36 px |
| `8bbdb3f` | Carte d'avis : balise de fermeture manquante qui avalait la page |

Avant cela, dans la même série de travaux : suppression complète de la
géolocalisation (fausse à cause des VPN), comptes multi-admin avec droits par
écran et journal d'activité, tableau de bord d'accueil du back-office,
recherche limitée à la zone en cours, variables de lieu, trois nouveaux
métiers, textes des pages métier rendus modifiables un par un.

### Section SAV (livraison 16) — `includes/sav.php`, `includes/sav_seed.php`

- Table `sav_fiches` (migration v15.63) : une fiche par appareil (marque, modèle, type,
  état `complete` / `a_completer`, source = titre de la notice + lien PDF, contenu JSON :
  modèles couverts, blocs de valeurs `[libellé, valeur, page]`, codes défaut
  `[code, signification, page]`, entretien `[point, page]`, remarque).
- Fiches de départ (`sav_seed_fiches()`), copiées une seule fois (`sav_seed_missing()`) :
  repères communs + 12 appareils. Valeurs relevées le 29/11/2026 dans les notices
  officielles téléchargées (page citée pour chaque valeur ; rien de mémoire). Remplies :
  ThemaPlus Condens, Isotwin Condens, Frisquet Prestige, Vitodens 100-W, Naema 2,
  Alféa Excellia M, Daikin Altherma 3 R. Complétées le 30/11/2026 (migration v15.66,
  `sav_seed_refresh()` : remplace seulement les fiches « à compléter » jamais modifiées par
  le bureau) : Frisquet Hydroconfort Evolution, ELM Leblanc Mégalis Condens (notice 2010),
  Chaffoteaux Pigma Ultra CF (notice polonaise traduite, colonnes G20/G31), De Dietrich
  Naneo (guide SAV), Vaillant ecoTEC plus (notice officielle 2025).
- Technicien : onglet « SAV » (`tech/sav.php`, 4e bouton de la barre du bas), recherche,
  fiche avec rappel de sécurité ; bouton « Fiche SAV » sur la fiche d'intervention
  (`sav_match()` sur `installation_type` : marque + modèle, sinon fiches de la marque ;
  affiché pour une marque connue ou les métiers chauffage / climatisation).
- Dispatcher : menu « Fiches SAV » (`dispatcher/sav.php`) : liste, correction, ajout ;
  saisie en texte simple (`## Bloc`, puis `libellé | valeur | page`).
- **Notices d'entretien (livraison 18)** : `sav_seed_entretien()` donne, par appareil,
  l'entretien pas à pas dans l'ordre de la notice (étape + fréquence + page), la page du
  chapitre entretien (`entretien_page` : le bouton ouvre le PDF à `#page=N`,
  `sav_lien_entretien()`) et la consigne de sécurité (`entretien_securite`). Migration v15.67 :
  `sav_seed_refresh(true)` remplace les fiches jamais modifiées par le bureau. Frisquet : les
  notices ne détaillent pas les étapes (décret, historique, « aucun réglage gaz »).

## Pages ville : 11 villes ajoutées sans plomberie (04/12/2026)
- Chenôve, Fontaine-lès-Dijon, Is-sur-Tille, Nuits-Saint-Georges (21) ; Arbois, Poligny,
  Champagnole, Clairvaux-les-Lacs, Saint-Claude (39) ; Saône, Morteau (25). Choisies sur les
  données Google Ads (affichages, conversions, villes tapées) : demande réelle, concurrence faible.
- Décision du propriétaire : **pas de plomberie** pour ces villes. `city_sans_plomberie()` et
  `city_trades_for($ville)` (includes/city_trade_pages.php) : pas de page `/plombier` (adresse
  inconnue), pas de carte « Plomberie », sitemap et maillage « Aussi / ailleurs » filtrés.
- Textes : `includes/city_trade_content_2.php` (fusionné dans `city_texts_seed()`), copiés en
  base par `CITY_TEXTS_SEED_V = 4`. Temps de trajet dans `city_travel_minutes()`.
- Carte : positions calculées par `zone_map_project()` (centre officiel de la commune) ;
  Fontaine-lès-Dijon et Chenôve en petit (`zone_map_label_small()`, `.zmap-clab--s`) ; libellés
  Côte-d'Or et Jura déplacés pour ne plus couvrir Is-sur-Tille et Saint-Claude.

## Formation des techniciens (28/12/2026) — `includes/formation.php`, `tech/formation.php`

Onglet **Formation** de l'application technicien : cinq cours sur la chaudière gaz (3 leçons, 30 pannes,
cours complet). Même compte que l'espace technicien : le lien à envoyer est `/tech/formation.php`, la
connexion y ramène. Les comptes se créent dans `admin/technicians.php`, où ce lien est affiché.

- Un cours = un dossier `includes/formation/{cours}/` : `pages.json` (ordre, titres, parties), `cours.css`,
  une page HTML par écran, dessinée sur 1920 × 1080. `includes/` est interdit par le `.htaccess` : une page
  ne sort que par `tech/formation.php`, après `require_tech_auth()`.
- `assets/js/formation.js` charge les pages une à une et les isole (shadow DOM) : le style d'un cours ne
  touche pas l'application. « Plein écran » tourne la page si le téléphone est tenu droit.
- Ajouter un cours : son dossier, une ligne dans `formation_catalogue()`, puis son identifiant dans une case de
  `formation_rubriques()` (métiers › appareils). Une case sans cours s'affiche « À venir ».
- **Quiz notés** (`includes/formation_quiz.php`) : la première réponse écrite est la bonne ; l'écran mélange et
  n'envoie qu'une empreinte. Correction côté serveur, réussite à 80 %.
- **Pièces** (`includes/formation_pieces.php`) : 24 fiches. Une étiquette d'un dessin s'ouvre si son texte figure
  dans `etiquettes`. Photos de départ : Wikimedia Commons, auteur et licence affichés (obligatoire).
- **Terrain** (`includes/formation_terrain.php`) : mesures, entretien annuel, exercices, codes défaut ↔ pannes
  (mots cherchés dans les fiches SAV). Sources officielles en tête du fichier.
- **Bureau** : `admin/formation.php` (suivi, photos, vidéos). Envois dans `storage/uploads/formation/`, fermé au
  web et servi par PHP après connexion. Photos réencodées : la position GPS est effacée.
- Tables `formation_lectures`, `formation_resultats`, `formation_medias`, créées à la première utilisation.
- **Chauffe-eau électrique** (29/12/2026), sous Plomberie : six cours `ce-…` (3 leçons, cours complet, entretien,
  22 pannes), pièces, quiz, mesures, exercices et liste d'entretien dans `includes/formation_chauffe_eau.php`. Toute clé
  en `ce-` appartient à cet appareil (`formation_appareil()`), ce qui évite de mélanger deux « Thermostat » différents.
- **Chaudière à gaz à condensation** (01/01/2027) : six cours `cd-…` et `includes/formation_condensation.php`. Page
  « Ce que dit la règle » datée du 1er janvier 2027 (décret 2026-863, TVA, aides) : à revoir si les textes changent.
- **Chaudière à fioul** (30/12/2026) : six cours `fi-…` et `includes/formation_fioul.php`, sur le même modèle. Les appareils
  sont déclarés dans `formation_appareils()`. Côté eau, « Trouver une panne » renvoie aux fiches de la chaudière gaz.
  La page « Ce que dit la règle » (fi-cours) est datée : à revoir quand les textes sur le biofioul paraîtront (mars 2027).
- **Pannes dans les leçons** (29/12/2026) : `formation_pannes_lecons()` (`includes/formation_pannes.php`) dit après quelle
  page chaque panne arrive. Les pages ne sont pas copiées : elles restent dans `pannes/` et `ce-pannes/`. Lue à un
  endroit, une panne est lue partout.
- **Trouver une panne** (`?v=pannes`) : symptômes (`formation_symptomes()`), recherche par mot, fiche lisible au téléphone,
  tirée des mêmes pages. Raccourcis : accueil Formation, case de l'appareil, onglet SAV, codes défaut, intervention.
- Protégé par `tests/test_formation.php`.

## Application technicien : garder sa place, chercher partout (28/12/2026)

- `assets/js/position.js`, chargé sur toutes les pages : au retour (flèche, bouton du téléphone, onglet,
  enregistrement), on retrouve l'endroit quitté. La carte ouverte sert de repère et s'entoure brièvement.
  Mémoire du téléphone seulement (`sessionStorage`). `ta_head(…, ' data-position="haut"')` pour une page qui doit
  s'ouvrir en haut. Toucher l'onglet déjà ouvert remonte en haut.
- `includes/tech_recherche.php` + `assets/js/tech-recherche.js` : la case de `tech/dashboard.php` cherche dans
  toutes les interventions du technicien (aujourd'hui, à venir, terminées sans limite, demandes du site) par nom,
  ville, adresse, référence ou téléphone. Jamais celles d'un collègue.

## Description des factures (28/12/2026)

`invoice_description()` (`includes/review.php`) remplit la description du brouillon avec le rapport : date, référence,
appareil, diagnostic, travaux (version corrigée d'abord). Elle part dans `pdf_description` de Pennylane. Modifiable dans
`dispatcher/factures.php`, où « Reprendre le texte du rapport » la remet. Le résumé de Claude ne sert plus que si le
rapport est vide. Une facture validée ne change jamais.

## Dépenses des techniciens : factures d'achat et notes de frais (31/12/2026)

- **Technicien** : `tech/depenses.php`, bouton « Achats et notes de frais » sur la journée. Carte société (facture seule)
  ou son argent (à rembourser), photo ou PDF, prix ; date, magasin, type, client et note facultatifs. Il corrige ou supprime
  tant que le bureau n'a pas validé. Sans réseau, l'envoi est gardé puis part tout seul ; `client_token` évite les doublons.
- **Bureau** : `dispatcher/depenses.php`. Valider, demander une correction ou refuser (message obligatoire), puis
  « Remboursée » ou « Ajoutée dans Qonto », repères posés à la main (le second se pose seul avec la clé Qonto, voir plus
  bas). Rien n'est jamais payé d'ici. Totaux par technicien, filtre par mois, alerte de doublon, export pour Excel. Ouvert à tout le bureau.
- Alertes : `depense` au bureau à chaque envoi ; push au technicien si correction, refus ou remboursement.
- Règles dans `includes/expenses.php`, table `tech_expenses` créée à la première utilisation. Fichiers dans
  `storage/uploads/depenses/`, fermé au web, servis après connexion ; un technicien ne voit que les siens.
- Protégé par `tests/test_depenses.php`.

### Tickets carte ajoutés dans Qonto, TVA lue par Qonto (`includes/expenses_qonto.php`)

- **Réglages → Qonto** (comptes avec accès aux finances) : clé `qonto_api_key` (« identifiant:clé secrète ») et case
  `qonto_depenses_auto`, éteinte par défaut. Case éteinte : bouton « Envoyer dans Qonto » dépense par dépense.
- Le technicien donne **la photo et le prix**, rien d'autre d'obligatoire. La date et le magasin viennent du paiement trouvé.
- Tâche `exp_qonto_run` dans `includes/automations.php`. Paiement cherché : débit carte, montant exact, de 10 jours avant
  à 4 jours après, sans justificatif. Un seul → ticket ajouté dès que la banque l'a confirmé. Plusieurs → même jour et même
  magasin, sinon le bureau choisit. Aucun au bout de 3 jours → « Qonto à regarder ».
- **TVA** : lue par Qonto sur le ticket. Lue → dépense rangée. Toujours absente après 24 h → alerte, revérifiée 30 jours.
  L'API ne permet pas d'écrire la TVA et ne dit pas si elle a été confirmée à la main dans Qonto.
- Seule écriture dans Qonto : l'ajout du justificatif. Ni virement, ni suppression.
- Essai local : `qonto_api_url` dans `config.local.php` pour pointer vers un faux serveur.

## Page Rendez-vous claire et créneaux réels (01/01/2027)

- **Page** `/rendez-vous` (`render_page_rdv()`, styles `.rv-…`, `assets/js/rdv.js`) : fond clair, motif, bande de jours,
  créneaux du jour choisi, coordonnées, récapitulatif. Sans JavaScript, tous les jours s'affichent à la suite.
- **« Complet » ne s'affiche que pour un créneau réellement rempli** : demandes en ligne (hors annulées et robots) et,
  si la case est cochée, interventions du planning ayant une heure (`booking_taken()`, `booking_add_planning()`). Une
  demande transformée en intervention n'est comptée qu'une fois. Jamais de créneau faussement occupé.
- **Réglages** (Croissance → Rendez-vous en ligne) : `booking_per_day` (créneaux ouverts par jour, 0 = tous ; ils changent
  d'un jour à l'autre et les autres sont en gris « Indisponible »), `booking_progressive` (1 créneau les jours proches, puis de plus en plus) et `booking_planning` (cochée par défaut).
- Depuis le 01/01/2027 : 5 créneaux de 2 h, ouverture progressive (migration v15.89). Le tirage des heures
  dépend de la date seule (`booking_day_slots()`) : stable d'une visite à l'autre. `booking_slot_label()` garde le libellé
  des anciennes demi-journées pour les demandes déjà reçues.
- Protégé par `tests/test_croissance.php`.

## Créneaux du site organisés par le bureau (01/01/2027)

- `dispatcher/creneaux.php` (menu « Créneaux du site »), logique dans `includes/booking_board.php` : semaine par semaine, ouvrir ou
  fermer un créneau ou une journée, noter un rendez-vous pris par téléphone, régler le nombre de rendez-vous en même temps.
- Table `booking_overrides` (créée à la première utilisation) : le choix du bureau passe avant l'ouverture automatique.
  Chaque jour montre tous ses créneaux : ceux qui ne sont pas ouverts sont en gris « Indisponible », jamais « Déjà réservé ».
- Un rendez-vous pris par téléphone est une demande `rdv` ordinaire (source `bureau-telephone`, statut « contacté ») : il compte
  sur le site et se transforme en intervention par « Qualifier ». Aucun message ne part au client.
- Page publique : « Déjà réservé » (et non plus « Complet ») quand le maximum est atteint, ou dès un vrai rendez-vous sur un
  créneau qui n'est pas ouvert à la réservation. « 1 place restante » quand un vrai rendez-vous a déjà pris l'avant-dernière place.
- Protégé par `tests/test_creneaux_bureau.php`.

## Espace dispatcher : rester connecté 14 jours (02/01/2027)

- Le serveur efface la session après une courte inactivité. Un jeton par appareil (cookie `emae_disp`, table
  `disp_remember_tokens`, créée à la première utilisation) reconnecte sans mot de passe : `disp_remember_login()`
  (`includes/helpers.php`). Les 14 jours repartent à chaque reconnexion automatique.
- Coupé par : déconnexion (cet appareil), mot de passe changé ou compte désactivé (tous les appareils).
- Un nouveau point d'entrée du bureau qui n'appelle pas `require_dispatcher_auth()` doit appeler
  `disp_remember_login()` après `boot_session()`. Protégé par `tests/test_connexion_bureau.php`.
