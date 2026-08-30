<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sauvegarde.php';

if (!estConnecte()) { http_response_code(403); exit('Accès refusé'); }

$sql = genererDumpSQL($pdo);
$nomFichier = 'quincaillerie_backup_' . date('Y-m-d_His') . '.sql';

$pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'sql', 'reussi')")->execute([$nomFichier]);

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Content-Length: ' . strlen($sql));
echo $sql;
