<?php
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Déclarations (Back Office)';
$active = 'declarations';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/admin_top.php';
$st = $stats['statuts'];
$total = array_sum($st);
$taux = $total > 0 ? round($st['guerie'] * 100 / $total) : 0;
$badge = ['a_traiter' => 'badge at', 'en_traitement' => 'badge', 'guerie' => 'badge non'];
$maxTop = 1;
foreach ($stats['top'] as $t) { $maxTop = max($maxTop, (int) $t['nb']); }
?>
<div class="sante">
<section class="s-hero">
    <div>
        <h1>Déclarations des plantes malades</h1>
        <p>Toutes les déclarations des utilisateurs : filtre, change le statut ou supprime.</p>
    </div>
    <div class="hero-actions"><a class="btn contour" href="index.php?action=admin_suivi"><i class="fa-solid fa-calendar-check"></i> Voir le suivi</a></div>
</section>

<?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<div class="s-kpis">
    <div class="s-kpi"><div class="ic"><i class="fa-solid fa-virus"></i></div><div><b><?= $total ?></b><small>Déclarations</small></div></div>
    <div class="s-kpi rouge"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div><b><?= (int) $st['a_traiter'] ?></b><small>À traiter</small></div></div>
    <div class="s-kpi orange"><div class="ic"><i class="fa-solid fa-flask"></i></div><div><b><?= (int) $st['en_traitement'] ?></b><small>En traitement</small></div></div>
    <div class="s-kpi vert"><div class="ic"><i class="fa-solid fa-circle-check"></i></div><div><b><?= $taux ?> %</b><small>Taux de guérison</small></div></div>
</div>

<?php if ($stats['alertes'] || $stats['top']): ?>
<div class="duo-s">
    <?php if ($stats['alertes']): ?>
    <section class="carte">
        <h2>Alertes foyer (30 derniers jours)</h2>
        <?php foreach ($stats['alertes'] as $a): ?>
            <div class="foyer"><i class="fa-solid fa-bell"></i><div><b><?= $h((string) $a['nom']) ?></b> : <?= (int) $a['nb'] ?> déclarations par <?= (int) $a['nb_users'] ?> utilisateur(s). Risque de propagation.</div></div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <?php if ($stats['top']): ?>
    <section class="carte">
        <h2>Maladies les plus déclarées</h2>
        <ul class="top-liste">
            <?php foreach ($stats['top'] as $t): ?>
                <li>
                    <div class="t-l1"><b><?= $h((string) $t['nom']) ?></b> <small>(<?= $h((string) $t['type']) ?>)</small><span class="t-nb"><?= (int) $t['nb'] ?> décl. · <?= (int) $t['gueries'] ?> guérie(s)</span></div>
                    <div class="t-barre"><i style="width:<?= (int) round((int) $t['nb'] * 100 / $maxTop) ?>%"></i></div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<section class="carte">
    <h2>Liste complète</h2>
    <form class="toolbar" action="index.php" method="get">
        <input type="hidden" name="action" value="admin_declarations">
        <div class="champ-s"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= $h($q) ?>" placeholder="Plante, maladie ou utilisateur..." maxlength="60" aria-label="Rechercher"></div>
        <select name="statut" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ReglesMetier::STATUTS as $k => $lib): ?><option value="<?= $k ?>"<?= $filtreStatut === $k ? ' selected' : '' ?>><?= $h($lib) ?></option><?php endforeach; ?>
        </select>
        <button type="submit"><i class="fa-solid fa-filter"></i> Filtrer</button>
    </form>
    <?php if (!$declarations): ?>
        <div class="vide"><i class="fa-solid fa-seedling"></i><b>Aucune déclaration</b>Essaie un autre filtre.</div>
    <?php else: ?>
    <div class="tw tbl-s"><table>
        <thead><tr><th>#</th><th>Utilisateur</th><th>Plante</th><th>Maladie</th><th>Date</th><th>Urgence</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($declarations as $d): ?>
            <?php $u = ReglesMetier::urgence($d); ?>
            <tr>
                <td class="mute"><?= (int) $d['id'] ?></td>
                <td><span class="qui"><span class="av-s"><?= $h(strtoupper(substr((string) $d['username'], 0, 2))) ?></span><?= $h((string) $d['username']) ?></span></td>
                <td><b><?= $h((string) $d['plante']) ?></b></td>
                <td><?= $d['maladie'] ? $h((string) $d['maladie']) . ' <small>(' . $h((string) $d['maladie_type']) . ')</small>' : '<span class="badge at">À diagnostiquer</span>' ?></td>
                <td class="mute"><?= $h(date('d/m/Y', strtotime((string) $d['date_declaration']))) ?></td>
                <td><span class="badge" style="background:<?= $h($u['color']) ?>;color:#fff"><?= $h($u['label']) ?> (<?= (int) $u['score'] ?>)</span></td>
                <td>
                    <form action="index.php?action=admin_declarations" method="post">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <select name="statut" aria-label="Statut de la déclaration <?= (int) $d['id'] ?>">
                            <?php foreach (ReglesMetier::STATUTS as $k => $lib): ?><option value="<?= $k ?>"<?= $d['statut'] === $k ? ' selected' : '' ?>><?= $h($lib) ?></option><?php endforeach; ?>
                        </select>
                        <button type="submit" class="ib" title="Changer le statut" aria-label="Changer le statut"><i class="fa-solid fa-check"></i></button>
                    </form>
                </td>
                <td>
                    <form action="index.php?action=admin_declarations" method="post" data-confirm="Supprimer cette déclaration ?">
                        <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                        <input type="hidden" name="form" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button type="submit" class="ib del" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="total-s">Total affiché : <?= count($declarations) ?> déclaration(s).</p>
    <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
