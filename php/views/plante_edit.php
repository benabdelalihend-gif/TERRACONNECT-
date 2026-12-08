<?php
/** Modifier une déclaration. Variables : $user, $csrfToken, $row, $errors, $old. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Modifier ma déclaration';
$active = 'plantes';
$q = '';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/front_top.php';
?>
<div class="sante">
<section class="s-hero">
    <div>
        <a class="retour-lien" href="index.php?action=plantes#liste"><i class="fa-solid fa-arrow-left"></i> Retour à mes plantes</a>
        <h1>Modifier ma déclaration</h1>
        <p>Déclaration n° <?= (int) $row['id'] ?> · <?= $h((string) $row['plante']) ?>. Corrige les informations puis enregistre.</p>
    </div>
</section>

<section class="carte">
    <h2>Informations de la déclaration</h2>
    <p class="sous">Tu peux laisser la photo vide pour garder l'ancienne.</p>
    <?php if ($errors): ?><div class="msg msg-err"><?php foreach ($errors as $e): ?><div><?= $h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if ($row['maladie']): ?><div class="msg msg-info">Maladie actuelle : <b><?= $h((string) $row['maladie']) ?></b>. Si tu changes de plante, tu devras refaire le diagnostic.</div><?php endif; ?>
    <?php
    $formAction = 'index.php?action=plante_edit&id=' . (int) $row['id'];
    $submitLabel = 'Enregistrer les modifications';
    $photoRequired = false;
    require __DIR__ . '/partials/declaration_form.php';
    ?>
</section>
</div>
<?php require __DIR__ . '/partials/front_bottom.php'; ?>
