<?php
/** Vue : filières (types de déchets) & méthodes. Variables : $categories, $flash */
$title = 'Filières & méthodes'; $crumb = 'Paramétrage'; $active = 'categories';
ob_start(); ?>
    <a href="form.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouvelle filière</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'flash'));
?>

<section class="card hero">
    <div>
        <h2>Paramètres globaux des filières</h2>
        <p>Définissez les types de déchets acceptés, les facteurs d'économie CO₂ et les méthodes de traitement associées.</p>
    </div>
    <div class="toolbar">
        <div class="stat-pill">Seuil collecte lourde<strong><?= number_format((float)Dechet::SEUIL_LOURD_KG, 2, '.', '') ?> kg</strong></div>
        <div class="stat-pill">Filières actives<strong><?= count($categories) ?></strong></div>
    </div>
</section>

<?php if (empty($categories)): ?>
    <div class="card empty"><i class="fa-solid fa-tags"></i>Aucune filière définie pour le moment.</div>
<?php else: ?>
<section class="cat-grid">
    <?php foreach ($categories as $c):
        $pageTraitement = is_file(dirname(__DIR__, 2) . '/front/dechets/traitement/' . $c['slug'] . '.php');
    ?>
    <article class="card cat-card">
        <div class="body">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                <span class="badge nodot <?= h($c['badge_class']) ?>"><?= h($c['libelle']) ?></span>
                <span class="badge nodot t-teal"><?= rtrim(rtrim(number_format((float)$c['facteur_co2'], 2, '.', ''), '0'), '.') ?> kg CO₂/kg</span>
            </div>
            <h3><?= h($c['methode']) ?></h3>
            <?php if (!empty($c['protocole'])): ?><p><?= h($c['protocole']) ?></p><?php endif; ?>
            <p><i class="fa-solid fa-box"></i> <?= (int)$c['nb_dechets'] ?> déchet(s) rattaché(s)</p>
        </div>
        <div class="foot">
            <?php if ($pageTraitement): ?>
                <a class="link" href="<?= h(url('frontoffice/dechets/traitement.php?categorie=' . $c['slug'])) ?>">Page traitement →</a>
            <?php else: ?><span class="link">Filière active</span><?php endif; ?>
            <div class="row-actions">
                <a class="btn btn-ghost btn-ico" title="Éditer" aria-label="Éditer" href="form.php?id=<?= (int)$c['id'] ?>"><i class="fa-solid fa-pen"></i></a>
                <form method="POST" action="supprimer.php" onsubmit="return confirm('Supprimer cette filière ?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-ico" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                </form>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php View::partial('back/_foot'); ?>
