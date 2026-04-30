<?php
// ============================================================
// register.php — Page d'inscription utilisateur
// ============================================================
// GET  : affiche le formulaire
// POST : traite l'inscription
//
// Validation côté serveur (toujours!) :
//   - Champs obligatoires
//   - Email unique
//   - Âge >= 18 ans
//   - Mot de passe sécurisé (hashé avec password_hash)
// ============================================================
require_once __DIR__ . '/config/config.php';

// Si déjà connecté, rediriger vers le dashboard
if (is_logged_in()) {
    redirect(BASE_URL . '/dashboard.php');
}

$page_title = "Inscription";
$errors = [];
$old = []; // Pour repopuler le formulaire en cas d'erreur

// ---- TRAITEMENT DU FORMULAIRE POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupérer et nettoyer les données du formulaire
    // trim() enlève les espaces, sanitize() protège contre XSS
    $old = [
        'nom'            => trim($_POST['nom'] ?? ''),
        'prenom'         => trim($_POST['prenom'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'telephone'      => trim($_POST['telephone'] ?? ''),
        'date_naissance' => trim($_POST['date_naissance'] ?? ''),
        'nationalite'    => trim($_POST['nationalite'] ?? ''),
        'adresse'        => trim($_POST['adresse'] ?? ''),
    ];
    $mot_de_passe    = $_POST['mot_de_passe'] ?? '';
    $confirmation    = $_POST['confirmation_mdp'] ?? '';
    $accepter_cgu    = isset($_POST['accepter_cgu']);

    // ---- VALIDATION SERVEUR ----

    // Nom et prénom
    if (strlen($old['nom']) < 2) {
        $errors['nom'] = "Le nom doit contenir au moins 2 caractères.";
    }
    if (strlen($old['prenom']) < 2) {
        $errors['prenom'] = "Le prénom doit contenir au moins 2 caractères.";
    }

    // Email : format + unicité en base
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'adresse email n'est pas valide.";
    } else {
        // Vérifier que l'email n'existe pas déjà
        // On utilise une requête préparée pour éviter l'injection SQL
        $db = get_db();
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute([':email' => $old['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = "Cette adresse email est déjà utilisée.";
        }
    }

    // Téléphone : au moins 9 chiffres
    $tel_clean = preg_replace('/[\s\-\(\)]/', '', $old['telephone']);
    if (!preg_match('/^(\+213|0)[0-9]{8,9}$/', $tel_clean)) {
        $errors['telephone'] = "Numéro de téléphone invalide.";
    }

    // Date de naissance et âge minimum
    if (empty($old['date_naissance'])) {
        $errors['date_naissance'] = "La date de naissance est obligatoire.";
    } else {
        $age = calculer_age($old['date_naissance']);
        if ($age < AGE_MINIMUM) {
            $errors['date_naissance'] = "Vous devez avoir au moins " . AGE_MINIMUM . " ans.";
        }
        // Vérifier que la date est dans le passé
        if (strtotime($old['date_naissance']) > time()) {
            $errors['date_naissance'] = "La date de naissance doit être dans le passé.";
        }
    }

    // Nationalité
    if (empty($old['nationalite'])) {
        $errors['nationalite'] = "La nationalité est obligatoire.";
    }

    // Mot de passe : 8 chars min, 1 lettre + 1 chiffre
    if (strlen($mot_de_passe) < 8) {
        $errors['mot_de_passe'] = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (!preg_match('/[a-zA-Z]/', $mot_de_passe) || !preg_match('/[0-9]/', $mot_de_passe)) {
        $errors['mot_de_passe'] = "Le mot de passe doit contenir au moins 1 lettre et 1 chiffre.";
    }

    // Confirmation mot de passe
    if ($mot_de_passe !== $confirmation) {
        $errors['confirmation_mdp'] = "Les mots de passe ne correspondent pas.";
    }

    // CGU
    if (!$accepter_cgu) {
        $errors['accepter_cgu'] = "Vous devez accepter les conditions générales.";
    }

    // ---- ENREGISTREMENT SI AUCUNE ERREUR ----
    if (empty($errors)) {
        $db = get_db();

        // Hasher le mot de passe avec bcrypt (PASSWORD_BCRYPT)
        // NE JAMAIS stocker un mot de passe en clair !
        // password_hash() génère automatiquement un sel aléatoire
        $hash = password_hash($mot_de_passe, PASSWORD_BCRYPT, ['cost' => SALT_ROUNDS]);

        // Insérer l'utilisateur — statut "en_attente" car l'admin doit valider
        $stmt = $db->prepare(
            "INSERT INTO users (nom, prenom, email, telephone, mot_de_passe, date_naissance, nationalite, adresse, statut)
             VALUES (:nom, :prenom, :email, :telephone, :mdp, :ddn, :nat, :adr, 'en_attente')"
        );

        try {
            $stmt->execute([
                ':nom'       => $old['nom'],
                ':prenom'    => $old['prenom'],
                ':email'     => $old['email'],
                ':telephone' => $old['telephone'],
                ':mdp'       => $hash,
                ':ddn'       => $old['date_naissance'],
                ':nat'       => $old['nationalite'],
                ':adr'       => $old['adresse'],
            ]);

            $new_user_id = (int)$db->lastInsertId();

            // Créer une notification de bienvenue pour l'utilisateur
            ajouter_notification(
                $new_user_id,
                "Bienvenue sur " . APP_NAME,
                "Votre compte a été créé avec succès. Il est en attente de validation par l'administration. Vous recevrez une notification dès qu'il sera activé.",
                'info'
            );

            // Message flash pour informer l'utilisateur
            set_flash('success', "Inscription réussie ! Votre compte est en attente de validation. Vous pouvez vous connecter une fois validé.");
            redirect(BASE_URL . '/login.php');

        } catch (PDOException $e) {
            error_log("Erreur inscription : " . $e->getMessage());
            $errors['general'] = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card" style="max-width:600px">
        <div class="auth-card-header">
            <div class="auth-icon">📝</div>
            <h1>Créer un compte</h1>
            <p>Rejoignez la plateforme du tirage Hajj</p>
        </div>

        <div class="auth-card-body">

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger"><?= sanitize($errors['general']) ?></div>
            <?php endif; ?>

            <form id="registerForm" method="POST" action="" novalidate>
                <!-- novalidate : on gère la validation nous-mêmes en JS et PHP -->

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="nom">Nom <span class="required">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-control <?= isset($errors['nom']) ? 'is-invalid' : '' ?>"
                               value="<?= sanitize($old['nom'] ?? '') ?>"
                               placeholder="Votre nom de famille"
                               maxlength="100" autocomplete="family-name">
                        <?php if (isset($errors['nom'])): ?>
                            <span class="form-error"><?= sanitize($errors['nom']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prenom">Prénom <span class="required">*</span></label>
                        <input type="text" id="prenom" name="prenom" class="form-control <?= isset($errors['prenom']) ? 'is-invalid' : '' ?>"
                               value="<?= sanitize($old['prenom'] ?? '') ?>"
                               placeholder="Votre prénom"
                               maxlength="100" autocomplete="given-name">
                        <?php if (isset($errors['prenom'])): ?>
                            <span class="form-error"><?= sanitize($errors['prenom']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Adresse email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                           value="<?= sanitize($old['email'] ?? '') ?>"
                           placeholder="exemple@email.com"
                           maxlength="150" autocomplete="email">
                    <?php if (isset($errors['email'])): ?>
                        <span class="form-error"><?= sanitize($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="telephone">Téléphone <span class="required">*</span></label>
                        <input type="tel" id="telephone" name="telephone" class="form-control <?= isset($errors['telephone']) ? 'is-invalid' : '' ?>"
                               value="<?= sanitize($old['telephone'] ?? '') ?>"
                               placeholder="0555 123 456"
                               maxlength="20" autocomplete="tel">
                        <?php if (isset($errors['telephone'])): ?>
                            <span class="form-error"><?= sanitize($errors['telephone']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="date_naissance">Date de naissance <span class="required">*</span></label>
                        <input type="date" id="date_naissance" name="date_naissance"
                               class="form-control <?= isset($errors['date_naissance']) ? 'is-invalid' : '' ?>"
                               value="<?= sanitize($old['date_naissance'] ?? '') ?>"
                               max="<?= date('Y-m-d', strtotime('-18 years')) ?>"
                               autocomplete="bday">
                        <span class="form-hint">Vous devez avoir au moins 18 ans</span>
                        <?php if (isset($errors['date_naissance'])): ?>
                            <span class="form-error"><?= sanitize($errors['date_naissance']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="nationalite">Nationalité <span class="required">*</span></label>
                    <select id="nationalite" name="nationalite" class="form-control <?= isset($errors['nationalite']) ? 'is-invalid' : '' ?>">
                        <option value="">— Choisir une nationalité —</option>
                        <option value="Algérienne"  <?= ($old['nationalite'] ?? '') === 'Algérienne'  ? 'selected' : '' ?>>Algérienne</option>
                        <option value="Tunisienne"  <?= ($old['nationalite'] ?? '') === 'Tunisienne'  ? 'selected' : '' ?>>Tunisienne</option>
                        <option value="Marocaine"   <?= ($old['nationalite'] ?? '') === 'Marocaine'   ? 'selected' : '' ?>>Marocaine</option>
                        <option value="Française"   <?= ($old['nationalite'] ?? '') === 'Française'   ? 'selected' : '' ?>>Française</option>
                        <option value="Autre"       <?= ($old['nationalite'] ?? '') === 'Autre'       ? 'selected' : '' ?>>Autre</option>
                    </select>
                    <?php if (isset($errors['nationalite'])): ?>
                        <span class="form-error"><?= sanitize($errors['nationalite']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="adresse">Adresse (optionnel)</label>
                    <textarea id="adresse" name="adresse" class="form-control" rows="2"
                              placeholder="Votre adresse complète"><?= sanitize($old['adresse'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="mot_de_passe">Mot de passe <span class="required">*</span></label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe"
                           class="form-control <?= isset($errors['mot_de_passe']) ? 'is-invalid' : '' ?>"
                           placeholder="Minimum 8 caractères"
                           autocomplete="new-password">
                    <!-- Barre de force du mot de passe (gérée par JS) -->
                    <div style="height:6px; background:#eee; border-radius:3px; margin-top:8px; overflow:hidden;">
                        <div id="passwordStrength" style="height:100%; width:0; transition:all 0.3s; border-radius:3px;"></div>
                    </div>
                    <span id="strengthLabel" class="form-hint"></span>
                    <?php if (isset($errors['mot_de_passe'])): ?>
                        <span class="form-error"><?= sanitize($errors['mot_de_passe']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirmation_mdp">Confirmer le mot de passe <span class="required">*</span></label>
                    <input type="password" id="confirmation_mdp" name="confirmation_mdp"
                           class="form-control <?= isset($errors['confirmation_mdp']) ? 'is-invalid' : '' ?>"
                           placeholder="Répétez votre mot de passe"
                           autocomplete="new-password">
                    <?php if (isset($errors['confirmation_mdp'])): ?>
                        <span class="form-error"><?= sanitize($errors['confirmation_mdp']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;">
                        <input type="checkbox" id="accepter_cgu" name="accepter_cgu"
                               <?= isset($old['accepter_cgu']) ? 'checked' : '' ?>
                               style="width:18px;height:18px;flex-shrink:0;margin-top:2px;">
                        <span>
                            J'accepte les <a href="<?= BASE_URL ?>/informations.php" target="_blank">conditions générales d'utilisation</a>
                            et confirme avoir lu les règles du tirage.
                            <span class="required">*</span>
                        </span>
                    </label>
                    <?php if (isset($errors['accepter_cgu'])): ?>
                        <span class="form-error"><?= sanitize($errors['accepter_cgu']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Créer mon compte
                </button>
            </form>

            <div class="auth-footer">
                Déjà inscrit ? <a href="<?= BASE_URL ?>/login.php">Se connecter</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
