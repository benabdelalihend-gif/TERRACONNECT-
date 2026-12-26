-- Install after php/sql/schema.sql. This module uses its own follow-up table
-- to avoid colliding with the disease-treatment table named `suivis`.
USE terraconnect;

CREATE TABLE IF NOT EXISTS categories_plantes (
  id_categorie INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(60) NOT NULL,
  type_culture ENUM('Arbre fruitier','Maraîchage','Céréale','Vigne') NOT NULL,
  description VARCHAR(500) NULL,
  icone VARCHAR(40) NOT NULL DEFAULT 'fa-seedling',
  duree_cycle_jours SMALLINT UNSIGNED NOT NULL DEFAULT 365,
  frequence_arrosage_jours SMALLINT UNSIGNED NOT NULL DEFAULT 7,
  saison_plantation VARCHAR(60) NULL,
  saison_recolte VARCHAR(60) NULL,
  PRIMARY KEY (id_categorie),
  UNIQUE KEY uq_categorie_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories_plantes
(id_categorie, nom, type_culture, description, icone, duree_cycle_jours, frequence_arrosage_jours, saison_plantation, saison_recolte) VALUES
(1, 'Olivier', 'Arbre fruitier', 'Arbre rustique méditerranéen.', 'fa-tree', 365, 14, 'Automne - début d’hiver', 'Novembre - janvier'),
(2, 'Tomate', 'Maraîchage', 'Culture maraîchère exigeante en eau et en suivi sanitaire.', 'fa-apple-whole', 110, 3, 'Printemps ou automne', '3 à 4 mois après plantation'),
(3, 'Blé', 'Céréale', 'Céréale d’hiver cultivée en grande parcelle.', 'fa-wheat-awn', 210, 15, 'Automne', 'Mai - juin'),
(4, 'Vigne', 'Vigne', 'Culture pérenne conduite en rangs palissés.', 'fa-wine-glass', 180, 10, 'Hiver - début de printemps', 'Août - octobre'),
(5, 'Amandier', 'Arbre fruitier', 'Arbre à floraison précoce, résistant à la sécheresse.', 'fa-tree', 300, 14, 'Automne - hiver', 'Août - septembre'),
(6, 'Citronnier', 'Arbre fruitier', 'Agrume sensible au froid et à l’excès d’eau.', 'fa-lemon', 365, 5, 'Printemps ou début d’automne', 'Toute l’année selon variété'),
(7, 'Grenadier', 'Arbre fruitier', 'Arbuste fruitier rustique, tolérant à la chaleur.', 'fa-tree', 270, 10, 'Fin d’hiver - printemps', 'Octobre - novembre');

CREATE TABLE IF NOT EXISTS plantations (
  id_plantation INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL DEFAULT NULL,
  id_categorie INT UNSIGNED NOT NULL,
  superficie_ha DECIMAL(10,2) NOT NULL,
  date_plantation DATE NOT NULL,
  date_recolte_prevue DATE NULL,
  localisation VARCHAR(100) NOT NULL,
  etat ENUM('En préparation','En croissance','Prête à récolter','Récoltée') NOT NULL DEFAULT 'En préparation',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_plantation),
  KEY idx_plantations_user_id (user_id),
  KEY idx_plantations_categorie (id_categorie),
  KEY idx_plantations_etat (etat),
  CONSTRAINT fk_plantations_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_plantations_categorie FOREIGN KEY (id_categorie) REFERENCES categories_plantes (id_categorie) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_superficie CHECK (superficie_ha > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suivis_plantations (
  id_suivi INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_plantation INT UNSIGNED NOT NULL,
  date_suivi DATE NOT NULL,
  type_intervention ENUM('Arrosage','Fertilisation','Traitement','Désherbage','Taille','Observation','Récolte') NOT NULL,
  etat_constate ENUM('Bon','Moyen','Mauvais') NOT NULL,
  quantite DECIMAL(10,2) NULL,
  unite ENUM('L','kg','t') NULL,
  photo VARCHAR(255) NULL,
  description VARCHAR(300) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_suivi),
  KEY idx_suivis_plantations_date (id_plantation, date_suivi),
  KEY idx_suivis_plantations_type (type_intervention),
  CONSTRAINT fk_suivis_plantations_plantation FOREIGN KEY (id_plantation) REFERENCES plantations (id_plantation) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conseils_terrabot (
  id_conseil INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_categorie INT UNSIGNED NULL,
  theme ENUM('irrigation','entretien','croissance','sante','recolte') NOT NULL,
  etat_constate ENUM('Bon','Moyen','Mauvais') NULL,
  etat_plantation ENUM('En préparation','En croissance','Prête à récolter','Récoltée') NULL,
  titre VARCHAR(120) NOT NULL,
  conseil TEXT NOT NULL,
  priorite TINYINT UNSIGNED NOT NULL DEFAULT 2,
  PRIMARY KEY (id_conseil),
  KEY idx_conseils_recherche (id_categorie, theme),
  CONSTRAINT fk_conseils_categorie FOREIGN KEY (id_categorie) REFERENCES categories_plantes (id_categorie) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO conseils_terrabot (id_categorie, theme, etat_constate, etat_plantation, titre, conseil, priorite) VALUES
(NULL, 'sante', 'Mauvais', NULL, 'Inspection recommandée', 'Inspectez la parcelle, notez les symptômes et demandez conseil à un technicien agricole avant tout traitement.', 1),
(NULL, 'sante', 'Moyen', NULL, 'Surveillance renforcée', 'Refaites une observation dans la semaine et vérifiez l’humidité du sol et la présence de ravageurs.', 2),
(NULL, 'sante', 'Bon', NULL, 'Continuer le programme', 'Maintenez le calendrier d’arrosage et poursuivez les observations régulières.', 3),
(NULL, 'entretien', NULL, 'En préparation', 'Préparer le terrain', 'Vérifiez le drainage, préparez le sol et contrôlez le système d’irrigation avant la plantation.', 2),
(NULL, 'recolte', NULL, 'Prête à récolter', 'Planifier la récolte', 'Préparez le matériel et le stockage, et choisissez une journée sèche.', 1);

CREATE TABLE IF NOT EXISTS terrabot_messages (
  id_message INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_plantation INT UNSIGNED NOT NULL,
  theme VARCHAR(20) NOT NULL,
  question VARCHAR(300) NULL,
  reponse TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_message),
  KEY idx_messages_plantation (id_plantation, created_at),
  CONSTRAINT fk_messages_plantation FOREIGN KEY (id_plantation) REFERENCES plantations (id_plantation) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW v_plantations_sante AS
SELECT p.id_plantation, p.user_id, p.id_categorie, c.nom AS culture, c.icone,
       p.superficie_ha, p.date_plantation, p.date_recolte_prevue,
       p.localisation, p.etat,
       (SELECT s.etat_constate FROM suivis_plantations s WHERE s.id_plantation = p.id_plantation ORDER BY s.date_suivi DESC, s.id_suivi DESC LIMIT 1) AS sante,
       (SELECT s.date_suivi FROM suivis_plantations s WHERE s.id_plantation = p.id_plantation ORDER BY s.date_suivi DESC, s.id_suivi DESC LIMIT 1) AS dernier_suivi,
       (SELECT COUNT(*) FROM suivis_plantations s WHERE s.id_plantation = p.id_plantation) AS nb_interventions
FROM plantations p
INNER JOIN categories_plantes c ON c.id_categorie = p.id_categorie;
