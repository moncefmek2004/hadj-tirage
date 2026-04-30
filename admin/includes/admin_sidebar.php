<?php
// admin/includes/admin_sidebar.php
// Barre latérale commune à toutes les pages admin
$current_file = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="admin-sidebar-header">
        <div style="font-size:2rem;margin-bottom:8px;">⚙️</div>
        <h2>Administration</h2>
        <p style="color:rgba(255,255,255,0.6);font-size:0.8rem;margin-top:4px;">
            <?= sanitize($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?>
        </p>
    </div>
    <nav class="admin-nav">
        <a href="<?= BASE_URL ?>/admin/index.php"
           class="<?= $current_file === 'index.php' ? 'active' : '' ?>">
            📊 Tableau de bord
        </a>
        <a href="<?= BASE_URL ?>/admin/utilisateurs.php"
           class="<?= $current_file === 'utilisateurs.php' ? 'active' : '' ?>">
            👥 Utilisateurs
        </a>
        <a href="<?= BASE_URL ?>/admin/tirages.php"
           class="<?= $current_file === 'tirages.php' ? 'active' : '' ?>">
            🎯 Tirages
        </a>
        <a href="<?= BASE_URL ?>/admin/tirage_lancer.php"
           class="<?= $current_file === 'tirage_lancer.php' ? 'active' : '' ?>">
            ✦ Lancer un tirage
        </a>
        <a href="<?= BASE_URL ?>/admin/resultats.php"
           class="<?= $current_file === 'resultats.php' ? 'active' : '' ?>">
            🏆 Résultats
        </a>
        <a href="<?= BASE_URL ?>/dashboard.php" style="border-top:1px solid rgba(255,255,255,0.1);margin-top:8px;padding-top:16px;">
            👤 Mon profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" style="color:rgba(255,150,150,0.85);">
            🚪 Déconnexion
        </a>
    </nav>
</aside>
