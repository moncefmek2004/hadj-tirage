<?php
// ============================================================
// config/config.php - Configuration générale de l'application
// ============================================================

// Démarrage de session sécurisé
// On configure les paramètres AVANT session_start()
if (session_status() === PHP_SESSION_NONE) {
    // httponly = true : le cookie de session n'est pas accessible en JS (protection XSS)
    // samesite=Strict : protection CSRF de base
    session_set_cookie_params([
        'lifetime' => 3600,        // Session expire après 1h d'inactivité
        'path'     => '/',
        'secure'   => false,       // Mettre true si HTTPS en production
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// --- Constantes de l'application ---
define('APP_NAME',    'Tirage Hajj');
define('APP_VERSION', '1.0.0');
define('BASE_URL',    'http://localhost/hajj_tirage');  // À adapter

// --- Règles métier ---
define('AGE_MINIMUM',           18);   // Âge minimum pour s'inscrire
define('TIRAGES_EXCLUSION',      5);   // Nbre de tirages où un gagnant ne peut pas re-participer
define('SALT_ROUNDS',           12);   // Coût du hachage bcrypt (plus élevé = plus sécurisé)

// Inclure la connexion DB
require_once __DIR__ . '/database.php';

// ============================================================
// FONCTIONS UTILITAIRES GLOBALES
// ============================================================

/**
 * redirect($url) - Redirige vers une URL et arrête le script
 */
function redirect(string $url): void {
    header("Location: " . $url);
    exit();
}

/**
 * is_logged_in() - Vérifie si un utilisateur est connecté
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * is_admin() - Vérifie si l'utilisateur connecté est admin
 */
function is_admin(): bool {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * require_login() - Force la connexion ou redirige vers login
 */
function require_login(): void {
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = "Vous devez être connecté pour accéder à cette page.";
        redirect(BASE_URL . '/login.php');
    }
}

/**
 * require_admin() - Force le rôle admin
 */
function require_admin(): void {
    if (!is_admin()) {
        $_SESSION['flash_error'] = "Accès refusé.";
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * sanitize($input) - Nettoie une entrée utilisateur (protection XSS)
 * htmlspecialchars convertit < > " & en entités HTML inoffensives
 */
function sanitize(?string $input): string {
    return htmlspecialchars(trim($input ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * set_flash($type, $message) - Stocke un message temporaire en session
 * $type : 'success', 'error', 'info', 'warning'
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * get_flash($type) - Récupère et supprime un message flash
 */
function get_flash(string $type): string {
    $msg = $_SESSION['flash_' . $type] ?? '';
    unset($_SESSION['flash_' . $type]);
    return $msg;
}

/**
 * calculer_age($date_naissance) - Calcule l'âge exact en années
 */
function calculer_age(string $date_naissance): int {
    $naissance = new DateTime($date_naissance);
    $aujourd_hui = new DateTime();
    $age = $aujourd_hui->diff($naissance);
    return (int)$age->y;
}

/**
 * ajouter_notification($user_id, $titre, $message, $type)
 * Crée une notification en base de données pour un utilisateur
 */
function ajouter_notification(int $user_id, string $titre, string $message, string $type = 'info'): void {
    $db = get_db();
    $stmt = $db->prepare(
        "INSERT INTO notifications (user_id, titre, message, type)
        VALUES (:user_id, :titre, :message, :type)"
    );
    $stmt->execute([
        ':user_id' => $user_id,
        ':titre'   => $titre,
        ':message' => $message,
        ':type'    => $type
    ]);
}

/**
 * compter_notifications_non_lues($user_id)
 * Retourne le nombre de notifications non lues d'un utilisateur
 */
function compter_notifications_non_lues(int $user_id): int {
    $db = get_db();
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND est_lu = 0"
    );
    $stmt->execute([':uid' => $user_id]);
    return (int)$stmt->fetchColumn();
}

require_once __DIR__ . '/database.php';
