<?php
/**
 * Copiez ce fichier en « config.local.php » et adaptez les valeurs.
 * config.local.php est ignoré par Git : vos identifiants restent chez vous.
 */
return [
    // --- Base de données ---
    'db_host' => 'localhost',
    'db_name' => 'quincaillerie',
    'db_user' => 'root',
    'db_pass' => '',

    // --- Sauvegarde automatique (cron_backup.php) ---
    // Générez une clé aléatoire, par exemple avec :
    //   php -r "echo bin2hex(random_bytes(24));"
    'cle_backup'       => '',
    'email_sauvegarde' => 'votre-email@exemple.com',
    'email_expediteur' => 'sauvegarde@votresite.com',

    // --- Divers ---
    'timezone' => 'Africa/Ouagadougou',
    'debug'    => false,
];
