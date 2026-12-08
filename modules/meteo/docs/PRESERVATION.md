# Contrôle de préservation

Comparaison octet par octet avec `integration.zip` : **362 fichiers initiaux, 359 strictement identiques, 3 fichiers contenant chacun une seule ligne ajoutée, 0 fichier supprimé**. Les modules santé, plantations, déchets, les scripts SQL d’origine, les fichiers CSS/JS partagés et la copie imbriquée sont intacts.

Fichiers existants ayant reçu un lien :
- `index.html` : carte service Météo agricole.
- `php/views/partials/front_top.php` : lien Frontoffice.
- `php/views/partials/admin_top.php` : lien Backoffice.

Aucune autre modification de contenu initial. Ce contrôle est distinct d’un test de fonctionnement. La base SQL et les parcours authentifiés nécessitent XAMPP.

L’archive source contenait un fichier `.env`, conservé sans modification dans l’archive complète afin de ne pas altérer le projet fourni. Ne pas le publier ou le partager s’il contient des secrets. Le paquet de fusion ne contient pas ce fichier.
