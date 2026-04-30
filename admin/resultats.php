<?php
// ============================================================
// admin/resultats.php — Vue admin des résultats
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_admin();

$page_title = "Résultats des tirages";
$db = get_db();

// Tous les tirages terminés avec leurs résultats
$tirages = $db->query(
    "SELECT t.*, COUNT(r.id) AS nb_gagnants_reels
     FROM tirages t
     LEFT JOIN resultats r ON r.tirage_id = t.id
     WHERE t.statut = 'termine'
     GROUP BY t.id ORDER BY t.date_tirage DESC"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

    <div class="admin-content">
        <div class="card">
            <div class="card-header"><h2>🏆 Résultats de tous les tirages</h2></div>
            <div class="card-body">

                <?php if (empty($tirages)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🏆</div>
                        <h3>Aucun tirage effectué</h3>
                    </div>
                <?php else: ?>
                    <?php foreach ($tirages as $t): ?>
                    <div style="margin-bottom:32px;border:1px solid var(--gray-100);border-radius:var(--radius);overflow:hidden;">
                        <div style="background:var(--secondary);color:white;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid var(--primary);">
                            <div>
                                <strong style="font-family:var(--font);font-size:1.15rem;color:var(--primary-clair);"><?= sanitize($t['titre']) ?></strong>
                                <p style="font-size:0.82rem;opacity:0.7;margin-top:4px;">
                                    Effectué le <?= date('d/m/Y à H:i', strtotime($t['date_tirage'])) ?>
                                    — <?= $t['nb_gagnants_reels'] ?> / <?= $t['nb_gagnants'] ?> places attribuées
                                </p>
                            </div>
                            <a href="<?= BASE_URL ?>/resultats.php#tirage-<?= $t['id'] ?>"
                               class="btn btn-secondary btn-sm" target="_blank">
                                Vue publique
                            </a>
                        </div>

                        <div style="padding:20px;">
                            <?php
                            $stmt = $db->prepare(
                                "SELECT r.position, u.nom, u.prenom, u.email, u.telephone, u.nationalite
                                 FROM resultats r JOIN users u ON u.id = r.user_id
                                 WHERE r.tirage_id = :tid ORDER BY r.position"
                            );
                            $stmt->execute([':tid' => $t['id']]);
                            $gagnants = $stmt->fetchAll();
                            ?>

                            <?php if (empty($gagnants)): ?>
                                <p style="color:var(--gray-600);">Aucun résultat enregistré.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Position</th>
                                                <th>Nom complet</th>
                                                <th>Email</th>
                                                <th>Téléphone</th>
                                                <th>Nationalité</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($gagnants as $g): ?>
                                            <tr>
                                                <td>
                                                    <strong style="color:var(--primary-fonce);">
                                                        <?= $g['position'] == 1 ? '🥇' : ($g['position'] == 2 ? '🥈' : ($g['position'] == 3 ? '🥉' : '#')) ?>
                                                        <?= $g['position'] ?>
                                                    </strong>
                                                </td>
                                                <td><?= sanitize($g['prenom'] . ' ' . $g['nom']) ?></td>
                                                <td><?= sanitize($g['email']) ?></td>
                                                <td><?= sanitize($g['telephone']) ?></td>
                                                <td><?= sanitize($g['nationalite']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <!-- Statistiques du tirage -->
                            <?php
                            $stmt2 = $db->prepare(
                                "SELECT COUNT(*) AS nb_participants, SUM(nb_entrees) AS total_entrees
                                 FROM inscriptions WHERE tirage_id = :tid AND statut = 'confirme'"
                            );
                            $stmt2->execute([':tid' => $t['id']]);
                            $stats_t = $stmt2->fetch();
                            ?>
                            <p style="font-size:0.82rem;color:var(--gray-600);margin-top:12px;">
                                📊 <?= $stats_t['nb_participants'] ?> participants —
                                <?= $stats_t['total_entrees'] ?> entrées totales dans l'urne —
                                Taux de sélection :
                                <?= $stats_t['nb_participants'] > 0
                                    ? round($t['nb_gagnants_reels'] / $stats_t['nb_participants'] * 100, 1)
                                    : 0 ?>%
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
