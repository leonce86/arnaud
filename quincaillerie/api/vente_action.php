<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/securite.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    repondreJson(false, 'Méthode non autorisée.');
}
if (!estConnecte()) {
    http_response_code(401);
    repondreJson(false, 'Session expirée. Veuillez vous reconnecter.');
}
// Cet endpoint reçoit du JSON : le jeton CSRF voyage dans l'en-tête.
if (!jetonCsrfValide($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    repondreJson(false, 'Jeton de sécurité invalide. Rechargez la page.');
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    repondreJson(false, 'Requête illisible.');
}

$lignes       = $payload['lignes'] ?? [];
$client       = trim((string)($payload['client'] ?? '')) ?: 'Client comptoir';
$modePaiement = $payload['mode_paiement'] ?? 'especes';

// Le mode de paiement est une colonne ENUM : une valeur hors liste ferait
// échouer l'insertion, on la ramène donc à la valeur par défaut.
$modesAutorises = ['especes', 'mobile_money', 'autre'];
if (!in_array($modePaiement, $modesAutorises, true)) {
    $modePaiement = 'especes';
}

$client = mb_substr($client, 0, 150);

if (!is_array($lignes) || $lignes === []) {
    repondreJson(false, 'Le panier est vide.');
}

// Regroupe les quantités par article : un même identifiant envoyé deux fois
// ne doit pas contourner la vérification de stock.
$quantitesDemandees = [];
foreach ($lignes as $ligne) {
    if (!is_array($ligne)) {
        repondreJson(false, 'Panier invalide.');
    }
    $id  = (int)($ligne['id'] ?? 0);
    $qte = (int)($ligne['quantite'] ?? 0);
    if ($id <= 0 || $qte <= 0) {
        repondreJson(false, 'Panier invalide : quantité ou article incorrect.');
    }
    $quantitesDemandees[$id] = ($quantitesDemandees[$id] ?? 0) + $qte;
}

try {
    $pdo->beginTransaction();

    // Le prix et le nom sont relus en base, jamais repris du navigateur :
    // un panier modifié côté client ne peut donc plus fixer lui-même ses prix.
    $stmtProduit = $pdo->prepare(
        "SELECT id, nom, prix_vente, quantite FROM produits WHERE id = ? AND supprime = 0 FOR UPDATE"
    );

    $total   = 0.0;
    $aVendre = [];

    foreach ($quantitesDemandees as $id => $qte) {
        $stmtProduit->execute([$id]);
        $produit = $stmtProduit->fetch();

        if (!$produit) {
            $pdo->rollBack();
            repondreJson(false, "Un des articles du panier n'est plus disponible.");
        }
        if ((int)$produit['quantite'] < $qte) {
            $pdo->rollBack();
            repondreJson(false, 'Stock insuffisant pour « ' . $produit['nom'] . ' » (reste ' . (int)$produit['quantite'] . ').');
        }

        $prix       = (float)$produit['prix_vente'];
        $sousTotal  = $prix * $qte;
        $total     += $sousTotal;

        $aVendre[] = [
            'id'         => (int)$produit['id'],
            'nom'        => $produit['nom'],
            'quantite'   => $qte,
            'prix'       => $prix,
            'sous_total' => $sousTotal,
        ];
    }

    $stmtVente = $pdo->prepare("INSERT INTO ventes (utilisateur_id, client, total, mode_paiement) VALUES (?,?,?,?)");
    $stmtVente->execute([$_SESSION['utilisateur_id'], $client, $total, $modePaiement]);
    $venteId = (int) $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare(
        "INSERT INTO vente_details (vente_id, produit_id, nom_produit, quantite, prix_unitaire, sous_total)
         VALUES (?,?,?,?,?,?)"
    );
    // La condition sur la quantité rend la mise à jour sûre même si deux
    // ventes du même article se croisent.
    $stmtMaj = $pdo->prepare("UPDATE produits SET quantite = quantite - ? WHERE id = ? AND quantite >= ?");

    foreach ($aVendre as $l) {
        $stmtDetail->execute([$venteId, $l['id'], $l['nom'], $l['quantite'], $l['prix'], $l['sous_total']]);
        $stmtMaj->execute([$l['quantite'], $l['id'], $l['quantite']]);

        if ($stmtMaj->rowCount() === 0) {
            $pdo->rollBack();
            repondreJson(false, 'Stock insuffisant pour « ' . $l['nom'] . ' ». Vente annulée.');
        }
    }

    $pdo->commit();
    repondreJson(true, 'Vente enregistrée.', ['vente_id' => $venteId, 'total' => $total]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    erreurTechnique($e, "La vente n'a pas pu être enregistrée. Réessayez.");
}
