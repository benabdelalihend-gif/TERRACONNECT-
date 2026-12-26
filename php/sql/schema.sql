CREATE DATABASE IF NOT EXISTS terraconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE terraconnect;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Photo de profil (nom du fichier dans php/uploads/) ; ne fait rien si la colonne existe déjà (MariaDB)
ALTER TABLE users ADD COLUMN IF NOT EXISTS photo VARCHAR(255) NULL AFTER role;

-- Maladies (catalogue) : 2e entité du module, liée à declarations par maladie_id (JOIN)
CREATE TABLE IF NOT EXISTS maladies (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    plante_slug VARCHAR(30) NOT NULL,
    nom VARCHAR(80) NOT NULL,
    type ENUM('Champignon','Parasite','Bactérie','Virus','Carence','Autre') NOT NULL DEFAULT 'Autre',
    description VARCHAR(255) NOT NULL DEFAULT '',
    symptomes VARCHAR(100) NOT NULL DEFAULT '',
    image VARCHAR(80) NULL,
    traitement VARCHAR(150) NOT NULL DEFAULT '',
    dose VARCHAR(200) NOT NULL DEFAULT '',
    frequence VARCHAR(150) NOT NULL DEFAULT '',
    duree_suivi_jours SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    conseil VARCHAR(255) NOT NULL DEFAULT '',
    etapes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mal_plante (plante_slug)
) ENGINE=InnoDB;

