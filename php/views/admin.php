<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Gestion des utilisateurs';
$active = 'users';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/admin_top.php';
$nbAdmins = count(array_filter($users, fn($u) => $u->getRole() === 'admin'));
$nbUsers  = count($users) - $nbAdmins;
?>
<div class="sante">
<section class="s-hero">
    <div>
        <h1>Gestion des utilisateurs</h1>
        <p>Connecté en tant que <b><?= $h($user->getUsername()) ?></b>. Ajoute, modifie ou supprime les comptes.</p>
    </div>
    <div class="hero-actions"><a class="btn clair" href="#ajout"><i class="fa-solid fa-user-plus"></i> Nouvel utilisateur</a></div>
</section>

<?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<div class="s-kpis">
    <div class="s-kpi"><div class="ic"><i class="fa-solid fa-users"></i></div><div><b><?= count($users) ?></b><small>Utilisateurs</small></div></div>
    <div class="s-kpi vert"><div class="ic"><i class="fa-solid fa-user"></i></div><div><b><?= $nbUsers ?></b><small>Comptes « user »</small></div></div>
    <div class="s-kpi orange"><div class="ic"><i class="fa-solid fa-user-shield"></i></div><div><b><?= $nbAdmins ?></b><small>Administrateurs</small></div></div>
</div>

<section class="carte" id="ajout">
    <h2>Ajouter un utilisateur</h2>
    <p class="sous">Le mot de passe est provisoire : l'utilisateur pourra le changer depuis son profil.</p>
    <?php if ($added): ?><div class="msg msg-ok">Utilisateur ajouté avec succès.</div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="msg msg-err"><?= $h($error) ?></div><?php endforeach; ?>
    <form action="index.php?action=admin" method="post">
        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
        <div class="form-group"><label for="u-nom">Nom d'utilisateur</label>
            <input id="u-nom" name="username" type="text" minlength="3" maxlength="50" placeholder="Ex : mahmoud_j" value="<?= $h($old['username'] ?? '') ?>" required></div>
        <div class="form-group"><label for="u-email">Email</label>
            <input id="u-email" name="email" type="email" placeholder="nom@exemple.tn" value="<?= $h($old['email'] ?? '') ?>" required></div>
        <div class="form-group"><label for="u-role">Rôle</label>
            <select id="u-role" name="role">
                <option value="user"  <?= ($old['role'] ?? 'user') === 'user'  ? 'selected' : '' ?>>user</option>
                <option value="admin" <?= ($old['role'] ?? '') === 'admin' ? 'selected' : '' ?>>admin</option>
            </select></div>
        <div class="form-group"><label for="u-mdp">Mot de passe provisoire</label>
            <input id="u-mdp" name="password" type="password" minlength="8" placeholder="8 caractères minimum" autocomplete="new-password" required></div>
        <div class="form-group full"><button type="submit"><i class="fa-solid fa-user-plus"></i> Ajouter l’utilisateur</button></div>
    </form>
</section>

<section class="carte">
    <h2>Tous les utilisateurs</h2>
    <div class="tw tbl-s">
        <table class="table-users">
            <thead><tr><th>ID</th><th>Utilisateur</th><th>Email</th><th>Rôle</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="mute"><?= $u->getId() ?></td>
                    <td>
                        <form id="edit-<?= $u->getId() ?>" action="index.php?action=admin" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <input type="hidden" name="form" value="edit">
                            <input type="hidden" name="id" value="<?= $u->getId() ?>">
                        </form>
                        <input class="cell-edit" form="edit-<?= $u->getId() ?>" name="username" type="text" maxlength="50" required value="<?= $h($u->getUsername()) ?>" aria-label="Nom de l'utilisateur <?= $u->getId() ?>">
                    </td>
                    <td><input class="cell-edit" form="edit-<?= $u->getId() ?>" name="email" type="email" maxlength="255" required value="<?= $h($u->getEmail()) ?>" aria-label="E-mail de l'utilisateur <?= $u->getId() ?>"></td>
                    <td>
                        <?php if ($u->getId() === $user->getId()): ?>
                            <span class="tag-s<?= $u->getRole() === 'admin' ? ' admin' : '' ?>"><?= $h($u->getRole()) ?></span> <small>(toi)</small>
                        <?php else: ?>
                        <form action="index.php?action=admin" method="post">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <input type="hidden" name="form" value="role">
                            <input type="hidden" name="id" value="<?= $u->getId() ?>">
                            <select name="role" aria-label="Rôle de <?= $h($u->getUsername()) ?>">
                                <option value="user"<?= $u->getRole() === 'user' ? ' selected' : '' ?>>user</option>
                                <option value="admin"<?= $u->getRole() === 'admin' ? ' selected' : '' ?>>admin</option>
                            </select>
                            <button type="submit" class="ib" title="Changer le rôle" aria-label="Changer le rôle"><i class="fa-solid fa-check"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="actions">
                        <button type="submit" form="edit-<?= $u->getId() ?>" class="ib" title="Enregistrer le nom et l'e-mail" aria-label="Enregistrer"><i class="fa-solid fa-floppy-disk"></i></button>
                        <?php if ($u->getId() !== $user->getId()): ?>
                        <form action="index.php?action=admin" method="post" data-confirm="Supprimer cet utilisateur et toutes ses déclarations ?">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <input type="hidden" name="form" value="delete">
                            <input type="hidden" name="id" value="<?= $u->getId() ?>">
                            <button type="submit" class="ib del" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="total-s">Total : <?= count($users) ?> utilisateur(s).</p>
</section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
