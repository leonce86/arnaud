<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    echo json_encode(['succes' => false, 'message' => 'Session expirée.']);
    exit;
}

if (($_SESSION['utilisateur_role'] ?? '') !== 'admin') {
    echo json_encode(['succes' => false, 'message' => 'Seul un administrateur peut restaurer la base.']);
    exit;
}

if (!isset($_FILES['fichier_sql']) || $_FILES['fichier_sql']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['succes' => false, 'message' => 'Aucun fichier reçu.']);
    exit;
}

$contenu = file_get_contents($_FILES['fichier_sql']['tmp_name']);
if ($contenu === false || trim($contenu) === '') {
    echo json_encode(['succes' => false, 'message' => 'Fichier SQL vide ou illisible.']);
    exit;
}

try {
    // Découpage naïf des instructions sur ";" en fin de ligne
    // (adapté au format généré par cette application)
    // Note : pas de transaction globale ici, car les instructions DDL
    // (DROP/CREATE TABLE) valident automatiquement en MySQL et
    // invalideraient une transaction ouverte.
    $instructions = preg_split('/;\s*\n/', $contenu);

    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    foreach ($instructions as $instruction) {
        $instruction = trim($instruction);
        if ($instruction === '' || str_starts_with($instruction, '--')) {
            continue;
        }
        $pdo->exec($instruction);
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

    echo json_encode(['succes' => true, 'message' => 'Base de données restaurée avec succès.']);

} catch (PDOException $e) {
    echo json_encode(['succes' => false, 'message' => 'Erreur pendant la restauration : ' . $e->getMessage()]);
    // Réactive les contraintes même en cas d'échec partiel
    try { $pdo->exec("SET FOREIGN_KEY_CHECKS=1"); } catch (Exception $ignored) {}
}
