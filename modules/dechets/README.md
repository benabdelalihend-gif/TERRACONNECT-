# Module Déchets & Traitements (PHP MVC · PDO · MySQL)

Ce module remplace l'ancienne partie « Déchets » (pages HTML statiques) par la version PHP v14.
Il est rangé en **trois endroits**, selon qui l'utilise :

```
terraconnect/
├── frontoffice/                    ← PARTIE UTILISATEUR
│   ├── dechets.php                 page enveloppe (menu TerraConnect) qui affiche le module
│   └── dechets/
│       ├── index.php               registre + statistiques
│       ├── ajouter.php             déclarer un déchet
│       ├── modifier.php            modifier une déclaration « en attente »
│       ├── supprimer.php           supprimer une déclaration « en attente »
│       ├── traitement.php          fiche de la filière (?categorie=plastique|papier|metal|verre|organique)
│       └── collecte-lourde.php     page « collecte lourde » (poids > 6 kg)
│
├── backoffice/                     ← PARTIE ADMINISTRATEUR
│   ├── dechets/                    vue d'ensemble, modération, export CSV
│   │   ├── index.php
│   │   └── modifier.php
│   ├── traitements/                lots de traitement + certification
│   │   ├── index.php · form.php · supprimer.php
│   └── categories/                 filières & méthodes
│       └── index.php · form.php · supprimer.php
│
└── modules/dechets/                ← CŒUR DU MODULE (partagé par les deux parties)
    ├── config/    bootstrap.php (autoload + url()), database.php (MySQL), auth.php (réglages d'accès)
    ├── core/      Database, Model, Controller, View, Csrf, Auth
    ├── models/    Categorie, Dechet, Traitement        (requêtes PDO préparées + règles métiers)
    ├── controllers/  FrontDechetController, BackDechetController,
    │                 BackCategorieController, BackTraitementController
    ├── views/     front/dechets/…   et   back/…        (+ gabarit _head / _sidebar / _foot)
    ├── assets/    css/dechets.css · css/backoffice.css · js/validation.js
    └── sql/       install.sql · donnees-demo.sql
```

Les fichiers de `frontoffice/` et `backoffice/` ne contiennent que 3-4 lignes : ils chargent
`modules/dechets/config/bootstrap.php`, vérifient l'accès, puis appellent le contrôleur.

## Installation (XAMPP / Laragon / WAMP)
1. Le site principal doit déjà être installé (`php/sql/schema.sql`) : la base `terraconnect` est commune.
2. phpMyAdmin → base `terraconnect` → **Importer** `modules/dechets/sql/install.sql`.
   Ce fichier est *non destructif* (réimportable sans perdre de données).
3. (Facultatif) importer `modules/dechets/sql/donnees-demo.sql` : 5 déchets et 5 lots d'exemple.
4. Adresses :
   - Utilisateur : `http://localhost/terraconnect/frontoffice/dechets.php`
   - Administrateur : `http://localhost/terraconnect/backoffice/dechets/index.php`
     (autres pages : `backoffice/traitements/index.php`, `backoffice/categories/index.php`)

Prérequis PHP : 8.1+, extensions `pdo_mysql` et `mbstring` (activées par défaut dans XAMPP).

## Accès et connexion
Le module utilise la **session de la connexion principale** (`php/index.php`).

| Partie | Règle par défaut | Réglage (`config/auth.php`) |
|---|---|---|
| Back Office (admin) | rôle `admin` obligatoire, sinon redirection vers la page de connexion (403 pour un simple utilisateur) | `DECHETS_PROTEGER_BACKOFFICE` |
| Front Office (utilisateur) | accès libre, comme les autres pages du site | `DECHETS_PROTEGER_FRONTOFFICE` (mettre `true` pour exiger une connexion) |

Pour une démonstration sans compte, mettre `DECHETS_PROTEGER_BACKOFFICE` à `false`.
Compte admin : `cd php && php tools/create_admin.php admin admin@exemple.tn "MotDePasse!2026"`.

Liens de navigation ajoutés : menu de l'administration principale → « Déchets & traitements » ;
menu du Back Office déchets → « Administration TerraConnect » et « Voir l'espace utilisateur » ;
le lien « Administration » du Front n'apparaît que pour un administrateur connecté.

## Entités liées par jointures SQL
- `dechets.categorie_id` → `categories_dechets.id` (`ON DELETE RESTRICT`)
- `traitements.dechet_id` → `dechets.id` (`ON DELETE RESTRICT`)
- Les lectures utilisent `INNER JOIN` / `LEFT JOIN` (liste des lots, compteurs, taux moyen par filière).

## CRUD
| Entité | Front Office (utilisateur) | Back Office (administrateur) |
|---|---|---|
| Déchet | Créer, Lire, Modifier, Supprimer (si « en attente » et sans traitement) | Lire/filtrer, Valider, Modifier, Supprimer, Export CSV |
| Traitement | Consultation via la fiche de filière et le badge de lot | Créer, Lire/filtrer, Modifier, Certifier (unitaire ou en lot), Supprimer |
| Filière | Lecture (liste déroulante, filtres, fiches) | Créer, Lire, Modifier, Supprimer |

## Règles métiers
**Simples**
- RS1 : poids > 0 et ≤ 1000 kg ; quantité entière de 1 à 10 000 ; lieu obligatoire.
- RS2 : la filière et le déchet associé doivent exister en base.
- RS3 : une déclaration **validée** (ou rattachée à un traitement) n'est plus modifiable/supprimable côté Front.
- RS4 : une filière contenant des déchets, ou un déchet rattaché à un traitement, ne peut pas être supprimé.
- RS5 : identifiant de filière et code lot de traitement (`TR-xxx`) uniques.

**Avancées**
- RA1 : poids > 6 kg (`Dechet::SEUIL_LOURD_KG`) → redirection vers « Collecte lourde ».
- RA2 : CO₂ évité = Σ poids × facteur CO₂ de la filière (calculé en SQL).
- RA3 : détection de doublon (même nom + filière + lieu en moins de 10 min).
- RA4 : certification des traitements (`en_attente` → `en_cours` → `certifie` / `rejete`) : un lot certifié exige un taux de valorisation ≥ 50 %, valide le déchet associé et ne peut plus être supprimé.

## Sécurité et validation
- PDO uniquement, requêtes préparées ; échappement HTML via `h()` ; jeton CSRF sur tous les POST.
- Validation JavaScript (`assets/js/validation.js`) **et** PHP (`Dechet::validate()`, `Categorie::validate()`, `Traitement::validate()`).
- Back Office protégé par le rôle `admin` de la connexion principale.


## Déchets par compte (v15)

Chaque déchet est rattaché au compte qui l'a déclaré (`dechets.user_id`).
- Front Office : un utilisateur ne voit, ne modifie et ne supprime que ses propres déchets ; un nouveau compte a donc un registre vide et des statistiques à zéro.
- Back Office (admin) : voit toujours tous les déchets.
- La colonne `user_id` est créée automatiquement au premier chargement (ou via `install.sql`). Les anciens déchets (démo) n'ont pas de propriétaire : seuls les administrateurs les voient.
