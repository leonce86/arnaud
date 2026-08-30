<?php
/**
 * Fonctions transverses de sécurité :
 *  - jeton anti-CSRF partagé par toutes les actions POST ;
 *  - réponses JSON normalisées pour les endpoints de api/ ;
 *  - journalisation des erreurs sans fuite de détails vers le navigateur.
 */

require_once __DIR__ . '/auth.php';

/** Renvoie le jeton CSRF de la session (le crée à la première demande). */
function jetonCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Compare en temps constant le jeton reçu avec celui de la session. */
function jetonCsrfValide(?string $jeton): bool {
    return is_string($jeton)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $jeton);
}

/** Envoie une réponse JSON et arrête le script. */
function repondreJson(bool $succes, string $message = '', array $extra = []): never {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode(['succes' => $succes, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Contrôles communs à tous les endpoints JSON : méthode POST, session ouverte
 * et jeton CSRF valide. À appeler en première ligne de chaque fichier de api/.
 */
function exigerRequeteApi(bool $adminRequis = false): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        repondreJson(false, 'Méthode non autorisée.');
    }
    if (!estConnecte()) {
        http_response_code(401);
        repondreJson(false, 'Session expirée. Veuillez vous reconnecter.');
    }
    $jeton = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!jetonCsrfValide($jeton)) {
        http_response_code(403);
        repondreJson(false, 'Jeton de sécurité invalide. Rechargez la page.');
    }
    if ($adminRequis && !estAdmin()) {
        http_response_code(403);
        repondreJson(false, "Cette action est réservée aux administrateurs.");
    }
}

/**
 * Journalise le détail technique d'une erreur côté serveur et renvoie au
 * navigateur un message générique : les messages d'erreur SQL exposaient
 * jusqu'ici la structure de la base et les valeurs envoyées.
 */
function erreurTechnique(Throwable $e, string $messageUtilisateur): never {
    error_log('[quincaillerie] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    repondreJson(false, $messageUtilisateur);
}
