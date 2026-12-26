# Organisation Git et GitHub Project

Ne pas publier de faux historique. Les commandes suivantes sont un exemple pour intégrer cette version dans le dépôt d'équipe existant, après sauvegarde et accord des autres membres. Vérifier la branche principale (`main` ou autre) avec `git branch -a`.

```bash
git status
git switch main
git pull --ff-only
git switch -c feature/agro-meteo-crud
```

Intégrer les fichiers du module en plusieurs changements cohérents et tester chaque changement. Exemple de messages de commits (ne committer que les fichiers effectivement modifiés) :

```bash
git add database.sql demo.sql config/db.php
git commit -m "feat(db): protect parcel relations and forecast uniqueness"
git add includes/entities.php includes/repository.php includes/agro_logic.php includes/validation.php
git commit -m "feat(meteo): implement CRUD and weather rules"
git add index.php admin.php login.php api.php includes/bootstrap.php includes/office.php includes/views.php script.js style.css .htaccess config/.htaccess includes/.htaccess
git commit -m "feat(ui): share office forms and validate inputs"
git add README.md docs tests .gitignore
git commit -m "test(docs): add validation cases and demo guide"
git push -u origin feature/agro-meteo-crud
```

Créer une pull request vers la branche d'intégration, demander une revue, corriger les conflits sans supprimer le travail des autres membres. Les chemins peuvent différer dans le dépôt réel : adapter les commandes. Si le dépôt dispose déjà d'une authentification, d'une navigation ou d'une couche de données commune, réutiliser ces composants au lieu de les dupliquer.

## Project Board — tâches proposées

| Issue | Critères d'acceptation | Statut initial |
|---|---|---|
| CRUD parcelles/prévisions | Les deux offices et la jointure | Todo |
| CRUD relevés/planifications/alertes | Création, lecture, édition, suppression | Todo |
| Règles météo | Recalcul et diagnostic explicable | Todo |
| Validation PHP et JS | Cas limites, désactivation JS | Todo |
| Interface commune | Responsive et homogène | Todo |
| Tests MySQL et démo | Résultats vérifiables | Todo |
| Documentation IA | Déclaration fidèle et revue critique | Todo |

Dans GitHub : ouvrir Projects → New project → Board ; ajouter les issues existantes, affecter les vrais responsables, utiliser Todo / In progress / In review / Done, relier les PR aux issues. Déplacer une tâche à Done seulement après vérification. Conserver les captures et liens pour la soutenance. Aucune branche, PR ni issue distante n'a été créée automatiquement.
