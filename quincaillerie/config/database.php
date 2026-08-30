<?php
/**
 * Fichier de configuration de la base de données.
 * Modifiez ces valeurs selon votre hébergement (000webhost, autre...).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'quincaillerie');
define('DB_USER', 'root');
define('DB_PASS', '');

// Dossier où sont stockées les photos des articles
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', 'uploads/');

// Durée de conservation des éléments dans la corbeille avant suppression définitive (en jours)
define('DUREE_CORBEILLE_JOURS', 365);

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
}
