<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Modifier une maladie';
$active = 'maladies';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/admin_top.php';
?>
<div class="sante">
<section class="s-hero">
    <div>
        <a class="retour-lien" href="index.php?action=admin_maladies"><i class="fa-solid fa-arrow-left"></i> Retour au catalogue</a>
        <h1>Modifier : <?= $h((string) $maladie['nom']) ?></h1>
        <p>Les changements sont visibles tout de suite par les utilisateurs.</p>
    </div>
</section>
<section class="carte">
    <h2>Informations de la maladie</h2>
    <?php if ($errors): ?><div class="msg msg-err"><?php foreach ($errors as $e): ?><div><?= $h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php
    $formAction = 'index.php?action=admin_maladie_edit&id=' . (int) $maladie['id'];
    $submitLabel = 'Enregistrer les modifications';
    require __DIR__ . '/partials/maladie_form.php';
    ?>
</section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
