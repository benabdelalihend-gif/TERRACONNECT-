# TerraConnect — Module météo optimisé

## Installation (mise à niveau)

1. Sauvegarder le dossier `C:\xampp\htdocs\terraconnect` et la base de données.
2. Extraire `TerraConnect_meteo_optimise.zip` dans **la racine du projet existant** (celle qui contient `php/` et `modules/`). L'archive ne contient que les fichiers météo ajoutés ou modifiés.
3. Accepter le remplacement des fichiers météo, sans remplacer les dossiers des collègues. Ne pas réimporter de SQL : le schéma est inchangé.
4. Démarrer Apache et MySQL dans XAMPP, puis actualiser avec Ctrl+F5.
5. Frontoffice : `http://localhost/terraconnect/php/meteo.php`. Backoffice : `http://localhost/terraconnect/php/meteo_admin.php` (compte admin).

## Évolutions

- Tableau de bord sur sept jours (aujourd'hui inclus), données manquantes explicitement affichées. Températures et pluie issues de la base, sans connexion météo externe.
- Smart Agro-Window : choix parmi quatre activités ; première fenêtre favorable dans l'ordre chronologique, si elle existe, avec préremplissage du formulaire de planification. Les seuils restent indicatifs. Les diagnostics sont déterministes (règles métier), pas un modèle ML.
- Graphique Canvas avec axes indépendants température/pluie, lignes min/max, interruption sur dates manquantes, détail au survol et tableau accessible.
- Alertes prioritaires (5 affichées, total exact), dernières dates planifiées, sélection d'une parcelle dans les deux offices. En vue globale admin, le graphique ne mélange pas plusieurs parcelles.
- Recherche SQL paramétrée et pagination de 15 lignes pour les cinq entités. Filtre d'accès par propriétaire conservé. Les caractères LIKE `%`, `_`, `!` sont recherchés littéralement.
- Les vues CRUD ne chargent plus l'ensemble des historiques et du tableau de bord à chaque requête. Les historiques sont paginés ; le tableau de bord charge seulement les prévisions de la semaine, le dernier relevé, cinq alertes et cinq activités. Les sélecteurs de parcelles restent chargés en entier. La recherche textuelle LIKE ne constitue pas un moteur de recherche indexé.
- Règles métier, CSRF, PDO, transactions, relecture SQL et recalcul des planifications conservés. Évite le double recalcul sur une mise à jour de prévision à parcelle/date inchangées.
- CSS limité à `.meteo-module`, JavaScript encapsulé, icônes SVG locales, mode sombre et design adaptatif. Le template collectif et la navigation existante ne sont pas modifiés.

## Tests et limites

- `C:\xampp\php\php.exe modules/meteo/tests/unit.php` (50 tests réussis dans l'environnement de préparation).
- `node --check modules/meteo/assets/meteo.js` si Node est installé.
- Vérification de syntaxe de 12 fichiers PHP propres au module.
- Rendu des vues PHP en Chromium avec jeux de données fictifs, sur écran 1440 px et 390 px, mode sombre, formulaires et validation JS. Pas d'erreur JS constatée sur les parcours testés ; les icônes partagées du template, dépendantes du CDN collectif, ne sont pas incluses dans les captures hors connexion.
- Le pilote PDO MySQL et le serveur MySQL ne sont pas disponibles dans l'environnement de préparation. Les tests d'intégration SQL ajoutés doivent être exécutés sur XAMPP (base distincte `terraconnect_test`, suivre le README). Aucune mesure chiffrée de temps de réponse MySQL n'a été réalisée.
- Le test du rendu ne couvre pas l'authentification réelle ni les écritures SQL ; ne pas confondre les données fictives des captures avec des données enregistrées dans la vraie base.
- Ne pas déployer le projet collectif tel quel en production sans audit global, notamment de son authentification, de sa configuration MySQL et de ses secrets.

## Scénario de démonstration

1. Créer une parcelle et deux prévisions pour aujourd'hui et demain. Choisir 12–24 °C, 0 mm, vent 10 km/h ; puis 15 mm et 28 km/h.
2. Retourner au tableau de bord. Filtrer la parcelle et choisir Pulvérisation / Traitement. Vérifier les cartes Favorable / Déconseillé.
3. Cliquer sur « Planifier cette intervention », confirmer le préremplissage et enregistrer.
4. Modifier la prévision favorable : 15 mm de pluie. Vérifier la mise à jour du diagnostic de l'activité.
5. Tester une température minimale supérieure à la maximale ; la validation JS bloque, et le serveur applique la même règle.
6. Tester recherche, pagination, modification et suppression d'une donnée météo. Vérifier le résultat dans les tables `meteo_*` de phpMyAdmin.
7. Se connecter en admin et sélectionner une parcelle, puis toutes les parcelles. Vérifier la cohérence des informations et les droits d'accès.
8. Revenir à un module d'un collègue via le menu commun. Déclarer l'assistance IA et expliquer les choix techniques.

## Git

Ne committer que les fichiers météo modifiés. Utiliser `git diff --stat` et `git diff` pour vérifier. Aucun changement de fichiers partagés n'est nécessaire pour cette mise à niveau.
