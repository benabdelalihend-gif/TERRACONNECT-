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
    <script src="../js/topbar.js" defer></script>
    <script src="../js/menu-profil.js" defer></script>
</head>
<body>

<aside class="sidebar" data-actif="dechets"></aside>
    <script src="../js/menu.js"></script>

    <div class="contenu">
<?php require __DIR__ . '/_topbar.php'; ?>

<main style="padding:0;">
    <iframe src="dechets/index.php" title="Gestion des déchets TerraConnect" style="display:block;width:100%;min-height:calc(100vh - 130px);border:none;background:var(--c-e8f3df,#E8F3DF);"></iframe>
</main>

<footer>© 2026 TerraConnect - Agriculture durable</footer>
    </div>

</body>
</html>
