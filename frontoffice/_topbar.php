<?php
/**
 * Barre du haut commune aux pages du dossier frontoffice/ (Déchets, Naissances...).
 * Affiche le compte CONNECTÉ (nom, initiales, photo) comme les pages de php/index.php.
 * Prérequis : modules/dechets/config/bootstrap.php déjà chargé (session + getPDO() + h()).
 */
$tbNom = ''; $tbPhoto = null; $tbRole = 'user';
$tbConnecte = !empty($_SESSION['user_id']);
if ($tbConnecte) {
    $tbNom = 'Mon compte';
    try {
        $tbSt = getPDO()->prepare('SELECT username, photo, role FROM users WHERE id = ?');
        $tbSt->execute([(int)$_SESSION['user_id']]);
        if ($tbRow = $tbSt->fetch(PDO::FETCH_ASSOC)) {
            $tbNom = (string)$tbRow['username'];
            $tbPhoto = $tbRow['photo'] ?? null;
            $tbRole = (string)($tbRow['role'] ?? 'user');
        }
    } catch (Throwable $e) { /* barre affichée sans le nom si la lecture échoue */ }
}
$tbInit = strtoupper(substr($tbNom, 0, 2));
$tbAvatar = ($tbPhoto && preg_match('/^u_[a-f0-9]{32}\.(jpg|png|webp)$/', (string)$tbPhoto))
    ? ' style="background:url(\'../php/uploads/' . h($tbPhoto) . '\') center/cover no-repeat;color:transparent"' : '';
?>
    <header class="topbar">
        <form class="recherche" action="../php/index.php" method="get"><input type="hidden" name="action" value="plantes"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" placeholder="Rechercher une plante, une maladie..." aria-label="Rechercher"></form>
        <div class="topbar-droite">
            <a class="ico-btn" href="../php/index.php?action=suivi" title="Alertes" data-tb="notif"><i class="fa-regular fa-bell"></i><b hidden></b></a>
            <a class="ico-btn" href="../php/index.php?action=messages" title="Messages" data-tb="msg"><i class="fa-regular fa-envelope"></i><b hidden></b></a>
<?php if ($tbConnecte): ?>
            <div class="profil-menu">
                <button type="button" class="profil-mini" id="profilBtn" aria-haspopup="true" aria-expanded="false" aria-controls="profilListe"><span class="avatar c1"<?= $tbAvatar ?>><?= h($tbInit) ?></span><span><?= h($tbNom) ?></span><i class="fa-solid fa-chevron-down pl-fleche"></i></button>
                <div class="profil-liste" id="profilListe" role="menu" hidden>
                    <div class="pl-tete"><b><?= h($tbNom) ?></b><small><?= $tbRole === 'admin' ? 'Administrateur' : 'Agriculteur' ?></small></div>
                    <a role="menuitem" href="../php/index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
                    <a role="menuitem" href="../php/index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
                    <a role="menuitem" href="../php/index.php?action=plantes"><i class="fa-solid fa-virus"></i> Mes plantes</a>
                    <?php if ($tbRole === 'admin'): ?><a role="menuitem" href="../php/index.php?action=admin_home"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
                    <a role="menuitem" class="pl-sortie" href="../php/index.php?action=logout"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
                </div>
            </div>
<?php else: ?>
            <a class="profil-mini" href="../php/index.php?action=login"><span class="avatar c1"><i class="fa-solid fa-user"></i></span><span>Se connecter</span></a>
<?php endif; ?>
        </div>
    </header>
