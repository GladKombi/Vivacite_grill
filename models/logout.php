<?php
/**
 * Déconnexion simplifiée
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toast.php';

// Ajouter le message dans la session actuelle
addToast('info', 'Vous avez été déconnecté avec succès. À bientôt !', 'Déconnexion');

// Récupérer les paramètres du cookie avant de détruire
$cookieParams = session_get_cookie_params();

// Détruire la session
$_SESSION = [];
session_destroy();

// Supprimer le cookie de session
setcookie(
    session_name(),
    '',
    time() - 42000,
    $cookieParams["path"],
    $cookieParams["domain"],
    $cookieParams["secure"],
    $cookieParams["httponly"]
);

// Redémarrer une session pour le toast
session_start();
require_once __DIR__ . '/../config/toast.php';
addToast('info', 'Vous avez été déconnecté avec succès. À bientôt !', 'Déconnexion');

// Redirection
header('Location: /vivacite_grill/index.php');
exit;