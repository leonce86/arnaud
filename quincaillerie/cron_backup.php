<?php
/**
 * ------------------------------------------------------------------
 * SCRIPT DE SAUVEGARDE AUTOMATIQUE (à lancer par une tâche CRON)
 * ------------------------------------------------------------------
 * Ce script génère un export SQL + un rapport PDF de la base de
 * données, puis les envoie par email en pièces jointes.
 *
 * CONFIGURATION CRON (dans le panneau de votre hébergeur, ex: cPanel) :
 *   - Chaque jour à 2h du matin :
 *       0 2 * * *  php /chemin/vers/votre/site/cron_backup.php
 *   - Chaque semaine (dimanche à 2h) :
 *       0 2 * * 0  php /chemin/vers/votre/site/cron_backup.php
 *
 * Si votre hébergeur ne permet pas les tâches CRON en formule
 * gratuite (c'est souvent le cas sur 000webhost), vous pouvez :
 *   1) Utiliser un service gratuit de "cron externe" comme
 *      cron-job.org, qui appelle simplement l'URL de ce fichier
 *      à intervalle régulier (ex: https://votresite.com/cron_backup.php?cle=VOTRE_CLE_SECRETE)
 *   2) Ou effectuer la sauvegarde manuellement depuis la page
 *      "Sauvegarde" de l'application (bouton Télécharger).
 * ------------------------------------------------------------------
 */

// Clé secrète pour protéger l'appel via URL (changez-la !)
define('CLE_SECRETE_BACKUP', 'change_moi_1234');

// Autorise l'exécution en ligne de commande OU via URL avec la bonne clé
$estCLI = php_sapi_name() === 'cli';
if (!$estCLI && ($_GET['cle'] ?? '') !== CLE_SECRETE_BACKUP) {
    http_response_code(403);
    exit('Accès refusé.');
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/sauvegarde.php';

// -------- Paramètres email : à adapter --------
$emailDestinataire = 'votre-email@exemple.com';
$emailExpediteur    = 'sauvegarde@votresite.com';
// -----------------------------------------------

try {
    // 1. Génération du dump SQL
    $sql = genererDumpSQL($pdo);
    $nomSQL = 'quincaillerie_backup_' . date('Y-m-d') . '.sql';
    $cheminSQL = sys_get_temp_dir() . '/' . $nomSQL;
    file_put_contents($cheminSQL, $sql);

    // 2. Génération du rapport PDF
    $nomPDF = 'quincaillerie_rapport_' . date('Y-m-d') . '.pdf';
    $cheminPDF = sys_get_temp_dir() . '/' . $nomPDF;
    genererRapportPDF($pdo, $cheminPDF);

    // 3. Envoi par email avec pièces jointes (fonction mail() native PHP)
    $sujet = "Sauvegarde Quincaillerie du " . date('d/m/Y');
    $frontiere = md5(uniqid());

    $entetes  = "From: $emailExpediteur\r\n";
    $entetes .= "MIME-Version: 1.0\r\n";
    $entetes .= "Content-Type: multipart/mixed; boundary=\"$frontiere\"\r\n";

    $corps  = "--$frontiere\r\n";
    $corps .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $corps .= "Bonjour,\r\n\r\nVeuillez trouver ci-joint la sauvegarde automatique de la base de données de la quincaillerie (fichier SQL) ainsi qu'un rapport PDF récapitulatif.\r\n\r\nCeci est un message automatique.\r\n\r\n";

    foreach ([[$cheminSQL, $nomSQL, 'application/sql'], [$cheminPDF, $nomPDF, 'application/pdf']] as [$chemin, $nom, $type]) {
        $contenu = chunk_split(base64_encode(file_get_contents($chemin)));
        $corps .= "--$frontiere\r\n";
        $corps .= "Content-Type: $type; name=\"$nom\"\r\n";
        $corps .= "Content-Transfer-Encoding: base64\r\n";
        $corps .= "Content-Disposition: attachment; filename=\"$nom\"\r\n\r\n";
        $corps .= $contenu . "\r\n";
    }
    $corps .= "--$frontiere--";

    $envoye = mail($emailDestinataire, $sujet, $corps, $entetes);

    $pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'sql', ?)")
        ->execute([$nomSQL, $envoye ? 'reussi' : 'echoue']);
    $pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, 'pdf', ?)")
        ->execute([$nomPDF, $envoye ? 'reussi' : 'echoue']);

    unlink($cheminSQL);
    unlink($cheminPDF);

    echo $envoye ? "Sauvegarde envoyée avec succès à $emailDestinataire.\n" : "Échec de l'envoi de l'email.\n";

} catch (Exception $e) {
    echo "Erreur lors de la sauvegarde : " . $e->getMessage() . "\n";
}
