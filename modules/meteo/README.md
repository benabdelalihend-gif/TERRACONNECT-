# TerraConnect — Intégration du module météo agricole

## Installation XAMPP

1. Sauvegarder la base `terraconnect` et le dossier actuel. Ne jamais importer l’ancien `database.sql` destructif du module météo.
2. Extraire l’archive : utiliser le dossier extérieur `terraconnect` dans `C:\xampp\htdocs\`. La copie `terraconnect/terraconnect/` existait déjà dans l’archive d’équipe ; elle reste inchangée et ne doit pas être utilisée comme racine.
3. Démarrer Apache et MySQL. Pour une base neuve, suivre `LISEZMOI-XAMPP.txt` (schéma principal `php/sql/schema.sql`, plantations, déchets). Pour une base déjà installée, ne pas réimporter inutilement les scripts des autres modules.
4. Importer **uniquement** `modules/meteo/sql/install.sql` via phpMyAdmin, après le schéma principal. Il crée cinq tables `meteo_*` et ne supprime ni ne modifie les tables existantes. Les anciennes tables météo non préfixées, si elles existent, ne sont pas migrées automatiquement.
5. Ouvrir `http://localhost/terraconnect/` et cliquer sur Météo agricole, ou ouvrir `http://localhost/terraconnect/php/meteo.php`. Se connecter avec le compte TerraConnect déjà utilisé par l’équipe. Aucun nouveau compte/mot de passe n’est nécessaire.
6. Backoffice : `http://localhost/terraconnect/php/meteo_admin.php` (rôle admin du site). Le lien figure aussi dans le menu commun.

## Fonctionnement

- Le module réutilise `php/config/database.php`, `User`, `AuthController`, la session, le CSRF de déconnexion et les quatre partials du template commun. Aucune modification du contrôleur d’authentification, des modèles des collègues, de leur CSS ou de leur JavaScript.
- Les formulaires météo ont leur propre token CSRF. Le CSS est limité à `.meteo-module` ; l’API et les routes ont des noms spécifiques.
- Les cinq entités gardent leurs CRUD dans les deux offices, avec jointures. Chaque parcelle météo est liée au compte qui l’a créée. En Frontoffice seules les parcelles de ce compte sont visibles. L’admin peut gérer toutes les parcelles dans le Backoffice, et les parcelles qu’il crée lui-même appartiennent à son compte. Si un compte est supprimé, ses parcelles sont conservées et accessibles uniquement à l’admin. Les parcelles météo sont distinctes des plantations : aucun couplage aux données métier d’un autre module n’est imposé.
- Les données sont saisies manuellement ; `API_METEO` et `CAPTEUR_IOT` sont des sources déclarées, sans connexion externe réelle. Les seuils sont pédagogiques.

## Démo (sur une base de test)

1. Avec un compte utilisateur, créer une parcelle (GPS `36.81, 10.18`, superficie `2.5`).
2. Créer une prévision pour demain, min 12, max 24, pluie 0, humidité 55, vent 10.
3. Créer une planification de pulvérisation pour cette date : FAVORABLE.
4. Modifier la prévision : pluie 15 mm, vent 28 km/h. La planification devient DECONSEILLE.
5. Supprimer la prévision : le diagnostic devient VIGILANCE. Créer/modifier/supprimer un relevé et une alerte. Tester humidité 110, température min > max, date invalide et coordonnées invalides.
6. Se connecter avec un deuxième compte normal : vérifier que la parcelle du premier compte est invisible. En Backoffice admin, vérifier qu’elle est visible et modifiable ; essayer l’URL admin avec le compte normal (403).
7. Vérifier le retour aux modules santé, plantations et déchets, puis la déconnexion commune.

## Tests

- `php modules/meteo/tests/unit.php` : tests unitaires sans base.
- `node --check modules/meteo/assets/meteo.js` : syntaxe JS si Node est installé.
- Pour les tests SQL, importer `modules/meteo/sql/install-test.sql` (base séparée `terraconnect_test`, tables vides), puis dans PowerShell : `$env:DB_NAME='terraconnect_test'; C:\xampp\php\php.exe modules/meteo/tests/integration.php`. Ne jamais exécuter ces tests sur la base réelle. Le test utilise le port 3306, root sans mot de passe par défaut ; adapter `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` si nécessaire.
- Les tests MySQL/MariaDB et l’affichage réel après connexion restent à exécuter sur XAMPP : le runtime de préparation ne fournit aucun pilote PDO.

## Intégration Git

Créer une branche `meteo-agricole` depuis la dernière version de la branche principale de l’équipe. Ajouter `modules/meteo/`, `php/meteo.php`, `php/meteo_admin.php`, `php/meteo_api.php` et les onze ajouts de navigation dans `index.html`, `frontoffice/conseils.html`, `frontoffice/dechets.php`, `frontoffice/diagnostic.html`, `frontoffice/naissances.html`, `modules/dechets/views/back/_sidebar.php`, `php/views/dashboard.php`, `php/views/partials/admin_top.php`, `php/views/partials/front_top.php`, `php/views/profil.php` et `plantations/includes/header.php`. Ne pas publier `.env`, ni ajouter une copie imbriquée du projet. Relire le diff avant commit. Si les fichiers partagés ont évolué, reporter les liens sur leur dernière version sans les remplacer. L’archive finale ne contient pas `.env` : conserver ou configurer localement ce fichier selon la documentation de l’équipe.

## Mise à niveau du module

Voir [VERSION_OPTIMISEE.md](docs/VERSION_OPTIMISEE.md) pour le tableau de bord sur sept jours, la pagination, la recherche, les tests et le scénario de démonstration. Aucun changement SQL n'est nécessaire pour cette mise à niveau.
