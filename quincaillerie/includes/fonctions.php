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

/**
 * Encode des données PHP pour une balise <script>.
 * Les chevrons et esperluettes sont echappes : sans cela, un nom d'article
 * contenant « </script> » refermerait la balise et permettrait d'injecter
 * du code dans la page.
 */
function jsonPourScript(mixed $donnees): string {
    return json_encode(
        $donnees,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}

/**
 * Construit une série mensuelle continue sur N mois jusqu'au mois courant.
 * Les mois sans donnée valent 0 : sans ce squelette, un mois creux
 * disparaissait du graphique et décalait la courbe.
 *
 * @param array<string,float> $valeurs indexé par « YYYY-MM »
 * @return array{libelles: string[], valeurs: float[], cles: string[]}
 */
function serieMensuelle(array $valeurs, int $nbMois): array {
    $libelles = $cles = $serie = [];
    for ($i = $nbMois - 1; $i >= 0; $i--) {
        $horodatage = strtotime("first day of -$i month");
        $cle        = date('Y-m', $horodatage);
        $cles[]     = $cle;
        $libelles[] = mb_substr(MOIS_FR[(int)date('n', $horodatage)], 0, 4) . '. ' . date('y', $horodatage);
        $serie[]    = round((float)($valeurs[$cle] ?? 0));
    }
    return ['libelles' => $libelles, 'valeurs' => $serie, 'cles' => $cles];
}

/**
 * Exécute une requête préparée en liant explicitement chaque paramètre entier.
 *
 * PDO lie tout en chaîne par défaut : « 8 » comparé au résultat entier de
 * MONTH() fonctionne sur MySQL par coercition, mais pas sur tous les moteurs.
 * Lier le type réel supprime cette dépendance au moteur.
 *
 * @param array<int,int|string> $params
 */
function executerAvecEntiers(PDOStatement $stmt, array $params): PDOStatement {
    foreach (array_values($params) as $i => $valeur) {
        $stmt->bindValue(
            $i + 1,
            $valeur,
            is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR
        );
    }
    $stmt->execute();
    return $stmt;
}
