<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sauvegarde.php';

// L'export contient toute la base, y compris les comptes et les empreintes de
// mots de passe : il est réservé aux administrateurs.
exigerAdmin();

$sql        = genererDumpSQL($pdo);
$nomFichier = 'quincaillerie_backup_' . date('Y-m-d_His') . '.sql';

$pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'sql', 'reussi')")->execute([$nomFichier]);

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
header('Content-Length: ' . strlen($sql));
header('X-Content-Type-Options: nosniff');
echo $sql;
