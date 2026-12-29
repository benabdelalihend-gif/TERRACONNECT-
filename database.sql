-- TerraConnect schema (non-destructive)
-- The application also creates/migrates these tables automatically through config/db.php.
-- This file intentionally contains no DROP TABLE and no sample weather entered by an admin.
CREATE DATABASE IF NOT EXISTS terraconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraconnect;
CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS parcelles (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, nom VARCHAR(100) NOT NULL,
 culture VARCHAR(100) NOT NULL, superficie DECIMAL(8,2) NOT NULL,
 coords VARCHAR(100) NULL, latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS previsions (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_prev DATE NOT NULL,
 temp_min DECIMAL(4,1) NOT NULL, temp_max DECIMAL(4,1) NOT NULL,
 pluie DECIMAL(5,1) NOT NULL DEFAULT 0, humidite INT NOT NULL DEFAULT 50,
 vent DECIMAL(5,1) NOT NULL DEFAULT 0, probabilite_pluie INT NULL, weather_code INT NULL,
 UNIQUE KEY uq_parcelle_date (parcelle_id,date_prev),
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS donnees_climatiques (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_releve DATETIME NOT NULL,
 source ENUM('CAPTEUR_IOT','API_METEO','SAISIE_MANUELLE') NOT NULL,
 temp DECIMAL(4,1) NOT NULL, pluie DECIMAL(5,1) NOT NULL DEFAULT 0,
 humidite_sol DECIMAL(5,1) NOT NULL DEFAULT 0,
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS planifications (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, date_prev DATE NOT NULL,
 activite VARCHAR(100) NOT NULL, statut ENUM('FAVORABLE','VIGILANCE','DECONSEILLE') NOT NULL,
 justification TEXT NOT NULL, FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS alertes (
 id INT AUTO_INCREMENT PRIMARY KEY, parcelle_id INT NOT NULL, type_alerte VARCHAR(40) NOT NULL,
 criticite ENUM('FAIBLE','MOYEN','ELEVE') NOT NULL, message TEXT NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
