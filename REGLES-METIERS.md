# Module « Plantes malades » — CRUD et règles métiers

## Entités et jointures
| Entité | Table | Lien |
|---|---|---|
| Utilisateur | `users` | 1 utilisateur → N déclarations |
| Maladie (catalogue) | `maladies` | 1 maladie → N déclarations |
| Déclaration de plante malade | `declarations` | `user_id` → `users.id` ; `maladie_id` → `maladies.id` |
| Suivi du traitement | `suivis` | `declaration_id` → `declarations.id` (1 déclaration → N suivis, 1 par jour) |

Jointures utilisées (voir `DeclarationModel` et `MaladieModel`) :
- `declarations LEFT JOIN maladies` : liste de l'utilisateur (nom, type et traitement de la maladie).
- `declarations INNER JOIN users LEFT JOIN maladies` : liste complète du Back Office.
- `maladies LEFT JOIN declarations ... GROUP BY` : nombre de déclarations par maladie.
- `declarations INNER JOIN users LEFT JOIN maladies` + sous-requêtes sur `suivis` : tableau de suivi du Back Office (nombre de suivis, dernier état, dernière date).

## CRUD
| | Front Office (utilisateur) | Back Office (admin) |
|---|---|---|
| **Déclarations** | Créer, lister (les siennes), modifier, supprimer, changer le statut | Lister (toutes), filtrer, changer le statut, supprimer |
| **Maladies** | Lecture (diagnostic, fiche de traitement : dose, fréquence, durée, mode d'emploi, conseil) | Créer, lister, modifier, supprimer |
| **Suivis** | Créer (suivi du jour) et lire l'historique de ses plantes | Lister (toutes), filtrer, voir l'historique, supprimer un suivi, exporter en CSV |
| **Utilisateurs** | Modifier son profil et son mot de passe | Créer, lister, changer le rôle, supprimer |

## Règles métiers simples
| N° | Règle |
|---|---|
| R1 | La date de plantation ne peut pas être après la date de déclaration |
| R2 | On ne peut pas déclarer une maladie dans le futur |
| R3 | « Malade depuis X jours » ne peut pas dépasser l'âge de la plante |
| R4 | Pas de doublon : même plante, même jour, même utilisateur (sauf plante guérie) |
| R5 | 10 déclarations actives maximum par utilisateur |
| R6 | Un utilisateur ne modifie / supprime que ses propres déclarations |
| R7 | La maladie choisie doit appartenir à la plante déclarée (changer de plante réinitialise le diagnostic) |
| R8 | Statut : à traiter → en traitement → guérie (pas de retour arrière ; seul l'admin peut rouvrir) |
| R9 | On ne peut pas démarrer le traitement sans avoir choisi la maladie |
| R10 | Une maladie du catalogue encore utilisée par des déclarations ne peut pas être supprimée |
| R11 | Au moins une partie touchée doit être cochée |

## Règles du suivi du traitement
| N° | Règle |
|---|---|
| S1 | On ne suit que ses propres plantes, déjà diagnostiquées et pas encore guéries |
| S2 | Le jour de suivi va de 1 à la durée de suivi de la maladie (colonne `duree_suivi_jours`) ; le numéro est attribué automatiquement |
| S3 | La date du suivi n'est pas dans le futur et pas avant la date de déclaration |
| S4 | Un seul suivi par date (et un seul par numéro de jour : clé unique `declaration_id, jour`) |
| S5 | Premier suivi : « à traiter » devient « en traitement » ; état « Guérie » : la déclaration devient « guérie » |
| S6 | Alerte Back Office : la plante s'aggrave, ou elle est en traitement sans suivi depuis 3 jours ou plus |

## Photo de profil
- Colonne `users.photo` (nom du fichier dans `php/uploads/`). Formats JPG, PNG ou WEBP, 2 Mo maximum, contrôle du vrai type du fichier (pas seulement l'extension).
- Le fichier est renommé de façon aléatoire (`u_<32 caractères>.ext`) ; l'ancienne photo est supprimée à chaque changement, et à la suppression du compte.
- La photo apparaît sur la page Mon profil, dans le menu du haut et sur la page Utilisateurs.

## Règles sur les utilisateurs (Back Office)
- Un administrateur ne peut ni changer son propre rôle, ni supprimer son propre compte.
- Il doit toujours rester au moins un administrateur.
- Supprimer un utilisateur supprime ses déclarations, leurs suivis et leurs photos (`ON DELETE CASCADE`).

## Règles métiers avancées
| N° | Fonctionnalité |
|---|---|
| A1 | **Niveau d'urgence** calculé : gravité (1-5) + 2 si voisines touchées + 1 si pas encore traitée + 1 si malade depuis 7 jours ou plus. ≥ 7 : Urgente, ≥ 5 : Moyenne, sinon Faible. Une plante guérie est « Résolue ». |
| A2 | **Maladie probable** suggérée d'après les symptômes cochés (comparaison avec les symptômes de chaque maladie de la même plante). |
| A3 | **Alerte foyer** (Back Office) : une maladie déclarée au moins 3 fois en 30 jours. |
| A4 | **Statistiques** (Back Office) : déclarations par statut, taux de guérison, maladies les plus déclarées. |

## Validation des formulaires
- **PHP** (obligatoire, côté serveur) : `DeclarationController::normaliser()` et `MaladieController::valider()` + `ReglesMetier`.
- **JavaScript** (confort) : `php/assets/validation.js`, activé par l'attribut `data-validate` des formulaires.

## Architecture MVC
- **Modèles** : `models/DeclarationModel.php`, `MaladieModel.php`, `SuiviModel.php`, `ReglesMetier.php`, `User.php` (PDO, requêtes préparées).
- **Vues** : `views/*.php` et `views/partials/*.php` (dont `traitement.php`, `suivi.php`, `admin_suivi.php`).
- **Contrôleurs** : `controllers/DeclarationController.php`, `MaladieController.php`, `SuiviController.php`, `AuthController.php`.
- **Routeur** : `index.php` (paramètre `action`).
