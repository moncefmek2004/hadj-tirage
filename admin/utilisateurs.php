<?php
// ============================================================
// admin/utilisateurs.php — Gestion des utilisateurs
// ============================================================
// Actions disponibles via GET ?action= :
//   - (liste)        : liste tous les users avec filtres
//   - valider        : active un compte en_attente
//   - bloquer        : bloque un compte actif
//   - debloquer      : réactive un compte bloqué
//   - supprimer      : soft-delete (statut = 'supprime')
//   - voir           : détail d'un utilisateur
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_admin();

$page_title = "Gestion des utilisateurs";
$db  = get_db();
$action = $_GET['action'] ?? 'liste';
$user_id_cible = (int)($_GET['id'] ?? 0);

// ============================================================
// TRAITEMENT DES ACTIONS (sécurité : vérifier l'existence du user)
// ============================================================
if (in_array($action, ['valider','bloquer','debloquer','supprimer']) && $user_id_cible > 0) {

    // Récupérer le user cible (jamais agir sur un admin !)
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id AND role = 'user'");
    $stmt->execute([':id' => $user_id_cible]);
    $user_cible = $stmt->fetch();

    if (!$user_cible) {
        set_flash('error', "Utilisateur introuvable ou non autorisé.");
        redirect(BASE_URL . '/admin/utilisateurs.php');
    }

    $map = [
        'valider'   => ['condition' => $user_cible['statut'] === 'en_attente', 'new_statut' => 'actif',     'notif_titre' => 'Compte activé',   'notif_msg' => 'Votre compte a été validé. Vous pouvez maintenant participer aux tirages.', 'flash' => 'Compte validé.', 'type' => 'succes'],
        'bloquer'   => ['condition' => $user_cible['statut'] === 'actif',      'new_statut' => 'bloque',    'notif_titre' => 'Compte bloqué',    'notif_msg' => 'Votre compte a été bloqué par l\'administration.',                         'flash' => 'Compte bloqué.', 'type' => 'alerte'],
        'debloquer' => ['condition' => $user_cible['statut'] === 'bloque',     'new_statut' => 'actif',     'notif_titre' => 'Compte réactivé',  'notif_msg' => 'Votre compte a été réactivé.',                                              'flash' => 'Compte débloqué.', 'type' => 'succes'],
        'supprimer' => ['condition' => true,                                   'new_statut' => 'supprime',  'notif_titre' => 'Compte supprimé',  'notif_msg' => 'Votre compte a été supprimé.',                                              'flash' => 'Compte supprimé.', 'type' => 'erreur'],
    ];

    $op = $map[$action];

    if ($op['condition']) {
        // Mettre à jour le statut
        $stmt = $db->prepare("UPDATE users SET statut = :statut WHERE id = :id");
        $stmt->execute([':statut' => $op['new_statut'], ':id' => $user_id_cible]);

        // Notifier l'utilisateur
        ajouter_notification($user_id_cible, $op['notif_titre'], $op['notif_msg'], $op['type']);
        set_flash('success', $op['flash']);
    } else {
        set_flash('error', "Action impossible pour ce statut.");
    }

    redirect(BASE_URL . '/admin/utilisateurs.php');
}

// ============================================================
// PAGE DE DÉTAIL D'UN UTILISATEUR
// ============================================================
if ($action === 'voir' && $user_id_cible > 0) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id AND role = 'user'");
    $stmt->execute([':id' => $user_id_cible]);
    $user_detail = $stmt->fetch();

    if (!$user_detail) {
        set_flash('error', "Utilisateur introuvable.");
        redirect(BASE_URL . '/admin/utilisateurs.php');
    }

    // Historique des participations
    $stmt = $db->prepare(
        "SELECT i.*, t.titre, t.date_tirage, t.statut AS tirage_statut,
                r.position AS position_gagnant
         FROM inscriptions i
         JOIN tirages t ON t.id = i.tirage_id
         LEFT JOIN resultats r ON r.tirage_id = i.tirage_id AND r.user_id = i.user_id
         WHERE i.user_id = :uid ORDER BY i.date_inscription DESC"
    );
    $stmt->execute([':uid' => $user_id_cible]);
    $historique = $stmt->fetchAll();
}

