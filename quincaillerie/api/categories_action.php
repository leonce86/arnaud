<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    echo json_encode(['succes' => false, 'message' => 'Session expirée. Veuillez vous reconnecter.']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icone = trim($_POST['icone'] ?? 'bi-tools');

        if ($nom === '') {
            echo json_encode(['succes' => false, 'message' => 'Le nom de la catégorie est obligatoire.']);
            exit;
        }

        if ($action === 'ajouter') {
            $stmt = $pdo->prepare("INSERT INTO categories (nom, description, icone) VALUES (?, ?, ?)");
            $stmt->execute([$nom, $description, $icone ?: 'bi-tools']);
            echo json_encode(['succes' => true, 'message' => 'Catégorie ajoutée avec succès.']);
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE categories SET nom = ?, description = ?, icone = ? WHERE id = ?");
            $stmt->execute([$nom, $description, $icone ?: 'bi-tools', $id]);
            echo json_encode(['succes' => true, 'message' => 'Catégorie modifiée avec succès.']);
        }

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE categories SET supprime = 1, date_suppression = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Catégorie envoyée à la corbeille.']);

    } elseif ($action === 'restaurer') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE categories SET supprime = 0, date_suppression = NULL WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Catégorie restaurée avec succès.']);

    } elseif ($action === 'supprimer_definitivement') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Catégorie supprimée définitivement.']);

    } else {
        echo json_encode(['succes' => false, 'message' => 'Action inconnue.']);
    }
} catch (PDOException $e) {
    echo json_encode(['succes' => false, 'message' => 'Erreur base de données : ' . $e->getMessage()]);
}
