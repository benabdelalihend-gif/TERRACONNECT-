<?php /** En-tête + menu Front Office. Variables : $title, $active, $user, $csrfToken, $h. */
$initiales = strtoupper(substr($user->getUsername(), 0, 2)); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - <?= $h($title) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../../../css/style.css') ?>">
    <script src="../js/theme.js"></script>
    <link rel="stylesheet" href="assets/auth.css">
    <?php foreach (($extraCss ?? []) as $css): ?><link rel="stylesheet" href="<?= $h($css) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $css) ?>"><?php endforeach; ?>
    <script src="../js/topbar.js" defer></script>
</head>
<body>
<aside class="sidebar">
        <a class="logo" href="index.php?action=plantes"><img src="../logo.png" alt="Logo TerraConnect"><span>TerraConnect</span></a>
        <nav>
            <a class="lien" href="../index.html"><i class="fa-solid fa-house"></i> Accueil</a>
            <a class="lien<?= $active === 'plantes' ? ' actif' : '' ?>" href="index.php?action=plantes"><i class="fa-solid fa-virus"></i> Déclarer une plante malade</a>
            <a class="lien<?= $active === 'suivi' ? ' actif' : '' ?>" href="index.php?action=suivi"><i class="fa-solid fa-calendar-check"></i> Suivi du traitement</a>
            <a class="lien" href="../plantations/plantations.php"><i class="fa-solid fa-seedling"></i> Plantations</a>
            <a class="lien" href="../plantations/suivi.php"><i class="fa-solid fa-chart-line"></i> Suivi agricole</a>
            <a class="lien<?= $active === 'meteo' ? ' actif' : '' ?>" href="meteo.php"><i class="fa-solid fa-cloud-sun"></i> Météo agricole</a>
            <a class="lien" href="../frontoffice/conseils.php"><i class="fa-solid fa-lightbulb"></i> Conseils</a>
            <a class="lien" href="../frontoffice/dechets.php"><i class="fa-solid fa-recycle"></i> Déchets</a>
            <a class="lien" href="../frontoffice/naissances.php"><i class="fa-solid fa-paw"></i> Naissances</a>
            <a class="lien" href="index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
            <a class="lien<?= $active === 'parametres' ? ' actif' : '' ?>" href="index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
        </nav>
        <div class="deconnexion">
            <?php if ($user->getRole() === 'admin'): ?><a class="lien" href="index.php?action=admin_home"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
            <form action="index.php?action=logout" method="post"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit" class="lien" style="background:none;border:0;cursor:pointer;font:inherit;color:inherit;"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button></form></div>
    </aside>
    <div class="contenu">
    <header class="topbar">
        <form class="recherche" action="index.php" method="get"><input type="hidden" name="action" value="plantes"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= $h((string) ($q ?? '')) ?>" placeholder="Rechercher une plante, une maladie..." aria-label="Rechercher"></form>
        <div class="topbar-droite">
            <a class="ico-btn" href="../frontoffice/suivi.html" title="Alertes" data-tb="notif"><i class="fa-regular fa-bell"></i><b hidden></b></a>
            <a class="ico-btn" href="index.php?action=messages" title="Messages" data-tb="msg"><i class="fa-regular fa-envelope"></i><b hidden></b></a>
            <div class="profil-menu">
                <button type="button" class="profil-mini" id="profilBtn" aria-haspopup="true" aria-expanded="false" aria-controls="profilListe"><span class="avatar c1"<?= User::avatarStyle($user->getPhoto()) ?>><?= $h($initiales) ?></span><span><?= $h($user->getUsername()) ?></span><i class="fa-solid fa-chevron-down pl-fleche"></i></button>
                <div class="profil-liste" id="profilListe" role="menu" hidden>
                    <div class="pl-tete"><b><?= $h($user->getUsername()) ?></b><small><?= $user->getRole() === 'admin' ? 'Administrateur' : 'Agriculteur' ?></small></div>
                    <a role="menuitem" href="index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
                    <a role="menuitem" href="index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
                    <a role="menuitem" href="index.php?action=plantes"><i class="fa-solid fa-virus"></i> Mes plantes</a>
                    <?php if ($user->getRole() === 'admin'): ?><a role="menuitem" href="index.php?action=admin_home"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
                    <form action="index.php?action=logout" method="post"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit" role="menuitem" class="pl-sortie"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button></form>
                </div>
            </div>
        </div>
    </header>
<main>
