<?php
// ============================================================
// login.php — Page de connexion
// ============================================================
// GET  : affiche le formulaire de connexion
// POST : vérifie les identifiants et crée la session
//
// Sécurité :
//   - password_verify() pour vérifier le hash bcrypt
//   - session_regenerate_id() contre la fixation de session
//   - Pas de message différencié email/mdp (contre l'énumération)
// ============================================================
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/dashboard.php');
}

$page_title = "Connexion";
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    // Validation basique côté serveur
    if (empty($email) || empty($mdp)) {
        $error = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email ou mot de passe incorrect."; // Message volontairement vague

    } else {
        $db = get_db();

        // Récupérer l'utilisateur par email
        // On récupère TOUS les champs nécessaires pour la session
        $stmt = $db->prepare(
            "SELECT id, nom, prenom, email, mot_de_passe, role, statut
             FROM users
             WHERE email = :email"
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // password_verify() compare le mot de passe saisi avec le hash stocké
        // C'est sécurisé car même si on connaît le hash, on ne peut pas retrouver le mdp original
        if ($user && password_verify($mdp, $user['mot_de_passe'])) {

            // Vérifier le statut du compte
            switch ($user['statut']) {
                case 'en_attente':
                    $error = "Votre compte est en attente de validation par l'administration.";
                    break;

                case 'bloque':
                    $error = "Votre compte a été bloqué. Contactez l'administration.";
                    break;

                case 'supprime':
                    $error = "Ce compte n'existe plus.";
                    break;

                case 'actif':
                    // Connexion réussie !
                    // Régénérer l'ID de session pour éviter la fixation de session
                    // C'est une mesure de sécurité importante !
                    session_regenerate_id(true);

                    // Stocker les informations en session
                    $_SESSION['user_id']  = $user['id'];
                    $_SESSION['nom']      = $user['nom'];
                    $_SESSION['prenom']   = $user['prenom'];
                    $_SESSION['email']    = $user['email'];
                    $_SESSION['role']     = $user['role'];

                    // Rediriger selon le rôle
                    if ($user['role'] === 'admin') {
                        redirect(BASE_URL . '/admin/index.php');
                    } else {
                        redirect(BASE_URL . '/dashboard.php');
                    }
                    break;

                default:
                    $error = "Statut de compte inconnu. Contactez l'administration.";
            }

        } else {
            // Identifiants incorrects — message générique pour ne pas révéler
            // si c'est l'email ou le mdp qui est faux (sécurité)
            $error = "Email ou mot de passe incorrect.";
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <div class="auth-card-header">
            <div class="auth-icon">🔐</div>
            <h1>Connexion</h1>
            <p>Accédez à votre espace personnel</p>
        </div>

        <div class="auth-card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="" novalidate>

                <div class="form-group">
                    <label class="form-label" for="email">Adresse email</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= sanitize($_POST['email'] ?? '') ?>"
                           placeholder="votre@email.com"
                           autocomplete="email" autofocus>
                </div>

                <div class="form-group">
                    <label class="form-label" for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                           placeholder="Votre mot de passe"
                           autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Se connecter
                </button>
            </form>

            <div class="auth-footer">
                Pas encore de compte ? <a href="<?= BASE_URL ?>/register.php">S'inscrire</a>
            </div>

            <?php /* Aide de débogage en développement */ ?>
            <div class="alert alert-info" style="margin-top:20px;font-size:0.85rem;">
                <strong>Compte admin par défaut :</strong><br>
                Email : admin@hajj-tirage.dz<br>
                Mot de passe : Admin@123
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
