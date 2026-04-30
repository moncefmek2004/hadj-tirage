<?php
// ============================================================
// admin/index.php — Tableau de bord administrateur
// ============================================================
require_once __DIR__ . '/../includes/config/config.php';
require_admin();

$page_title = "Administration";
$db = get_db();

// --- Statistiques globales ---
$stats = [];

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role='user'");
$stats['total_users'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role='user' AND statut='en_attente'");
$stats['en_attente'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role='user' AND statut='actif'");
$stats['actifs'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM tirages");
$stats['total_tirages'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM tirages WHERE statut='ouvert'");
$stats['tirages_ouverts'] = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM inscriptions WHERE statut='confirme'");
$stats['total_inscriptions'] = $stmt->fetchColumn();

// 5 derniers utilisateurs inscrits
$derniers_users = $db->query(
    "SELECT id, nom, prenom, email, statut, created_at FROM users
    WHERE role='user' ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

// Tirages en cours
$tirages_actifs = $db->query(
    "SELECT t.*, COUNT(i.id) AS nb_inscrits
    FROM tirages t
    LEFT JOIN inscriptions i ON i.tirage_id = t.id AND i.statut='confirme'
    WHERE t.statut IN ('ouvert','cloture','planifie')
    GROUP BY t.id ORDER BY t.date_tirage ASC"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

    <div class="admin-content">

        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2>Tableau de bord</h2>
                <span style="color:rgba(255,255,255,0.6);font-size:0.85rem;">
                    <?= date('d/m/Y H:i') ?>
                </span>
            </div>
            <div class="card-body">

                <!-- Stats cards -->
                <div class="stats-grid" style="margin-bottom:32px;">
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total_users'] ?></div>
                        <div class="stat-label">Utilisateurs</div>
                    </div>
                    <div class="stat-card" style="border-color:var(--warning);">
                        <div class="stat-number" style="color:var(--warning);"><?= $stats['en_attente'] ?></div>
                        <div class="stat-label">En attente</div>
                    </div>
                    <div class="stat-card" style="border-color:var(--success);">
                        <div class="stat-number" style="color:var(--success);"><?= $stats['actifs'] ?></div>
                        <div class="stat-label">Comptes actifs</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $stats['total_tirages'] ?></div>
                        <div class="stat-label">Tirages</div>
                    </div>
                    <div class="stat-card" style="border-color:var(--info);">
                        <div class="stat-number" style="color:var(--info);"><?= $stats['total_inscriptions'] ?></div>
                        <div class="stat-label">Inscriptions</div>
                    </div>
                </div>

                <!-- Tirages en cours -->
                <?php if (!empty($tirages_actifs)): ?>
                <h3 style="color:var(--secondary);margin-bottom:16px;font-weight:600;">
                    Tirages en cours
                </h3>
                <div class="table-responsive" style="margin-bottom:32px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Statut</th>
                                <th>Inscrits</th>
                                <th>Date tirage</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tirages_actifs as $t): ?>
                            <tr>
                                <td><strong><?= sanitize($t['titre']) ?></strong></td>
                                <td><span class="status-badge status-<?= $t['statut'] ?>"><?= ucfirst($t['statut']) ?></span></td>
                                <td><?= $t['nb_inscrits'] ?> / <?= $t['nb_gagnants'] ?> places</td>
                                <td><?= date('d/m/Y', strtotime($t['date_tirage'])) ?></td>
                                <td>
                                    <a href="tirages.php?action=voir&id=<?= $t['id'] ?>" class="btn btn-outline btn-sm">Voir</a>
                                    <?php if ($t['statut'] === 'cloture'): ?>
                                        <a href="tirage_lancer.php?id=<?= $t['id'] ?>"
                                            class="btn btn-primary btn-sm"
                                            data-confirm="Lancer le tirage maintenant ? Cette action est irréversible.">
                                            ✦ Lancer
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <!-- Derniers utilisateurs -->
                <h3 style="color:var(--secondary);margin-bottom:16px;font-weight:600;">
                    Dernières inscriptions
                </h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Statut</th>
                                <th>Inscrit le</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($derniers_users as $u): ?>
                            <tr>
                                <td><?= sanitize($u['prenom'] . ' ' . $u['nom']) ?></td>
                                <td><?= sanitize($u['email']) ?></td>
                                <td><span class="status-badge status-<?= $u['statut'] ?>"><?= ucfirst($u['statut']) ?></span></td>
                                <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <a href="utilisateurs.php?action=voir&id=<?= $u['id'] ?>" class="btn btn-outline btn-sm">Gérer</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align:right;margin-top:16px;">
                    <a href="utilisateurs.php" class="btn btn-outline btn-sm">Voir tous les utilisateurs →</a>
                </div>

            </div>
        </div>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
