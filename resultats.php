<?php
// ============================================================
// resultats.php — Page publique des résultats
// ============================================================
// Affiche tous les tirages terminés et leurs gagnants.
// Accessible à tous (connecté ou non).
// ============================================================
require_once __DIR__ . '/config/config.php';

$page_title = "Résultats des Tirages";

$db = get_db();

// Récupérer tous les tirages terminés avec leurs gagnants
$stmt = $db->query(
    "SELECT t.*, COUNT(r.id) AS nb_gagnants_reels
     FROM tirages t
     LEFT JOIN resultats r ON r.tirage_id = t.id
     WHERE t.statut = 'termine'
     GROUP BY t.id
     ORDER BY t.date_tirage DESC"
);
$tirages = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="results-page">
    <h1 class="section-title" style="text-align:left;margin-bottom:8px;">Résultats des Tirages</h1>
    <p style="color:var(--gray-600);margin-bottom:36px;">
        Historique complet de tous les tirages effectués sur la plateforme.
    </p>

    <?php if (empty($tirages)): ?>
        <div class="empty-state">
            <div class="empty-icon">🕌</div>
            <h3>Aucun résultat disponible</h3>
            <p>Les résultats seront publiés après chaque tirage.</p>
        </div>

    <?php else: ?>
        <?php foreach ($tirages as $tirage): ?>
        <div class="tirage-card" id="tirage-<?= $tirage['id'] ?>">
            <div class="tirage-card-header">
                <div>
                    <h3><?= sanitize($tirage['titre']) ?></h3>
                    <p style="color:rgba(255,255,255,0.7);font-size:0.85rem;margin-top:4px;">
                        Tirage du <?= date('d/m/Y', strtotime($tirage['date_tirage'])) ?>
                        — <?= $tirage['nb_gagnants_reels'] ?> gagnant(s)
                    </p>
                </div>
                <span class="status-badge status-termine">Terminé</span>
            </div>

            <div class="winners-list">
                <?php
                // Récupérer les gagnants de ce tirage
                $stmt2 = $db->prepare(
                    "SELECT r.position, u.nom, u.prenom, u.nationalite
                     FROM resultats r
                     JOIN users u ON u.id = r.user_id
                     WHERE r.tirage_id = :tid
                     ORDER BY r.position ASC"
                );
                $stmt2->execute([':tid' => $tirage['id']]);
                $gagnants = $stmt2->fetchAll();

                if (empty($gagnants)): ?>
                    <p style="color:var(--gray-600);text-align:center;padding:20px;">Aucun résultat enregistré.</p>
                <?php else: ?>
                    <?php foreach ($gagnants as $g):
                        // Classe de médaille selon la position
                        $rank_class = '';
                        if ($g['position'] === 1) $rank_class = 'gold';
                        elseif ($g['position'] === 2) $rank_class = 'silver';
                        elseif ($g['position'] === 3) $rank_class = 'bronze';
                    ?>
                    <div class="winner-item">
                        <div class="winner-rank <?= $rank_class ?>"><?= $g['position'] ?></div>
                        <div class="winner-info">
                            <h4><?= sanitize($g['prenom']) ?> <?= sanitize($g['nom']) ?></h4>
                            <span><?= sanitize($g['nationalite']) ?></span>
                        </div>
                        <?php if ($g['position'] <= 3): ?>
                            <span style="margin-left:auto;font-size:1.5rem;">
                                <?= $g['position'] === 1 ? '🥇' : ($g['position'] === 2 ? '🥈' : '🥉') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
