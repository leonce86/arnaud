<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    echo json_encode(['succes' => false, 'message' => 'Session expirée. Veuillez vous reconnecter.']);
    exit;
}

$action = $_POST['action'] ?? '';

function traiterPhoto(): ?string {
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $extensionsAutorisees = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extensionsAutorisees)) {
        return null;
    }
    if ($_FILES['photo']['size'] > 5 * 1024 * 1024) { // 5 Mo max
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $nomFichier = uniqid('art_', true) . '.' . $ext;
    if (move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . $nomFichier)) {
        return $nomFichier;
    }
    return null;
}

try {
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = trim($_POST['nom'] ?? '');
        $categorie_id = $_POST['categorie_id'] !== '' ? (int)$_POST['categorie_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $prix_achat = (float)($_POST['prix_achat'] ?? 0);
        $prix_vente = (float)($_POST['prix_vente'] ?? 0);
        $quantite = (int)($_POST['quantite'] ?? 0);
        $seuil_alerte = (int)($_POST['seuil_alerte'] ?? 5);

        if ($nom === '' || $prix_vente <= 0) {
            echo json_encode(['succes' => false, 'message' => 'Le nom et le prix de vente sont obligatoires.']);
            exit;
        }

        $photo = traiterPhoto();

        if ($action === 'ajouter') {
            $stmt = $pdo->prepare("INSERT INTO produits (nom, categorie_id, description, prix_achat, prix_vente, quantite, seuil_alerte, photo) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$nom, $categorie_id, $description, $prix_achat, $prix_vente, $quantite, $seuil_alerte, $photo]);
            echo json_encode(['succes' => true, 'message' => 'Article ajouté avec succès.']);
        } else {
            $id = (int)($_POST['id'] ?? 0);
            if ($photo) {
                $stmt = $pdo->prepare("UPDATE produits SET nom=?, categorie_id=?, description=?, prix_achat=?, prix_vente=?, quantite=?, seuil_alerte=?, photo=? WHERE id=?");
                $stmt->execute([$nom, $categorie_id, $description, $prix_achat, $prix_vente, $quantite, $seuil_alerte, $photo, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE produits SET nom=?, categorie_id=?, description=?, prix_achat=?, prix_vente=?, quantite=?, seuil_alerte=? WHERE id=?");
                $stmt->execute([$nom, $categorie_id, $description, $prix_achat, $prix_vente, $quantite, $seuil_alerte, $id]);
            }
            echo json_encode(['succes' => true, 'message' => 'Article modifié avec succès.']);
        }

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE produits SET supprime = 1, date_suppression = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Article envoyé à la corbeille.']);

    } elseif ($action === 'restaurer') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE produits SET supprime = 0, date_suppression = NULL WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Article restauré avec succès.']);

    } elseif ($action === 'supprimer_definitivement') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT photo FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p && $p['photo'] && file_exists(UPLOAD_DIR . $p['photo'])) {
            unlink(UPLOAD_DIR . $p['photo']);
        }
        $pdo->prepare("DELETE FROM produits WHERE id = ?")->execute([$id]);
        echo json_encode(['succes' => true, 'message' => 'Article supprimé définitivement.']);

    } else {
        echo json_encode(['succes' => false, 'message' => 'Action inconnue.']);
    }
} catch (PDOException $e) {
    echo json_encode(['succes' => false, 'message' => 'Erreur base de données : ' . $e->getMessage()]);
}
