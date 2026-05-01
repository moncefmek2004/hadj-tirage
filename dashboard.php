<?php
// ============================================================
// dashboard.php — Espace utilisateur
// ============================================================
// Pages disponibles via ?page= :
//   - profil       (par défaut) : voir/modifier son profil
//   - inscription  : s'inscrire au tirage actuel
//   - notifications: voir ses notifications
//   - historique   : historique des participations
// ============================================================
require_once __DIR__ . '/config/config.php';

// Protection : uniquement pour les utilisateurs connectés
require_login();

$page_title  = "Mon Espace";
$user_id     = (int)$_SESSION['user_id'];
$current_page = $_GET['page'] ?? 'profil';

// Récupérer les informations complètes de l'utilisateur
$db   = get_db();
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id AND statut = 'actif'");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

// Si l'utilisateur n'est plus actif, déconnecter
if (!$user) {
    session_destroy();
    redirect(BASE_URL . '/login.php');
}

// ============================================================
// TRAITEMENT : INSCRIPTION AU TIRAGE
// ============================================================
if ($current_page === 'inscription' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $tirage_id = (int)($_POST['tirage_id'] ?? 0);

    // Vérifier que le tirage existe et est ouvert
    $stmt = $db->prepare(
        "SELECT * FROM tirages
         WHERE id = :id AND statut = 'ouvert'
         AND NOW() BETWEEN date_debut_inscription AND date_fin_inscription"
    );
    $stmt->execute([':id' => $tirage_id]);
    $tirage = $stmt->fetch();

    if (!$tirage) {
        set_flash('error', "Ce tirage n'existe pas ou les inscriptions sont fermées.");
    } else {
        // Vérifier que l'utilisateur n'est pas déjà inscrit
        $stmt = $db->prepare(
            "SELECT id FROM inscriptions WHERE user_id = :uid AND tirage_id = :tid"
        );
        $stmt->execute([':uid' => $user_id, ':tid' => $tirage_id]);
        if ($stmt->fetch()) {
            set_flash('error', "Vous êtes déjà inscrit à ce tirage.");
        } else {
            // Vérifier l'exclusion : gagnant des 5 derniers tirages ?
            $stmt = $db->prepare("
                    SELECT COUNT(*) FROM resultats r
                    JOIN (
                        SELECT id FROM tirages WHERE statut = 'termine'
                        ORDER BY date_tirage DESC LIMIT " . TIRAGES_EXCLUSION . "
                    ) dernier ON dernier.id = r.tirage_id
                    WHERE r.user_id = :uid
            ");
            // Note : PDO ne supporte pas les limites bindées directement dans sous-requête.
            // On utilise une approche alternative :
            $nb_excl = TIRAGES_EXCLUSION;
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM resultats r
                JOIN (
                    SELECT id FROM tirages WHERE statut = 'termine'
                    ORDER BY date_tirage DESC LIMIT $nb_excl
                ) dernier ON dernier.id = r.tirage_id
                WHERE r.user_id = :uid"
            );
            $stmt->execute([':uid' => $user_id]);
            $est_gagnant_recent = (int)$stmt->fetchColumn() > 0;

            if ($est_gagnant_recent) {
                set_flash('error', "Vous êtes un gagnant récent. Vous ne pouvez pas participer aux " . TIRAGES_EXCLUSION . " prochains tirages.");
            } else {
                // Calculer le nombre d'entrées (avantage non-gagnants)
                // Règle : nb_entrees = 1 + (nombre de tirages perdus consécutifs)
                $stmt = $db->prepare(
                    "SELECT COUNT(*) FROM inscriptions i
                    LEFT JOIN resultats r ON r.tirage_id = i.tirage_id AND r.user_id = i.user_id
                    WHERE i.user_id = :uid AND r.id IS NULL AND i.statut = 'confirme'"
                );
                $stmt->execute([':uid' => $user_id]);
                $nb_perdus   = (int)$stmt->fetchColumn();
                $nb_entrees  = 1 + $nb_perdus; // 1 entrée de base + bonus

                // Inscrire l'utilisateur au tirage
                $stmt = $db->prepare(
                    "INSERT INTO inscriptions (user_id, tirage_id, nb_entrees, statut)
                    VALUES (:uid, :tid, :nb, 'confirme')"
                );
                $stmt->execute([':uid' => $user_id, ':tid' => $tirage_id, ':nb' => $nb_entrees]);

                // Notification de confirmation
                ajouter_notification(
                    $user_id,
                    "Inscription confirmée — " . $tirage['titre'],
                    "Votre inscription au tirage \"" . $tirage['titre'] . "\" a été enregistrée avec " . $nb_entrees . " entrée(s). Date du tirage : " . date('d/m/Y', strtotime($tirage['date_tirage'])) . ".",
                    'succes'
                );

                set_flash('success', "Inscription réussie avec $nb_entrees entrée(s) ! Bonne chance !");
                redirect(BASE_URL . '/dashboard.php?page=historique');
            }
        }
    }
}

