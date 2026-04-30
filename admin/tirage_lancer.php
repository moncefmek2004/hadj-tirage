<?php
// ============================================================
// admin/tirage_lancer.php — Moteur du tirage au sort
// ============================================================
// C'est le fichier le plus important du projet.
// Il implémente l'algorithme de tirage pondéré :
//
// PRINCIPE :
//   1. Récupérer tous les inscrits au tirage
//   2. Construire une "urne virtuelle" : chaque participant
//      y apparaît autant de fois que son nb_entrees
//   3. Tirer aléatoirement sans remise (pas de doublons)
//   4. Enregistrer les gagnants en base
//   5. Notifier tous les participants
//
// SÉCURITÉ :
//   - Transaction PDO : si une erreur survient, TOUT est annulé
//   - Vérification que le tirage est bien en statut 'cloture'
//   - Protection contre le double-lancement
// ============================================================
require_once __DIR__ . '/../config/config.php';
require_admin();

$page_title = "Lancer le tirage";
$db  = get_db();
$tid = (int)($_GET['id'] ?? 0);

// Vérifier que l'ID est fourni
if ($tid === 0) {
    set_flash('error', "Identifiant de tirage manquant.");
    redirect(BASE_URL . '/admin/tirages.php');
}

// Récupérer le tirage — il doit être en statut 'cloture'
$stmt = $db->prepare("SELECT * FROM tirages WHERE id = :id");
$stmt->execute([':id' => $tid]);
$tirage = $stmt->fetch();

if (!$tirage) {
    set_flash('error', "Tirage introuvable.");
    redirect(BASE_URL . '/admin/tirages.php');
}

// Récupérer les inscrits pour l'affichage de confirmation
$stmt = $db->prepare(
    "SELECT i.user_id, i.nb_entrees, u.nom, u.prenom, u.email
     FROM inscriptions i
     JOIN users u ON u.id = i.user_id
     WHERE i.tirage_id = :tid AND i.statut = 'confirme'
     ORDER BY u.nom ASC"
);
$stmt->execute([':tid' => $tid]);
$inscrits = $stmt->fetchAll();

$nb_inscrits     = count($inscrits);
$total_entrees   = array_sum(array_column($inscrits, 'nb_entrees'));

