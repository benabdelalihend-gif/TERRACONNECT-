<?php
/** @var string $titre */
/** @var string $actif       'accueil' | 'plantations' | 'suivi' */
/** @var string $sousTitre   (facultatif) phrase d'introduction affichée dans l'en-tête de la page */
/** @var bool   $sansHero    (facultatif) true = pas de bandeau de titre (page d'accueil) */
require_once __DIR__ . '/functions.php';
$sousTitre = $sousTitre ?? '';
$sansHero  = $sansHero ?? false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= h(csrf_token()) ?>">
    <meta name="description" content="TerraConnect : gérez vos plantations, suivez chaque intervention et recevez les conseils de TerraBot, votre assistant agricole.">
    <meta name="theme-color" content="#1d5a3b">
    <title><?= $actif === 'accueil' ? 'TerraConnect - Agriculture durable et connectée' : 'TerraConnect - ' . h($titre) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3">
    <script src="../js/accent.js"></script>
    <script src="../js/topbar.js" defer></script>
</head>
<body>

<?php
/* Barre du haut commune (recherche, alertes, messages, compte) */
$tbNom = 'Mon compte'; $tbPhoto = null; $tbRole = 'user';
try {
    $tbSt = db()->prepare('SELECT username, photo, role FROM users WHERE id = ?');
    $tbSt->execute([(int)($_SESSION['user_id'] ?? 0)]);
    if ($tbRow = $tbSt->fetch(PDO::FETCH_ASSOC)) {
        $tbNom = (string)$tbRow['username']; $tbPhoto = $tbRow['photo'] ?? null; $tbRole = (string)($tbRow['role'] ?? 'user');
    }
} catch (Throwable $e) { /* barre affichée sans le nom si la lecture échoue */ }
$tbInit = strtoupper(substr($tbNom, 0, 2));
$tbAvatar = ($tbPhoto && preg_match('/^u_[a-f0-9]{32}\.(jpg|png|webp)$/', (string)$tbPhoto))
    ? ' style="background:url(\'../php/uploads/' . h($tbPhoto) . '\') center/cover no-repeat;color:transparent"' : '';
?>
<div class="tc-topbar">
    <form class="tc-recherche" action="../php/index.php" method="get"><input type="hidden" name="action" value="plantes"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" placeholder="Rechercher une plante, une maladie..." aria-label="Rechercher"></form>
    <div class="tc-droite">
        <a class="tc-ico" href="../php/index.php?action=suivi" title="Alertes" data-tb="notif"><i class="fa-regular fa-bell"></i><b hidden></b></a>
        <a class="tc-ico" href="../php/index.php?action=messages" title="Messages" data-tb="msg"><i class="fa-regular fa-envelope"></i><b hidden></b></a>
        <div class="tc-profil" id="tcProfil">
            <button type="button" class="tc-profil-btn" id="tcProfilBtn" aria-haspopup="true" aria-expanded="false" aria-controls="tcProfilListe"><span class="tc-avatar"<?= $tbAvatar ?>><?= h($tbInit) ?></span><span><?= h($tbNom) ?></span><i class="fa-solid fa-chevron-down tc-fleche"></i></button>
            <div class="tc-liste" id="tcProfilListe" role="menu" hidden>
                <a role="menuitem" href="../php/index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
                <a role="menuitem" href="../php/index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
                <a role="menuitem" href="../php/index.php?action=plantes"><i class="fa-solid fa-virus"></i> Mes plantes</a>
                <?php if ($tbRole === 'admin'): ?><a role="menuitem" href="../php/index.php?action=admin_home"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
                <a role="menuitem" class="tc-sortie" href="../php/index.php?action=logout"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
  var b = document.getElementById('tcProfilBtn'), l = document.getElementById('tcProfilListe'), w = document.getElementById('tcProfil');
  if (!b || !l) return;
  function o(v) { l.hidden = !v; b.setAttribute('aria-expanded', v ? 'true' : 'false'); w.classList.toggle('ouvert', v); }
  b.addEventListener('click', function (e) { e.stopPropagation(); o(l.hidden); });
  document.addEventListener('click', function (e) { if (!l.hidden && !l.contains(e.target)) o(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !l.hidden) { o(false); b.focus(); } });
})();
</script>

<header class="navbar" id="navbar">
    <div class="conteneur">
        <a class="logo" href="../php/index.php?action=plantes" aria-label="TerraConnect - espace membre">
            <img src="assets/img/logo.png" alt="" onerror="this.style.display='none'">
            <span>Terra<b>Connect</b></span>
        </a>
        <button type="button" class="burger" id="burger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="menu"><i class="fa-solid fa-bars"></i></button>
        <nav class="menu" id="menu" aria-label="Navigation principale">
            <a class="lien<?= $actif === 'accueil' ? ' actif' : '' ?>" href="../php/index.php?action=plantes"><i class="fa-solid fa-house"></i> Accueil</a>
            <a class="lien<?= $actif === 'plantations' ? ' actif' : '' ?>" href="plantations.php"><i class="fa-solid fa-seedling"></i> Plantations</a>
            <a class="lien<?= $actif === 'suivi' ? ' actif' : '' ?>" href="suivi.php"><i class="fa-solid fa-clipboard-list"></i> Suivi</a>
            <a class="lien" href="../php/meteo.php"><i class="fa-solid fa-cloud-sun"></i> Météo agricole</a>
            <a class="btn petit" href="plantations.php#formulaire"><i class="fa-solid fa-plus"></i> Nouvelle plantation</a>
        </nav>
    </div>
</header>

<?php if (!$sansHero): ?>
<section class="page-hero">
    <div class="conteneur">
        <div class="fil"><a href="../php/index.php?action=plantes">Accueil</a> <i class="fa-solid fa-chevron-right" style="font-size:10px"></i> <span><?= h($titre) ?></span></div>
        <h1><?= h($titreH1 ?? $titre) ?></h1>
        <?php if ($sousTitre !== ''): ?><p><?= h($sousTitre) ?></p><?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!$sansHero): ?><main class="avec-hero"><div class="conteneur"><?php endif; ?>
