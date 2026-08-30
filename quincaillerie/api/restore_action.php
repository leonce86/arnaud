<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/securite.php';
require_once __DIR__ . '/../includes/sauvegarde.php';

exigerRequeteApi(true); // POST + session + CSRF + administrateur

const TAILLE_MAX_RESTORE = 32 * 1024 * 1024; // 32 Mo

if (!isset($_FILES['fichier_sql']) || $_FILES['fichier_sql']['error'] !== UPLOAD_ERR_OK) {
    repondreJson(false, 'Aucun fichier reçu (ou fichier trop volumineux pour le serveur).');
}
if (!is_uploaded_file($_FILES['fichier_sql']['tmp_name'])) {
    repondreJson(false, 'Fichier invalide.');
}
if ($_FILES['fichier_sql']['size'] > TAILLE_MAX_RESTORE) {
    repondreJson(false, 'Fichier trop volumineux (32 Mo maximum).');
}

$contenu = file_get_contents($_FILES['fichier_sql']['tmp_name']);
if ($contenu === false || trim($contenu) === '') {
    repondreJson(false, 'Fichier SQL vide ou illisible.');
}

// Garde-fou : refuse un fichier qui ne ressemble pas à un export de cette
// application, pour éviter d'écraser la base avec un dump étranger.
if (!str_contains($contenu, 'CREATE TABLE') || !str_contains($contenu, 'utilisateurs')) {
    repondreJson(false, "Ce fichier ne ressemble pas à une sauvegarde de l'application.");
}

// Sauvegarde de secours avant d'écraser quoi que ce soit : la restauration
// était jusqu'ici sans filet en cas de fichier corrompu.
$sauvegardeSecours = sys_get_temp_dir() . '/quincaillerie_avant_restauration_' . date('Y-m-d_His') . '.sql';
try {
    file_put_contents($sauvegardeSecours, genererDumpSQL($pdo));
} catch (Throwable $e) {
    error_log('[quincaillerie] Sauvegarde de secours impossible : ' . $e->getMessage());
    $sauvegardeSecours = null;
}

try {
    // Découpage des instructions sur « ; » en fin de ligne, en ignorant les
    // points-virgules situés à l'intérieur d'une chaîne SQL.
    $instructions = decouperInstructionsSql($contenu);

    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    // Les instructions DDL (DROP/CREATE TABLE) valident implicitement en
    // MySQL : pas de transaction globale possible ici.
    foreach ($instructions as $instruction) {
        $pdo->exec($instruction);
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

    $message = 'Base de données restaurée avec succès.';
    if ($sauvegardeSecours) {
        $message .= ' Une copie de sécurité de l\'état précédent a été conservée sur le serveur.';
    }
    repondreJson(true, $message);

} catch (PDOException $e) {
    try { $pdo->exec("SET FOREIGN_KEY_CHECKS=1"); } catch (Throwable $ignore) {}

    error_log('[quincaillerie] Restauration échouée : ' . $e->getMessage());
    $message = 'La restauration a échoué : le fichier est probablement incomplet ou corrompu.';
    if ($sauvegardeSecours) {
        $message .= ' Copie de sécurité disponible sur le serveur : ' . basename($sauvegardeSecours);
    }
    http_response_code(500);
    repondreJson(false, $message);
}
