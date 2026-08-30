<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    echo json_encode(['succes' => false, 'message' => 'Session expirée. Veuillez vous reconnecter.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true);
$lignes = $payload['lignes'] ?? [];
$client = trim($payload['client'] ?? 'Client comptoir');
$modePaiement = $payload['mode_paiement'] ?? 'especes';

if (empty($lignes)) {
    echo json_encode(['succes' => false, 'message' => 'Le panier est vide.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $total = 0;
    // Vérification du stock disponible avant toute écriture
    $stmtStock = $pdo->prepare("SELECT quantite, nom FROM produits WHERE id = ? AND supprime = 0 FOR UPDATE");
    foreach ($lignes as $l) {
        $stmtStock->execute([$l['id']]);
        $produit = $stmtStock->fetch();
        if (!$produit || $produit['quantite'] < $l['quantite']) {
            $pdo->rollBack();
            echo json_encode(['succes' => false, 'message' => 'Stock insuffisant pour "' . ($produit['nom'] ?? $l['nom']) . '".']);
            exit;
        }
        $total += $l['prix'] * $l['quantite'];
    }

    $stmtVente = $pdo->prepare("INSERT INTO ventes (utilisateur_id, client, total, mode_paiement) VALUES (?,?,?,?)");
    $stmtVente->execute([$_SESSION['utilisateur_id'], $client, $total, $modePaiement]);
    $venteId = $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare("INSERT INTO vente_details (vente_id, produit_id, nom_produit, quantite, prix_unitaire, sous_total) VALUES (?,?,?,?,?,?)");
    $stmtMaj = $pdo->prepare("UPDATE produits SET quantite = quantite - ? WHERE id = ?");

    foreach ($lignes as $l) {
        $sousTotal = $l['prix'] * $l['quantite'];
        $stmtDetail->execute([$venteId, $l['id'], $l['nom'], $l['quantite'], $l['prix'], $sousTotal]);
        $stmtMaj->execute([$l['quantite'], $l['id']]);
    }

    $pdo->commit();
    echo json_encode(['succes' => true, 'vente_id' => $venteId, 'total' => $total]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['succes' => false, 'message' => 'Erreur lors de la vente : ' . $e->getMessage()]);
}