// ============================================================
// LISTE DES UTILISATEURS (avec filtres)
// ============================================================
$filtre_statut = $_GET['statut'] ?? '';
$filtre_search = trim($_GET['search'] ?? '');

$where  = "WHERE role = 'user'";
$params = [];

if ($filtre_statut) {
    $where .= " AND statut = :statut";
    $params[':statut'] = $filtre_statut;
}
if ($filtre_search) {
    $where .= " AND (nom LIKE :search OR prenom LIKE :search OR email LIKE :search)";
    $params[':search'] = '%' . $filtre_search . '%';
}

$stmt = $db->prepare("SELECT * FROM users $where ORDER BY created_at DESC");
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

    <div class="admin-content">

        <?php if ($action === 'voir' && isset($user_detail)): ?>
        <!-- ==================== DÉTAIL UTILISATEUR ==================== -->
        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2><?= sanitize($user_detail['prenom'] . ' ' . $user_detail['nom']) ?></h2>
                <a href="utilisateurs.php" class="btn btn-secondary btn-sm">Retour</a>
            </div>
            <div class="card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
                    <div>
                        <h3 style="color:var(--secondary);margin-bottom:16px;">Informations</h3>
                        <table style="width:100%">
                            <?php
                            $champs = [
                                'Email'          => $user_detail['email'],
                                'Téléphone'      => $user_detail['telephone'],
                                'Naissance'      => date('d/m/Y', strtotime($user_detail['date_naissance'])) . ' (' . calculer_age($user_detail['date_naissance']) . ' ans)',
                                'Nationalité'    => $user_detail['nationalite'],
                                'Statut'         => '<span class="status-badge status-'.$user_detail['statut'].'">'.ucfirst($user_detail['statut']).'</span>',
                                'Inscrit le'     => date('d/m/Y H:i', strtotime($user_detail['created_at'])),
                            ];
                            foreach ($champs as $l => $v): ?>
                            <tr style="border-bottom:1px solid var(--gray-100)">
                                <td style="padding:8px;font-weight:600;color:var(--gray-600);font-size:0.88rem;width:130px;"><?= $l ?></td>
                                <td style="padding:8px;"><?= sanitize($v) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                    <div>
                        <h3 style="color:var(--secondary);margin-bottom:16px;">Actions</h3>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php if ($user_detail['statut'] === 'en_attente'): ?>
                                <a href="?action=valider&id=<?= $user_detail['id'] ?>"
                                   class="btn btn-success"
                                   data-confirm="Valider ce compte ?">Valider le compte</a>
                            <?php endif; ?>
                            <?php if ($user_detail['statut'] === 'actif'): ?>
                                <a href="?action=bloquer&id=<?= $user_detail['id'] ?>"
                                   class="btn btn-danger"
                                   data-confirm="Bloquer ce compte ?">Bloquer le compte</a>
                            <?php endif; ?>
                            <?php if ($user_detail['statut'] === 'bloque'): ?>
                                <a href="?action=debloquer&id=<?= $user_detail['id'] ?>"
                                   class="btn btn-success"
                                   data-confirm="Débloquer ce compte ?">Débloquer</a>
                            <?php endif; ?>
                            <?php if ($user_detail['statut'] !== 'supprime'): ?>
                                <a href="?action=supprimer&id=<?= $user_detail['id'] ?>"
                                   class="btn btn-danger"
                                   data-confirm="Supprimer définitivement ce compte ? Cette action est irréversible.">Supprimer</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <h3 style="color:var(--secondary);margin-bottom:16px;">Historique des participations</h3>
                <?php if (empty($historique)): ?>
                    <p style="color:var(--gray-600);">Aucune participation.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr><th>Tirage</th><th>Date inscription</th><th>Entrées</th><th>Résultat</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historique as $h): ?>
                                <tr>
                                    <td><?= sanitize($h['titre']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($h['date_inscription'])) ?></td>
                                    <td><?= $h['nb_entrees'] ?></td>
                                    <td>
                                        <?php if ($h['tirage_statut'] === 'termine'): ?>
                                            <?php if ($h['position_gagnant']): ?>
                                                <span class="status-badge status-succes">#<?= $h['position_gagnant'] ?></span>
                                            <?php else: ?>
                                                <span class="status-badge status-en_attente">Non sélectionné</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="status-badge status-<?= $h['tirage_statut'] ?>"><?= ucfirst($h['tirage_statut']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php else: ?>
        <!-- ==================== LISTE DES UTILISATEURS ==================== -->
        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2>Gestion des utilisateurs</h2>
                <span class="status-badge status-en_attente">
                    <?= count(array_filter($utilisateurs, fn($u) => $u['statut'] === 'en_attente')) ?> en attente
                </span>
            </div>
            <div class="card-body">

                <!-- Filtres -->
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">
                    <input type="text" name="search" class="form-control" style="max-width:250px;"
                           placeholder="Rechercher nom, email..." value="<?= sanitize($filtre_search) ?>">
                    <select name="statut" class="form-control" style="max-width:180px;">
                        <option value="">Tous les statuts</option>
                        <option value="en_attente" <?= $filtre_statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                        <option value="actif"      <?= $filtre_statut === 'actif'      ? 'selected' : '' ?>>Actif</option>
                        <option value="bloque"     <?= $filtre_statut === 'bloque'     ? 'selected' : '' ?>>Bloqué</option>
                        <option value="supprime"   <?= $filtre_statut === 'supprime'   ? 'selected' : '' ?>>Supprimé</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                    <a href="utilisateurs.php" class="btn btn-outline btn-sm">Réinitialiser</a>
                </form>

                <?php if (empty($utilisateurs)): ?>
                    <div class="empty-state"><div class="empty-icon">!</div><h3>Aucun utilisateur trouvé</h3></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nom complet</th>
                                    <th>Email</th>
                                    <th>Âge</th>
                                    <th>Statut</th>
                                    <th>Inscrit le</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($utilisateurs as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td><strong><?= sanitize($u['prenom'] . ' ' . $u['nom']) ?></strong></td>
                                    <td><?= sanitize($u['email']) ?></td>
                                    <td><?= calculer_age($u['date_naissance']) ?> ans</td>
                                    <td><span class="status-badge status-<?= $u['statut'] ?>"><?= ucfirst($u['statut']) ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                    <td style="white-space:nowrap;">
                                        <a href="?action=voir&id=<?= $u['id'] ?>" class="btn btn-outline btn-sm">Voir</a>
                                        <?php if ($u['statut'] === 'en_attente'): ?>
                                            <a href="?action=valider&id=<?= $u['id'] ?>" class="btn btn-success btn-sm"
                                               data-confirm="Valider ce compte ?">Valider</a>
                                        <?php endif; ?>
                                        <?php if ($u['statut'] === 'actif'): ?>
                                            <a href="?action=bloquer&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm"
                                               data-confirm="Bloquer ce compte ?">Bloquer</a>
                                        <?php endif; ?>
                                        <?php if ($u['statut'] === 'bloque'): ?>
                                            <a href="?action=debloquer&id=<?= $u['id'] ?>" class="btn btn-success btn-sm"
                                               data-confirm="Débloquer ?">Débloquer</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p style="color:var(--gray-600);font-size:0.85rem;margin-top:12px;">
                        <?= count($utilisateurs) ?> utilisateur(s) affiché(s)
                    </p>
                <?php endif; ?>

            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
