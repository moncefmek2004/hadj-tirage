<?php
// ============================================================
// admin/tirages.php — Gestion des tirages (CRUD)
// ============================================================
// Actions : liste | creer | modifier | voir | changer_statut
// ============================================================
require_once __DIR__ . '/../includes/config/config.php';
require_admin();

$page_title = "Gestion des tirages";
$db     = get_db();
$action = $_GET['action'] ?? 'liste';
$tid    = (int)($_GET['id'] ?? 0);

// ============================================================
// CRÉATION / MODIFICATION D'UN TIRAGE
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['post_action'] ?? '';

    $titre              = trim($_POST['titre'] ?? '');
    $description        = trim($_POST['description'] ?? '');
    $nb_gagnants        = (int)($_POST['nb_gagnants'] ?? 1);
    $date_debut         = trim($_POST['date_debut_inscription'] ?? '');
    $date_fin           = trim($_POST['date_fin_inscription'] ?? '');
    $date_tirage        = trim($_POST['date_tirage'] ?? '');

    $errors = [];

    if (strlen($titre) < 3)  $errors[] = "Le titre doit contenir au moins 3 caractères.";
    if ($nb_gagnants < 1)    $errors[] = "Le nombre de gagnants doit être >= 1.";
    if (!$date_debut)        $errors[] = "Date de début obligatoire.";
    if (!$date_fin)          $errors[] = "Date de fin obligatoire.";
    if (!$date_tirage)       $errors[] = "Date du tirage obligatoire.";

    if (empty($errors)) {
        // Vérification logique des dates
        if (strtotime($date_fin) <= strtotime($date_debut)) {
            $errors[] = "La date de fin doit être après la date de début.";
        }
        if (strtotime($date_tirage) <= strtotime($date_fin)) {
            $errors[] = "La date du tirage doit être après la clôture des inscriptions.";
        }
    }

    if (empty($errors)) {
        if ($post_action === 'creer') {
            $stmt = $db->prepare(
                "INSERT INTO tirages (titre, description, annee, nb_gagnants,
                    date_debut_inscription, date_fin_inscription, date_tirage, statut, admin_id)
                VALUES (:titre, :desc, YEAR(:date_tirage), :nb, :deb, :fin, :tir, 'planifie', :admin)"
            );
            $stmt->execute([
    ':titre'      => $titre,
    ':desc'       => $description,
    ':date_tirage'=> $date_tirage,
    ':nb'         => $nb_gagnants,
    ':deb'        => $date_debut,
    ':fin'        => $date_fin,
    ':tir'        => $date_tirage,
    ':admin'      => (int)$_SESSION['user_id'],
]);
            set_flash('success', "Tirage créé avec succès !");
            redirect(BASE_URL . '/admin/tirages.php');

        } elseif ($post_action === 'modifier' && $tid > 0) {
            // Vérifier que le tirage est modifiable (pas encore terminé)
            $stmt = $db->prepare("SELECT statut FROM tirages WHERE id = :id");
            $stmt->execute([':id' => $tid]);
            $t = $stmt->fetch();

            if (!$t || $t['statut'] === 'termine') {
                set_flash('error', "Ce tirage ne peut plus être modifié.");
            } else {
                $stmt = $db->prepare(
                    "UPDATE tirages SET titre=:titre, description=:desc, nb_gagnants=:nb,
                     date_debut_inscription=:deb, date_fin_inscription=:fin, date_tirage=:tir
                     WHERE id=:id"
                );
                $stmt->execute([
                    ':titre' => $titre, ':desc' => $description, ':nb' => $nb_gagnants,
                    ':deb'   => $date_debut, ':fin' => $date_fin, ':tir' => $date_tirage,
                    ':id'    => $tid,
                ]);
                set_flash('success', "Tirage modifié.");
            }
            redirect(BASE_URL . '/admin/tirages.php');
        }
    } else {
        // Réafficher le formulaire avec les erreurs
        $form_errors = $errors;
        $old_post = $_POST;
    }
}

// ============================================================
// CHANGEMENT DE STATUT MANUEL (planifié → ouvert → clôturé)
// ============================================================
if ($action === 'changer_statut' && $tid > 0) {
    $stmt = $db->prepare("SELECT * FROM tirages WHERE id = :id");
    $stmt->execute([':id' => $tid]);
    $t = $stmt->fetch();

    if ($t) {
        $transitions = [
            'planifie' => 'ouvert',
            'ouvert'   => 'cloture',
            // 'cloture' → 'termine' se fait via tirage_lancer.php
        ];
        $nouveau_statut = $transitions[$t['statut']] ?? null;

        if ($nouveau_statut) {
            $db->prepare("UPDATE tirages SET statut=:s WHERE id=:id")
               ->execute([':s' => $nouveau_statut, ':id' => $tid]);
            set_flash('success', "Statut du tirage mis à jour : $nouveau_statut");
        } else {
            set_flash('error', "Transition de statut impossible.");
        }
    }
    redirect(BASE_URL . '/admin/tirages.php');
}

// Récupérer un tirage pour modification
$tirage_edit = null;
if (($action === 'modifier') && $tid > 0) {
    $stmt = $db->prepare("SELECT * FROM tirages WHERE id = :id");
    $stmt->execute([':id' => $tid]);
    $tirage_edit = $stmt->fetch();
}

