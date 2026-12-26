-- Base réservée aux tests. Ne pas importer en production.
CREATE DATABASE IF NOT EXISTS terraconnect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraconnect_test;
CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(255) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS meteo_parcelles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT UNSIGNED NULL,
  INDEX idx_meteo_owner (owner_id),
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL,
  nom VARCHAR(100) NOT NULL,
  culture VARCHAR(100) NOT NULL,
  superficie DECIMAL(6,2) NOT NULL,
  coords VARCHAR(100) NOT NULL,
  CHECK (superficie > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meteo_previsions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  date_prev DATE NOT NULL,
  temp_min DECIMAL(4,1) NOT NULL,
  temp_max DECIMAL(4,1) NOT NULL,
  pluie DECIMAL(5,1) NOT NULL DEFAULT 0,
  humidite INT NOT NULL DEFAULT 50,
  vent DECIMAL(5,1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_prevision_parcelle_date (parcelle_id, date_prev),
  CHECK (temp_min <= temp_max AND pluie >= 0 AND humidite BETWEEN 0 AND 100 AND vent >= 0),
  FOREIGN KEY (parcelle_id) REFERENCES meteo_parcelles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meteo_donnees_climatiques (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  date_releve DATETIME NOT NULL,
  source ENUM('CAPTEUR_IOT', 'API_METEO', 'SAISIE_MANUELLE') NOT NULL,
  temp DECIMAL(4,1) NOT NULL,
  pluie DECIMAL(5,1) NOT NULL DEFAULT 0,
  humidite_sol DECIMAL(5,1) NOT NULL DEFAULT 0,
  CHECK (pluie >= 0 AND humidite_sol BETWEEN 0 AND 100),
  INDEX idx_releve_parcelle_date (parcelle_id, date_releve),
  FOREIGN KEY (parcelle_id) REFERENCES meteo_parcelles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meteo_planifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  date_prev DATE NOT NULL,
  activite VARCHAR(100) NOT NULL,
  statut ENUM('FAVORABLE', 'VIGILANCE', 'DECONSEILLE') NOT NULL,
  justification TEXT NOT NULL,
  INDEX idx_plan_parcelle_date (parcelle_id, date_prev),
  FOREIGN KEY (parcelle_id) REFERENCES meteo_parcelles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS meteo_alertes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  parcelle_id INT NOT NULL,
  type_alerte ENUM('GEL', 'CANICULE', 'FORTE_PLUIE', 'VENT_FORT', 'STRESS_HYDRIQUE') NOT NULL,
  criticite ENUM('FAIBLE', 'MOYEN', 'ELEVE') NOT NULL,
  message TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  CHECK (active IN (0, 1)),
  FOREIGN KEY (parcelle_id) REFERENCES meteo_parcelles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

