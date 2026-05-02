<?php
// ============================================================
// includes/header.php - En-tête HTML commun à toutes les pages
// ============================================================
// Ce fichier est inclus en haut de chaque page publique.
// Il génère le <head> et la barre de navigation.
// ============================================================

// Récupérer les messages flash (si existants)
$flash_success = get_flash('success');
$flash_error   = get_flash('error');
$flash_info    = get_flash('info');

// Nombre de notifications non lues (si connecté)
$nb_notifs = 0;
if (is_logged_in()) {
    $nb_notifs = compter_notifications_non_lues((int)$_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Plateforme officielle de tirage au sort pour le pèlerinage Hajj">
    <title><?= isset($page_title) ? sanitize($page_title) . ' — ' : '' ?><?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<!-- ==================== NAVIGATION ==================== -->
<header class="header">
    <nav class="navbar">
        <div class="nav-brand">
            <a href="<?= BASE_URL ?>/index.php" style="display: flex; align-items: center; gap: 10px;">
                <img src="<?= BASE_URL ?>/public/img/logo minstere.jpg" alt="Ministère" style="height: 40px; width: 40px; object-fit: cover; border-radius: 50%;">
                <span class="brand-text"><?= APP_NAME ?></span>
            </a>
        </div>

        <button class="nav-toggle" id="navToggle" aria-label="Menu">
            <span></span><span></span><span></span>
        </button>

        <ul class="nav-links" id="navLinks">
            <li><a href="<?= BASE_URL ?>/index.php"      class="nav-link">Accueil</a></li>
            <li><a href="<?= BASE_URL ?>/informations.php" class="nav-link">Informations</a></li>
            <li><a href="<?= BASE_URL ?>/resultats.php"  class="nav-link">Résultats</a></li>

            <?php if (is_logged_in()): ?>
                <li>
                    <a href="<?= BASE_URL ?>/dashboard.php" class="nav-link">
                        Mon Espace
                        <?php if ($nb_notifs > 0): ?>
                            <span class="badge"><?= $nb_notifs ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if (is_admin()): ?>
                    <li><a href="<?= BASE_URL ?>/admin/index.php" class="nav-link nav-admin">Administration</a></li>
                <?php endif; ?>
                <li><a href="<?= BASE_URL ?>/logout.php" class="nav-link nav-logout">Déconnexion</a></li>
            <?php else: ?>
                <li><a href="<?= BASE_URL ?>/login.php"    class="nav-link">Connexion</a></li>
                <li><a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-sm">S'inscrire</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<!-- ==================== MESSAGES FLASH ==================== -->
<!-- Les messages flash sont des notifications temporaires qui disparaissent après affichage -->
<div class="flash-container">
    <?php if ($flash_success): ?>
        <div class="flash flash-success"><?= sanitize($flash_success) ?></div>
    <?php endif; ?>
    <?php if ($flash_error): ?>
        <div class="flash flash-error"><?= sanitize($flash_error) ?></div>
    <?php endif; ?>
    <?php if ($flash_info): ?>
        <div class="flash flash-info"><?= sanitize($flash_info) ?></div>
    <?php endif; ?>
</div>

<main class="main-content">