// ============================================================
// TRAITEMENT : MODIFICATION DU PROFIL
// ============================================================
$form_errors = [];
if ($current_page === 'modifier_profil' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $telephone      = trim($_POST['telephone'] ?? '');
    $adresse        = trim($_POST['adresse'] ?? '');
    
    // Validation téléphone
    $tel_clean = preg_replace('/[\s\-\(\)]/', '', $telephone);
    if (!preg_match('/^(\+213|0)[0-9]{8,9}$/', $tel_clean)) {
        $form_errors[] = "Numéro de téléphone invalide.";
    }

    if (empty($form_errors)) {
        $stmt = $db->prepare("UPDATE users SET telephone = :tel, adresse = :adr WHERE id = :id");
        if ($stmt->execute([':tel' => $telephone, ':adr' => $adresse, ':id' => $user_id])) {
            set_flash('success', 'Votre profil a été mis à jour avec succès.');
            // Update local user array so changes reflect immediately
            $user['telephone'] = $telephone;
            $user['adresse'] = $adresse;
            redirect(BASE_URL . '/dashboard.php?page=profil');
        } else {
            $form_errors[] = "Erreur lors de la mise à jour.";
        }
    }
}

// ============================================================
// RÉCUPÉRER LES DONNÉES SELON LA PAGE
// ============================================================

// Tirage actuel (pour la page inscription)
$tirage_actuel = null;
if ($current_page === 'inscription') {
    $stmt = $db->prepare(
        "SELECT * FROM tirages
         WHERE statut = 'ouvert'
         AND NOW() BETWEEN date_debut_inscription AND date_fin_inscription
         LIMIT 1"
    );
    $stmt->execute();
    $tirage_actuel = $stmt->fetch();
}

// Historique des participations
$inscriptions = [];
if ($current_page === 'historique') {
    $stmt = $db->prepare(
        "SELECT i.*, t.titre, t.date_tirage, t.statut AS tirage_statut,
                r.position AS position_gagnant
         FROM inscriptions i
         JOIN tirages t ON t.id = i.tirage_id
         LEFT JOIN resultats r ON r.tirage_id = i.tirage_id AND r.user_id = i.user_id
         WHERE i.user_id = :uid
         ORDER BY i.date_inscription DESC"
    );
    $stmt->execute([':uid' => $user_id]);
    $inscriptions = $stmt->fetchAll();
}

// Notifications
$notifications = [];
if ($current_page === 'notifications') {
    $stmt = $db->prepare(
        "SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC"
    );
    $stmt->execute([':uid' => $user_id]);
    $notifications = $stmt->fetchAll();

    // Marquer toutes comme lues
    $db->prepare("UPDATE notifications SET est_lu = 1 WHERE user_id = :uid")->execute([':uid' => $user_id]);
}

// Statistiques rapides (toujours chargées pour la sidebar)
$stmt = $db->prepare(
    "SELECT
        COUNT(DISTINCT i.id)   AS nb_participations,
        COUNT(DISTINCT r.id)   AS nb_victoires,
        COALESCE(MAX(i.nb_entrees), 1) AS entrees_actuelles
     FROM users u
     LEFT JOIN inscriptions i ON i.user_id = u.id AND i.statut = 'confirme'
     LEFT JOIN resultats r     ON r.user_id = u.id
     WHERE u.id = :uid"
);
$stmt->execute([':uid' => $user_id]);
$stats = $stmt->fetch();

// Vérifier si déjà inscrit au tirage actuel (si applicable)
$deja_inscrit = false;
if ($tirage_actuel) {
    $stmt = $db->prepare("SELECT id FROM inscriptions WHERE user_id = :uid AND tirage_id = :tid");
    $stmt->execute([':uid' => $user_id, ':tid' => $tirage_actuel['id']]);
    $deja_inscrit = (bool)$stmt->fetch();
}

include __DIR__ . '/includes/header.php';

// Initiales pour l'avatar
$initiales = strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1));
?>

