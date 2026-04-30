-- ============================================================
-- SCHÉMA SQL COMPLET - PLATEFORME TIRAGE AU SORT HAJJ
-- ============================================================
-- Créé pour MySQL 8.0+
-- Encodage : UTF-8
-- ============================================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS hajj_tirage
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hajj_tirage;

-- ============================================================
-- TABLE : users (utilisateurs)
-- ============================================================
-- Stocke les informations de tous les utilisateurs inscrits
-- incluant les admins (role = 'admin')
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nom         VARCHAR(100)        NOT NULL,
    prenom      VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL UNIQUE,
    telephone   VARCHAR(20)         NOT NULL,
    mot_de_passe VARCHAR(255)       NOT NULL,          -- Hash bcrypt
    date_naissance DATE             NOT NULL,           -- Pour vérifier >= 18 ans
    nationalite VARCHAR(100)        NOT NULL,
    adresse     TEXT,
    role        ENUM('user','admin') NOT NULL DEFAULT 'user',
    statut      ENUM('en_attente','actif','bloque','supprime') NOT NULL DEFAULT 'en_attente',
    -- "en_attente" = compte créé mais pas encore validé par admin
    -- "actif" = compte validé, peut participer
    -- "bloque" = admin a bloqué le compte
    -- "supprime" = soft delete (on garde la trace)
    token_validation VARCHAR(64)    DEFAULT NULL,       -- Token email (optionnel)
    created_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : tirages (configuration de chaque tirage)
-- ============================================================
-- Chaque tirage a un cycle de vie : planifié → ouvert → clôturé → terminé
-- ============================================================
CREATE TABLE IF NOT EXISTS tirages (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    titre           VARCHAR(200)    NOT NULL,
    description     TEXT,
    annee           YEAR            NOT NULL,
    nb_gagnants     INT             NOT NULL DEFAULT 1,        -- Nombre de places disponibles
    date_debut_inscription DATETIME NOT NULL,                  -- Ouverture des inscriptions
    date_fin_inscription   DATETIME NOT NULL,                  -- Clôture des inscriptions
    date_tirage     DATETIME        NOT NULL,                  -- Date prévue du tirage
    statut          ENUM('planifie','ouvert','cloture','termine') NOT NULL DEFAULT 'planifie',
    -- "planifie" = pas encore ouvert
    -- "ouvert" = inscriptions acceptées
    -- "cloture" = inscriptions fermées, tirage pas encore fait
    -- "termine" = tirage effectué
    admin_id        INT             NOT NULL,                  -- Admin qui a créé ce tirage
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_tirage_admin FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : inscriptions (participation des utilisateurs)
-- ============================================================
-- Un utilisateur s'inscrit à un tirage.
-- La colonne "nb_entrees" représente le poids dans le tirage :
--   - 1 entrée pour un utilisateur normal
--   - +1 entrée par tirage précédent perdu (règle avantage non-gagnants)
-- ============================================================
CREATE TABLE IF NOT EXISTS inscriptions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT             NOT NULL,
    tirage_id   INT             NOT NULL,
    nb_entrees  INT             NOT NULL DEFAULT 1,    -- Poids dans le tirage
    statut      ENUM('en_attente','confirme','annule') NOT NULL DEFAULT 'confirme',
    date_inscription DATETIME  NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Un utilisateur ne peut s'inscrire qu'une fois par tirage
    UNIQUE KEY unique_inscription (user_id, tirage_id),

    CONSTRAINT fk_inscription_user   FOREIGN KEY (user_id)   REFERENCES users(id),
    CONSTRAINT fk_inscription_tirage FOREIGN KEY (tirage_id) REFERENCES tirages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : resultats (gagnants d'un tirage)
-- ============================================================
-- Stocke qui a gagné quel tirage et à quelle position
-- ============================================================
CREATE TABLE IF NOT EXISTS resultats (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    tirage_id   INT             NOT NULL,
    user_id     INT             NOT NULL,
    position    INT             NOT NULL,              -- Rang du gagnant (1 = premier)
    date_tirage DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_gagnant (tirage_id, user_id),    -- Pas de doublon par tirage
    UNIQUE KEY unique_position (tirage_id, position),  -- Pas de position dupliquée

    CONSTRAINT fk_resultat_tirage FOREIGN KEY (tirage_id) REFERENCES tirages(id),
    CONSTRAINT fk_resultat_user   FOREIGN KEY (user_id)   REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE : notifications (messages pour les utilisateurs)
-- ============================================================
-- Stocke les notifications envoyées/reçues (simulation email)
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT             NOT NULL,
    titre       VARCHAR(200)    NOT NULL,
    message     TEXT            NOT NULL,
    type        ENUM('info','succes','erreur','alerte') NOT NULL DEFAULT 'info',
    est_lu      TINYINT(1)      NOT NULL DEFAULT 0,    -- 0 = non lu, 1 = lu
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INDEX SUPPLÉMENTAIRES pour les performances
-- ============================================================
CREATE INDEX idx_users_email    ON users(email);
CREATE INDEX idx_users_statut   ON users(statut);
CREATE INDEX idx_tirages_statut ON tirages(statut);
CREATE INDEX idx_inscriptions_user   ON inscriptions(user_id);
CREATE INDEX idx_inscriptions_tirage ON inscriptions(tirage_id);
CREATE INDEX idx_resultats_tirage    ON resultats(tirage_id);
CREATE INDEX idx_notifs_user         ON notifications(user_id);
CREATE INDEX idx_notifs_lu           ON notifications(est_lu);

-- ============================================================
-- DONNÉES INITIALES : Compte administrateur par défaut
-- ============================================================
-- Mot de passe : Admin@123 (hashé avec bcrypt cost 12)
-- À CHANGER impérativement en production !
-- ============================================================
INSERT INTO users (nom, prenom, email, telephone, mot_de_passe, date_naissance, nationalite, role, statut)
VALUES (
    'Admin',
    'Système',
    'admin@hajj-tirage.dz',
    '0555000000',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: Admin@123
    '1980-01-01',
    'Algérienne',
    'admin',
    'actif'
);

-- ============================================================
-- VUE : vue_statistiques_utilisateurs
-- ============================================================
-- Vue utile pour l'admin : voir les stats de chaque utilisateur
-- ============================================================
CREATE OR REPLACE VIEW vue_stats_utilisateurs AS
SELECT
    u.id,
    u.nom,
    u.prenom,
    u.email,
    u.statut,
    u.created_at,
    COUNT(DISTINCT i.id)                              AS nb_participations,
    COUNT(DISTINCT r.id)                              AS nb_victoires,
    COALESCE(MAX(i.nb_entrees), 1)                    AS entrees_actuelles
FROM users u
LEFT JOIN inscriptions i ON i.user_id = u.id AND i.statut = 'confirme'
LEFT JOIN resultats r     ON r.user_id = u.id
WHERE u.role = 'user'
GROUP BY u.id;
