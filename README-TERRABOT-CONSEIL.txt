TERRABOT DU MODULE CONSEIL — INSTALLATION

Ce chatbot est indépendant du TerraBot PHP du module Plantations/Suivi.
Les deux bots restent séparés et chacun garde son propre fonctionnement.

1. Dans le dossier principal terraconnect, ouvrez .env.
2. Remplacez PASTE_YOUR_NEW_GROQ_API_KEY_HERE par votre NOUVELLE clé Groq.
   Ne mettez jamais la clé dans un fichier JavaScript ou dans une page HTML.
3. Installez Node.js si nécessaire. Aucune dépendance npm supplémentaire n'est requise.
4. Lancez XAMPP Apache + MySQL et ouvrez le site comme d'habitude :
   http://localhost/terraconnect/php/index.php
5. Pour utiliser votre bot sur la page Conseil, double-cliquez sur
   start-terrabot-conseil.bat et laissez la fenêtre ouverte.
6. Ouvrez la page Conseil depuis le site XAMPP. Votre chat Conseil utilise
   l'API Node locale http://localhost:3000.

LE BOT DE VOTRE AMI
Le bot PHP de votre ami reste dans plantations/includes/terrabot.php,
plantations/api/terrabot.php et son interface de suivi. Il n'est pas remplacé.

SECURITE
La clé Groq précédemment présente dans le fichier terrabot-config.js a été
exposée dans l'archive d'origine. Révoquez-la et utilisez une nouvelle clé.
Le fichier .env est ignoré par Git. Ne partagez pas le .env contenant la clé.
