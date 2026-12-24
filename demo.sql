-- Jeu fictif : à exécuter une seule fois, sur une base vide.
USE terraconnect;
START TRANSACTION;
INSERT INTO parcelles (id, nom, culture, superficie, coords) VALUES
(1, 'Parcelle Nord', 'Blé dur', 12.50, '36.81° N, 10.18° E'),
(2, 'Parcelle Sud', 'Olivier', 18.00, '35.82° N, 10.63° E'),
(3, 'Parcelle Est', 'Agrumes', 8.40, '36.45° N, 10.73° E');

INSERT INTO previsions (parcelle_id, date_prev, temp_min, temp_max, pluie, humidite, vent) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 0 DAY), 9.5, 19.0, 0.0, 58, 12.0),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 8.0, 16.5, 14.5, 82, 28.0),
(1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 6.5, 15.0, 4.0, 74, 21.0),
(1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 10.0, 20.5, 0.0, 52, 10.0),
(1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 11.0, 22.0, 0.0, 48, 14.0),
(2, DATE_ADD(CURDATE(), INTERVAL 0 DAY), 12.0, 23.0, 0.0, 45, 15.0),
(2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 13.5, 25.0, 0.0, 40, 34.0),
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 11.0, 21.0, 2.5, 60, 16.0),
(3, DATE_ADD(CURDATE(), INTERVAL 0 DAY), 10.5, 20.0, 18.0, 88, 30.0),
(3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 11.0, 21.5, 0.0, 55, 11.0);

INSERT INTO donnees_climatiques (parcelle_id, date_releve, source, temp, pluie, humidite_sol) VALUES
(1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '08:00:00'), 'CAPTEUR_IOT', 14.2, 0.0, 42.0),
(1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '14:00:00'), 'API_METEO', 18.6, 2.4, 46.0),
(2, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '08:30:00'), 'CAPTEUR_IOT', 17.8, 0.0, 31.0),
(3, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '09:00:00'), 'SAISIE_MANUELLE', 16.4, 5.2, 54.0);

INSERT INTO planifications (parcelle_id, date_prev, activite, statut, justification) VALUES
(1, DATE_ADD(CURDATE(), INTERVAL 0 DAY), 'Pulvérisation / Traitement', 'FAVORABLE', 'Vent faible (12 km/h) et aucune pluie prévue.'),
(1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Pulvérisation / Traitement', 'DECONSEILLE', 'Pluie prévue (14.5 mm) et vent soutenu (28 km/h) : risque de lessivage.');

INSERT INTO alertes (parcelle_id, type_alerte, criticite, message, active) VALUES
(1, 'FORTE_PLUIE', 'ELEVE', 'Cumul de 14.5 mm attendu à J+1 : reporter les traitements foliaires.', 1),
(2, 'VENT_FORT', 'MOYEN', 'Rafales à 34 km/h prévues à J+1 sur la parcelle d''oliviers.', 1),
(3, 'FORTE_PLUIE', 'ELEVE', 'Précipitations intenses (18 mm) aujourd’hui : vérifier le drainage.', 1);

COMMIT;
