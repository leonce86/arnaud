<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function estConnecte(): bool {
    return isset($_SESSION['utilisateur_id']);
}

function exigerConnexion(): void {
    if (!estConnecte()) {
        header('Location: login.php');
        exit;
    }
}

function purgerCorbeille(PDO $pdo): void {
    // Supprime définitivement les éléments jetés depuis plus de DUREE_CORBEILLE_JOURS jours
    $pdo->prepare("DELETE FROM produits WHERE supprime = 1 AND date_suppression < DATE_SUB(NOW(), INTERVAL " . DUREE_CORBEILLE_JOURS . " DAY)")->execute();
    $pdo->prepare("DELETE FROM categories WHERE supprime = 1 AND date_suppression < DATE_SUB(NOW(), INTERVAL " . DUREE_CORBEILLE_JOURS . " DAY)")->execute();
}
