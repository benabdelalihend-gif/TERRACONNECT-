-- Un seul suivi par jour et par plante (garde-fou en base de données).
-- À exécuter UNE fois dans phpMyAdmin sur une base existante.
-- Si une erreur « Duplicate entry » apparaît, des doublons existent déjà : supprimez-les d'abord
-- (SELECT declaration_id, date_suivi, COUNT(*) FROM suivis GROUP BY 1,2 HAVING COUNT(*) > 1;).
ALTER TABLE suivis ADD UNIQUE KEY uq_suivi_date (declaration_id, date_suivi);
