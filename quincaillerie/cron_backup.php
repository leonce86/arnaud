<?php
/**
 * ------------------------------------------------------------------
 * SCRIPT DE SAUVEGARDE AUTOMATIQUE (à lancer par une tâche CRON)
 * ------------------------------------------------------------------
 * Génère un export SQL + un rapport PDF de la base, puis les envoie par
 * email en pièces jointes.
 *
 * CONFIGURATION : la clé secrète et les adresses email se règlent dans
 * config/config.local.php (clés « cle_backup », « email_sauvegarde » et
 * « email_expediteur »). Elles ne sont plus écrites en dur dans ce fichier,
 * qui est public sur le serveur web.
 *
 * PROGRAMMATION CRON (panneau de l'hébergeur, ex. cPanel) :
 *   - Chaque jour à 2h :        0 2 * * *  php /chemin/vers/le/site/cron_backup.php
 *   - Chaque dimanche à 2h :    0 2 * * 0  php /chemin/vers/le/site/cron_backup.php
 *
 * Sans accès CRON (offres gratuites type 000webhost), utilisez un service
 * externe comme cron-job.org pointant vers :
 *   https://votresite.com/cron_backup.php?cle=VOTRE_CLE_SECRETE
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/sauvegarde.php';

$estCLI = PHP_SAPI === 'cli';

if (!$estCLI) {
    // Sans clé configurée, l'accès par URL reste fermé : mieux vaut un cron
    // inopérant qu'un déclenchement ouvert à tous.
    if (CLE_SECRETE_BACKUP === '') {
        http_response_code(403);
        exit("Sauvegarde automatique non configurée (clé absente de config.local.php).\n");
    }
    // hash_equals compare en temps constant : une comparaison classique
    // permet de deviner la clé caractère par caractère en mesurant le temps.
    if (!hash_equals(CLE_SECRETE_BACKUP, (string)($_GET['cle'] ?? ''))) {
        http_response_code(403);
        exit("Accès refusé.\n");
    }
}

$emailDestinataire = EMAIL_SAUVEGARDE;
$emailExpediteur   = EMAIL_EXPEDITEUR;

if ($emailDestinataire === '' || !filter_var($emailDestinataire, FILTER_VALIDATE_EMAIL)) {
    exit("Adresse de destination absente ou invalide dans config/config.local.php.\n");
}

$cheminSQL = $cheminPDF = null;

try {
    // 1. Export SQL
    $nomSQL    = 'quincaillerie_backup_' . date('Y-m-d') . '.sql';
    $cheminSQL = sys_get_temp_dir() . '/' . $nomSQL;
    file_put_contents($cheminSQL, genererDumpSQL($pdo));

    // 2. Rapport PDF
    $nomPDF    = 'quincaillerie_rapport_' . date('Y-m-d') . '.pdf';
    $cheminPDF = sys_get_temp_dir() . '/' . $nomPDF;
    genererRapportPDF($pdo, $cheminPDF);

    // 3. Email avec pièces jointes
    $sujet     = 'Sauvegarde Quincaillerie du ' . date('d/m/Y');
    $frontiere = bin2hex(random_bytes(16));

    $entetes  = "From: $emailExpediteur\r\n";
    $entetes .= "MIME-Version: 1.0\r\n";
    $entetes .= "Content-Type: multipart/mixed; boundary=\"$frontiere\"\r\n";

    $corps  = "--$frontiere\r\n";
    $corps .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $corps .= "Bonjour,\r\n\r\nVeuillez trouver ci-joint la sauvegarde automatique de la base de données de la quincaillerie (fichier SQL) ainsi qu'un rapport PDF récapitulatif.\r\n\r\nCeci est un message automatique.\r\n\r\n";

    foreach ([[$cheminSQL, $nomSQL, 'application/sql'], [$cheminPDF, $nomPDF, 'application/pdf']] as [$chemin, $nom, $type]) {
        $corps .= "--$frontiere\r\n";
        $corps .= "Content-Type: $type; name=\"$nom\"\r\n";
        $corps .= "Content-Transfer-Encoding: base64\r\n";
        $corps .= "Content-Disposition: attachment; filename=\"$nom\"\r\n\r\n";
        $corps .= chunk_split(base64_encode(file_get_contents($chemin))) . "\r\n";
    }
    $corps .= "--$frontiere--";

    $envoye = mail($emailDestinataire, $sujet, $corps, $entetes);
    $statut = $envoye ? 'reussi' : 'echoue';

    $stmt = $pdo->prepare("INSERT INTO sauvegardes (fichier, type, statut) VALUES (?, ?, ?)");
    $stmt->execute([$nomSQL, 'sql', $statut]);
    $stmt->execute([$nomPDF, 'pdf', $statut]);

    echo $envoye
        ? "Sauvegarde envoyée avec succès à $emailDestinataire.\n"
        : "Échec de l'envoi de l'email (fonction mail() indisponible ou refusée par l'hébergeur).\n";

} catch (Throwable $e) {
    error_log('[quincaillerie] Sauvegarde automatique : ' . $e->getMessage());
    echo "Erreur lors de la sauvegarde : consultez le journal d'erreurs du serveur.\n";
} finally {
    // Les fichiers temporaires restaient sur le serveur en cas d'erreur.
    foreach ([$cheminSQL, $cheminPDF] as $fichier) {
        if ($fichier && is_file($fichier)) {
            @unlink($fichier);
        }
    }
}
