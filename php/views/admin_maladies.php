<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Catalogue des maladies';
$active = 'maladies';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/admin_top.php';
$plantesNom = [];
foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]) { $plantesNom[$slug] = $emoji . ' ' . $nom; }
?>
<div class="sante">
<section class="s-hero">
    <div>
        <h1>Catalogue des maladies</h1>
        <p>Ajoute, modifie ou supprime les maladies proposées aux utilisateurs.</p>
    </div>
    <div class="hero-actions"><span class="pastille-s"><i class="fa-solid fa-pills"></i> <?= count($maladies) ?> maladie(s)</span></div>
</section>

<?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<details class="replie" style="margin-bottom:18px"<?= $errors ? ' open' : '' ?>>
    <summary><i class="fa-solid fa-circle-plus"></i> Ajouter une maladie</summary>
    <div class="corps">
        <?php if ($errors): ?><div class="msg msg-err"><?php foreach ($errors as $e): ?><div><?= $h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
        <?php
        $formAction = 'index.php?action=admin_maladies';
        $submitLabel = 'Ajouter la maladie';
        require __DIR__ . '/partials/maladie_form.php';
        ?>
    </div>
</details>

<section class="carte">
    <h2>Toutes les maladies (<?= count($maladies) ?>)</h2>
    <form class="toolbar" action="index.php" method="get">
        <input type="hidden" name="action" value="admin_maladies">
        <div class="champ-s"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= $h($q) ?>" placeholder="Nom ou traitement..." maxlength="60" aria-label="Rechercher"></div>
        <select name="plante" aria-label="Plante">
            <option value="">Toutes les plantes</option>
            <?php foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]): ?><option value="<?= $h($slug) ?>"<?= $filtrePlante === $slug ? ' selected' : '' ?>><?= $emoji ?> <?= $h($nom) ?></option><?php endforeach; ?>
        </select>
        <button type="submit"><i class="fa-solid fa-filter"></i> Filtrer</button>
    </form>
    <?php if (!$maladies): ?>
        <div class="vide"><i class="fa-solid fa-pills"></i><b>Aucune maladie</b>Essaie un autre filtre.</div>
    <?php else: ?>
    <div class="tw tbl-s"><table>
        <thead><tr><th>Plante</th><th>Maladie</th><th>Type</th><th>Traitement</th><th>Déclarations</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($maladies as $m): ?>
            <tr>
                <td><?= $h($plantesNom[(string) $m['plante_slug']] ?? (string) $m['plante_slug']) ?></td>
                <td><b><?= $h((string) $m['nom']) ?></b></td>
                <td><span class="tag-s"><?= $h((string) $m['type']) ?></span></td>
                <td class="mute"><?= $h((string) $m['traitement']) ?></td>
                <td><?= (int) $m['nb_declarations'] ?></td>
                <td>
                    <span class="actions">
                    <a class="ib" title="Modifier" aria-label="Modifier" href="index.php?action=admin_maladie_edit&amp;id=<?= (int) $m['id'] ?>"><i class="fa-solid fa-pen"></i></a>
                    <form action="index.php?action=admin_maladies" method="post" data-confirm="Supprimer cette maladie du catalogue ?">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="form" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                        <button type="submit" class="ib del" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                    </form>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
