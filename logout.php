<?php
// ============================================================
// logout.php — Déconnexion sécurisée
// ============================================================
// Pour déconnecter proprement :
//   1. Vider le tableau $_SESSION
//   2. Détruire le cookie de session
//   3. Détruire la session côté serveur
// Cette procédure est plus sécurisée qu'un simple session_destroy()
// ============================================================
require_once __DIR__ . '/config/config.php';

// 1. Vider toutes les variables de session
$_SESSION = [];

// 2. Supprimer le cookie de session côté client
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '',
        time() - 42000,  // Date dans le passé pour expirer le cookie
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Détruire la session côté serveur
session_destroy();

// Rediriger vers la page d'accueil
header("Location: " . BASE_URL . "/index.php");
exit();
