CREATE TABLE IF NOT EXISTS categories_conseils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS conseils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  categorie_id INT NOT NULL,
  titre VARCHAR(120) NOT NULL,
  contenu TEXT NOT NULL,
  CONSTRAINT fk_conseil_categorie FOREIGN KEY (categorie_id)
    REFERENCES categories_conseils(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT IGNORE INTO categories_conseils (id, nom) VALUES (1,'Arrosage'),(2,'Sol'),(3,'Maladies');
INSERT IGNORE INTO conseils (id, categorie_id, titre, contenu) VALUES
(1,1,'Arroser tôt','Arrosez le matin pour limiter l’évaporation.'),
(2,2,'Vérifier le sol','Touchez la terre avant d’arroser.'),
(3,3,'Observer les feuilles','Contrôlez régulièrement les taches et les insectes.');
