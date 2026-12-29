<?php
declare(strict_types=1);
/**
 * Relecture du rapport (review_finish() dans includes/review.php) : seuls les manques objectifs
 * (diagnostic, travaux, 2 photos, signature, nom du signataire) renvoient le rapport au
 * technicien. Les remarques de Claude vont au dispatcher (« points à vérifier ») et empêchent
 * seulement la facture automatique. Base en mémoire ; aucun réseau.
 */
define('EMAE_TESTS_SANS_RESEAU', true);

$IV = [];
$STATUS = null; $EXTRA = []; $TECH_MSG = null; $ACCEPTED = false; $REVIEW = null;
function db_fetch(string $s, array $p = []): ?array { global $IV; return str_contains($s, 'FROM interventions') ? $IV : null; }
function db_fetch_all(string $s, array $p = []): array { return []; }
function db_execute(string $s, array $p = []): bool { global $REVIEW; if (str_starts_with($s, 'INSERT INTO report_reviews')) $REVIEW = json_decode((string)$p[4], true); return true; }
function db_last_id(): int { return 1; }
function review_tables(): void {}
function get_client_by_id(int $id): ?array { return null; }
function iv_vat_rate(array $iv, ?array $c): float { return 10.0; }
function price_grid_map(): array { return ['ENT-CHAUD' => ['code' => 'ENT-CHAUD', 'label' => 'Entretien', 'price_ht' => 100, 'is_percent' => 0], 'CH-NEUF' => ['code' => 'CH-NEUF', 'label' => 'Prestation neuve', 'price_ht' => 0, 'is_percent' => 0]]; }
function tech_report_lines(array $iv): array { return (array)json_decode((string)($iv['tech_lines'] ?? '[]'), true); }
function pricing_compute(array $lines, float $vat): array { return ['total_ttc' => count($lines) * 100.0, 'has_free' => false]; }
function money_fr(float $v): string { return number_format($v, 2, ',', ' ').' €'; }
function intervention_photo_paths(array $iv): array { return (array)json_decode((string)($iv['tech_photos'] ?? '[]'), true); }
function wf_set_status(int $id, string $to, string $t, int $aid, string $an, string $note = '', array $extra = []): void { global $STATUS, $EXTRA; $STATUS = $to; $EXTRA = $extra; }
function notify_tech_report_incomplete(int $id, string $msg): void { global $TECH_MSG; $TECH_MSG = $msg; }
function review_invoice_auto(): bool { return true; }
function review_accept(int $ivId, ?int $rid, string $t, int $aid, string $an, string $note = '', bool $inv = true): ?int { global $ACCEPTED, $STATUS; $ACCEPTED = true; $STATUS = 'facture_brouillon'; return 1; }

// Photos demandées : les vraies fonctions de includes/helpers.php, seules.
$hsrc = file_get_contents(dirname(__DIR__).'/includes/helpers.php');
foreach (['intervention_photos_required', 'intervention_photos_auto', 'intervention_photos_to_take'] as $fn) {
    $a = strpos($hsrc, 'function '.$fn.'(');
    $depth = 0; $i = strpos($hsrc, '{', strpos($hsrc, ')', $a));
    for ($k = $i; $k < strlen($hsrc); $k++) { if ($hsrc[$k] === '{') $depth++; if ($hsrc[$k] === '}' && --$depth === 0) break; }
    eval(substr($hsrc, $a, $k - $a + 1));
}
// Les vraies fonctions de relecture, seules (le reste du fichier dépend de la base).
$src = file_get_contents(dirname(__DIR__).'/includes/review.php');
foreach (['review_rule_missing', 'review_finish'] as $fn) {
    $a = strpos($src, 'function '.$fn.'(');
    $depth = 0; $i = strpos($src, '{', strpos($src, ')', $a));
    for ($k = $i; $k < strlen($src); $k++) { if ($src[$k] === '{') $depth++; if ($src[$k] === '}' && --$depth === 0) break; }
    eval(substr($src, $a, $k - $a + 1));
}

$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }
function reset_iv(array $over = []): void {
    global $IV, $STATUS, $EXTRA, $TECH_MSG, $ACCEPTED, $REVIEW;
    $IV = array_merge(['id' => 7, 'status' => 'rapport_rendu', 'tech_diagnostic' => 'Entretien annuel', 'tech_report' => 'Nettoyage du brûleur, contrôle de combustion',
        'tech_photos' => '["a.jpg","b.jpg"]', 'client_signature' => 'data:x', 'tech_client_name' => 'T. Fressy', 'tech_lines' => '[]', 'client_id' => null], $over);
    $STATUS = null; $EXTRA = []; $TECH_MSG = null; $ACCEPTED = false; $REVIEW = null;
}
// Réponse de Claude du rapport bloqué (capture du propriétaire, 29/11/2026).
$claudeStrict = ['ok' => true, 'simulated' => false, 'model' => 'PC du bureau', 'data' => [
    'complete' => false,
    'missing' => ['Prestations réalisées', 'Type de client et âge du logement', 'Retour à prévoir', 'Panne ou entretien programmé'],
    'inconsistencies' => [], 'message_to_technician' => 'Bonjour, merci de préciser le type de client…',
    'client_summary' => 'Entretien réalisé.', 'lines' => [], 'vat_rate' => '10', 'vat_reason' => 'Logement de plus de 2 ans.', 'total_ttc_estimate' => 0]];
