<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sauvegarde.php';

exigerConnexion();

$nomFichier = 'quincaillerie_rapport_' . date('Y-m-d_His') . '.pdf';
$chemin     = sys_get_temp_dir() . '/' . $nomFichier;

try {
    genererRapportPDF($pdo, $chemin);
} catch (Throwable $e) {
    error_log('[quincaillerie] Rapport PDF : ' . $e->getMessage());
    http_response_code(500);
    exit('Le rapport PDF n\'a pas pu être généré.');
}

$pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'pdf', 'reussi')")->execute([$nomFichier]);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Content-Length: ' . (string)filesize($chemin));
header('X-Content-Type-Options: nosniff');
readfile($chemin);

// Le fichier temporaire était laissé sur le serveur si readfile échouait.
@unlink($chemin);
