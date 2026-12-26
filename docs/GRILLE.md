# Correspondance avec la grille d’évaluation

Les huit sous-critères totalisent 100 points (45 + 30 + 15 + 10). Les intitulés des deux premiers axes indiquent toutefois 40 et 35 points. Faire confirmer la répartition par l'enseignant. Ce document ne constitue pas une note attribuée.

| Critère | Max | Preuve fournie / à montrer |
|---|---:|---|
| 1.1 CRUD de deux entités liées | 15 | Les cinq CRUD sont implémentés dans les deux espaces. Démontrer particulièrement Parcelles → Prévisions (FK + JOIN) ; Planifications → Prévisions (LEFT JOIN). |
| 1.2 Fonctionnalités et règles métier | 15 | Moteur météo, recommandations explicables, recalcul après changement, détection des doublons, protection suppression et acquittement. |
| 1.3 Compréhension et architecture | 15 | Expliquer la circulation des données, `office.php`, `repository.php`, `validation.php`, `agro_logic.php`, PDO, CSRF, PK/FK et transactions. La compréhension reste individuelle. |
| 2.1 Contrôle PHP et JS | 10 | Montrer erreurs JS puis désactiver JS et soumettre la même saisie : PHP la refuse. Vérifier les limites, dates, options, GPS et relation. |
| 2.2 Template / ergonomie | 10 | Template et CSS identiques dans les deux offices, libellés, navigation, feedback, responsive. Intégrer au véritable template de l’équipe si différent. |
| 2.3 Démonstration | 10 | Suivre `VALIDATION.md` et exécuter les scénarios avant la soutenance. |
| 3.1 Git / branches | 10 | Utiliser une vraie branche de module, commits significatifs individuels et pull request ; voir `GITHUB.md`. |
| 3.2 GitHub Project Board | 5 | Créer les issues, assigner les tâches, déplacer les statuts et lier les PR. Preuves réelles à produire. |
| 4.1 Usage IA | 10 | Déclaration transparente et vérification critique. Voir `USAGE_IA.md` ; adapter au barème N1–N5 officiel. |

## Avant la validation

- Confirmer avec l'enseignant les deux entités attribuées et les éventuelles règles d'accès spécifiques.
- Exécuter les tests MySQL et les tests navigateur sur XAMPP.
- Intégrer les modifications à la branche du module, sans écraser le template commun ni les autres modules.
- Préparer les preuves Git et Project Board et savoir expliquer les choix.
