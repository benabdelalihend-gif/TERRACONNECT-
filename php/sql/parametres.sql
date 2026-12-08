-- Préférences utilisateur (page « Paramètres »).
-- Aussi créée automatiquement au 1er accès par SettingsModel::ensureTable() :
-- ce fichier sert si tu préfères l'importer à la main dans phpMyAdmin.
USE terraconnect;

CREATE TABLE IF NOT EXISTS user_settings (
    user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    theme ENUM('clair','sombre','auto') NOT NULL DEFAULT 'clair',
    taille ENUM('petit','normal','grand') NOT NULL DEFAULT 'normal',
    accent ENUM('vert','bleu','terre') NOT NULL DEFAULT 'vert',
    langue ENUM('fr','ar','en') NOT NULL DEFAULT 'fr',
    notif_rappel TINYINT(1) NOT NULL DEFAULT 1,
    rappel_heure CHAR(5) NOT NULL DEFAULT '08:00',
    notif_guerison TINYINT(1) NOT NULL DEFAULT 1,
    notif_admin TINYINT(1) NOT NULL DEFAULT 1,
    canal ENUM('app','email') NOT NULL DEFAULT 'app',
    region VARCHAR(40) NOT NULL DEFAULT '',
    exploitation VARCHAR(20) NOT NULL DEFAULT '',
    cultures VARCHAR(255) NOT NULL DEFAULT '',
    unite_temp ENUM('C','F') NOT NULL DEFAULT 'C',
    unite_surface ENUM('m2','ha') NOT NULL DEFAULT 'm2',
    profil_public TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
