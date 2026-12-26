<?php
/** En-tête + menu du Back Office. Variables : $title, $active, $user, $csrfToken, $h. */
$lien = fn(string $cle, string $href, string $icone, string $texte): string =>
    '<a class="lien' . ($active === $cle ? ' actif' : '') . '" href="' . $href . '"><i class="fa-solid ' . $icone . '"></i> ' . $texte . '</a>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - <?= $h($title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/theme.js"></script>
    <link rel="stylesheet" href="assets/auth.css">
    <?php foreach (($extraCss ?? []) as $css): ?><link rel="stylesheet" href="<?= $h($css) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $css) ?>"><?php endforeach; ?>
</head>
<body>
<aside class="sidebar">
    <a class="logo" href="index.php?action=admin_home"><img src="../logo.png" alt="Logo TerraConnect"><span>TerraConnect</span></a>
    <div class="role"><i class="fa-solid fa-user-shield"></i> ADMINISTRATION</div>
    <nav>
        <?= $lien('home', 'index.php?action=admin_home', 'fa-gauge', 'Tableau de bord') ?>
        <?= $lien('declarations', 'index.php?action=admin_declarations', 'fa-virus', 'Déclarations') ?>
        <?= $lien('suivi', 'index.php?action=admin_suivi', 'fa-calendar-check', 'Suivi du traitement') ?>
        <?= $lien('maladies', 'index.php?action=admin_maladies', 'fa-pills', 'Catalogue des maladies') ?>
        <?= $lien('dechets', '../backoffice/dechets/index.php', 'fa-recycle', 'Déchets & traitements') ?>
        <?= $lien('meteo', 'meteo_admin.php', 'fa-cloud-sun', 'Météo agricole') ?>
        <?= $lien('messages', 'index.php?action=admin_messages', 'fa-envelope', 'Messagerie') ?>
        <?= $lien('users', 'index.php?action=admin', 'fa-users', 'Utilisateurs') ?>
        <a class="lien" href="index.php?action=plantes"><i class="fa-solid fa-arrow-up-right-from-square"></i> Voir le site</a>
    </nav>
    <div class="deconnexion">
        <form action="index.php?action=logout" method="post">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <button type="submit" class="lien" style="background:none;border:0;cursor:pointer;font:inherit;color:inherit;"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button>
        </form>
    </div>
</aside>
<div class="contenu">
<main>
