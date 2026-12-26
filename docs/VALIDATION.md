# Scénario de démonstration et recette

## Démo métier (5–7 minutes)

1. Se connecter en administrateur, présenter les données et la vue globale. Créer une parcelle « Démo Nord », blé dur, 2.50 ha, GPS `36.81, 10.18`.
2. Créer une prévision pour cette parcelle à la date du jour : min 10 °C, max 23 °C, pluie 0 mm, humidité 55 %, vent 10 km/h. Montrer le nom de la parcelle dans le tableau (jointure).
3. Ouvrir le frontoffice, choisir Démo Nord et créer une planification « Pulvérisation / Traitement » pour cette date. Le diagnostic affiché est FAVORABLE. Le statut doit être enregistré, même sans JavaScript.
4. Modifier la prévision : pluie 15 mm et vent 28 km/h. Revenir aux activités : la recommandation devient DECONSEILLE sans modifier la planification. Expliquer la transaction et le LEFT JOIN.
5. Ajouter un relevé manuel (temp. 18 °C, pluie 0 mm, humidité du sol 45 %), le modifier puis le supprimer. Ajouter une alerte forte pluie, l'acquitter, modifier sa criticité puis la supprimer.
6. Montrer le refus d'une température min supérieure à max, d'une humidité supérieure à 100 et d'une prévision en doublon. Répéter avec JS désactivé pour prouver la validation PHP.
7. Tenter de supprimer la parcelle liée (refus). Supprimer la prévision : l'activité repasse à VIGILANCE. Supprimer l'activité, puis la parcelle. Montrer l'absence de données orphelines.
8. Terminer sur le dépôt Git réel, les commits de module, les issues et la déclaration IA.

## Recette manuelle (à exécuter)

| Cas | Résultat attendu |
|---|---|
| Connexion agriculteur puis accès admin | Formulaire de connexion admin, pas de données du backoffice |
| Connexion admin | Accès backoffice et frontoffice |
| Les 5 modules dans chacun des 2 offices | Créer, lire, modifier et supprimer un enregistrement fictif |
| Filtre parcelle au frontoffice | Seules les lignes associées sont affichées, hors catalogue parcelles |
| Modifier la parcelle d'une prévision | Nouvelle relation, recalcul des plans des anciennes et nouvelles dates/parcelles |
| Annuler une édition | Retour à la liste, sans changement |
| Rafraîchir après un POST réussi | Pas de duplication (PRG) |
| Prévision en double | Message d'erreur, une seule ligne persistée |
| Jeton CSRF manquant ou altéré | HTTP 403 |
| Texte `<script>alert(1)</script>` dans une alerte | Affiché en texte, aucun script exécuté |
| API avec date/activité invalide | HTTP 422 JSON |
| API sans session | HTTP 401 JSON |
| Aucune parcelle | État vide ; création de parcelle proposée |
| Affichage à 375 px | Navigation et formulaires utilisables ; tableau défilant |
| Base indisponible | Message utilisateur générique, détails dans les logs |

## Résultats réellement obtenus

- Tests unitaires PHP : 34/34 réussis dans l'environnement de préparation.
- Syntaxe PHP et JavaScript : contrôlée.
- Intégration PDO/MySQL : script fourni, non exécuté dans cet environnement (pilote `pdo_mysql` et serveur MySQL absents).
- Recette navigateur sur XAMPP : à exécuter sur le poste de l'étudiant. Aucun résultat de recette n'est revendiqué avant exécution.

- Tests HTTP locaux (serveur PHP, sans MySQL) : 8/8 réussis — connexion des deux comptes, restrictions admin, CSRF, API 401/422 et erreur DB 503.
