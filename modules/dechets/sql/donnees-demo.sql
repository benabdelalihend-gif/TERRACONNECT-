-- ============================================================================
-- TerraConnect - Module DÉCHETS & TRAITEMENTS : données de démonstration (facultatif)
-- A importer APRÈS install.sql. Réimportable sans risque de doublons
-- (identifiants fixes + INSERT IGNORE, code lot unique).
-- ============================================================================
SET NAMES utf8mb4;
USE terraconnect;

-- 5 déchets déclarés (identifiants 1 à 5)
INSERT IGNORE INTO dechets (id, nom_dechet, categorie_id, poids, quantite, lieu_collecte, gouvernorat, notes, statut, date_declaration) VALUES
(1, 'Bouteilles plastiques PET (lot)', (SELECT id FROM categories_dechets WHERE slug = 'plastique'), 2.40, 48, 'Point d\'Apport Volontaire - Centre-Ville', 'Tunis', 'Bouteilles aplaties avec bouchons vissés.', 'valide', '2026-11-16 14:20:00'),
(2, 'Cartons d\'emballage brun', (SELECT id FROM categories_dechets WHERE slug = 'papier'), 5.80, 12, 'Centre de Tri Municipal', 'Ariana', 'Cartons pliés, ruban adhésif retiré.', 'en_attente', '2026-11-15 11:00:00'),
(3, 'Canettes aluminium & boîtes de conserve', (SELECT id FROM categories_dechets WHERE slug = 'metal'), 1.65, 35, 'Éco-Point Quartier Résidentiel', 'Ben Arous', 'Rincées avant dépôt dans le bac jaune.', 'en_attente', '2026-11-14 16:45:00'),
(4, 'Bocaux et bouteilles en verre', (SELECT id FROM categories_dechets WHERE slug = 'verre'), 4.20, 10, 'Point d\'Apport Volontaire - Centre-Ville', 'Tunis', 'Sans couvercles métalliques.', 'valide', '2026-11-13 10:30:00'),
(5, 'Épluchures et marc de café', (SELECT id FROM categories_dechets WHERE slug = 'organique'), 3.10, 1, 'Composteur Collectif du Parc', 'La Marsa', 'Bio-seau hebdomadaire mélangé avec broyat sec.', 'valide', '2026-11-12 09:15:00');

-- 5 lots de traitement (TR-201 à TR-205)
INSERT IGNORE INTO traitements (code_lot, dechet_id, methode_traitement, centre_traitement, date_traitement, taux_valorisation, statut, observations) VALUES
('TR-201', 1, 'Tri optique, broyage & extrusion en paillettes PET', 'Unité Plastival - Charguia', '2026-11-17', 92.50, 'certifie', 'Lot conforme, absence de PVC détectée.'),
('TR-202', 2, 'Défibrage & pulpage mécanique', 'Centre de Tri Municipal - Ariana', '2026-11-18', 88.00, 'en_attente', 'En attente de contrôle humidité avant mise en balle.'),
('TR-203', 3, 'Séparation magnétique & fusion fonderie', 'Fonderie ÉcoMétal - Ben Arous', '2026-11-18', 95.00, 'en_attente', 'Rinçage vérifié, prêt pour compactage.'),
('TR-204', 4, 'Broyage en calcin & fusion à 1500°C', 'Verrerie Verte - Tunis', '2026-11-15', 98.00, 'certifie', 'Calcin purifié sans résidus métalliques.'),
('TR-205', 5, 'Compostage aérobie & maturation', 'Station Compost BioSol - La Marsa', '2026-11-16', 90.00, 'en_cours', 'Phase thermophile à 58°C en cours.');
