<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sauvegarde.php';

if (!estConnecte()) { http_response_code(403); exit('Accès refusé'); }

$nomFichier = 'quincaillerie_rapport_' . date('Y-m-d_His') . '.pdf';
$dossierTmp = sys_get_temp_dir() . '/' . $nomFichier;

genererRapportPDF($pdo, $dossierTmp);

$pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'pdf', 'reussi')")->execute([$nomFichier]);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
readfile($dossierTmp);
unlink($dossierTmp);