// ============================================================
// LANCEMENT DU TIRAGE (POST)
// ============================================================
$resultats_tirage = []; // Stocke les gagnants après tirage

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmer_tirage'])) {

    // Vérifications de sécurité
    if ($tirage['statut'] !== 'cloture') {
        set_flash('error', "Ce tirage n'est pas dans l'état 'clôturé'. Statut actuel : " . $tirage['statut']);
        redirect(BASE_URL . '/admin/tirage_lancer.php?id=' . $tid);
    }

    if ($nb_inscrits === 0) {
        set_flash('error', "Aucun inscrit dans ce tirage. Impossible de lancer.");
        redirect(BASE_URL . '/admin/tirage_lancer.php?id=' . $tid);
    }

    $nb_gagnants_voulus = (int)$tirage['nb_gagnants'];

    // Si moins de candidats que de places, tous gagnent
    if ($nb_inscrits < $nb_gagnants_voulus) {
        $nb_gagnants_voulus = $nb_inscrits;
    }

    // ============================================================
    // ALGORITHME DU TIRAGE PONDÉRÉ
    // ============================================================
    // Étape 1 : Construire l'urne virtuelle
    // Chaque user_id est répété nb_entrees fois dans le tableau
    // Exemple : user 5 avec 3 entrées → [5, 5, 5] dans l'urne
    // ============================================================
    $urne = [];
    foreach ($inscrits as $inscrit) {
        for ($e = 0; $e < (int)$inscrit['nb_entrees']; $e++) {
            $urne[] = (int)$inscrit['user_id'];
        }
    }

    // Étape 2 : Mélanger l'urne (algorithme Fisher-Yates via shuffle)
    // shuffle() utilise le générateur pseudo-aléatoire de PHP
    // Pour un tirage officiel, on pourrait utiliser random_int() pour plus d'entropie
    shuffle($urne);

    // Étape 3 : Tirer sans remise (pas de doublon gagnant)
    $gagnants_ids = [];
    foreach ($urne as $user_id) {
        if (!in_array($user_id, $gagnants_ids)) {
            $gagnants_ids[] = $user_id;
        }
        if (count($gagnants_ids) >= $nb_gagnants_voulus) {
            break; // On a assez de gagnants
        }
    }

    // ============================================================
    // ENREGISTREMENT EN BASE DE DONNÉES (avec transaction)
    // ============================================================
    // Une transaction garantit que TOUT réussit ou TOUT échoue.
    // Si une insertion plante à mi-chemin, la BDD reste cohérente.
    // ============================================================
    try {
        $db->beginTransaction(); // Début de la transaction

        // Enregistrer chaque gagnant
        $stmt_insert = $db->prepare(
            "INSERT INTO resultats (tirage_id, user_id, position, date_tirage)
             VALUES (:tid, :uid, :pos, NOW())"
        );

        foreach ($gagnants_ids as $position => $gagnant_uid) {
            $stmt_insert->execute([
                ':tid' => $tid,
                ':uid' => $gagnant_uid,
                ':pos' => $position + 1, // Position commence à 1
            ]);
        }

        // Mettre le tirage en statut 'termine'
        $db->prepare("UPDATE tirages SET statut = 'termine' WHERE id = :id")
           ->execute([':id' => $tid]);

        // Tout s'est bien passé → valider la transaction
        $db->commit();

        // ============================================================
        // NOTIFICATIONS POST-TIRAGE
        // ============================================================
        // On notifie tous les participants (gagnants ET non-gagnants)
        // On fait ça APRÈS le commit pour ne pas bloquer la transaction
        // ============================================================
        foreach ($inscrits as $inscrit) {
            $est_gagnant = in_array((int)$inscrit['user_id'], $gagnants_ids);
            $position_g  = array_search((int)$inscrit['user_id'], $gagnants_ids);

            if ($est_gagnant) {
                ajouter_notification(
                    (int)$inscrit['user_id'],
                    "🏆 Félicitations ! Vous avez été sélectionné !",
                    "Vous avez été sélectionné(e) à la position #" . ($position_g + 1)
                    . " lors du tirage \"" . $tirage['titre'] . "\". "
                    . "L'administration vous contactera prochainement.",
                    'succes'
                );
            } else {
                // Calculer ses nouvelles entrées pour le prochain tirage
                $stmt_ent = $db->prepare(
                    "SELECT nb_entrees FROM inscriptions WHERE user_id=:uid AND tirage_id=:tid"
                );
                $stmt_ent->execute([':uid' => $inscrit['user_id'], ':tid' => $tid]);
                $anciennes_entrees = (int)$stmt_ent->fetchColumn();
                $nouvelles_entrees = $anciennes_entrees + 1;

                ajouter_notification(
                    (int)$inscrit['user_id'],
                    "Résultats du tirage — " . $tirage['titre'],
                    "Vous n'avez pas été sélectionné(e) cette fois. Ne vous découragez pas : "
                    . "vous aurez " . $nouvelles_entrees . " entrée(s) pour le prochain tirage !",
                    'info'
                );
            }
        }

        // Récupérer les détails des gagnants pour l'affichage
        if (!empty($gagnants_ids)) {
            $placeholders = implode(',', array_fill(0, count($gagnants_ids), '?'));
            $stmt = $db->prepare(
                "SELECT r.position, u.nom, u.prenom, u.email, u.nationalite
                 FROM resultats r
                 JOIN users u ON u.id = r.user_id
                 WHERE r.tirage_id = ? AND r.user_id IN ($placeholders)
                 ORDER BY r.position ASC"
            );
            $stmt->execute(array_merge([$tid], $gagnants_ids));
            $resultats_tirage = $stmt->fetchAll();
        }

        set_flash('success', "Tirage effectué avec succès ! " . count($gagnants_ids) . " gagnant(s) sélectionné(s).");

    } catch (PDOException $e) {
        // En cas d'erreur : annuler TOUT ce qui a été fait dans la transaction
        $db->rollBack();
        error_log("Erreur tirage #$tid : " . $e->getMessage());
        set_flash('error', "Erreur lors du tirage : " . $e->getMessage());
        redirect(BASE_URL . '/admin/tirage_lancer.php?id=' . $tid);
    }
}