<div class="dashboard-layout">
    <!-- ==================== SIDEBAR ==================== -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-avatar"><?= $initiales ?></div>
            <div class="sidebar-name"><?= sanitize($user['prenom']) ?> <?= sanitize($user['nom']) ?></div>
            <div class="sidebar-email"><?= sanitize($user['email']) ?></div>
        </div>

        <nav class="sidebar-nav">
            <a href="?page=profil" class="<?= $current_page === 'profil' ? 'active' : '' ?>">
                👤 Mon Profil
            </a>
            <a href="?page=inscription" class="<?= $current_page === 'inscription' ? 'active' : '' ?>">
                📝 Participer au tirage
            </a>
            <a href="?page=historique" class="<?= $current_page === 'historique' ? 'active' : '' ?>">
                📋 Mes participations
            </a>
            <a href="?page=notifications" class="<?= $current_page === 'notifications' ? 'active' : '' ?>">
                🔔 Notifications
                <?php
                $nb_non_lues = compter_notifications_non_lues($user_id);
                if ($nb_non_lues > 0): ?>
                    <span class="badge"><?= $nb_non_lues ?></span>
                <?php endif; ?>
            </a>
        </nav>
    </aside>

    <!-- ==================== CONTENU PRINCIPAL ==================== -->
    <div class="dashboard-content">

        <!-- Stats rapides (toujours visibles) -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['nb_participations'] ?></div>
                <div class="stat-label">Participations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['nb_victoires'] ?></div>
                <div class="stat-label">Victoires</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['entrees_actuelles'] ?></div>
                <div class="stat-label">Entrées actuelles</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $nb_non_lues ?? 0 ?></div>
                <div class="stat-label">Notifications</div>
            </div>
        </div>

        <?php
        // ==================== PAGE : PROFIL ====================
        if ($current_page === 'profil'): ?>

        <div class="card">
            <div class="card-header"><h2>Mon Profil</h2></div>
            <div class="card-body">
                <table style="width:100%;border-collapse:collapse;">
                    <?php
                    $champs = [
                        'Nom complet'     => $user['prenom'] . ' ' . $user['nom'],
                        'Email'           => $user['email'],
                        'Téléphone'       => $user['telephone'],
                        'Date naissance'  => date('d/m/Y', strtotime($user['date_naissance'])) . ' (' . calculer_age($user['date_naissance']) . ' ans)',
                        'Nationalité'     => $user['nationalite'],
                        'Adresse'         => $user['adresse'] ?: '—',
                        'Statut compte'   => '<span class="status-badge status-' . $user['statut'] . '">' . ucfirst($user['statut']) . '</span>',
                        'Membre depuis'   => date('d/m/Y', strtotime($user['created_at'])),
                    ];
                    foreach ($champs as $label => $val): ?>
                    <tr style="border-bottom:1px solid var(--gray-100);">
                        <td style="padding:12px;font-weight:600;color:var(--gray-800);width:180px;"><?= $label ?></td>
                        <td style="padding:12px;"><?= $label === 'Statut compte' ? $val : sanitize($val) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <div style="margin-top: 24px; text-align: right;">
                    <a href="?page=modifier_profil" class="btn btn-outline">✏️ Modifier mon profil</a>
                </div>
            </div>
        </div>

        <?php
        // ==================== PAGE : MODIFIER PROFIL ====================
        elseif ($current_page === 'modifier_profil'): ?>

        <div class="card">
            <div class="card-header"><h2>Modifier mon Profil</h2></div>
            <div class="card-body">
                <?php if (!empty($form_errors)): ?>
                    <div class="alert alert-danger">
                        <strong>Erreurs :</strong>
                        <ul style="margin-top:8px;padding-left:20px;">
                            <?php foreach ($form_errors as $e): ?>
                                <li><?= sanitize($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="?page=modifier_profil">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="nom">Nom</label>
                            <input type="text" id="nom" class="form-control" value="<?= sanitize($user['nom']) ?>" disabled>
                            <span class="form-hint">Contactez l'administration pour modifier votre nom.</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="prenom">Prénom</label>
                            <input type="text" id="prenom" class="form-control" value="<?= sanitize($user['prenom']) ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Adresse email</label>
                        <input type="email" id="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="telephone">Téléphone <span class="required">*</span></label>
                            <input type="tel" id="telephone" name="telephone" class="form-control" value="<?= sanitize($_POST['telephone'] ?? $user['telephone']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="nationalite">Nationalité</label>
                            <input type="text" id="nationalite" class="form-control" value="<?= sanitize($user['nationalite']) ?>" disabled>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="adresse">Adresse complète</label>
                        <textarea id="adresse" name="adresse" class="form-control" rows="3"><?= sanitize($_POST['adresse'] ?? $user['adresse']) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">💾 Enregistrer les modifications</button>
                        <a href="?page=profil" class="btn btn-outline">Annuler</a>
                    </div>
                </form>
            </div>
        </div>

        <?php
        // ==================== PAGE : INSCRIPTION ====================
        elseif ($current_page === 'inscription'): ?>

        <div class="card">
            <div class="card-header"><h2>Participer au Tirage</h2></div>
            <div class="card-body">

                <?php if ($tirage_actuel): ?>

                    <div class="tirage-actuel" style="margin-bottom:24px;">
                        <h3><?= sanitize($tirage_actuel['titre']) ?></h3>
                        <p>
                            Clôture des inscriptions : <strong><?= date('d/m/Y à H:i', strtotime($tirage_actuel['date_fin_inscription'])) ?></strong><br>
                            Date du tirage : <strong><?= date('d/m/Y', strtotime($tirage_actuel['date_tirage'])) ?></strong><br>
                            Nombre de places : <strong><?= $tirage_actuel['nb_gagnants'] ?></strong>
                        </p>
                    </div>

                    <?php if ($deja_inscrit): ?>
                        <div class="alert alert-success">
                            ✅ Vous êtes déjà inscrit à ce tirage avec
                            <strong>
                                <?php
                                $stmt = $db->prepare("SELECT nb_entrees FROM inscriptions WHERE user_id = :uid AND tirage_id = :tid");
                                $stmt->execute([':uid' => $user_id, ':tid' => $tirage_actuel['id']]);
                                echo $stmt->fetchColumn();
                                ?>
                            </strong> entrée(s).
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Vos entrées pour ce tirage :
                            <strong><?= 1 + (int)$stats['nb_participations'] - (int)$stats['nb_victoires'] ?></strong>
                            <br><small>Chaque tirage perdu vous donne une entrée supplémentaire pour améliorer vos chances.</small>
                        </div>

                        <form method="POST" action="?page=inscription">
                            <input type="hidden" name="tirage_id" value="<?= $tirage_actuel['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-lg"
                                    onclick="return confirm('Confirmer votre inscription au tirage ?')">
                                ✦ Confirmer mon inscription
                            </button>
                        </form>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">🕌</div>
                        <h3>Aucun tirage en cours</h3>
                        <p>Les inscriptions ne sont pas ouvertes pour le moment. Revenez plus tard.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <?php
        // ==================== PAGE : HISTORIQUE ====================
        elseif ($current_page === 'historique'): ?>

        <div class="card">
            <div class="card-header"><h2>Mes Participations</h2></div>
            <div class="card-body">
                <?php if (empty($inscriptions)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <h3>Aucune participation</h3>
                        <p>Vous n'avez pas encore participé à un tirage.</p>
                        <a href="?page=inscription" class="btn btn-primary mt-2">Participer maintenant</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tirage</th>
                                    <th>Date d'inscription</th>
                                    <th>Entrées</th>
                                    <th>Résultat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inscriptions as $ins): ?>
                                <tr>
                                    <td><?= sanitize($ins['titre']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($ins['date_inscription'])) ?></td>
                                    <td><strong><?= $ins['nb_entrees'] ?></strong></td>
                                    <td>
                                        <?php if ($ins['tirage_statut'] === 'termine'): ?>
                                            <?php if ($ins['position_gagnant']): ?>
                                                <span class="status-badge status-succes">🏆 Gagnant #<?= $ins['position_gagnant'] ?></span>
                                            <?php else: ?>
                                                <span class="status-badge status-en_attente">Non sélectionné</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="status-badge status-<?= $ins['tirage_statut'] ?>"><?= ucfirst($ins['tirage_statut']) ?></span>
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

        <?php
        // ==================== PAGE : NOTIFICATIONS ====================
        elseif ($current_page === 'notifications'): ?>

        <div class="card">
            <div class="card-header"><h2>Mes Notifications</h2></div>
            <div class="card-body">
                <?php if (empty($notifications)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🔔</div>
                        <h3>Aucune notification</h3>
                    </div>
                <?php else: ?>
                    <?php
                    $icons = ['succes' => '✅', 'info' => 'ℹ️', 'erreur' => '❌', 'alerte' => '⚠️'];
                    foreach ($notifications as $notif): ?>
                    <div class="notification-item <?= $notif['est_lu'] ? '' : 'non-lu' ?> <?= $notif['type'] ?>">
                        <div class="notif-icon"><?= $icons[$notif['type']] ?? 'ℹ️' ?></div>
                        <div>
                            <div class="notif-titre"><?= sanitize($notif['titre']) ?></div>
                            <div class="notif-msg"><?= sanitize($notif['message']) ?></div>
                            <div class="notif-date"><?= date('d/m/Y à H:i', strtotime($notif['created_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php endif; ?>

    </div><!-- /.dashboard-content -->
</div><!-- /.dashboard-layout -->

<?php include __DIR__ . '/includes/footer.php'; ?>
