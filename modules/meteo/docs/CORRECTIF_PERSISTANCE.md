# Correctif de persistance — TerraConnect météo

Appliquer sur la version TerraConnect_navigation_corrigee.zip (ou sur la version intégrée avec les menus déjà corrigés).
1. Sauvegarder le dossier actuel. Extraire ce ZIP à la racine `C:/xampp/htdocs/terraconnect/` en conservant les chemins et remplacer uniquement les six fichiers météo.
2. Actualiser avec Ctrl+F5. Aucune réimportation SQL nécessaire si les tables météo existent.
3. Modifier une parcelle. Après succès, relever le nom de table et l’ID affichés. Ouvrir phpMyAdmin, base terraconnect, puis table meteo_parcelles et actualiser.
4. En cas d'échec, relever le message d'erreur et consulter C:/xampp/apache/logs/error.log ou le fichier error_log configuré dans php.ini. Ne pas partager de mots de passe.

Requêtes de diagnostic en lecture seule :
```sql
SELECT DATABASE(), @@port;
SELECT id, owner_id, nom, culture, superficie, coords FROM terraconnect.meteo_parcelles ORDER BY id DESC;
```
Comparer la base et le port au Backoffice météo. Les anciennes tables sans préfixe ne sont pas utilisées.

Le correctif isole le validateur JS météo, rend les cibles des formulaires explicites, relit les enregistrements avant le commit, distingue absence de changement et modification effective, affiche la table et l'ID, et sélectionne la parcelle créée/modifiée. Il ne modifie aucun fichier partagé ni aucune table.

Tests: 39 tests unitaires réussis, syntaxe PHP et JS validée. Les tests MySQL restent à exécuter sur XAMPP : le runtime ne dispose pas du pilote PDO MySQL. La cause sur le poste utilisateur n'est pas encore confirmée.
