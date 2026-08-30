<?php
/**
 * Configuration de l'application.
 *
 * Ne modifiez PAS ce fichier pour y mettre vos identifiants : copiez
 * config/config.local.exemple.php en config/config.local.php et renseignez-le.
 * Ce fichier local n'est pas suivi par Git, vos mots de passe ne partent donc
 * jamais dans un dépôt ni dans une archive partagée.
 */

$configLocale = __DIR__ . '/config.local.php';
$local = is_file($configLocale) ? (require $configLocale) : [];

define('DB_HOST', $local['db_host'] ?? 'localhost');
define('DB_NAME', $local['db_name'] ?? 'quincaillerie');
define('DB_USER', $local['db_user'] ?? 'root');
define('DB_PASS', $local['db_pass'] ?? '');

// Dossier où sont stockées les photos des articles
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', 'uploads/');

// Durée de conservation des éléments dans la corbeille avant suppression définitive (en jours)
define('DUREE_CORBEILLE_JOURS', 365);

// Sauvegarde automatique (cron_backup.php)
define('CLE_SECRETE_BACKUP', $local['cle_backup'] ?? '');
define('EMAIL_SAUVEGARDE', $local['email_sauvegarde'] ?? '');
define('EMAIL_EXPEDITEUR', $local['email_expediteur'] ?? '');

// Passez à true en développement pour afficher les erreurs PHP à l'écran.
define('MODE_DEBUG', $local['debug'] ?? false);

date_default_timezone_set($local['timezone'] ?? 'Africa/Ouagadougou');

// En production, les erreurs sont journalisées mais jamais affichées :
// une trace PHP révèle des chemins serveur et parfois des identifiants.
ini_set('display_errors', MODE_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Requêtes réellement préparées côté MySQL plutôt qu'échappées par PDO.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Le message d'origine contenait l'hôte, l'utilisateur et parfois le mot
    // de passe de la base : il est désormais journalisé, pas affiché.
    error_log('[quincaillerie] Connexion BDD impossible : ' . $e->getMessage());
    http_response_code(503);
    exit('Connexion à la base de données impossible. Contactez l\'administrateur du site.');
}

// Fonctions d'affichage communes (montants, dates en français).
require_once __DIR__ . '/../includes/fonctions.php';
