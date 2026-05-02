<?php
// ============================================================
// includes/footer.php - Pied de page commun
// ============================================================
?>
</main><!-- /.main-content -->

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <h3 class="footer-title" style="display: flex; align-items: center; gap: 10px;">
                    <img src="<?= BASE_URL ?>/public/img/logo minstere.jpg" alt="Ministère" style="height: 30px; width: 30px; object-fit: cover; border-radius: 50%;">
                    <?= APP_NAME ?>
                </h3>
                <p>Plateforme officielle de gestion du tirage au sort pour le pèlerinage Hajj.</p>
            </div>
            <div class="footer-col">
                <h4>Liens rapides</h4>
                <ul>
                    <li><a href="<?= BASE_URL ?>/index.php">Accueil</a></li>
                    <li><a href="<?= BASE_URL ?>/informations.php">Informations</a></li>
                    <li><a href="<?= BASE_URL ?>/resultats.php">Résultats</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php">S'inscrire</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Règles importantes</h4>
                <ul>
                    <li>Âge minimum : 18 ans</li>
                    <li>Tirage équitable et transparent</li>
                    <li>Un gagnant exclu pour 5 tirages</li>
                    <li>Chances croissantes si non sélectionné</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?> — Version <?= APP_VERSION ?></p>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/public/js/main.js?v=<?= time() ?>"></script>
</body>
</html>
