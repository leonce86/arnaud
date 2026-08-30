<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/securite.php';

$action = $_POST['action'] ?? '';

// Effacer une dépense fausse la comptabilité : réservé aux administrateurs.
exigerRequeteApi($action === 'supprimer');

try {
    if ($action === 'ajouter') {
        $libelle   = trim($_POST['libelle'] ?? '');
        $categorie = trim($_POST['categorie_depense'] ?? '') ?: 'Divers';
        $montant   = (float)($_POST['montant'] ?? 0);
        $date      = $_POST['date_depense'] ?? '';

        if ($libelle === '') {
            repondreJson(false, 'Le libellé de la dépense est obligatoire.');
        }
        if ($montant <= 0) {
            repondreJson(false, 'Le montant doit être supérieur à zéro.');
        }

        // Une date mal formée était insérée telle quelle et devenait
        // « 0000-00-00 », faussant tous les totaux mensuels.
        $dateObjet = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dateObjet || $dateObjet->format('Y-m-d') !== $date) {
            $date = date('Y-m-d');
        }

        $pdo->prepare("INSERT INTO depenses (libelle, montant, categorie_depense, date_depense) VALUES (?,?,?,?)")
            ->execute([$libelle, $montant, $categorie, $date]);
        repondreJson(true, 'Dépense enregistrée.');

    } elseif ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM depenses WHERE id = ?")->execute([$id]);
        repondreJson(true, 'Dépense supprimée.');

    } else {
        repondreJson(false, 'Action inconnue.');
    }
} catch (PDOException $e) {
    erreurTechnique($e, "L'opération n'a pas pu être effectuée. Réessayez.");
}
