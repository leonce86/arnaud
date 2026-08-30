<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/securite.php';

$action = $_POST['action'] ?? '';

// La suppression définitive est irréversible : réservée aux administrateurs.
exigerRequeteApi($action === 'supprimer_definitivement');

/**
 * Valide et enregistre la photo envoyée.
 *
 * L'extension du nom de fichier ne prouvait rien : un script PHP renommé
 * en .jpg passait le contrôle. Le type réel est désormais lu dans le
 * contenu du fichier, et l'extension enregistrée en découle.
 *
 * @return array{0: ?string, 1: ?string} [nom du fichier, message d'erreur]
 */
function traiterPhoto(): array {
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null]; // aucune photo envoyée : cas normal
    }
    if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        return [null, "L'envoi de la photo a échoué (fichier trop volumineux ?)."];
    }
    if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
        return [null, 'La photo dépasse la taille maximale de 5 Mo.'];
    }
    if (!is_uploaded_file($_FILES['photo']['tmp_name'])) {
        return [null, 'Fichier invalide.'];
    }

    // getimagesize() échoue sur tout ce qui n'est pas une vraie image.
    $infos = @getimagesize($_FILES['photo']['tmp_name']);
    $typesAutorises = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($infos === false || !isset($typesAutorises[$infos[2]])) {
        return [null, 'Format non accepté. Utilisez une image JPG, PNG ou WEBP.'];
    }
    $ext = $typesAutorises[$infos[2]];

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        return [null, "Le dossier uploads/ n'est pas accessible en écriture."];
    }

    $nomFichier = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], UPLOAD_DIR . $nomFichier)) {
        return [null, "La photo n'a pas pu être enregistrée sur le serveur."];
    }
    return [$nomFichier, null];
}

try {
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom          = trim($_POST['nom'] ?? '');
        $categorieId  = ($_POST['categorie_id'] ?? '') !== '' ? (int)$_POST['categorie_id'] : null;
        $description  = trim($_POST['description'] ?? '');
        $prixAchat    = (float)($_POST['prix_achat'] ?? 0);
        $prixVente    = (float)($_POST['prix_vente'] ?? 0);
        $quantite     = (int)($_POST['quantite'] ?? 0);
        $seuilAlerte  = (int)($_POST['seuil_alerte'] ?? 5);

        if ($nom === '') {
            repondreJson(false, "Le nom de l'article est obligatoire.");
        }
        if ($prixVente <= 0) {
            repondreJson(false, 'Le prix de vente doit être supérieur à zéro.');
        }
        // Des valeurs négatives fausseraient le stock et la comptabilité.
        if ($prixAchat < 0 || $quantite < 0 || $seuilAlerte < 0) {
            repondreJson(false, 'Les prix et quantités ne peuvent pas être négatifs.');
        }

        [$photo, $erreurPhoto] = traiterPhoto();
        if ($erreurPhoto !== null) {
            // Auparavant la photo était ignorée en silence et l'utilisateur
            // croyait son article enregistré avec l'image.
            repondreJson(false, $erreurPhoto);
        }

        if ($action === 'ajouter') {
            $stmt = $pdo->prepare(
                "INSERT INTO produits (nom, categorie_id, description, prix_achat, prix_vente, quantite, seuil_alerte, photo)
                 VALUES (?,?,?,?,?,?,?,?)"
            );
            $stmt->execute([$nom, $categorieId, $description, $prixAchat, $prixVente, $quantite, $seuilAlerte, $photo]);
            repondreJson(true, 'Article ajouté avec succès.');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            repondreJson(false, 'Article introuvable.');
        }

        if ($photo !== null) {
            // Récupère l'ancienne photo pour l'effacer une fois le remplacement
            // enregistré : sans cela, les fichiers s'accumulaient sur le disque.
            $stmt = $pdo->prepare("SELECT photo FROM produits WHERE id = ?");
            $stmt->execute([$id]);
            $anciennePhoto = $stmt->fetchColumn() ?: null;

            $stmt = $pdo->prepare(
                "UPDATE produits SET nom=?, categorie_id=?, description=?, prix_achat=?, prix_vente=?,
                        quantite=?, seuil_alerte=?, photo=? WHERE id=?"
            );
            $stmt->execute([$nom, $categorieId, $description, $prixAchat, $prixVente, $quantite, $seuilAlerte, $photo, $id]);

            if ($anciennePhoto && $anciennePhoto !== $photo) {
                supprimerPhoto($anciennePhoto);
            }
        } else {
            $stmt = $pdo->prepare(
                "UPDATE produits SET nom=?, categorie_id=?, description=?, prix_achat=?, prix_vente=?,
                        quantite=?, seuil_alerte=? WHERE id=?"
            );
            $stmt->execute([$nom, $categorieId, $description, $prixAchat, $prixVente, $quantite, $seuilAlerte, $id]);
        }
        repondreJson(true, 'Article modifié avec succès.');

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE produits SET supprime = 1, date_suppression = NOW() WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Article envoyé à la corbeille.');

    } elseif ($action === 'restaurer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE produits SET supprime = 0, date_suppression = NULL WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Article restauré avec succès.');

    } elseif ($action === 'supprimer_definitivement') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT photo FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $photo = $stmt->fetchColumn() ?: null;

        $pdo->prepare("DELETE FROM produits WHERE id = ?")->execute([$id]);
        supprimerPhoto($photo);
        repondreJson(true, 'Article supprimé définitivement.');

    } else {
        repondreJson(false, 'Action inconnue.');
    }
} catch (PDOException $e) {
    erreurTechnique($e, "L'opération n'a pas pu être effectuée. Réessayez.");
}
