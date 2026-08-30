<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/securite.php';

$action = $_POST['action'] ?? '';

// La suppression définitive est irréversible : réservée aux administrateurs.
exigerRequeteApi($action === 'supprimer_definitivement');

try {
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom         = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icone       = trim($_POST['icone'] ?? '') ?: 'bi-tools';

        if ($nom === '') {
            repondreJson(false, 'Le nom de la catégorie est obligatoire.');
        }
        // L'icône est injectée telle quelle dans un attribut class Bootstrap :
        // on la restreint au format « bi-nom-icone ».
        if (!preg_match('/^bi-[a-z0-9-]{1,45}$/', $icone)) {
            $icone = 'bi-tools';
        }

        if ($action === 'ajouter') {
            $pdo->prepare("INSERT INTO categories (nom, description, icone) VALUES (?, ?, ?)")
                ->execute([$nom, $description, $icone]);
            repondreJson(true, 'Catégorie ajoutée avec succès.');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            repondreJson(false, 'Catégorie introuvable.');
        }
        $pdo->prepare("UPDATE categories SET nom = ?, description = ?, icone = ? WHERE id = ?")
            ->execute([$nom, $description, $icone, $id]);
        repondreJson(true, 'Catégorie modifiée avec succès.');

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE categories SET supprime = 1, date_suppression = NOW() WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Catégorie envoyée à la corbeille.');

    } elseif ($action === 'restaurer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE categories SET supprime = 0, date_suppression = NULL WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Catégorie restaurée avec succès.');

    } elseif ($action === 'supprimer_definitivement') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Catégorie supprimée définitivement.');

    } else {
        repondreJson(false, 'Action inconnue.');
    }
} catch (PDOException $e) {
    erreurTechnique($e, "L'opération n'a pas pu être effectuée. Réessayez.");
}
