-- ============================================================================
-- TerraConnect - Module DÉCHETS & TRAITEMENTS : installation des tables
-- A importer dans phpMyAdmin (base « terraconnect », la même que le reste du site).
--
-- Ce fichier est NON DESTRUCTIF : il peut être réimporté à tout moment.
--   * les tables sont créées seulement si elles n'existent pas (CREATE TABLE IF NOT EXISTS) ;
--   * les 5 filières (plastique, papier, métal, verre, organique) sont ajoutées
--     seulement si elles manquent (INSERT IGNORE sur la colonne unique « slug »).
-- Les tables du reste du site (users, declarations, maladies, suivis...) ne sont pas touchées.
--
-- Jointures :
--   dechets.categorie_id -> categories_dechets.id
--   traitements.dechet_id -> dechets.id
-- ============================================================================
CREATE DATABASE IF NOT EXISTS terraconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
SET NAMES utf8mb4;
USE terraconnect;

-- 1. Filières (types de déchets, facteur CO2 et méthode de traitement de référence)
CREATE TABLE IF NOT EXISTS categories_dechets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(30) NOT NULL UNIQUE,
    libelle VARCHAR(80) NOT NULL,
    libelle_form VARCHAR(120) NOT NULL,
    facteur_co2 DECIMAL(5,2) NOT NULL DEFAULT 0.80 CHECK (facteur_co2 >= 0),
    methode VARCHAR(150) NOT NULL,
    protocole TEXT NULL,
    badge_class VARCHAR(120) NOT NULL DEFAULT 'bg-slate-100 text-slate-800',
    bar_class VARCHAR(60) NOT NULL DEFAULT 'bg-slate-500'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categories_dechets (slug, libelle, libelle_form, facteur_co2, methode, protocole, badge_class, bar_class) VALUES
('plastique', 'Plastique', '🔵 Plastique (Bac Bleu)', 1.50, 'Tri optique, broyage & extrusion', 'Séparation par résine polymère, lavage haute température, réduction en paillettes recyclées et régénération en granulés industriels.', 'bg-blue-100 text-blue-800', 'bg-blue-600'),
('papier', 'Papier/Carton', '🟢 Papier / Carton (Bac Vert)', 0.90, 'Pulpage, désencrage & pressage', 'Mise en suspension aqueuse des fibres cellulosiques, élimination des agrafes/encres et séchage sur cylindres chauffants.', 'bg-[#E8F3DF] text-[#276749]', 'bg-[#276749]'),
('metal', 'Métal/Canettes', '🟡 Métal / Canettes (Bac Jaune)', 2.10, 'Tri magnétique, broyage & fusion', 'Séparation ferreux/non-ferreux par courants de Foucault, mise en balles compactes et refonte en lingots sans perte de qualité.', 'bg-amber-100 text-amber-800', 'bg-amber-500'),
('verre', 'Verre', '🩵 Verre (Conteneur Verre)', 0.50, 'Broyage en calcin & fusion à 1500°C', 'Extraction des impuretés céramiques/métalliques, concassage en calcin pur et refonte infinie en nouveaux contenants.', 'bg-cyan-100 text-cyan-800', 'bg-cyan-500'),
('organique', 'Organique', '🟤 Organique (Composteur)', 0.60, 'Compostage aérobie & amendement', 'Mélange carbone/azote avec broyat ligneux, fermentation contrôlée avec aération et production d\'humus fertile pour l\'agriculture.', 'bg-amber-900/10 text-amber-900', 'bg-amber-800');

-- 2. Déchets déclarés par les utilisateurs
CREATE TABLE IF NOT EXISTS dechets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,          -- propriétaire (compte connecté) ; NULL = donnée de démo
    nom_dechet VARCHAR(150) NOT NULL,
    categorie_id INT UNSIGNED NOT NULL,
    poids DECIMAL(8,2) NOT NULL CHECK (poids >= 0),
    quantite INT UNSIGNED NOT NULL DEFAULT 1,
    lieu_collecte VARCHAR(200) NOT NULL DEFAULT '',
    gouvernorat VARCHAR(100) NOT NULL DEFAULT '',
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    notes TEXT NULL,
    statut ENUM('en_attente', 'valide') NOT NULL DEFAULT 'en_attente',
    date_declaration DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_dechets_user (user_id),
    CONSTRAINT fk_dechets_categorie FOREIGN KEY (categorie_id)
        REFERENCES categories_dechets(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Traitements de valorisation (lots)
CREATE TABLE IF NOT EXISTS traitements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_lot VARCHAR(30) NOT NULL UNIQUE,
    dechet_id INT UNSIGNED NOT NULL,
    methode_traitement VARCHAR(150) NOT NULL,
    centre_traitement VARCHAR(150) NOT NULL,
    date_traitement DATE NOT NULL,
    taux_valorisation DECIMAL(5,2) NOT NULL DEFAULT 85.00 CHECK (taux_valorisation >= 0 AND taux_valorisation <= 100),
    statut ENUM('en_attente', 'en_cours', 'certifie', 'rejete') NOT NULL DEFAULT 'en_attente',
    observations TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_traitements_dechet FOREIGN KEY (dechet_id)
        REFERENCES dechets(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