// Liste des tirages
$tirages = $db->query(
    "SELECT t.*, COUNT(i.id) AS nb_inscrits,
            u.nom AS admin_nom, u.prenom AS admin_prenom
     FROM tirages t
     LEFT JOIN inscriptions i ON i.tirage_id = t.id AND i.statut='confirme'
     LEFT JOIN users u ON u.id = t.admin_id
     GROUP BY t.id ORDER BY t.created_at DESC"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

    <div class="admin-content">

        <?php if ($action === 'creer' || ($action === 'modifier' && $tirage_edit)): ?>
        <!-- ==================== FORMULAIRE TIRAGE ==================== -->
        <div class="card">
            <div class="card-header">
                <h2><?= $action === 'creer' ? '➕ Créer un tirage' : '✏️ Modifier le tirage' ?></h2>
            </div>
            <div class="card-body">

                <?php if (!empty($form_errors ?? [])): ?>
                    <div class="alert alert-danger">
                        <strong>Erreurs :</strong>
                        <ul style="margin-top:8px;padding-left:20px;">
                            <?php foreach ($form_errors as $e): ?>
                                <li><?= sanitize($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="tirageForm" method="POST">
                    <input type="hidden" name="post_action" value="<?= $action ?>">

                    <div class="form-group">
                        <label class="form-label">Titre du tirage <span class="required">*</span></label>
                        <input type="text" id="titre" name="titre" class="form-control"
                               value="<?= sanitize($old_post['titre'] ?? $tirage_edit['titre'] ?? '') ?>"
                               placeholder="Ex: Tirage Hajj 2025" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="Description du tirage..."><?= sanitize($old_post['description'] ?? $tirage_edit['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Nombre de gagnants (places) <span class="required">*</span></label>
                        <input type="number" id="nb_gagnants" name="nb_gagnants" class="form-control"
                               value="<?= (int)($old_post['nb_gagnants'] ?? $tirage_edit['nb_gagnants'] ?? 1) ?>"
                               min="1" max="10000" style="max-width:200px;">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Début des inscriptions <span class="required">*</span></label>
                            <input type="datetime-local" id="date_debut_inscription" name="date_debut_inscription"
                                   class="form-control"
                                   value="<?= sanitize($old_post['date_debut_inscription'] ?? (isset($tirage_edit) ? substr($tirage_edit['date_debut_inscription'],0,16) : '')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fin des inscriptions <span class="required">*</span></label>
                            <input type="datetime-local" id="date_fin_inscription" name="date_fin_inscription"
                                   class="form-control"
                                   value="<?= sanitize($old_post['date_fin_inscription'] ?? (isset($tirage_edit) ? substr($tirage_edit['date_fin_inscription'],0,16) : '')) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Date du tirage <span class="required">*</span></label>
                        <input type="datetime-local" id="date_tirage" name="date_tirage"
                               class="form-control" style="max-width:300px;"
                               value="<?= sanitize($old_post['date_tirage'] ?? (isset($tirage_edit) ? substr($tirage_edit['date_tirage'],0,16) : '')) ?>">
                        <span class="form-hint">Doit être après la clôture des inscriptions</span>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?= $action === 'creer' ? '➕ Créer le tirage' : '💾 Enregistrer' ?>
                        </button>
                        <a href="tirages.php" class="btn btn-outline">Annuler</a>
                    </div>
                </form>
            </div>
        </div>

        <?php else: ?>
        <!-- ==================== LISTE DES TIRAGES ==================== -->
        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h2>Gestion des tirages</h2>
                <a href="?action=creer" class="btn btn-primary btn-sm">➕ Nouveau tirage</a>
            </div>
            <div class="card-body">

                <?php if (empty($tirages)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🎯</div>
                        <h3>Aucun tirage créé</h3>
                        <a href="?action=creer" class="btn btn-primary mt-2">Créer le premier tirage</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Statut</th>
                                    <th>Inscrits / Places</th>
                                    <th>Inscription</th>
                                    <th>Tirage</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tirages as $t): ?>
                                <tr>
                                    <td><strong><?= sanitize($t['titre']) ?></strong></td>
                                    <td><span class="status-badge status-<?= $t['statut'] ?>"><?= ucfirst($t['statut']) ?></span></td>
                                    <td><?= $t['nb_inscrits'] ?> / <?= $t['nb_gagnants'] ?></td>
                                    <td style="font-size:0.82rem;">
                                        <?= date('d/m/Y', strtotime($t['date_debut_inscription'])) ?>
                                        →
                                        <?= date('d/m/Y', strtotime($t['date_fin_inscription'])) ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($t['date_tirage'])) ?></td>
                                    <td style="white-space:nowrap;">
                                        <?php if ($t['statut'] !== 'termine'): ?>
                                            <a href="?action=modifier&id=<?= $t['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
                                        <?php endif; ?>
                                        <?php if (in_array($t['statut'], ['planifie','ouvert'])): ?>
                                            <a href="?action=changer_statut&id=<?= $t['id'] ?>"
                                               class="btn btn-primary btn-sm"
                                               data-confirm="Changer le statut vers '<?= $t['statut'] === 'planifie' ? 'ouvert' : 'clôturé' ?>' ?">
                                                <?= $t['statut'] === 'planifie' ? '▶ Ouvrir' : '⏹ Clôturer' ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($t['statut'] === 'cloture'): ?>
                                            <a href="tirage_lancer.php?id=<?= $t['id'] ?>"
                                               class="btn btn-success btn-sm"
                                               data-confirm="Lancer le tirage maintenant ?">✦ Lancer</a>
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
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
