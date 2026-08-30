<?php
/**
 * Petites fonctions d'affichage partagées par toutes les pages.
 */

/** Formate un montant en francs CFA : 125000 → « 125 000 F ». */
function montant(float|int|string|null $valeur, bool $avecDevise = true): string {
    $texte = number_format((float)$valeur, 0, ',', ' ');
    return $avecDevise ? $texte . ' F' : $texte;
}

/** Échappe une valeur destinée au HTML (raccourci de htmlspecialchars). */
function e(?string $texte): string {
    return htmlspecialchars((string)$texte, ENT_QUOTES, 'UTF-8');
}

const MOIS_FR = [
    1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
    'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
];

const JOURS_FR = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

/**
 * Date du jour en toutes lettres, ex. « samedi 30 août 2026 ».
 * Écrit à la main : strftime() est déprécié depuis PHP 8.1 et l'extension
 * intl n'est pas toujours disponible en hébergement mutualisé.
 */
function strftime_fr(?int $horodatage = null): string {
    $horodatage ??= time();
    return JOURS_FR[(int)date('w', $horodatage)] . ' '
         . (int)date('j', $horodatage) . ' '
         . MOIS_FR[(int)date('n', $horodatage)] . ' '
         . date('Y', $horodatage);
}

/** Nom du mois pour un libellé « Y-m », ex. « 2026-08 » → « août 2026 ». */
function moisEnLettres(string $ym): string {
    [$annee, $mois] = array_pad(explode('-', $ym), 2, '1');
    return (MOIS_FR[(int)$mois] ?? '') . ' ' . $annee;
}
