<?php
// ============================================================
// config/database.php - Connexion à la base de données
// ============================================================
// Ce fichier gère la connexion MySQL via PDO (PHP Data Objects).
// PDO est préférable à mysqli car :
//   1. Interface unifiée (fonctionne avec MySQL, PostgreSQL, etc.)
//   2. Requêtes préparées natives (protection injection SQL)
//   3. Gestion d'erreurs via exceptions
// ============================================================

// --- Paramètres de connexion ---
// En production, ces valeurs doivent venir de variables d'environnement
define('DB_HOST',    'localhost');
define('DB_NAME',    'hajj_tirage');
define('DB_USER',    'root');        // Changer en production !
define('DB_PASS',    '');            // Changer en production !
define('DB_CHARSET', 'utf8mb4');     // utf8mb4 supporte les emojis et tous les caractères arabes

/**
 * get_db() - Retourne une connexion PDO (Singleton)
 *
 * Pattern Singleton : on crée la connexion une seule fois
 * et on la réutilise. Évite d'ouvrir 10 connexions sur une page.
 *
 * @return PDO Instance de la connexion base de données
 */
function get_db(): PDO {
    // Variable statique : garde sa valeur entre les appels de la fonction
    static $pdo = null;

    if ($pdo === null) {
        // DSN = Data Source Name : chaîne de configuration PDO
        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        // Options PDO importantes pour la sécurité et le débogage
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lance des exceptions sur erreur
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Retourne des tableaux associatifs
            PDO::ATTR_EMULATE_PREPARES   => false,                    // Vraies requêtes préparées (plus sécurisé)
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En production : logger l'erreur, ne jamais afficher les détails !
            error_log("Erreur DB : " . $e->getMessage());
            die("Erreur de connexion à la base de données. Veuillez réessayer.");
        }
    }

    return $pdo;
}
