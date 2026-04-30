<?php
// ============================================================
// index.php — Page d'accueil
// ============================================================
require_once __DIR__ . '/config/config.php';

$page_title = "Accueil";

// Récupérer le tirage actuellement ouvert (s'il existe)
$db = get_db();
$stmt = $db->query(
    "SELECT * FROM tirages
     WHERE statut IN ('ouvert','cloture')
     ORDER BY date_tirage ASC
     LIMIT 1"
);
$tirage_actuel = $stmt->fetch();

// Récupérer les 3 derniers tirages terminés pour la section résultats
$stmt = $db->query(
    "SELECT t.*, COUNT(r.id) AS nb_gagnants_reels
     FROM tirages t
     LEFT JOIN resultats r ON r.tirage_id = t.id
     WHERE t.statut = 'termine'
     GROUP BY t.id
     ORDER BY t.date_tirage DESC
     LIMIT 3"
);
$derniers_tirages = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ==================== HERO SPLIT ==================== -->
<section class="hero-split">
    <div class="hero-split-content">
        <span class="hero-badge">☪ Plateforme Officielle</span>
        <h1 class="hero-split-title">
            Réalisez votre rêve de <span class="text-highlight">pèlerinage</span> au Hajj
        </h1>
        <p class="hero-split-subtitle">
            Processus transparent, équitable et sécurisé pour la sélection des pèlerins. 
            Chaque candidat a sa chance — les non-sélectionnés voient leurs chances augmenter.
        </p>
        <div class="hero-actions">
            <?php if (!is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg">
                    S'inscrire maintenant →
                </a>
                <a href="<?= BASE_URL ?>/informations.php" class="btn btn-outline btn-lg">
                    En savoir plus
                </a>
            <?php elseif ($tirage_actuel && $tirage_actuel['statut'] === 'ouvert'): ?>
                <a href="<?= BASE_URL ?>/dashboard.php?page=inscription" class="btn btn-primary btn-lg">
                    ✦ Participer au tirage
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/dashboard.php" class="btn btn-primary btn-lg">
                    Mon Espace →
                </a>
            <?php endif; ?>
        </div>
        <div class="hero-stats">
            <div class="hero-stat">
                <span class="hero-stat-number">100%</span>
                <span class="hero-stat-label">Transparent</span>
            </div>
            <div class="hero-stat">
                <span class="hero-stat-number">⚖️</span>
                <span class="hero-stat-label">Équitable</span>
            </div>
            <div class="hero-stat">
                <span class="hero-stat-number">🔒</span>
                <span class="hero-stat-label">Sécurisé</span>
            </div>
        </div>
    </div>
    <div class="hero-split-image">
        <img src="<?= BASE_URL ?>/public/img/arab-man-standing-on-white.webp" alt="Pèlerin Hajj">
        <div class="hero-image-badge">
            <span class="hero-image-badge-icon">🕌</span>
            <div>
                <strong>Tirage Hajj</strong>
                <span>Inscription ouverte</span>
            </div>
        </div>
    </div>
</section>

<!-- ==================== TIRAGE EN COURS ==================== -->
<?php if ($tirage_actuel): ?>
<section class="section">
    <div class="container">
        <div class="tirage-actuel">
            <h3><?= sanitize($tirage_actuel['titre']) ?></h3>
            <p>
                <?php if ($tirage_actuel['statut'] === 'ouvert'): ?>
                    🟢 Les inscriptions sont <strong>OUVERTES</strong> jusqu'au
                    <strong><?= date('d/m/Y', strtotime($tirage_actuel['date_fin_inscription'])) ?></strong>
                <?php else: ?>
                    🔔 Les inscriptions sont <strong>CLÔTURÉES</strong>. Le tirage aura lieu le
                    <strong><?= date('d/m/Y', strtotime($tirage_actuel['date_tirage'])) ?></strong>
                <?php endif; ?>
            </p>

            <?php
            $target_date = ($tirage_actuel['statut'] === 'ouvert')
                ? $tirage_actuel['date_fin_inscription']
                : $tirage_actuel['date_tirage'];
            ?>
            <div class="countdown" id="countdown" data-date="<?= $target_date ?>">
                <div class="countdown-unit">
                    <span class="countdown-number" id="cd-days">--</span>
                    <span class="countdown-label">Jours</span>
                </div>
                <div class="countdown-unit">
                    <span class="countdown-number" id="cd-hours">--</span>
                    <span class="countdown-label">Heures</span>
                </div>
                <div class="countdown-unit">
                    <span class="countdown-number" id="cd-minutes">--</span>
                    <span class="countdown-label">Minutes</span>
                </div>
                <div class="countdown-unit">
                    <span class="countdown-number" id="cd-seconds">--</span>
                    <span class="countdown-label">Secondes</span>
                </div>
            </div>

            <?php if ($tirage_actuel['statut'] === 'ouvert' && is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/dashboard.php?page=inscription" class="btn btn-primary btn-lg">
                    ✦ Participer — <?= $tirage_actuel['nb_gagnants'] ?> place(s) disponible(s)
                </a>
            <?php elseif (!is_logged_in()): ?>
                <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary">
                    Connectez-vous pour participer
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ==================== KAABA BANNER ==================== -->
<section class="kaaba-banner">
    <img src="<?= BASE_URL ?>/public/img/kaaba from sky.webp" alt="La Kaaba vue du ciel">
    <div class="kaaba-banner-overlay">
        <h2>Le pèlerinage est un devoir envers Allah</h2>
        <p>Rejoignez des milliers de candidats dans un processus de sélection juste et transparent</p>
    </div>
</section>

<!-- ==================== FONCTIONNALITÉS ==================== -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Comment ça fonctionne ?</h2>
        <p class="section-subtitle">Un processus simple, transparent et équitable pour tous les candidats.</p>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon-box">📝</div>
                <h3>1. Inscrivez-vous</h3>
                <p>Créez votre compte, faites valider votre profil par l'administration, puis inscrivez-vous au tirage lorsqu'il est ouvert.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box">⚖️</div>
                <h3>2. Tirage équitable</h3>
                <p>Chaque non-sélectionné gagne des entrées supplémentaires aux tirages suivants. Vos chances augmentent à chaque fois.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box">🏆</div>
                <h3>3. Résultats transparents</h3>
                <p>Les résultats sont publiés immédiatement après le tirage. Tous les gagnants sont notifiés automatiquement.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon-box">🔒</div>
                <h3>4. Processus sécurisé</h3>
                <p>Vérification d'identité, âge minimum de 18 ans, et exclusion des gagnants récents pour plus d'équité.</p>
            </div>
        </div>
    </div>
</section>

<!-- ==================== VERTICAL KAABA IMAGE + RÈGLES ==================== -->
<section class="section">
    <div class="container">
        <div class="split-section">
            <div class="split-image">
                <img src="<?= BASE_URL ?>/public/img/vertical.jpg" alt="La Kaaba">
            </div>
            <div class="split-content">
                <span class="section-badge">Règles du tirage</span>
                <h2 class="split-title">Un système juste pour tous</h2>
                <div class="rules-list">
                    <div class="rule-item">
                        <div class="rule-icon">👤</div>
                        <div>
                            <strong>Conditions de participation</strong>
                            <p>Avoir au minimum 18 ans, compte validé par l'administration, et inscription dans la période ouverte.</p>
                        </div>
                    </div>
                    <div class="rule-item">
                        <div class="rule-icon">⏳</div>
                        <div>
                            <strong>Exclusion temporaire</strong>
                            <p>Un gagnant ne peut pas participer aux 5 prochains tirages, pour laisser la chance à tous.</p>
                        </div>
                    </div>
                    <div class="rule-item">
                        <div class="rule-icon">📈</div>
                        <div>
                            <strong>Chances croissantes</strong>
                            <p>Chaque tirage où vous n'êtes pas sélectionné vous donne une entrée supplémentaire.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==================== DERNIERS RÉSULTATS ==================== -->
<?php if (!empty($derniers_tirages)): ?>
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Derniers Résultats</h2>
        <p class="section-subtitle">Consultez les résultats des tirages précédents.</p>

        <div class="features-grid">
            <?php foreach ($derniers_tirages as $t): ?>
            <div class="feature-card">
                <div class="feature-icon-box">🕌</div>
                <h3><?= sanitize($t['titre']) ?></h3>
                <p>
                    Tirage du <?= date('d/m/Y', strtotime($t['date_tirage'])) ?><br>
                    <strong><?= $t['nb_gagnants_reels'] ?></strong> gagnant(s) sélectionné(s)
                </p>
                <div class="mt-2">
                    <a href="<?= BASE_URL ?>/resultats.php#tirage-<?= $t['id'] ?>" class="btn btn-outline btn-sm">
                        Voir les résultats →
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>/resultats.php" class="btn btn-outline">
                Voir tous les résultats →
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ==================== CTA FINAL ==================== -->
<?php if (!is_logged_in()): ?>
<section class="cta-section">
    <div class="container">
        <h2>Prêt à tenter votre chance ?</h2>
        <p>Inscrivez-vous dès maintenant et participez au prochain tirage pour le Hajj</p>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg">
            Créer mon compte →
        </a>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
