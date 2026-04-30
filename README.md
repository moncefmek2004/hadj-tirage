# 🕌 Plateforme Tirage Hajj — Documentation complète

## Arborescence du projet

```
hajj_tirage/
│
├── config/
│   ├── config.php          ← Configuration globale + fonctions utilitaires
│   └── database.php        ← Connexion PDO MySQL (Singleton)
│
├── includes/
│   ├── header.php          ← En-tête HTML commun (nav, flash messages)
│   └── footer.php          ← Pied de page HTML commun
│
├── public/
│   ├── css/
│   │   └── style.css       ← Feuille de style complète (thème islamique)
│   └── js/
│       └── main.js         ← Validation JS + interactions UI
│
├── admin/
│   ├── includes/
│   │   └── admin_sidebar.php  ← Sidebar admin commune
│   ├── index.php           ← Tableau de bord admin
│   ├── utilisateurs.php    ← Gestion utilisateurs (valider/bloquer/supprimer)
│   ├── tirages.php         ← CRUD tirages + changement de statut
│   ├── tirage_lancer.php   ← ⭐ Moteur du tirage pondéré
│   └── resultats.php       ← Vue admin des résultats
│
├── index.php               ← Page d'accueil publique
├── register.php            ← Inscription utilisateur
├── login.php               ← Connexion
├── logout.php              ← Déconnexion sécurisée
├── dashboard.php           ← Espace utilisateur connecté
├── resultats.php           ← Résultats publics
├── informations.php        ← Règles et FAQ
└── database.sql            ← Schéma SQL complet
```

---

## Installation

### 1. Prérequis
- PHP 8.0+
- MySQL 8.0+
- Apache/Nginx avec mod_rewrite
- (WAMP / XAMPP / Laragon sur Windows)

### 2. Base de données
```sql
-- Dans phpMyAdmin ou MySQL CLI :
SOURCE /chemin/vers/hajj_tirage/database.sql;
```

### 3. Configuration
Modifier `config/database.php` :
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hajj_tirage');
define('DB_USER', 'votre_user');
define('DB_PASS', 'votre_mdp');
```

Modifier `config/config.php` :
```php
define('BASE_URL', 'http://localhost/hajj_tirage');
```

### 4. Compte admin par défaut
- **Email :** admin@hajj-tirage.dz
- **Mot de passe :** Admin@123
- ⚠️ Changer ce mot de passe immédiatement en production !

---

## Flux utilisateur complet

```
Utilisateur                    Admin
    │                            │
    ▼                            │
S'inscrit (register.php)         │
    │                            │
    ▼                            ▼
Compte "en_attente"   Admin valide le compte
    │                            │
    ▼                            ▼
Compte "actif"        Crée un tirage (tirages.php)
    │                            │
    ▼                            ▼
Se connecte           Ouvre les inscriptions
    │                            │
    ▼                            │
S'inscrit au tirage              │
(dashboard.php)                  │
    │                            ▼
    │                 Clôture les inscriptions
    │                            │
    │                            ▼
    │                 Lance le tirage
    │                 (tirage_lancer.php)
    │                            │
    ▼                            ▼
Reçoit notification   Gagnants enregistrés
(gagnant ou pas)      Résultats publiés
```

---

## Algorithme du tirage pondéré

### Principe
```
Participant A : 1 participation non gagnante → 2 entrées
Participant B : 3 participations non gagnantes → 4 entrées
Participant C : Première participation → 1 entrée

Urne : [A, A, B, B, B, B, C]
         ↑   ↑  ↑  ↑  ↑  ↑  ↑
       7 boules au total

Après shuffle() aléatoire → tirage sans remise
```

### Code clé (tirage_lancer.php)
```php
// 1. Construire l'urne
$urne = [];
foreach ($inscrits as $inscrit) {
    for ($e = 0; $e < $inscrit['nb_entrees']; $e++) {
        $urne[] = $inscrit['user_id'];
    }
}

// 2. Mélanger aléatoirement
shuffle($urne);

// 3. Tirer sans doublon
$gagnants = [];
foreach ($urne as $user_id) {
    if (!in_array($user_id, $gagnants)) {
        $gagnants[] = $user_id;
    }
    if (count($gagnants) >= $nb_places) break;
}
```

---

## Règles métier implémentées

| Règle | Où | Comment |
|-------|----|---------|
| Âge >= 18 ans | register.php + calculer_age() | `date_diff()` PHP |
| Compte validé par admin | login.php vérifie statut='actif' | Colonne `statut` |
| Inscriptions dans période ouverte | dashboard.php | `NOW() BETWEEN date_debut AND date_fin` |
| Exclusion 5 tirages si gagnant | dashboard.php | Sous-requête SQL `LIMIT 5` |
| Entrées multiples si non-gagnant | dashboard.php | Comptage inscriptions sans résultat |
| Pas de doublon gagnant | tirage_lancer.php | `in_array()` + contrainte UNIQUE SQL |
| Transaction atomique | tirage_lancer.php | `beginTransaction()` / `commit()` |

---

## Sécurité

| Menace | Protection |
|--------|-----------|
| Injection SQL | Requêtes préparées PDO partout |
| XSS | `htmlspecialchars()` via `sanitize()` |
| CSRF basique | `SameSite=Strict` sur le cookie de session |
| Fixation de session | `session_regenerate_id(true)` à la connexion |
| Mots de passe | `password_hash()` bcrypt cost 12 |
| Accès admin | `require_admin()` sur toutes les pages admin |
| Enumération email | Message d'erreur générique au login |

---

## Technologies utilisées
- **Frontend :** HTML5, CSS3 (variables CSS, Grid, Flexbox), JavaScript ES6
- **Backend :** PHP 8 procédural
- **Base de données :** MySQL 8 + PDO
- **Polices :** Google Fonts (Cairo + Amiri)
- **Aucun framework** ✓
