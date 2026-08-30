<?php
/**
 * Session, authentification et rôles.
 */

// Durée d'inactivité au-delà de laquelle la session est fermée (en secondes).
const DUREE_INACTIVITE = 3600; // 1 heure

if (session_status() === PHP_SESSION_NONE) {
    // Cookie de session inaccessible au JavaScript, non transmis aux sites
    // tiers, et limité au HTTPS quand le site est servi en HTTPS.
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Strict',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function estConnecte(): bool {
    if (!isset($_SESSION['utilisateur_id'])) {
        return false;
    }
    // Déconnexion automatique après une trop longue inactivité.
    if (isset($_SESSION['derniere_activite'])
        && (time() - $_SESSION['derniere_activite']) > DUREE_INACTIVITE) {
        fermerSession();
        return false;
    }
    $_SESSION['derniere_activite'] = time();
    return true;
}

function estAdmin(): bool {
    return estConnecte() && ($_SESSION['utilisateur_role'] ?? '') === 'admin';
}

function exigerConnexion(): void {
    if (!estConnecte()) {
        header('Location: login.php');
        exit;
    }
}

/** Réservé aux pages entières (les endpoints JSON utilisent exigerRequeteApi). */
function exigerAdmin(): void {
    exigerConnexion();
    if (!estAdmin()) {
        http_response_code(403);
        exit('Accès réservé aux administrateurs.');
    }
}

/** Vide la session et supprime son cookie côté navigateur. */
function fermerSession(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Supprime définitivement les éléments jetés depuis plus de
 * DUREE_CORBEILLE_JOURS jours, ainsi que les photos devenues orphelines.
 */
function purgerCorbeille(PDO $pdo): void {
    // Constante numérique du fichier de configuration, forcée en entier :
    // aucune donnée utilisateur n'entre dans cette clause INTERVAL.
    $jours = (int) DUREE_CORBEILLE_JOURS;

    $photos = $pdo->query(
        "SELECT photo FROM produits
          WHERE supprime = 1 AND photo IS NOT NULL
            AND date_suppression < DATE_SUB(NOW(), INTERVAL $jours DAY)"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($photos as $photo) {
        supprimerPhoto($photo);
    }

    $pdo->exec("DELETE FROM produits   WHERE supprime = 1 AND date_suppression < DATE_SUB(NOW(), INTERVAL $jours DAY)");
    $pdo->exec("DELETE FROM categories WHERE supprime = 1 AND date_suppression < DATE_SUB(NOW(), INTERVAL $jours DAY)");
}

/**
 * Supprime une photo d'article du dossier uploads/.
 * Le nom est réduit à son basename : un chemin relatif stocké en base
 * ne peut donc pas faire sortir la suppression du dossier uploads/.
 */
function supprimerPhoto(?string $photo): void {
    if (!$photo) {
        return;
    }
    $chemin = UPLOAD_DIR . basename($photo);
    if (is_file($chemin)) {
        @unlink($chemin);
    }
}
