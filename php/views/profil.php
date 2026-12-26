<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$roleLabel = $user->getRole() === 'admin' ? 'Administrateur' : 'Utilisateur';
$initiales = strtoupper(substr($user->getUsername(), 0, 2));
$aPhoto = $user->getPhoto() !== null;
$since = $user->getCreatedAt() !== '' ? date('d/m/Y', strtotime($user->getCreatedAt())) : '-';

$etapes = [
    ['icone' => 'fa-user',        'nom' => 'Nom et email',              'ok' => true],
    ['icone' => 'fa-shield-halved','nom' => 'Mot de passe sécurisé',    'ok' => true],
    ['icone' => 'fa-seedling',    'nom' => 'Première plante déclarée',  'ok' => $nbDeclarations >= 1],
    ['icone' => 'fa-envelope-circle-check', 'nom' => 'Compte activé',   'ok' => true],
    ['icone' => 'fa-camera',      'nom' => 'Photo de profil',           'ok' => $aPhoto],
];
$faites = count(array_filter($etapes, fn($e) => $e['ok']));
$pct = (int) round($faites / count($etapes) * 100);
$circ = 2 * M_PI * 52; // rayon 52
$decal = $circ * (1 - $pct / 100);


$badges = [
    ['icone' => 'fa-seedling',    'nom' => 'Première pousse',   'cond' => 'Compte créé',          'val' => 1,               'max' => 1,  'teinte' => 'vert'],
    ['icone' => 'fa-eye',         'nom' => 'Œil de lynx',       'cond' => '1re plante déclarée',  'val' => $nbDeclarations, 'max' => 1,  'teinte' => 'bleu'],
    ['icone' => 'fa-tree',        'nom' => 'Gardien du verger', 'cond' => '5 déclarations',       'val' => $nbDeclarations, 'max' => 5,  'teinte' => 'orange'],
    ['icone' => 'fa-heart-pulse', 'nom' => 'Main verte',        'cond' => '1re plante guérie',    'val' => $nbGuerries,     'max' => 1,  'teinte' => 'rose'],
    ['icone' => 'fa-medal',       'nom' => 'Vétéran',           'cond' => '10 déclarations',      'val' => $nbDeclarations, 'max' => 10, 'teinte' => 'violet'],
    ['icone' => 'fa-crown',       'nom' => 'Jardinier d’or',    'cond' => '5 plantes guéries',    'val' => $nbGuerries,     'max' => 5,  'teinte' => 'or'],
];
$debloques = 0;
foreach ($badges as &$bd) {
    $bd['val'] = min($bd['val'], $bd['max']);
    $bd['ok']  = $bd['val'] >= $bd['max'];
    $bd['pct'] = (int) round($bd['val'] / $bd['max'] * 100);
    if ($bd['ok']) { $debloques++; }
}
unset($bd);
$total = count($badges);
$niveaux = ['Graine', 'Pousse', 'Jeune plant', 'Arbuste', 'Grand arbre', 'Arbre centenaire', 'Maître jardinier'];
$niveau = $niveaux[$debloques];

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TerraConnect - Mon profil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/theme.js"></script>
    <link rel="stylesheet" href="assets/auth.css">
    <link rel="stylesheet" href="assets/profil.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/profil.css') ?>">
    <script src="../js/topbar.js" defer></script>
