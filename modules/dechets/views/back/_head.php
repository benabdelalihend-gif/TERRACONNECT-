<?php
/**
 * Gabarit Back-Office (haut de page : <head>, menu latéral, barre supérieure).
 * Variables : $active, $title, $crumb (ex. 'Traitements'), $actions (HTML optionnel), $pageTitle (optionnel)
 */
$active  = $active ?? 'dechets';
$crumb   = $crumb ?? '';
$actions = $actions ?? '';
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? $title) ?> · TerraConnect Admin</title>
    <!-- Tailwind conservé uniquement pour les classes de badges stockées en base (badge_class / bar_class) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= h(asset('css/backoffice.css')) ?>">
    <script src="<?= h(url('js/accent.js')) ?>"></script>
</head>
<body class="bo">
<div class="bo-shell">
    <?php View::partial('back/_sidebar', ['active' => $active]); ?>
    <div class="bo-scrim" id="boScrim"></div>

    <div class="bo-main">
        <header class="bo-top">
            <button type="button" class="bo-burger" id="boBurger" aria-label="Ouvrir le menu"><i class="fa-solid fa-bars"></i></button>
            <div class="bo-title">
                <div class="bo-crumb"><span>Administration</span>
                    <?php if ($crumb !== ''): ?><i class="fa-solid fa-chevron-right"></i><span><?= h($crumb) ?></span><?php endif; ?>
                </div>
                <h1><?= h($title) ?></h1>
            </div>
            <?php if ($actions !== ''): ?><div class="bo-actions"><?= $actions ?></div><?php endif; ?>
        </header>
        <main class="bo-content">
            <?php if (!empty($flash)): ?>
                <div class="alert <?= ($flash['type'] ?? '') === 'error' ? 'alert-err' : 'alert-ok' ?>" role="status">
                    <i class="fa-solid <?= ($flash['type'] ?? '') === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <span><?= h($flash['message']) ?></span>
                </div>
            <?php endif; ?>
