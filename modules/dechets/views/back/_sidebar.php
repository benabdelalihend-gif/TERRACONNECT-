<?php
/** Menu latéral du Back-Office. Variable : $active ('dechets' | 'traitements' | 'categories') */
$active = $active ?? 'dechets';
$item = static function (string $key, string $href, string $icon, string $label) use ($active): string {
    return '<a href="' . h($href) . '" class="bo-link' . ($active === $key ? ' on' : '') . '">'
         . '<i class="fa-solid ' . $icon . '"></i><span>' . h($label) . '</span></a>';
};
?>
<aside class="bo-side" aria-label="Navigation principale">
    <div class="bo-brand">
        <span class="bo-brand-ico"><i class="fa-solid fa-leaf"></i></span>
        <div><b>TerraConnect</b><small>Administration</small></div>
    </div>
    <nav class="bo-nav">
        <div class="bo-nav-title">Pilotage</div>
        <?= $item('dechets', url('backoffice/dechets/index.php'), 'fa-gauge-high', "Vue d'ensemble") ?>
        <?= $item('traitements', url('backoffice/traitements/index.php'), 'fa-clipboard-check', 'Traitements') ?>

        <div class="bo-nav-title">Paramétrage</div>
        <?= $item('categories', url('backoffice/categories/index.php'), 'fa-tags', 'Filières & méthodes') ?>

        <div class="bo-nav-title">Navigation</div>
        <?= $item('', url('php/index.php?action=admin_home'), 'fa-user-shield', 'Administration TerraConnect') ?>
        <?= $item('meteo', url('php/meteo_admin.php'), 'fa-cloud-sun', 'Météo agricole') ?>
        <?= $item('', url('frontoffice/dechets.php'), 'fa-arrow-up-right-from-square', 'Voir l\'espace utilisateur') ?>

    </nav>
    <div class="bo-side-foot"><span class="bo-dot"></span> Module Déchets & Traitements</div>
</aside>
