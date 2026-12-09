<?php
// Espace UTILISATEUR - Déchets : page enveloppe (menu TerraConnect) qui affiche le module PHP dans un cadre.
declare(strict_types=1);
require_once __DIR__ . '/../modules/dechets/config/bootstrap.php';
Auth::exigerUtilisateur();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - Déchets agricoles</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/theme.js"></script>
</head>
<body>

<aside class="sidebar">
        <a class="logo" href="plantes.html"><img src="../logo.png" alt="Logo TerraConnect"><span>TerraConnect</span></a>
        <nav>
            <a class="lien" href="../php/index.php?action=plantes"><i class="fa-solid fa-virus"></i> Déclarer une plante malade</a>
            <a class="lien" href="../php/index.php?action=suivi"><i class="fa-solid fa-calendar-check"></i> Suivi du traitement</a>
            <a class="lien" href="plantations.html"><i class="fa-solid fa-seedling"></i> Plantations</a>
            <a class="lien" href="conseils.html"><i class="fa-solid fa-lightbulb"></i> Conseils</a>
            <a class="lien actif" href="dechets.php"><i class="fa-solid fa-recycle"></i> Déchets</a>
            <a class="lien" href="naissances.html"><i class="fa-solid fa-paw"></i> Naissances</a>
            <a class="lien" href="../php/index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
            <a class="lien" href="../php/index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
        </nav>
        <div class="deconnexion">
            <?php if (Auth::estAdmin()): ?><a class="lien" href="../backoffice/dechets/index.php"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
            <form action="../php/index.php?action=logout" method="post"><?= Csrf::field() ?><button type="submit" class="lien" style="background:none;border:0;cursor:pointer;font:inherit;color:inherit;"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button></form>
        </div>
    </aside>

    <div class="contenu">
    <header class="topbar">
        <form class="recherche" action="plantes.html" method="get"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" placeholder="Rechercher une plante, une maladie..." aria-label="Rechercher"></form>
        <div class="topbar-droite">
            <a class="ico-btn" href="suivi.html" title="Alertes"><i class="fa-regular fa-bell"></i><b>3</b></a>
            <a class="ico-btn" href="conseils.html" title="Messages"><i class="fa-regular fa-envelope"></i><b>1</b></a>
            <a class="profil-mini" href="profil.html"><span class="avatar c1">AB</span><span>Mon profil</span></a>
        </div>
    </header>

<main style="padding:0;">
    <iframe src="dechets/index.php" title="Gestion des déchets TerraConnect" style="display:block;width:100%;min-height:calc(100vh - 130px);border:none;background:#E8F3DF;"></iframe>
</main>

<footer>© 2026 TerraConnect - Agriculture durable</footer>
    </div>

</body>
</html>