</head>
<body>
<aside class="sidebar">
        <a class="logo" href="../frontoffice/plantes.html"><img src="../logo.png" alt="Logo TerraConnect"><span>TerraConnect</span></a>
        <nav>
            <a class="lien" href="../index.html"><i class="fa-solid fa-house"></i> Accueil</a>
            <a class="lien" href="../frontoffice/plantes.html"><i class="fa-solid fa-virus"></i> Déclarer une plante malade</a>
            <a class="lien" href="index.php?action=suivi"><i class="fa-solid fa-calendar-check"></i> Suivi du traitement</a>
            <a class="lien" href="../plantations/plantations.php"><i class="fa-solid fa-seedling"></i> Plantations</a>
            <a class="lien" href="../plantations/suivi.php"><i class="fa-solid fa-chart-line"></i> Suivi agricole</a>
            <a class="lien" href="meteo.php"><i class="fa-solid fa-cloud-sun"></i> Météo agricole</a>
            <a class="lien" href="../frontoffice/conseils.php"><i class="fa-solid fa-lightbulb"></i> Conseils</a>
            <a class="lien" href="../frontoffice/dechets.php"><i class="fa-solid fa-recycle"></i> Déchets</a>
            <a class="lien" href="../frontoffice/naissances.php"><i class="fa-solid fa-paw"></i> Naissances</a>
            <a class="lien actif" href="index.php?action=profil"><i class="fa-solid fa-user"></i> Mon profil</a>
            <a class="lien" href="index.php?action=parametres"><i class="fa-solid fa-gear"></i> Paramètres</a>
        </nav>
        <div class="deconnexion">
            <?php if ($user->getRole() === 'admin'): ?><a class="lien" href="index.php?action=admin_home"><i class="fa-solid fa-user-shield"></i> Administration</a><?php endif; ?>
            <form action="index.php?action=logout" method="post"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit" class="lien" style="background:none;border:0;cursor:pointer;font:inherit;color:inherit;"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button></form></div>
    </aside>
    <div class="contenu">
    <header class="topbar">
        <form class="recherche" action="../frontoffice/plantes.html" method="get"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" placeholder="Rechercher une plante, une maladie..." aria-label="Rechercher"></form>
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
    <section class="pf-hero">
        <div class="pf-couverture" aria-hidden="true">
            <span class="pf-feuille f1"><i class="fa-solid fa-leaf"></i></span>
            <span class="pf-feuille f2"><i class="fa-solid fa-leaf"></i></span>
            <span class="pf-feuille f3"><i class="fa-solid fa-seedling"></i></span>
            <span class="pf-feuille f4"><i class="fa-solid fa-leaf"></i></span>
            <span class="pf-feuille f5"><i class="fa-solid fa-leaf"></i></span>
        </div>
        <div class="pf-corps">
            <div class="pf-id">
                <a class="pf-avatar" href="#photo" title="Changer ma photo" style="--p:<?= $pct ?>">
                    <span class="avatar c1" aria-hidden="true"<?= User::avatarStyle($user->getPhoto()) ?>><?= $h($initiales) ?></span>
                    <em><i class="fa-solid fa-camera"></i></em>
                </a>
                <div class="pf-texte">
                    <h1><?= $h($user->getUsername()) ?></h1>
                    <p class="pf-mail"><i class="fa-regular fa-envelope"></i> <?= $h($user->getEmail()) ?></p>
                    <div class="pf-puces">
                        <span><i class="fa-solid <?= $user->getRole() === 'admin' ? 'fa-user-shield' : 'fa-user' ?>"></i> <?= $h($roleLabel) ?></span>
                        <span><i class="fa-regular fa-calendar"></i> Depuis le <?= $h($since) ?></span>
                        <span class="pf-live"><i></i> Connecté</span>
                    </div>
                    <div class="pf-actions">
                        <a class="pf-btn plein" href="#infos"><i class="fa-solid fa-pen"></i> Modifier mon profil</a>
                        <form action="index.php?action=logout" method="post"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit" class="pf-btn verre"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button></form>
                    </div>
                </div>
            </div>
            <div class="pf-jardin" title="Ta plante grandit avec tes badges">
                <svg viewBox="0 0 120 140" role="img" aria-label="Ta plante : niveau <?= $h($niveau) ?>">
                    <?php if ($debloques >= 6): ?><circle class="p-halo" cx="60" cy="62" r="46"/><?php endif; ?>
                    <ellipse class="p-ombre" cx="60" cy="121" rx="38" ry="7"/>
                    <path class="p-terre" d="M26 122 Q60 96 94 122 Z"/>
                    <?php if ($debloques < 1): ?><ellipse class="p-graine" cx="60" cy="108" rx="5" ry="7"/><?php endif; ?>
                    <?php if ($debloques >= 1): ?><g class="p p1"><path class="p-tige" d="M60 112 V90"/><ellipse class="p-f" cx="52" cy="90" rx="9" ry="4" transform="rotate(-35 52 90)"/><ellipse class="p-f" cx="68" cy="90" rx="9" ry="4" transform="rotate(35 68 90)"/></g><?php endif; ?>
                    <?php if ($debloques >= 2): ?><g class="p p2"><path class="p-tige" d="M60 112 V70"/><ellipse class="p-f" cx="49" cy="80" rx="12" ry="5" transform="rotate(-30 49 80)"/><ellipse class="p-f" cx="71" cy="76" rx="12" ry="5" transform="rotate(30 71 76)"/></g><?php endif; ?>
                    <?php if ($debloques >= 3): ?><g class="p p3"><ellipse class="p-f f-b" cx="48" cy="100" rx="13" ry="5" transform="rotate(-25 48 100)"/><ellipse class="p-f f-b" cx="72" cy="98" rx="13" ry="5" transform="rotate(25 72 98)"/></g><?php endif; ?>
                    <?php if ($debloques >= 4): ?><g class="p p4"><path class="p-tige" d="M60 96 Q42 90 34 74"/><ellipse class="p-f" cx="33" cy="70" rx="10" ry="4.5" transform="rotate(-70 33 70)"/><ellipse class="p-f" cx="52" cy="64" rx="11" ry="4.5" transform="rotate(-25 52 64)"/><ellipse class="p-f" cx="69" cy="60" rx="11" ry="4.5" transform="rotate(25 69 60)"/></g><?php endif; ?>
                    <?php if ($debloques >= 5): ?><g class="p p5"><path class="p-tige" d="M60 76 V52"/><g class="p-fleur"><circle cx="60" cy="44" r="6"/><circle cx="68" cy="50" r="6"/><circle cx="52" cy="50" r="6"/><circle cx="64" cy="58" r="6"/><circle cx="56" cy="58" r="6"/><circle class="coeur" cx="60" cy="51" r="4.5"/></g></g><?php endif; ?>
                    <?php if ($debloques >= 6): ?><g class="p p6"><path class="p-etoile" d="M96 26 l2.6 6.4 6.4 2.6 -6.4 2.6 -2.6 6.4 -2.6 -6.4 -6.4 -2.6 6.4 -2.6z"/><path class="p-etoile" d="M22 40 l1.8 4.4 4.4 1.8 -4.4 1.8 -1.8 4.4 -1.8 -4.4 -4.4 -1.8 4.4 -1.8z"/></g><?php endif; ?>
                </svg>
                <div class="pf-niveau"><small>Niveau</small><b><?= $h($niveau) ?></b></div>
            </div>
        </div>
    </section>

    <section class="pf-stats">
        <div class="pf-stat s1"><span><i class="fa-solid fa-virus"></i></span><b><?= (int) $nbDeclarations ?></b><small>Déclarations</small></div>
        <div class="pf-stat s2"><span><i class="fa-solid fa-heart-pulse"></i></span><b><?= (int) $nbGuerries ?></b><small>Plantes guéries</small></div>
        <div class="pf-stat s3"><span><i class="fa-solid fa-medal"></i></span><b><?= $debloques ?><em>/<?= $total ?></em></b><small>Badges</small></div>
        <div class="pf-stat s4"><span><i class="fa-solid fa-circle-check"></i></span><b><?= $pct ?><em>%</em></b><small>Profil complété</small></div>
    </section>

    <div class="duo">
        <section class="carte tc-wrap"><h2>Complétion du profil</h2>
            <div class="tc-corps">
                <div class="tc-anneau" role="img" aria-label="Profil complété à <?= $pct ?> pour cent">
                    <svg viewBox="0 0 120 120">
                        <defs><linearGradient id="tcGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#9be15d"/><stop offset="1" stop-color="#1f7a4d"/></linearGradient></defs>
                        <circle class="tc-fond" cx="60" cy="60" r="52"/>
                        <circle class="tc-prog" cx="60" cy="60" r="52" stroke-dasharray="<?= round($circ, 2) ?>" style="--cible:<?= round($decal, 2) ?>;--tout:<?= round($circ, 2) ?>"/>
                    </svg>
                    <div class="tc-centre"><b><?= $pct ?><small>%</small></b><span><?= $faites ?>/<?= count($etapes) ?> étapes</span></div>
                </div>
                <ul class="tc-liste">
                    <?php foreach ($etapes as $e): ?>
                    <li class="<?= $e['ok'] ? 'fait' : 'manque' ?>">
                        <span class="tc-ico"><i class="fa-solid <?= $e['ok'] ? 'fa-check' : $e['icone'] ?>"></i></span>
                        <span class="tc-nom"><?= $h($e['nom']) ?></span>
                        <?php if (!$e['ok'] && $e['icone'] === 'fa-camera'): ?><a class="tc-action" href="#photo">Ajouter <i class="fa-solid fa-arrow-right"></i></a>
                        <?php elseif (!$e['ok']): ?><a class="tc-action" href="../frontoffice/plantes.html">Déclarer <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if ($pct === 100): ?><div class="tc-bravo"><i class="fa-solid fa-trophy"></i> Bravo, ton profil est complet !</div><?php endif; ?>
        </section>
        <section class="carte tb-wrap"><h2>Mes badges</h2>
            <div class="tb-niveau">
                <div class="tb-niv-t"><span><i class="fa-solid fa-leaf"></i> Niveau : <b><?= $h($niveau) ?></b></span><span><?= $debloques ?>/<?= $total ?> badges</span></div>
                <div class="tb-barre"><i style="width:<?= (int) round($debloques / $total * 100) ?>%"></i></div>
            </div>
            <div class="tb-grille">
                <?php foreach ($badges as $bd): ?>
                <div class="tb-badge tb-<?= $bd['teinte'] ?><?= $bd['ok'] ? ' ok' : '' ?>" title="<?= $bd['ok'] ? 'Débloqué !' : $h($bd['val'] . '/' . $bd['max']) ?>">
                    <div class="tb-anneau" style="--p:<?= $bd['pct'] ?>">
                        <div class="tb-medaille"><i class="fa-solid <?= $bd['icone'] ?>"></i></div>
                        <?php if (!$bd['ok']): ?><span class="tb-cadenas"><i class="fa-solid fa-lock"></i></span><?php endif; ?>
                    </div>
                    <b><?= $h($bd['nom']) ?></b>
                    <small><?= $h($bd['cond']) ?></small>
                    <span class="tb-etat"><?= $bd['ok'] ? '<i class="fa-solid fa-check"></i> Débloqué' : $h($bd['val'] . ' / ' . $bd['max']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="pf-grille">
    <section class="carte" id="photo"><h2>Photo de profil</h2>
    <?php if ($photoOk === '1'): ?><div class="msg msg-ok">Photo de profil enregistrée.</div><?php elseif ($photoOk === '2'): ?><div class="msg msg-ok">Photo de profil supprimée.</div><?php endif; ?>
    <?php foreach ($photoErrors as $e): ?><div class="msg msg-err"><?= $h($e) ?></div><?php endforeach; ?>
    <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
        <span class="avatar c1 grand" aria-hidden="true"<?= User::avatarStyle($user->getPhoto()) ?>><?= $h($initiales) ?></span>
        <form action="index.php?action=profil" method="post" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="form" value="photo">
            <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="Photo de profil" required>
            <button type="submit"><i class="fa-solid fa-camera"></i> <?= $aPhoto ? 'Changer la photo' : 'Ajouter la photo' ?></button>
        </form>
        <?php if ($aPhoto): ?>
        <form action="index.php?action=profil" method="post" onsubmit="return confirm('Supprimer ta photo de profil ?')">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="form" value="photo_remove">
            <button type="submit" class="btn contour" style="color:#c0392b;border-color:#c0392b"><i class="fa-solid fa-trash"></i> Supprimer</button>
        </form>
        <?php endif; ?>
    </div>
    <p class="note">Formats JPG, PNG ou WEBP, 2 Mo maximum.</p>
    </section>

    <section class="carte" id="infos"><h2>Mes informations</h2>
    <?php if ($saved): ?><div class="msg msg-ok">Profil enregistré dans la base de données.</div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="msg msg-err"><?= $h($e) ?></div><?php endforeach; ?>
    <form action="index.php?action=profil" method="post">
        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
        <input type="hidden" name="form" value="infos">
        <div class="form-group"><label for="nom">Nom d'utilisateur</label><input id="nom" name="username" type="text" minlength="3" maxlength="50" value="<?= $h($old['username'] ?? $user->getUsername()) ?>" required></div>
        <div class="form-group"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= $h($old['email'] ?? $user->getEmail()) ?>" required></div>
        <div class="form-group"><label for="role">Rôle</label><input id="role" type="text" value="<?= $h($roleLabel) ?>" readonly></div>
        <div class="form-group"><label for="statut">Statut du compte</label><input id="statut" type="text" value="ACTIF" readonly></div>
        <div class="form-group full"><button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications</button></div>
    </form></section>

    <section class="carte" id="mdp"><h2>Changer mon mot de passe</h2>
    <?php if ($pwdOk): ?><div class="msg msg-ok">Mot de passe modifié.</div><?php endif; ?>
    <?php foreach ($pwdErrors as $e): ?><div class="msg msg-err"><?= $h($e) ?></div><?php endforeach; ?>
    <form action="index.php?action=profil" method="post">
        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
        <input type="hidden" name="form" value="password">
        <div class="form-group full"><label for="mdp0">Mot de passe actuel</label><input id="mdp0" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="form-group"><label for="mdp1">Nouveau mot de passe</label><input id="mdp1" name="new_password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="form-group"><label for="mdp2">Confirmer le nouveau mot de passe</label><input id="mdp2" name="new_password_confirm" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="form-group full"><button type="submit"><i class="fa-solid fa-key"></i> Changer le mot de passe</button></div>
    </form></section>

</div>
</main>
<footer>© 2026 TerraConnect - Agriculture durable</footer>
</div>
<script src="../js/menu-profil.js" defer></script>
</body>
</html>