INSERT IGNORE INTO maladies (slug, plante_slug, nom, type, description, symptomes, image, traitement, dose, frequence, duree_suivi_jours, conseil) VALUES
('olivier-verticiliose','olivier','Verticilliose','Champignon','Flétrissement et jaunissement progressif.','jaunes','verticiliose.jpg','Aucun traitement curatif : taille et arrachage','','',14,'Choisis des variétés tolérantes à la verticilliose.'),
('olivier-anthracnose','olivier','Anthracnose','Champignon','Taches noires ou brunes sur feuilles et fruits.','brunes','anthracnose.jpg','Fongicide à base de cuivre','Selon l''emballage du produit','1 fois tous les 10 à 14 jours',14,'Traite surtout après la pluie.'),
('olivier-acariens','olivier','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('olivier-aleurodes','olivier','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('tomate-mildiou','tomate','Mildiou','Champignon','Taches brunes ou jaunes, feuilles qui sèchent.','brunes,jaunes','mildiou.jpg','Bouillie bordelaise (cuivre)','Environ 10 g par litre d''eau (vérifie la dose sur l''emballage)','1 fois tous les 7 à 10 jours, le soir',14,'Arrose au pied, jamais sur les feuilles.'),
('tomate-alternariose','tomate','Alternariose','Champignon','Taches brunes avec cercles concentriques.','brunes','alternariose.jpg','Fongicide à base de cuivre ou de soufre','Selon l''emballage (souvent environ 10 g par litre d''eau)','1 fois tous les 7 à 10 jours',14,'Fais une rotation des cultures chaque année.'),
('tomate-tache-bacterienne','tomate','Tache bactérienne','Bactérie','Petites taches sombres sur les feuilles.','brunes','tache-bacterienne.jpg','Fongicide à base de cuivre','Selon l''emballage (souvent environ 10 g par litre d''eau)','1 fois tous les 7 à 10 jours',14,'Ne travaille pas la plante quand elle est mouillée : tu répands la bactérie.'),
('tomate-bronzee-tomate','tomate','Maladie bronzée','Virus','Taches en anneaux, feuilles bronze.','brunes','bronzee-tomate.jpg','Aucun médicament : arrachage + lutte contre les thrips','','',14,'Les thrips transmettent la maladie : agis vite sur eux.'),
('pomme-de-terre-mildiou','pomme-de-terre','Mildiou','Champignon','Taches brunes ou jaunes, feuilles qui sèchent.','brunes,jaunes','mildiou.jpg','Bouillie bordelaise (cuivre)','Environ 10 g par litre d''eau (vérifie la dose sur l''emballage)','1 fois tous les 7 à 10 jours, le soir',14,'Arrose au pied, jamais sur les feuilles.'),
('pomme-de-terre-alternariose','pomme-de-terre','Alternariose','Champignon','Taches brunes avec cercles concentriques.','brunes','alternariose.jpg','Fongicide à base de cuivre ou de soufre','Selon l''emballage (souvent environ 10 g par litre d''eau)','1 fois tous les 7 à 10 jours',14,'Fais une rotation des cultures chaque année.'),
('pomme-de-terre-pourriture-molle','pomme-de-terre','Pourriture molle','Bactérie','Tissus mous et pourris.','pourri','pourriture-molle.jpg','Aucun traitement : retrait des plantes + hygiène','','',14,'Stocke dans un endroit frais et sec.'),
('pomme-de-terre-rhizoctoniose','pomme-de-terre','Rhizoctoniose','Champignon','Pourriture des racines et de la base de la tige.','pourri','rhizoctoniose.jpg','Retrait des plants + amélioration du sol','','',14,'L''excès d''humidité favorise la maladie.'),
('fraisier-pourriture-grise','fraisier','Pourriture grise','Champignon','Moisissure grise sur fruits et feuilles.','pourri','pourriture-grise.jpg','Retrait des parties atteintes + Bacillus subtilis','Selon l''emballage du produit (souvent 1 à 2 g par litre)','1 fois tous les 7 jours',14,'L''humidité est la cause principale : aère beaucoup.'),
('fraisier-oidium','fraisier','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('fraisier-acariens','fraisier','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('fraisier-verticiliose','fraisier','Verticilliose','Champignon','Flétrissement et jaunissement progressif.','jaunes','verticiliose.jpg','Aucun traitement curatif : taille et arrachage','','',14,'Choisis des variétés tolérantes à la verticilliose.'),
('concombre-mosaique-concombre','concombre','Mosaïque du concombre','Virus','Feuilles déformées, taches vert clair et foncé.','brunes,pliees','mosaique-concombre.jpg','Aucun médicament : arrachage + lutte contre les pucerons','','',14,'Ce virus est transmis par les pucerons : surveille-les.'),
('concombre-oidium','concombre','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('concombre-aleurodes','concombre','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('concombre-pucerons','concombre','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('vigne-mildiou','vigne','Mildiou','Champignon','Taches brunes ou jaunes, feuilles qui sèchent.','brunes,jaunes','mildiou.jpg','Bouillie bordelaise (cuivre)','Environ 10 g par litre d''eau (vérifie la dose sur l''emballage)','1 fois tous les 7 à 10 jours, le soir',14,'Arrose au pied, jamais sur les feuilles.'),
('vigne-oidium','vigne','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('vigne-pourriture-grise','vigne','Pourriture grise','Champignon','Moisissure grise sur fruits et feuilles.','pourri','pourriture-grise.jpg','Retrait des parties atteintes + Bacillus subtilis','Selon l''emballage du produit (souvent 1 à 2 g par litre)','1 fois tous les 7 jours',14,'L''humidité est la cause principale : aère beaucoup.'),
('vigne-acariens','vigne','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('pommier-feu-bacterien','pommier','Feu bactérien','Bactérie','Fleurs et branches qui noircissent.','brunes','feu-bacterien.jpg','Taille des parties atteintes + cuivre','Cuivre selon l''emballage','Au besoin, après la taille',14,'Ne taille jamais par temps humide.'),
('pommier-galle-collet','pommier','Galle du collet','Bactérie','Grosses tumeurs sur racines ou tige.','','galle-collet.jpg','Aucun traitement : arrachage + prévention','','',14,'N''abîme pas les racines des jeunes plants.'),
('pommier-pucerons','pommier','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('pommier-oidium','pommier','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('ble-rouille','ble','Rouille','Champignon','Petites taches orange ou brunes.','brunes','rouille.jpg','Purin de prêle ou fongicide à base de soufre','1 volume de purin de prêle pour 5 volumes d''eau','1 fois tous les 5 à 7 jours',14,'Évite de mouiller les feuilles en arrosant.'),
('ble-septoriose','ble','Septoriose','Champignon','Petites taches circulaires brunes.','brunes','septoriose.jpg','Fongicide à base de cuivre','Selon l''emballage du produit','1 fois tous les 10 jours',14,'Ne laisse pas de feuilles malades au sol.'),
('ble-fusariose','ble','Fusariose','Champignon','Jaunissement des feuilles et flétrissement.','jaunes','fusariose.jpg','Aucun traitement curatif : arrachage + prévention','','',14,'Un sol bien drainé limite la maladie.'),
('ble-pucerons','ble','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('agrumes-aleurodes','agrumes','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('agrumes-pucerons','agrumes','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('agrumes-acariens','agrumes','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('agrumes-anthracnose','agrumes','Anthracnose','Champignon','Taches noires ou brunes sur feuilles et fruits.','brunes','anthracnose.jpg','Fongicide à base de cuivre','Selon l''emballage du produit','1 fois tous les 10 à 14 jours',14,'Traite surtout après la pluie.'),
('palmier-fusariose','palmier','Fusariose','Champignon','Jaunissement des feuilles et flétrissement.','jaunes','fusariose.jpg','Aucun traitement curatif : arrachage + prévention','','',14,'Un sol bien drainé limite la maladie.'),
('palmier-acariens','palmier','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('palmier-anthracnose','palmier','Anthracnose','Champignon','Taches noires ou brunes sur feuilles et fruits.','brunes','anthracnose.jpg','Fongicide à base de cuivre','Selon l''emballage du produit','1 fois tous les 10 à 14 jours',14,'Traite surtout après la pluie.'),
('pecher-oidium','pecher','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('pecher-pucerons','pecher','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('pecher-galle-collet','pecher','Galle du collet','Bactérie','Grosses tumeurs sur racines ou tige.','','galle-collet.jpg','Aucun traitement : arrachage + prévention','','',14,'N''abîme pas les racines des jeunes plants.'),
('pecher-pourriture-grise','pecher','Pourriture grise','Champignon','Moisissure grise sur fruits et feuilles.','pourri','pourriture-grise.jpg','Retrait des parties atteintes + Bacillus subtilis','Selon l''emballage du produit (souvent 1 à 2 g par litre)','1 fois tous les 7 jours',14,'L''humidité est la cause principale : aère beaucoup.'),
('poivron-tache-bacterienne','poivron','Tache bactérienne','Bactérie','Petites taches sombres sur les feuilles.','brunes','tache-bacterienne.jpg','Fongicide à base de cuivre','Selon l''emballage (souvent environ 10 g par litre d''eau)','1 fois tous les 7 à 10 jours',14,'Ne travaille pas la plante quand elle est mouillée : tu répands la bactérie.'),
('poivron-pucerons','poivron','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('poivron-aleurodes','poivron','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('poivron-acariens','poivron','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('aubergine-verticiliose','aubergine','Verticilliose','Champignon','Flétrissement et jaunissement progressif.','jaunes','verticiliose.jpg','Aucun traitement curatif : taille et arrachage','','',14,'Choisis des variétés tolérantes à la verticilliose.'),
('aubergine-aleurodes','aubergine','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('aubergine-acariens','aubergine','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('aubergine-oidium','aubergine','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('melon-oidium','melon','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('melon-mosaique-concombre','melon','Mosaïque du concombre','Virus','Feuilles déformées, taches vert clair et foncé.','brunes,pliees','mosaique-concombre.jpg','Aucun médicament : arrachage + lutte contre les pucerons','','',14,'Ce virus est transmis par les pucerons : surveille-les.'),
('melon-fusariose','melon','Fusariose','Champignon','Jaunissement des feuilles et flétrissement.','jaunes','fusariose.jpg','Aucun traitement curatif : arrachage + prévention','','',14,'Un sol bien drainé limite la maladie.'),
('melon-pucerons','melon','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('amandier-rouille','amandier','Rouille','Champignon','Petites taches orange ou brunes.','brunes','rouille.jpg','Purin de prêle ou fongicide à base de soufre','1 volume de purin de prêle pour 5 volumes d''eau','1 fois tous les 5 à 7 jours',14,'Évite de mouiller les feuilles en arrosant.'),
('amandier-pucerons','amandier','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('amandier-galle-collet','amandier','Galle du collet','Bactérie','Grosses tumeurs sur racines ou tige.','','galle-collet.jpg','Aucun traitement : arrachage + prévention','','',14,'N''abîme pas les racines des jeunes plants.'),
('amandier-acariens','amandier','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('figuier-rouille','figuier','Rouille','Champignon','Petites taches orange ou brunes.','brunes','rouille.jpg','Purin de prêle ou fongicide à base de soufre','1 volume de purin de prêle pour 5 volumes d''eau','1 fois tous les 5 à 7 jours',14,'Évite de mouiller les feuilles en arrosant.'),
('figuier-pourriture-grise','figuier','Pourriture grise','Champignon','Moisissure grise sur fruits et feuilles.','pourri','pourriture-grise.jpg','Retrait des parties atteintes + Bacillus subtilis','Selon l''emballage du produit (souvent 1 à 2 g par litre)','1 fois tous les 7 jours',14,'L''humidité est la cause principale : aère beaucoup.'),
('figuier-acariens','figuier','Acariens','Parasite','Petits points jaunes sur les feuilles.','insectes,jaunes','acariens.jpg','Savon noir ou huile de neem + humidité','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Évite la chaleur sèche : arrose et aère.'),
('figuier-aleurodes','figuier','Aleurodes','Parasite','Petits insectes blancs sous les feuilles.','insectes,poudre','aleurodes.jpg','Savon noir, huile de neem ou pièges jaunes','20 g de savon noir par litre d''eau','1 fois tous les 4 à 5 jours',14,'Secoue la plante le matin : les mouches s''envolent et tu les vois.'),
('autre-oidium','autre','Oïdium','Champignon','Poudre blanche sur les feuilles.','poudre','oidium.jpg','Soufre mouillable ou bicarbonate de soude + savon noir','5 g de bicarbonate par litre d''eau + une cuillère de savon noir','1 fois tous les 5 à 7 jours',14,'Garde les feuilles sèches et évite l''excès d''azote.'),
('autre-mildiou','autre','Mildiou','Champignon','Taches brunes ou jaunes, feuilles qui sèchent.','brunes,jaunes','mildiou.jpg','Bouillie bordelaise (cuivre)','Environ 10 g par litre d''eau (vérifie la dose sur l''emballage)','1 fois tous les 7 à 10 jours, le soir',14,'Arrose au pied, jamais sur les feuilles.'),
('autre-pucerons','autre','Pucerons','Parasite','Petits insectes qui aspirent la sève.','insectes','pucerons.jpg','Savon noir ou huile de neem','20 g de savon noir par litre d''eau tiède','1 fois tous les 3 à 4 jours',14,'Attire les coccinelles, qui mangent les pucerons.'),
('autre-rouille','autre','Rouille','Champignon','Petites taches orange ou brunes.','brunes','rouille.jpg','Purin de prêle ou fongicide à base de soufre','1 volume de purin de prêle pour 5 volumes d''eau','1 fois tous les 5 à 7 jours',14,'Évite de mouiller les feuilles en arrosant.');

-- Plantes malades déclarées : chaque ligne appartient à UN utilisateur (user_id)
-- et, une fois le diagnostic fait, à UNE maladie du catalogue (maladie_id).
-- => jointures : declarations -> users  et  declarations -> maladies
CREATE TABLE IF NOT EXISTS declarations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    maladie_id INT UNSIGNED NULL,
    plante VARCHAR(80) NOT NULL,
    plante_slug VARCHAR(30) NOT NULL,
    plantation DATE NOT NULL,
    date_declaration DATE NOT NULL,
    jours INT UNSIGNED NOT NULL DEFAULT 0,
    lieu VARCHAR(30) NOT NULL,
    exposition VARCHAR(30) NOT NULL,
    arrosage VARCHAR(30) NOT NULL,
    meteo VARCHAR(30) NOT NULL,
    parties VARCHAR(100) NOT NULL DEFAULT '',
    symptomes VARCHAR(150) NOT NULL DEFAULT '',
    voisines TINYINT(1) NOT NULL DEFAULT 0,
    isolee TINYINT(1) NOT NULL DEFAULT 0,
    traitee TINYINT(1) NOT NULL DEFAULT 0,
    gravite TINYINT UNSIGNED NOT NULL DEFAULT 3,
    details TEXT NULL,
    photo VARCHAR(60) NULL,
    statut ENUM('a_traiter','en_traitement','guerie') NOT NULL DEFAULT 'a_traiter',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_decl_user (user_id),
    INDEX idx_decl_maladie (maladie_id),
    CONSTRAINT fk_decl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_decl_maladie FOREIGN KEY (maladie_id) REFERENCES maladies(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------------
-- Mise à jour d'une base déjà installée : colonne `etapes` (mode d'emploi du traitement)
-- (MariaDB / XAMPP : ADD COLUMN IF NOT EXISTS ne fait rien si la colonne existe déjà)
-- ------------------------------------------------------------------
ALTER TABLE maladies ADD COLUMN IF NOT EXISTS etapes TEXT NULL AFTER conseil;

-- Étapes « Comment l'utiliser / Que faire ? » : une étape par ligne.
-- Elles alimentent la page Traitement (php/index.php?action=traitement) et sont modifiables dans le Back Office.
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='fraisier-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='concombre-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='vigne-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='pommier-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='pecher-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='aubergine-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='melon-oidium';
UPDATE maladies SET etapes='Coupe les feuilles très couvertes de poudre blanche.
Mélange 5 g de bicarbonate et un peu de savon noir dans 1 litre d''eau.
Pulvérise sur les deux faces des feuilles, tôt le matin ou le soir.
Recommence tous les 5 à 7 jours pendant 3 semaines.
Si ça empire, passe au soufre mouillable.' WHERE slug='autre-oidium';
UPDATE maladies SET etapes='Retire et jette (pas au compost) les feuilles les plus touchées.
Dilue la bouillie bordelaise dans l''eau, selon la dose du produit.
Pulvérise sur toutes les feuilles, dessus et dessous, en fin de journée.
Recommence tous les 7 à 10 jours, et après chaque forte pluie.
Aère la plante : espace les plants et enlève les feuilles du bas.' WHERE slug='tomate-mildiou';
UPDATE maladies SET etapes='Retire et jette (pas au compost) les feuilles les plus touchées.
Dilue la bouillie bordelaise dans l''eau, selon la dose du produit.
Pulvérise sur toutes les feuilles, dessus et dessous, en fin de journée.
Recommence tous les 7 à 10 jours, et après chaque forte pluie.
Aère la plante : espace les plants et enlève les feuilles du bas.' WHERE slug='pomme-de-terre-mildiou';
UPDATE maladies SET etapes='Retire et jette (pas au compost) les feuilles les plus touchées.
Dilue la bouillie bordelaise dans l''eau, selon la dose du produit.
Pulvérise sur toutes les feuilles, dessus et dessous, en fin de journée.
Recommence tous les 7 à 10 jours, et après chaque forte pluie.
Aère la plante : espace les plants et enlève les feuilles du bas.' WHERE slug='vigne-mildiou';
UPDATE maladies SET etapes='Retire et jette (pas au compost) les feuilles les plus touchées.
Dilue la bouillie bordelaise dans l''eau, selon la dose du produit.
Pulvérise sur toutes les feuilles, dessus et dessous, en fin de journée.
Recommence tous les 7 à 10 jours, et après chaque forte pluie.
Aère la plante : espace les plants et enlève les feuilles du bas.' WHERE slug='autre-mildiou';
UPDATE maladies SET etapes='Enlève les feuilles portant des points orange et jette-les.
Dilue le purin de prêle : 1 volume pour 5 volumes d''eau.
Pulvérise sur le dessus et le dessous des feuilles.
Répète tous les 5 à 7 jours jusqu''à disparition des taches.
Si besoin, utilise un fongicide à base de soufre.' WHERE slug='ble-rouille';
UPDATE maladies SET etapes='Enlève les feuilles portant des points orange et jette-les.
Dilue le purin de prêle : 1 volume pour 5 volumes d''eau.
Pulvérise sur le dessus et le dessous des feuilles.
Répète tous les 5 à 7 jours jusqu''à disparition des taches.
Si besoin, utilise un fongicide à base de soufre.' WHERE slug='amandier-rouille';
UPDATE maladies SET etapes='Enlève les feuilles portant des points orange et jette-les.
Dilue le purin de prêle : 1 volume pour 5 volumes d''eau.
Pulvérise sur le dessus et le dessous des feuilles.
Répète tous les 5 à 7 jours jusqu''à disparition des taches.
Si besoin, utilise un fongicide à base de soufre.' WHERE slug='figuier-rouille';
UPDATE maladies SET etapes='Enlève les feuilles portant des points orange et jette-les.
Dilue le purin de prêle : 1 volume pour 5 volumes d''eau.
Pulvérise sur le dessus et le dessous des feuilles.
Répète tous les 5 à 7 jours jusqu''à disparition des taches.
Si besoin, utilise un fongicide à base de soufre.' WHERE slug='autre-rouille';
UPDATE maladies SET etapes='Retire fruits et feuilles couverts de moisissure grise, et jette-les.
Prépare le produit à base de Bacillus subtilis selon l''emballage.
Pulvérise la plante par temps sec.
Recommence chaque semaine.
Aère la serre ou la zone pour baisser l''humidité.' WHERE slug='fraisier-pourriture-grise';
UPDATE maladies SET etapes='Retire fruits et feuilles couverts de moisissure grise, et jette-les.
Prépare le produit à base de Bacillus subtilis selon l''emballage.
Pulvérise la plante par temps sec.
Recommence chaque semaine.
Aère la serre ou la zone pour baisser l''humidité.' WHERE slug='vigne-pourriture-grise';
UPDATE maladies SET etapes='Retire fruits et feuilles couverts de moisissure grise, et jette-les.
Prépare le produit à base de Bacillus subtilis selon l''emballage.
Pulvérise la plante par temps sec.
Recommence chaque semaine.
Aère la serre ou la zone pour baisser l''humidité.' WHERE slug='pecher-pourriture-grise';
UPDATE maladies SET etapes='Retire fruits et feuilles couverts de moisissure grise, et jette-les.
Prépare le produit à base de Bacillus subtilis selon l''emballage.
Pulvérise la plante par temps sec.
Recommence chaque semaine.
Aère la serre ou la zone pour baisser l''humidité.' WHERE slug='figuier-pourriture-grise';
UPDATE maladies SET etapes='Retire les feuilles tachées et jette-les.
Désinfecte tes outils après chaque coupe.
Pulvérise le cuivre sur toute la plante par temps sec.
Recommence tous les 7 à 10 jours.
Évite d''arroser sur les feuilles.' WHERE slug='tomate-tache-bacterienne';
UPDATE maladies SET etapes='Retire les feuilles tachées et jette-les.
Désinfecte tes outils après chaque coupe.
Pulvérise le cuivre sur toute la plante par temps sec.
Recommence tous les 7 à 10 jours.
Évite d''arroser sur les feuilles.' WHERE slug='poivron-tache-bacterienne';
UPDATE maladies SET etapes='Coupe les branches atteintes à 30 cm sous la zone noircie.
Désinfecte l''outil après chaque coupe.
Brûle ou jette les branches coupées.
Traite avec un produit cuivrique selon l''emballage.
Signale le cas : le feu bactérien peut être soumis à déclaration.' WHERE slug='pommier-feu-bacterien';
UPDATE maladies SET etapes='Arrache la plante atteinte avec ses racines.
Jette-la, sans la mettre au compost.
Désinfecte tes outils.
Évite de replanter au même endroit pendant plusieurs années.
Choisis des plants sains pour la prochaine plantation.' WHERE slug='pommier-galle-collet';
UPDATE maladies SET etapes='Arrache la plante atteinte avec ses racines.
Jette-la, sans la mettre au compost.
Désinfecte tes outils.
Évite de replanter au même endroit pendant plusieurs années.
Choisis des plants sains pour la prochaine plantation.' WHERE slug='pecher-galle-collet';
UPDATE maladies SET etapes='Arrache la plante atteinte avec ses racines.
Jette-la, sans la mettre au compost.
Désinfecte tes outils.
Évite de replanter au même endroit pendant plusieurs années.
Choisis des plants sains pour la prochaine plantation.' WHERE slug='amandier-galle-collet';
UPDATE maladies SET etapes='Arrache la plante malade et jette-la.
Désinfecte tes outils.
Traite les pucerons avec du savon noir.
Désherbe autour de la parcelle.
Utilise des variétés résistantes.' WHERE slug='concombre-mosaique-concombre';
UPDATE maladies SET etapes='Arrache la plante malade et jette-la.
Désinfecte tes outils.
Traite les pucerons avec du savon noir.
Désherbe autour de la parcelle.
Utilise des variétés résistantes.' WHERE slug='melon-mosaique-concombre';
UPDATE maladies SET etapes='Arrache la plante atteinte et jette-la.
Contrôle les petits insectes (thrips) avec des pièges bleus.
Désherbe autour des plants.
Désinfecte tes outils.
Surveille les plantes voisines.' WHERE slug='tomate-bronzee-tomate';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='concombre-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='pommier-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='ble-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='agrumes-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='pecher-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='poivron-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='melon-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='amandier-pucerons';
UPDATE maladies SET etapes='Envoie un jet d''eau pour faire tomber un maximum de pucerons.
Dilue 20 g de savon noir dans 1 litre d''eau tiède.
Pulvérise sur toute la plante, surtout sous les feuilles.
Recommence tous les 3 à 4 jours pendant 2 semaines.
Surveille les fourmis : elles protègent les pucerons.' WHERE slug='autre-pucerons';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='olivier-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='fraisier-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='vigne-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='agrumes-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='palmier-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='poivron-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='aubergine-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='amandier-acariens';
UPDATE maladies SET etapes='Brumise les feuilles d''eau : les acariens aiment le sec.
Prépare le savon noir dilué (20 g par litre).
Pulvérise dessous et dessus les feuilles.
Recommence tous les 4 à 5 jours pendant 2 semaines.
Retire les feuilles très abîmées.' WHERE slug='figuier-acariens';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='olivier-aleurodes';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='concombre-aleurodes';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='agrumes-aleurodes';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='poivron-aleurodes';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='aubergine-aleurodes';
UPDATE maladies SET etapes='Place des pièges collants jaunes près des plantes.
Pulvérise le savon noir sous les feuilles.
Recommence tous les 4 à 5 jours.
Retire les feuilles très touchées.
Évite d''avoir trop d''azote dans le sol.' WHERE slug='figuier-aleurodes';
UPDATE maladies SET etapes='Retire les feuilles tachées et jette-les.
Prépare le fongicide selon l''emballage.
Pulvérise sur toute la plante par temps sec.
Recommence tous les 7 à 10 jours.
Évite d''arroser sur les feuilles.' WHERE slug='tomate-alternariose';
UPDATE maladies SET etapes='Retire les feuilles tachées et jette-les.
Prépare le fongicide selon l''emballage.
Pulvérise sur toute la plante par temps sec.
Recommence tous les 7 à 10 jours.
Évite d''arroser sur les feuilles.' WHERE slug='pomme-de-terre-alternariose';
UPDATE maladies SET etapes='Retire les feuilles du bas touchées.
Pulvérise le cuivre sur toute la plante.
Recommence tous les 10 jours.
Évite d''arroser sur les feuilles.
Nettoie les débris de la culture précédente.' WHERE slug='ble-septoriose';
UPDATE maladies SET etapes='Coupe les branches ou plants flétris et jette-les.
Désinfecte tes outils après chaque coupe.
Arrache les plants entièrement atteints.
Ne replante pas la même espèce au même endroit.
Évite l''excès d''eau et d''azote.' WHERE slug='olivier-verticiliose';
UPDATE maladies SET etapes='Coupe les branches ou plants flétris et jette-les.
Désinfecte tes outils après chaque coupe.
Arrache les plants entièrement atteints.
Ne replante pas la même espèce au même endroit.
Évite l''excès d''eau et d''azote.' WHERE slug='fraisier-verticiliose';
UPDATE maladies SET etapes='Coupe les branches ou plants flétris et jette-les.
Désinfecte tes outils après chaque coupe.
Arrache les plants entièrement atteints.
Ne replante pas la même espèce au même endroit.
Évite l''excès d''eau et d''azote.' WHERE slug='aubergine-verticiliose';
UPDATE maladies SET etapes='Retire et jette les feuilles et fruits tachés.
Pulvérise le cuivre sur toute la plante.
Recommence tous les 10 à 14 jours en période humide.
Aère la plante par une taille légère.
Ramasse les débris tombés au sol.' WHERE slug='olivier-anthracnose';
UPDATE maladies SET etapes='Retire et jette les feuilles et fruits tachés.
Pulvérise le cuivre sur toute la plante.
Recommence tous les 10 à 14 jours en période humide.
Aère la plante par une taille légère.
Ramasse les débris tombés au sol.' WHERE slug='agrumes-anthracnose';
UPDATE maladies SET etapes='Retire et jette les feuilles et fruits tachés.
Pulvérise le cuivre sur toute la plante.
Recommence tous les 10 à 14 jours en période humide.
Aère la plante par une taille légère.
Ramasse les débris tombés au sol.' WHERE slug='palmier-anthracnose';
UPDATE maladies SET etapes='Arrache les plantes flétries avec leurs racines.
Jette-les, jamais au compost.
Désinfecte tes outils.
Fais une rotation des cultures de 3 ans.
Utilise des semences saines.' WHERE slug='ble-fusariose';
UPDATE maladies SET etapes='Arrache les plantes flétries avec leurs racines.
Jette-les, jamais au compost.
Désinfecte tes outils.
Fais une rotation des cultures de 3 ans.
Utilise des semences saines.' WHERE slug='palmier-fusariose';
UPDATE maladies SET etapes='Arrache les plantes flétries avec leurs racines.
Jette-les, jamais au compost.
Désinfecte tes outils.
Fais une rotation des cultures de 3 ans.
Utilise des semences saines.' WHERE slug='melon-fusariose';
UPDATE maladies SET etapes='Arrache les plants atteints et jette-les.
Améliore le drainage du sol.
Évite d''arroser trop.
Fais une rotation des cultures.
Utilise des plants sains.' WHERE slug='pomme-de-terre-rhizoctoniose';
UPDATE maladies SET etapes='Retire et jette les parties molles et pourries.
Sèche bien les tubercules ou fruits avant de les stocker.
Évite les blessures sur les plantes.
Désinfecte tes outils.
Améliore le drainage.' WHERE slug='pomme-de-terre-pourriture-molle';

-- ------------------------------------------------------------------
-- Suivi du traitement : un enregistrement par jour et par déclaration
-- => jointure suivis -> declarations -> users / maladies
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS suivis (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    declaration_id INT UNSIGNED NOT NULL,
    jour SMALLINT UNSIGNED NOT NULL,
    date_suivi DATE NOT NULL,
    etat ENUM('aggrave','stable','ameliore','guerie') NOT NULL DEFAULT 'stable',
    traite TINYINT(1) NOT NULL DEFAULT 1,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_suivi_jour (declaration_id, jour),
    UNIQUE KEY uq_suivi_date (declaration_id, date_suivi),
    INDEX idx_suivi_decl (declaration_id),
    CONSTRAINT fk_suivi_decl FOREIGN KEY (declaration_id) REFERENCES declarations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------------
-- Préférences utilisateur (page Paramètres)
-- ------------------------------------------------------------------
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