$claudeOk = $claudeStrict; $claudeOk['data']['complete'] = true; $claudeOk['data']['missing'] = []; $claudeOk['data']['message_to_technician'] = '';

echo "\n1. Rapport complet, Claude exigeant : plus de renvoi au technicien\n";
reset_iv();
$r = review_finish(7, $claudeStrict, 'technicien');
check('rapport accepté', $r['complete'], true);
check('à valider par le dispatcher', $STATUS, 'rapport_verifie');
check('aucun message au technicien', $TECH_MSG, null);
check('remarques de Claude dans les points à vérifier', in_array('Remarque de Claude : Type de client et âge du logement', $REVIEW['inconsistencies'], true), true);
check('aucun manque bloquant enregistré', $REVIEW['missing'], []);

echo "\n2. Rapport complet avec prestations, Claude exigeant : pas de facture automatique\n";
reset_iv(['tech_lines' => '[{"code":"ENT-CHAUD","qty":1}]']);
$r = review_finish(7, $claudeStrict, 'technicien');
check('pas de brouillon de facture automatique', [$ACCEPTED, $STATUS], [false, 'rapport_verifie']);

echo "\n3. Rapport complet avec prestations, Claude d'accord : facture automatique comme avant\n";
reset_iv(['tech_lines' => '[{"code":"ENT-CHAUD","qty":1}]']);
$claudeOk['data']['lines'] = [['code' => 'ENT-CHAUD', 'qty' => 1]];
$r = review_finish(7, $claudeOk, 'technicien');
check('brouillon de facture', [$ACCEPTED, $STATUS], [true, 'facture_brouillon']);

echo "\n4. Vrais manques : renvoi au technicien, avec seulement ces manques\n";
reset_iv(['tech_photos' => '[]', 'client_signature' => null]);
$r = review_finish(7, $claudeStrict, 'technicien');
check('renvoyé au technicien', [$r['complete'], $STATUS], [false, 'a_revoir']);
check('message limité aux manques objectifs', $TECH_MSG, 'Merci de compléter votre rapport : moins de 2 photos, signature du client absente.');
check('rien sur le type de client', str_contains((string)$TECH_MSG, 'client et'), false);

echo "\n5. Sans Claude (contrôles standard) : inchangé\n";
reset_iv();
$r = review_finish(7, ['ok' => false, 'simulated' => true, 'error' => 'SIMULATION'], 'technicien');
check('complet, à valider (aucune prestation)', [$r['complete'], $STATUS], [true, 'rapport_verifie']);

echo "\n6. Chauffage et climatisation : photo de la plaque signalétique obligatoire\n";
reset_iv(['category' => 'chauffage']);
check('chauffage sans plaque : manque', review_rule_missing($IV), ['Photo manquante : photo plaque signalétique']);
reset_iv(['category' => 'climatisation', 'tech_photos' => '[{"type":"Photo plaque signalétique","path":"a.jpg"},{"type":"","path":"b.jpg"}]']);
check('climatisation avec plaque : complet', review_rule_missing($IV), []);
reset_iv(['category' => 'plomberie']);
check('plomberie : pas de plaque demandée', review_rule_missing($IV), []);
reset_iv(['category' => 'chauffage', 'photos_required' => '["Plaque signalétique"]']);
check('plaque déjà demandée par le dispatcher : pas de doublon', intervention_photos_to_take($IV), ['Plaque signalétique']);
reset_iv(['category' => 'chauffage', 'photos_required' => '["Photo du compteur"]']);
check('photos du dispatcher + plaque', intervention_photos_to_take($IV), ['Photo du compteur', 'Photo plaque signalétique']);
reset_iv(['category' => 'chauffage']);
$r = review_finish(7, $claudeOk, 'technicien');
check('relecture : rapport sans plaque renvoyé au technicien', [$r['complete'], $STATUS], [false, 'a_revoir']);

echo "\n7. Prestation sans prix : pas de facture automatique, le bureau fixe le prix\n";
reset_iv(['tech_lines' => '[{"code":"CH-NEUF","qty":1}]']);
$claudeOk['data']['lines'] = [['code' => 'CH-NEUF', 'qty' => 1]];
$r = review_finish(7, $claudeOk, 'technicien');
check('pas de brouillon, à valider', [$ACCEPTED, $STATUS], [false, 'rapport_verifie']);
check('point à vérifier : prestation sans prix', (bool)array_filter($REVIEW['inconsistencies'], fn($x) => str_contains($x, 'Prestation sans prix') && str_contains($x, 'Prestation neuve')), true);
check('pas de renvoi au technicien', $TECH_MSG, null);

echo "\n".($fail === 0 ? "TOUTES LES $pass ASSERTIONS PASSENT" : "$fail ÉCHEC(S) sur ".($pass + $fail))."\n";
exit($fail === 0 ? 0 : 1);
