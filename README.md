# TerraConnect — module agro-météorologique

TerraConnect aide une exploitation agricole à suivre ses parcelles, ses prévisions météo, ses relevés de terrain et ses activités. Le moteur Smart Agro-Window évalue les conditions d'intervention et explique sa recommandation. Les données de démonstration sont fictives ; il n'y a ni capteur connecté ni appel à un fournisseur météo réel.

## Installation locale (Windows / XAMPP)

1. Décompresser le dossier `TerraConnect` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** depuis XAMPP Control Panel.
3. Ouvrir `http://localhost/phpmyadmin` et importer `database.sql` sur une installation neuve, puis `demo.sql` une seule fois si la base est vide.
4. Ouvrir `http://localhost/TerraConnect/`.
5. Se connecter avec l'un des comptes locaux ci-dessous.

| Espace | Identifiant | Mot de passe de démonstration |
|---|---|---|
| Frontoffice | agriculteur | TerraFarmer2026! |
| Backoffice | admin | TerraAdmin2026! |

Un administrateur peut aussi ouvrir le frontoffice. Pour passer de l'agriculteur à l'administration, se connecter avec le compte admin. PHP 8.1+ avec PDO MySQL, MySQL 8.0.16+ ou MariaDB compatible avec les contraintes CHECK. Aucun Composer ni npm nécessaire. Les valeurs par défaut de `config/db.php` correspondent à une installation locale XAMPP (port 3306, root, mot de passe vide). Pour un port 3307 ou un autre compte, définir `DB_PORT`, `DB_USER`, `DB_PASSWORD` dans l'environnement serveur ou adapter la configuration locale sans committer de secret.

**Si une ancienne base TerraConnect existe :** sauvegarder d'abord via Exporter dans phpMyAdmin. `database.sql` ne supprime rien et ne migre pas les anciennes contraintes. Pour tester la version corrigée avec les nouvelles contraintes, créer une base neuve (par exemple `terraconnect_v2`), remplacer les deux occurrences de `terraconnect` dans `database.sql` et celle dans `demo.sql`, importer les scripts adaptés et définir `DB_NAME=terraconnect_v2` dans la configuration. Ne pas importer les données de démonstration dans une base déjà remplie. Une migration des données existantes nécessite un audit des doublons et des valeurs invalides.

## Fonctionnalités

| Entité | Frontoffice | Backoffice | Relation |
|---|---|---|---|
| Parcelles | C/R/U/D | C/R/U/D | Parent des quatre autres tables |
| Prévisions | C/R/U/D | C/R/U/D | FK parcelle ; unicité parcelle/date |
| Relevés climatiques | C/R/U/D | C/R/U/D | FK parcelle |
| Planifications | C/R/U/D | C/R/U/D | FK parcelle ; jointure prévision par parcelle/date |
| Alertes | C/R/U/D + acquittement | C/R/U/D + acquittement | FK parcelle |

Le frontoffice filtre les données par parcelle ; le backoffice présente une vue globale. Les deux partagent les formulaires, le template et les traitements. La suppression d'une parcelle liée est bloquée. Une prévision modifiée/supprimée entraîne le recalcul transactionnel des planifications concernées. Le résultat de l'API n'est jamais accepté comme statut fourni par le client : le serveur le recalcule.

## Architecture

```text
TerraConnect/
├── index.php                 # Frontoffice
├── admin.php                 # Backoffice
├── login.php                 # Connexion / déconnexion
├── api.php                   # Diagnostic JSON
├── config/db.php             # Connexion PDO
├── includes/
│   ├── bootstrap.php         # Session, CSRF, accès, erreurs
│   ├── entities.php          # Définition des cinq formulaires
│   ├── validation.php        # Contrôles serveur
│   ├── repository.php        # CRUD, jointures et transactions
│   ├── agro_logic.php        # Règles métier
│   ├── office.php            # Contrôleur commun
│   └── views.php             # Template commun
├── database.sql             # Schéma non destructif
├── demo.sql                 # Jeu fictif daté relativement à l'import
├── script.js                # Validation JS, diagnostic, graphique
├── style.css                # Charte commune responsive
├── tests/                   # Tests unitaires et intégration
└── docs/                    # Démo, grille, GitHub et usage IA
```

Cycle d'une création : navigateur → validation JS → POST + token CSRF → validation PHP → requête PDO préparée → MySQL → redirection 303 → liste actualisée. La séparation des responsabilités est inspirée du MVC sans imposer un framework.

## Vérifications

```powershell
C:\xampp\php\php.exe tests/unit.php
C:\xampp\php\php.exe -l index.php
```

Les tests unitaires couvrent les champs invalides, les relations par identifiant, les dates, les seuils météo et l'absence de prévision. Pour les tests d'intégration, créer une base **terraconnect_test** vide en remplaçant `terraconnect` par `terraconnect_test` dans une copie de `database.sql`. Ne pas importer `demo.sql` dans cette base. Depuis PowerShell :

```powershell
$env:DB_NAME = 'terraconnect_test'
C:\xampp\php\php.exe tests/integration.php
Remove-Item Env:DB_NAME
```

Si un test d'intégration échoue, consulter les lignes restantes dans cette base de test avant de la réinitialiser. Voir `docs/VALIDATION.md` pour les tests navigateur et `docs/GRILLE.md` pour les preuves attendues.

## Limites et sécurité

Les règles météo sont des seuils pédagogiques indicatifs, non une prescription agronomique. Les comptes sont partagés et locaux : cette version est destinée à une seule exploitation fictive ; elle ne gère pas l'isolation des données entre plusieurs agriculteurs. Les comptes de démonstration doivent être remplacés avant tout déploiement, notamment via `FARMER_PASSWORD_HASH` et `ADMIN_PASSWORD_HASH` (hachages générés par `password_hash`). Prévoir HTTPS, un compte DB à privilèges limités, des comptes individuels, des autorisations par exploitation et une limitation des tentatives de connexion pour un déploiement public. Les secrets ne doivent pas être versionnés. Les règles `.htaccess` ciblent Apache, et ne remplacent pas une configuration serveur de production. Ne pas exposer ce projet de démonstration sur Internet en l'état.
