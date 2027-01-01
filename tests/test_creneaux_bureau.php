<?php
declare(strict_types=1);
/** Créneaux organisés par le bureau (dispatcher/creneaux.php) : ouvrir, fermer, noter un rendez-vous. Base en mémoire. */
$SET = ['booking_enabled' => '1', 'booking_capacity' => '2', 'booking_progressive' => '1']; $OVR = []; $SQL = []; $WEB = [];
function db_fetch_all(string $s, array $p = []): array { global $SET, $OVR, $WEB;
    if (str_contains($s, 'FROM settings')) return array_map(fn($k, $v) => ['setting_key' => $k, 'setting_value' => $v], array_keys($SET), $SET);
    if (str_contains($s, 'FROM booking_overrides')) { $o = []; foreach ($OVR as $id => $v) { [$d, $k] = explode('|', $id); $o[] = ['slot_date' => $d, 'slot_key' => $k, 'is_open' => $v]; } return $o; }
    if (str_contains($s, 'COUNT(*) AS n FROM quotes')) return $WEB;
    return []; }
function db_fetch(string $s, array $p = []): ?array { return null; }
function db_execute(string $s, array $p = []): void { global $OVR, $SQL; $SQL[] = [$s, $p];
    if (str_starts_with($s, 'INSERT INTO booking_overrides')) $OVR[$p[0].'|'.$p[1]] = $p[2];
    if (str_starts_with($s, 'DELETE FROM booking_overrides')) unset($OVR[$p[0].'|'.$p[1]]); }
function db_last_id(): int { return 1; }
define('EMAE_TESTS_SANS_RESEAU', true);
$_SERVER['SCRIPT_NAME'] = '/index.php';
$R = dirname(__DIR__);
require $R.'/includes/helpers.php'; require $R.'/includes/workflow.php'; require $R.'/includes/growth.php';
$pass = 0; $fail = 0;
function check(string $l, mixed $g, mixed $w): void { global $pass, $fail;
    if ($g === $w) { $pass++; echo "  ok   $l\n"; }
    else { $fail++; echo "  FAIL $l — obtenu ".var_export($g, true)." / attendu ".var_export($w, true)."\n"; } }

$d = booking_days()[0]; $tous = array_keys(booking_slots());
$auto = array_keys(booking_day_slots($d)); $ferme = array_values(array_diff($tous, $auto))[0];

echo "\n1. Ouvrir et fermer\n";
booking_override_set($d, $auto[0], false, 'Test');
check('créneau fermé : « Indisponible », et refusé à l\'envoi', [booking_day_view($d, [])[$auto[0]][3], booking_validate($d, $auto[0])], ['Indisponible', null]);
booking_override_set($d, $ferme, true, 'Test');
check('créneau ouvert par le bureau : réservable', booking_validate($d, $ferme) !== null, true);
booking_override_set($d, $auto[0], null, 'Test'); booking_override_set($d, $ferme, null, 'Test');
check('automatique : retour à l\'ouverture d\'origine', array_keys(booking_day_slots($d)), $auto);
booking_override_set($d, '', false, 'Test');
check('journée fermée : plus rien à réserver', booking_day_slots($d), []);
check('créneau fermé jamais présenté comme réservé', array_values(array_unique(array_column(booking_day_view($d, []), 3))), ['Indisponible']);
booking_override_set($d, '', null, 'Test');
check('date passée ou créneau inventé refusés', [booking_override_set('2020-01-01', $tous[0], true, 'T'), booking_override_set($d, 'minuit', true, 'T')], [false, false]);

echo "\n2. Ce que voit le client\n";
check('personne n\'a réservé : aucune place annoncée', booking_day_view($d, [])[$auto[0]][2], null);
check('1 vrai rendez-vous sur 2 : 1 place restante', booking_day_view($d, [$d.'|'.$auto[0] => 1])[$auto[0]], [booking_slots()[$auto[0]], false, 1, '']);
check('2 vrais rendez-vous sur 2 : complet', booking_day_view($d, [$d.'|'.$auto[0] => 2])[$auto[0]][1], true);

check('vrai rendez-vous sur un créneau non proposé : montré comme pris', booking_day_view($d, [$d.'|'.$ferme => 1])[$ferme][1] ?? null, true);
booking_override_set($d, $auto[0], false, 'Test');
check('fermé par le bureau avec un vrai rendez-vous : réservé ; sans rendez-vous : indisponible', [booking_day_view($d, [$d.'|'.$auto[0] => 1])[$auto[0]][3] ?? null, booking_day_view($d, [])[$auto[0]][3] ?? null], ['Déjà réservé', 'Indisponible']);
booking_override_set($d, $auto[0], null, 'Test');

echo "\n3. Rendez-vous pris par téléphone\n";
$ok = ['date' => $d, 'slot' => $tous[0], 'full_name' => 'Client', 'phone' => '06 00 00 00 01', 'reason' => 'Entretien de chaudière'];
check('nom obligatoire', booking_phone_validate(['full_name' => ' '] + $ok)[0], null);
check('téléphone complet obligatoire', booking_phone_validate(['phone' => '0600'] + $ok)[0], null);
check('créneau inventé refusé', booking_phone_validate(['slot' => 'x'] + $ok)[0], null);
$SQL = []; booking_phone_add($ok, 'Bureau');
check('une seule demande « rdv », déjà contactée, sur le bon créneau', [count($SQL), str_contains($SQL[0][0], "'contacté'") && str_contains($SQL[0][0], "'rdv'"), array_slice($SQL[0][1], -2)], [1, true, [$d, $tous[0]]]);

echo "\n4. État affiché au bureau\n";
check('complet, fermé, non proposé, ouvert, plus tard', [booking_board_state(2, 2, false, false, true), booking_board_state(0, 2, false, false, true), booking_board_state(0, 2, null, false, true), booking_board_state(0, 2, null, true, true), booking_board_state(0, 2, null, true, false)],
    ['complet', 'ferme', 'non_propose', 'ouvert', 'a_venir']);
check('un rendez-vous sur un créneau non proposé : pris, comme sur le site', booking_board_state(1, 2, null, false, true), 'complet');
$src = (string)file_get_contents($R.'/dispatcher/creneaux.php');
check('écran réservé au bureau, formulaires protégés', [str_contains($src, 'require_dispatcher_auth()'), str_contains($src, 'verify_csrf()')], [true, true]);
check('écran dans les deux menus', substr_count((string)file_get_contents($R.'/dispatcher/partials/header.php'), 'creneaux.php') >= 3, true);

echo "\n".($fail ? "$fail ÉCHEC(S)\n" : "$pass assertions PASSENT\n");
exit($fail ? 1 : 0);
