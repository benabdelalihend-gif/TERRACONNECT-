TERRACONNECT — VERSION AVEC CARTE ET METEO AUTOMATIQUE

TECHNOLOGIES
- PHP + MySQL (XAMPP)
- Leaflet + OpenStreetMap pour choisir le point de la parcelle
- Open-Meteo pour récupérer les prévisions sans clé API

INSTALLATION SUR WINDOWS / XAMPP
1. Décompresser le dossier terraconnect dans C:\xampp\htdocs\
2. Ouvrir XAMPP Control Panel et démarrer Apache et MySQL.
3. Ouvrir http://localhost/terraconnect/ dans Chrome ou Edge.
4. Créer un compte agriculteur.
5. Ajouter une parcelle : nom, culture, superficie, puis cliquer sur la carte.
6. Cliquer sur « Actualiser la météo » pour obtenir les prévisions et calculer les alertes.

IMPORTANT
- Le PC doit avoir une connexion Internet pour charger les tuiles OpenStreetMap et appeler Open-Meteo.
- Aucun GPS matériel n'est nécessaire : l'utilisateur clique sur la carte pour poser un point.
- Les coordonnées sont enregistrées automatiquement en latitude/longitude.
- Les prévisions sont fournies pour 7 jours. Elles sont actualisées quand l'utilisateur clique sur le bouton.
- Les alertes sont des indicateurs de risque simples basés sur des seuils météo, pas des avis officiels ni des certitudes.
- Le faible cumul de pluie sur 7 jours est seulement un indicateur de vigilance sécheresse ; ce n'est pas une mesure de l'humidité du sol.
- Le code météo Open-Meteo peut signaler des orages, mais cette version ne prétend pas prédire la grêle avec certitude.
- L'accès au backoffice historique admin.php est verrouillé (session is_admin) pour éviter qu'un compte agriculteur consulte/modifie les parcelles des autres. Aucun compte administrateur n'est créé automatiquement.

BASE DE DONNEES
- config/db.php crée la base terraconnect et les tables manquantes, puis ajoute les colonnes nécessaires sans supprimer les données existantes.
- database.sql est désormais non destructif. Ne pas utiliser d'ancien script SQL contenant DROP TABLE sur une base qui contient des données à conserver.
- Identifiants MySQL par défaut dans config/db.php : root, mot de passe vide, ports 3306 et 3307. Adaptez-les si votre XAMPP est configuré autrement.

LIMITES DE CETTE VERSION
- Les alertes sont recalculées lors de l'actualisation météo, pas en arrière-plan. Pour une mise à jour automatique quotidienne, il faudra hébergement + tâche cron.
- La carte est un sélecteur de point, pas un tracé des limites cadastrales de toute la parcelle.
- Pour déployer le site afin que le professeur le teste depuis un autre ordinateur, il faudra l'héberger sur un serveur accessible sur Internet ou le réseau local.