// Recharger le tirage après le lancement pour avoir le bon statut
$stmt = $db->prepare("SELECT * FROM tirages WHERE id = :id");
$stmt->execute([':id' => $tid]);
$tirage = $stmt->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

    <div class="admin-content">

        <!-- ==================== RÉSULTATS (après tirage) ==================== -->
        <?php if (!empty($resultats_tirage)): ?>
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a6b3a,#27ae60);">
                <h2 style="color:#FFD700;">🏆 Tirage effectué avec succès !</h2>
            </div>
            <div class="card-body">
                <div class="alert alert-success">
                    Le tirage "<strong><?= sanitize($tirage['titre']) ?></strong>" a été effectué.
                    <?= count($resultats_tirage) ?> gagnant(s) sélectionné(s). Tous les participants ont été notifiés.
                </div>

                <h3 style="color:var(--secondary);margin-bottom:16px;">Gagnants sélectionnés</h3>
                <div class="winners-list">
                    <?php foreach ($resultats_tirage as $g): ?>
                    <div class="winner-item">
                        <div class="winner-rank <?= $g['position']==1?'gold':($g['position']==2?'silver':($g['position']==3?'bronze':'')) ?>">
                            <?= $g['position'] ?>
                        </div>
                        <div class="winner-info">
                            <h4><?= sanitize($g['prenom'] . ' ' . $g['nom']) ?></h4>
                            <span><?= sanitize($g['email']) ?> — <?= sanitize($g['nationalite']) ?></span>
                        </div>
                        <?php if ($g['position'] <= 3): ?>
                            <span style="margin-left:auto;font-size:1.8rem;">
                                <?= $g['position']==1?'🥇':($g['position']==2?'🥈':'🥉') ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <a href="<?= BASE_URL ?>/admin/resultats.php" class="btn btn-primary">Voir tous les résultats</a>
                    <a href="<?= BASE_URL ?>/admin/tirages.php"   class="btn btn-outline">Retour aux tirages</a>
                </div>
            </div>
        </div>

        <!-- ==================== TIRAGE DÉJÀ TERMINÉ ==================== -->
        <?php elseif ($tirage['statut'] === 'termine'): ?>
        <div class="card">
            <div class="card-header"><h2>Tirage déjà effectué</h2></div>
            <div class="card-body">
                <div class="alert alert-info">
                    Ce tirage a déjà été effectué. Consultez les résultats ci-dessous.
                </div>

                <?php
                $stmt = $db->prepare(
                    "SELECT r.position, u.nom, u.prenom, u.email
                     FROM resultats r JOIN users u ON u.id = r.user_id
                     WHERE r.tirage_id = :tid ORDER BY r.position"
                );
                $stmt->execute([':tid' => $tid]);
                $anciens_res = $stmt->fetchAll();
                ?>

                <div class="winners-list">
                    <?php foreach ($anciens_res as $g): ?>
                    <div class="winner-item">
                        <div class="winner-rank"><?= $g['position'] ?></div>
                        <div class="winner-info">
                            <h4><?= sanitize($g['prenom'] . ' ' . $g['nom']) ?></h4>
                            <span><?= sanitize($g['email']) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <a href="tirages.php" class="btn btn-outline mt-2">← Retour</a>
            </div>
        </div>

        <!-- ==================== PAGE DE CONFIRMATION AVANT TIRAGE ==================== -->
        <?php else: ?>
        <div class="card">
            <div class="card-header">
                <h2>✦ Lancer le tirage — <?= sanitize($tirage['titre']) ?></h2>
            </div>
            <div class="card-body">

                <?php if ($tirage['statut'] !== 'cloture'): ?>
                    <div class="alert alert-warning">
                        ⚠️ Ce tirage est en statut "<strong><?= $tirage['statut'] ?></strong>".
                        Il doit être <strong>clôturé</strong> pour être lancé.
                        <?php if ($tirage['statut'] === 'ouvert'): ?>
                            <br><a href="tirages.php?action=changer_statut&id=<?= $tid ?>"
                                   class="btn btn-primary btn-sm"
                                   style="margin-top:10px;"
                                   data-confirm="Clôturer les inscriptions ?">Clôturer maintenant</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>

                <!-- Récapitulatif du tirage -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px;">
                    <div class="stat-card">
                        <div class="stat-number"><?= $nb_inscrits ?></div>
                        <div class="stat-label">Participants inscrits</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $total_entrees ?></div>
                        <div class="stat-label">Total entrées dans l'urne</div>
                    </div>
                    <div class="stat-card" style="border-color:var(--primary);">
                        <div class="stat-number" style="color:var(--primary-fonce);"><?= $tirage['nb_gagnants'] ?></div>
                        <div class="stat-label">Places à attribuer</div>
                    </div>
                    <div class="stat-card" style="border-color:var(--info);">
                        <div class="stat-number" style="color:var(--info);">
                            <?= $nb_inscrits > 0 ? round($tirage['nb_gagnants'] / $nb_inscrits * 100, 1) : 0 ?>%
                        </div>
                        <div class="stat-label">Chance de base</div>
                    </div>
                </div>

                <!-- Explication de l'algorithme -->
                <div class="alert alert-info" style="margin-bottom:24px;">
                    <strong>ℹ️ Comment fonctionne le tirage ?</strong><br>
                    Une urne virtuelle est construite avec <strong><?= $total_entrees ?> boules</strong> au total.
                    Chaque participant y a autant de boules que son nombre d'entrées.
                    Les boules sont mélangées aléatoirement, puis on tire
                    <strong><?= min($tirage['nb_gagnants'], $nb_inscrits) ?> gagnant(s)</strong> sans remise.
                </div>

                <!-- Liste des inscrits avec leurs entrées -->
                <?php if (!empty($inscrits)): ?>
                <h3 style="color:var(--secondary);margin-bottom:12px;">
                    Participants (<?= $nb_inscrits ?>)
                </h3>
                <div class="table-responsive" style="max-height:320px;overflow-y:auto;margin-bottom:24px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Participant</th>
                                <th>Email</th>
                                <th>Entrées</th>
                                <th>Probabilité*</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inscrits as $ins): ?>
                            <tr>
                                <td><?= sanitize($ins['prenom'] . ' ' . $ins['nom']) ?></td>
                                <td><?= sanitize($ins['email']) ?></td>
                                <td>
                                    <strong style="color:var(--secondary);"><?= $ins['nb_entrees'] ?></strong>
                                    <?php if ($ins['nb_entrees'] > 1): ?>
                                        <span style="color:var(--primary-fonce);font-size:0.8rem;"> (+<?= $ins['nb_entrees'] - 1 ?> bonus)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    // Probabilité approximative (simplifiée pour affichage)
                                    $prob = $total_entrees > 0
                                          ? round($ins['nb_entrees'] / $total_entrees * 100, 2)
                                          : 0;
                                    ?>
                                    <span style="color:var(--info);"><?= $prob ?>%</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="font-size:0.78rem;color:var(--gray-600);margin-bottom:24px;">
                    * Probabilité pour le 1er tirage (sans remise, les chances augmentent progressivement).
                </p>
                <?php endif; ?>

                <!-- Bouton de confirmation -->
                <div class="alert alert-danger" style="margin-bottom:16px;">
                    <strong>⚠️ Attention !</strong> Cette action est <strong>irréversible</strong>.
                    Une fois lancé, le tirage ne peut pas être annulé.
                    Vérifiez bien la liste des participants avant de continuer.
                </div>

                <form method="POST">
                    <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
                        <button type="submit" name="confirmer_tirage" value="1"
                                class="btn btn-success btn-lg"
                                onclick="return confirm('CONFIRMATION FINALE\\n\\nLancer le tirage \\'<?= addslashes($tirage['titre']) ?>\\' maintenant ?\\n\\n<?= $nb_inscrits ?> participants — <?= $tirage['nb_gagnants'] ?> place(s)\\n\\nCette action est IRRÉVERSIBLE.')">
                            ✦ Lancer le tirage maintenant
                        </button>
                        <a href="tirages.php" class="btn btn-outline">Annuler</a>
                    </div>
                </form>

                <?php endif; // fin if statut = cloture ?>

            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
