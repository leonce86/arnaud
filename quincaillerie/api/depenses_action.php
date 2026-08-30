<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    echo json_encode(['succes' => false, 'message' => 'Session expirée.']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    if ($action === 'ajouter') {
        $libelle = trim($_POST['libelle'] ?? '');
        $categorie = trim($_POST['categorie_depense'] ?? 'Divers');
        $montant = (float)($_POST['montant'] ?? 0);
        $date = $_POST['date_depense'] ?? date('Y-m-d');

        if ($libelle === '' || $montant <= 0) {
            echo json_encode(['succes' => false, 'message' => 'Libellé et montant valides requis.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO depenses (libelle, montant, categorie_depense, date_depense) VALUES (?,?,?,?)");
        $stmt->execute([$libelle, $montant, $categorie ?: 'Divers', $date]);
        echo json_encode(['succes' => true, 'message' => 'Dépense enregistrée.']);

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM depenses WHERE id = ?")->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Dépense supprimée.']);
    } else {
        echo json_encode(['succes' => false, 'message' => 'Action inconnue.']);
    }
} catch (PDOException $e) {
    echo json_encode(['succes' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
}
