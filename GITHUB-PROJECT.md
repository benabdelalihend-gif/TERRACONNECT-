# Git et GitHub Projects

## 1. Initialiser le dépôt (une seule fois)
```
cd C:\xampp\htdocs\terraconnect
git init
git add .
git commit -m "chore: projet TerraConnect de départ"
git branch -M main
git remote add origin https://github.com/TON-COMPTE/terraconnectprime.git
git push -u origin main
```

## 2. Tableau GitHub Projects (Board)
Crée un projet « Board » avec les colonnes **À faire / En cours / Terminé**, puis ajoute ces tâches (issues) :

| Tâche | Colonne |
|---|---|
| Créer la table `maladies` et les données du catalogue | Terminé |
| Ajouter la clé étrangère `declarations.maladie_id` (jointure) | Terminé |
| CRUD déclarations — Front Office (créer, lister, modifier, supprimer) | Terminé |
| CRUD maladies — Back Office | Terminé |
| Liste des déclarations (JOIN users + maladies) — Back Office | Terminé |
| Modèles `DeclarationModel`, `MaladieModel` (MVC + PDO) | Terminé |
| Validation PHP des formulaires | Terminé |
| Validation JavaScript des formulaires | Terminé |
| Règles métiers simples R1 à R11 | Terminé |
| Règles métiers avancées A1 à A4 | En cours |
| Tests manuels de tous les formulaires | À faire |
| Préparer la démonstration pour la séance de coaching | À faire |

## 3. Messages de commit conseillés (un commit par étape)
```
git add php/sql/schema.sql
git commit -m "feat(db): ajout de la table maladies et de la cle etrangere maladie_id"

git add php/models
git commit -m "feat(model): DeclarationModel, MaladieModel et ReglesMetier (PDO)"

git add php/controllers php/index.php
git commit -m "feat(controller): CRUD declarations et maladies avec validation PHP"

git add php/views php/assets
git commit -m "feat(view): formulaires, liste des plantes malades et pages Back Office"

git add php/assets/validation.js
git commit -m "feat(validation): validation JavaScript des formulaires"

git add REGLES-METIERS.md GITHUB-PROJECT.md .gitignore
git commit -m "docs: regles metiers, suivi des taches et .gitignore"
git push
```
