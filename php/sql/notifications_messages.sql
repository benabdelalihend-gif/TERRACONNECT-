-- Notifications (cloche) et messagerie (enveloppe) de TerraConnect.
-- À importer après php/sql/schema.sql. Réimportable sans risque (CREATE TABLE IF NOT EXISTS).
-- Les tables sont aussi créées automatiquement au premier chargement par NotificationModel / MessageModel.

-- Notifications déjà lues par l'utilisateur. Les notifications elles-mêmes sont calculées à partir
-- des données existantes (suivis, déclarations, alertes météo, plantations) : aucune duplication.
CREATE TABLE IF NOT EXISTS notif_lues (
    user_id INT UNSIGNED NOT NULL,
    cle VARCHAR(80) NOT NULL,
    lu_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, cle),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Messagerie : une conversation = un message racine (parent_id NULL) + ses réponses.
-- user_id = l'utilisateur concerné ; de_admin = 1 si le message est écrit par l'administration.
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    de_admin TINYINT(1) NOT NULL DEFAULT 0,
    parent_id INT UNSIGNED NULL,
    sujet VARCHAR(150) NOT NULL,
    corps TEXT NOT NULL,
    lu_user TINYINT(1) NOT NULL DEFAULT 0,
    lu_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_msg_user (user_id, created_at),
    INDEX idx_msg_parent (parent_id),
    CONSTRAINT fk_msg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_msg_parent FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE CASCADE
) ENGINE=InnoDB;
