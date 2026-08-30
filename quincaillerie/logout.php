<?php
require_once __DIR__ . '/includes/auth.php';

// Vide la session ET supprime son cookie : session_destroy() seul laissait
// l'identifiant de session vivant dans le navigateur.
fermerSession();

header('Location: login.php');
exit;
