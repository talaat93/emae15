<?php
declare(strict_types=1);
/**
 * Mode hors connexion de l'application technicien (assets/js/tech-offline.js, tech/sw.js).
 * Un envoi gardé sur le téléphone porte offline_at (heure réelle de l'action, en millisecondes) :
 * l'heure d'arrivée, de départ ou de fin est celle-là, pas celle du retour du réseau.
 */

/** Heure de l'action : offline_at s'il est plausible (12 dernières heures), sinon maintenant. */
function offline_ts(?array $post = null, ?int $now = null): int
{
    $post ??= $_POST;
    $now ??= time();
    $ms = $post['offline_at'] ?? '';
    if (!is_string($ms) || !preg_match('/^\d{12,14}$/', $ms)) return $now;
    $t = intdiv((int)$ms, 1000);
    return ($t >= $now - 12 * 3600 && $t <= $now + 120) ? min($t, $now) : $now;
}

/** L'action a-t-elle été faite hors connexion (envoyée plus de $minutes après) ? */
function offline_late(int $minutes, ?array $post = null, ?int $now = null): bool
{
    $now ??= time();
    return $now - offline_ts($post, $now) > $minutes * 60;
}
