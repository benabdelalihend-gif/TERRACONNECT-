<?php
/** Vue : vue d'ensemble & modération des dépôts. Variables fournies par BackDechetController::index() */
$title = "Vue d'ensemble"; $crumb = 'Déchets'; $active = 'dechets';
ob_start(); ?>
    <a href="index.php?export=csv" class="btn btn-ghost"><i class="fa-solid fa-download"></i> Exporter CSV</a>
    <a href="<?= h(url('frontoffice/dechets/ajouter.php')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouveau dépôt</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'flash'));
?>

<?php if ($nouveauDechet): $lourd = (float)$nouveauDechet['poids'] > Dechet::SEUIL_LOURD_KG; ?>
<div class="notice">
    <div>
        <div class="eyebrow"><i class="fa-solid fa-bell"></i> Nouvelle déclaration reçue</div>
        <h3>#<?= (int)$nouveauDechet['id'] ?> · <?= h($nouveauDechet['nom_dechet']) ?>
            <span class="badge b-neutral nodot"><?= h(ucfirst((string)$nouveauDechet['categorie'])) ?></span>
            <?php if ($lourd): ?><span class="badge b-wait nodot"><i class="fa-solid fa-truck-pickup"></i> Collecte lourde</span><?php endif; ?>
        </h3>
        <p><?= number_format((float)$nouveauDechet['poids'], 2, '.', '') ?> kg · <?= (int)$nouveauDechet['quantite'] ?> unité(s)
            · <?= h($nouveauDechet['lieu_collecte'] ?: '-') ?><?= $nouveauDechet['gouvernorat'] ? ' · ' . h($nouveauDechet['gouvernorat']) : '' ?></p>
        <?php if ($nouveauDechet['notes']): ?><p><em>« <?= h($nouveauDechet['notes']) ?> »</em></p><?php endif; ?>
        <?php if ($nouveauDechet['latitude'] !== null && $nouveauDechet['longitude'] !== null): ?>
            <p><a class="link" target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= h((string)$nouveauDechet['latitude']) ?>,<?= h((string)$nouveauDechet['longitude']) ?>"><i class="fa-solid fa-location-dot"></i> Voir la position GPS</a></p>
        <?php endif; ?>
    </div>
    <?php if ($nouveauDechet['statut'] !== 'valide'): ?>
        <form method="POST" action="index.php">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$nouveauDechet['id'] ?>">
            <input type="hidden" name="action" value="valider">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Valider maintenant</button>
        </form>
    <?php else: ?>
        <span class="badge b-ok">Déjà validée</span>
    <?php endif; ?>
</div>
<?php endif; ?>

<section class="kpis" aria-label="Indicateurs clés">
    <div class="card kpi">
        <span class="kpi-ico t-green"><i class="fa-solid fa-weight-hanging"></i></span>
        <div><small>Total collecté (validé)</small><strong><?= number_format($poidsValide, 2, '.', '') ?> kg</strong><span class="sub"><?= $nbValides ?> dépôt(s) validé(s)</span></div>
    </div>
    <div class="card kpi">
        <span class="kpi-ico t-amber"><i class="fa-solid fa-hourglass-half"></i></span>
        <div><small>En attente</small><strong><?= $nbEnAttente ?></strong><span class="sub">À contrôler</span></div>
    </div>
    <div class="card kpi">
        <span class="kpi-ico t-teal"><i class="fa-solid fa-cloud"></i></span>
        <div><small>CO₂ total évité</small><strong><?= number_format($co2Total, 2, '.', '') ?> kg</strong><span class="sub">Impact carbone estimé</span></div>
    </div>
</section>

<?php
/* ---- Préparation des statistiques ---- */
$maxJour = 0.0; foreach ($evolution as $e) { $maxJour = max($maxJour, (float)$e['kg']); }
$totalKgCat = array_sum(array_column($parCat, 'kg'));
$maxKgGov = 0.0; foreach ($topGouvernorats as $g) { $maxKgGov = max($maxKgGov, (float)$g['kg']); }
$totTr = array_sum($statutsTraitements);
$trMeta = ['certifie' => ['Certifiés', '#38865d'], 'en_cours' => ['En cours', '#2563eb'], 'en_attente' => ['En attente', '#f59e0b'], 'rejete' => ['Rejetés', '#e11d48']];
$acc = 0; $stops = [];
foreach ($trMeta as $k => [$lbl, $col]) {
    $pct = $totTr > 0 ? $statutsTraitements[$k] / $totTr * 100 : 0;
    if ($pct > 0) { $stops[] = $col . ' ' . round($acc, 2) . '% ' . round($acc + $pct, 2) . '%'; }
    $acc += $pct;
}
$donut = $stops ? 'conic-gradient(' . implode(',', $stops) . ')' : 'conic-gradient(#e8edf3 0 100%)';
$palette = ['#276749', '#2563eb', '#f59e0b', '#06b6d4', '#92400e', '#8b5cf6', '#e11d48'];
?>
<section aria-label="Statistiques" class="stats-block">
    <div class="kpis">
        <div class="card kpi"><span class="kpi-ico t-green"><i class="fa-solid fa-circle-check"></i></span>
            <div><small>Taux de validation</small><strong><?= number_format($stats['tauxValidation'], 1, '.', '') ?> %</strong><span class="sub"><?= $stats['nb_valides'] ?> / <?= $stats['nb'] ?> dépôts</span></div></div>
        <div class="card kpi"><span class="kpi-ico t-blue"><i class="fa-solid fa-scale-balanced"></i></span>
            <div><small>Poids moyen / dépôt</small><strong><?= number_format($stats['poidsMoyen'], 2, '.', '') ?> kg</strong><span class="sub">Total : <?= number_format($stats['kg'], 2, '.', '') ?> kg</span></div></div>
        <div class="card kpi"><span class="kpi-ico t-teal"><i class="fa-solid fa-recycle"></i></span>
            <div><small>Valorisation moyenne</small><strong><?= number_format($stats['tauxValorisation'], 1, '.', '') ?> %</strong><span class="sub">Seuil de certification : <?= Traitement::SEUIL_VALORISATION ?> %</span></div></div>
        <div class="card kpi"><span class="kpi-ico t-amber"><i class="fa-solid fa-truck-pickup"></i></span>
            <div><small>Collectes lourdes</small><strong><?= $stats['nb_lourds'] ?></strong><span class="sub">Poids &gt; <?= (int)Dechet::SEUIL_LOURD_KG ?> kg</span></div></div>
    </div>

    <div class="stats-grid">
        <div class="card">
            <div class="card-head"><div><h2>Évolution des dépôts</h2><p>Poids déclaré par jour (14 derniers jours)</p></div></div>
            <div class="card-body">
                <div class="bars" role="img" aria-label="Poids déclaré par jour">
                    <?php foreach ($evolution as $e): $hh = $maxJour > 0 ? max(3, round($e['kg'] / $maxJour * 100)) : 3; ?>
                        <div class="bar-col" title="<?= h(date('d/m', strtotime($e['jour']))) ?> : <?= number_format($e['kg'], 2, '.', '') ?> kg · <?= $e['nb'] ?> dépôt(s)">
                            <span class="bar-val"><?= $e['kg'] > 0 ? rtrim(rtrim(number_format($e['kg'], 1, '.', ''), '0'), '.') : '' ?></span>
                            <div class="bar" style="height:<?= $hh ?>%;<?= $e['kg'] > 0 ? '' : 'background:#e8edf3' ?>"></div>
                            <span class="bar-lbl"><?= h(date('d/m', strtotime($e['jour']))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Statut des traitements</h2><p><?= $totTr ?> lot(s) au total</p></div></div>
            <div class="card-body donut-wrap">
                <div class="donut" style="background:<?= h($donut) ?>"><div><strong><?= $totTr ?></strong><small>lots</small></div></div>
                <ul class="legend">
                    <?php foreach ($trMeta as $k => [$lbl, $col]): ?>
                        <li><i style="background:<?= $col ?>"></i><?= h($lbl) ?><b><?= (int)$statutsTraitements[$k] ?></b></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Répartition par catégorie</h2><p>Part du poids total déclaré et CO₂ évité</p></div></div>
            <div class="card-body hbars">
                <?php $ci = 0; foreach ($parCat as $slug => $v): $pc = $totalKgCat > 0 ? $v['kg'] / $totalKgCat * 100 : 0; ?>
                    <div class="hbar">
                        <div class="hbar-top"><span><?= h($v['libelle'] ?: ucfirst($slug)) ?></span>
                            <b><?= number_format($v['kg'], 1, '.', '') ?> kg · <?= number_format($pc, 0) ?> %</b></div>
                        <div class="meter"><i style="width:<?= round($pc, 1) ?>%;background:<?= $palette[$ci % count($palette)] ?>"></i></div>
                        <div class="cell-sub"><?= (int)$v['nb'] ?> dépôt(s) · <?= number_format($v['co2'], 1, '.', '') ?> kg CO₂ évité</div>
                    </div>
                <?php $ci++; endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Top gouvernorats</h2><p>Poids déclaré par zone</p></div></div>
            <div class="card-body hbars">
                <?php if (empty($topGouvernorats)): ?>
                    <div class="empty" style="padding:20px"><i class="fa-solid fa-map-location-dot"></i>Aucune donnée de localisation.</div>
                <?php else: foreach ($topGouvernorats as $i => $g): $pc = $maxKgGov > 0 ? $g['kg'] / $maxKgGov * 100 : 0; ?>
                    <div class="hbar">
                        <div class="hbar-top"><span><span class="rank"><?= $i + 1 ?></span><?= h($g['gouvernorat']) ?></span>
                            <b><?= number_format($g['kg'], 1, '.', '') ?> kg</b></div>
                        <div class="meter"><i style="width:<?= round($pc, 1) ?>%;background:var(--g-500)"></i></div>
                        <div class="cell-sub"><?= (int)$g['nb'] ?> dépôt(s)</div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="chips" aria-label="Filtrer par catégorie">
    <a href="index.php<?= $filtreStatut !== '' ? '?statut=' . h($filtreStatut) : '' ?>#moderation" class="chip <?= $filtreCat === '' ? 'on' : '' ?>">Toutes</a>
    <?php foreach ($parCat as $c => $v): ?>
        <a href="index.php?categorie=<?= h($c) ?><?= $filtreStatut !== '' ? '&amp;statut=' . h($filtreStatut) : '' ?>#moderation" class="chip <?= $filtreCat === $c ? 'on' : '' ?>">
            <?= h(ucfirst($c)) ?> <em><?= $v['nb'] ?> · <?= number_format($v['kg'], 1, '.', '') ?> kg</em>
        </a>
    <?php endforeach; ?>
</section>

<section id="moderation" class="card">
    <div class="card-head">
        <div>
            <h2>Modération des dépôts (<?= count($liste) ?>)</h2>
            <p>Contrôlez, validez ou corrigez les déclarations reçues.</p>
        </div>
        <form method="GET" action="index.php#moderation" class="toolbar">
            <select name="statut" class="field field-sm" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <option value="en_attente" <?= $filtreStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                <option value="valide" <?= $filtreStatut === 'valide' ? 'selected' : '' ?>>Validés</option>
            </select>
            <select name="categorie" class="field field-sm" aria-label="Catégorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categoriesValides as $c): ?>
                    <option value="<?= h($c) ?>" <?= $filtreCat === $c ? 'selected' : '' ?>><?= h(ucfirst($c)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filtrer</button>
            <?php if ($filtreStatut !== '' || $filtreCat !== ''): ?><a href="index.php#moderation" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (empty($liste)): ?>
        <div class="empty"><i class="fa-regular fa-folder-open"></i>Aucun dépôt ne correspond à ces critères.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr>
                <th>Déchet</th><th>Catégorie</th><th>Poids / Qté</th><th>Lieu</th><th>Date</th><th>Statut</th><th style="text-align:right">Actions</th>
            </tr></thead>
            <tbody>
            <?php foreach ($liste as $item): $isNew = (int)$item['id'] === $nouveauId; ?>
                <tr id="dechet-<?= (int)$item['id'] ?>" class="<?= $isNew ? 'hl' : '' ?>">
                    <td>
                        <div class="cell-main">#<?= (int)$item['id'] ?> · <?= h($item['nom_dechet']) ?>
                            <?php if ($isNew): ?><span class="badge b-ok nodot">Nouveau</span><?php endif; ?>
                            <?php if ((float)$item['poids'] > Dechet::SEUIL_LOURD_KG): ?><span class="badge b-wait nodot">Lourd</span><?php endif; ?>
                        </div>
                        <?php if (!empty($item['notes'])): ?><div class="cell-sub"><em><?= h($item['notes']) ?></em></div><?php endif; ?>
                    </td>
                    <td><span class="badge b-neutral nodot"><?= h(ucfirst((string)$item['categorie'])) ?></span></td>
                    <td class="num"><div class="cell-main"><?= number_format((float)$item['poids'], 2, '.', '') ?> kg</div><div class="cell-sub">Qté : <?= (int)$item['quantite'] ?></div></td>
                    <td>
                        <div><?= h($item['lieu_collecte'] ?: '-') ?></div>
                        <div class="cell-sub"><?= h((string)($item['gouvernorat'] ?? '')) ?>
                        <?php if ($item['latitude'] !== null && $item['longitude'] !== null): ?>
                            <a target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= h((string)$item['latitude']) ?>,<?= h((string)$item['longitude']) ?>"><i class="fa-solid fa-location-dot"></i> GPS</a>
                        <?php endif; ?></div>
                    </td>
                    <td class="num"><?= h(date('d/m/Y', strtotime((string)$item['date_declaration']))) ?><div class="cell-sub"><?= h(date('H:i', strtotime((string)$item['date_declaration']))) ?></div></td>
                    <td><?= $item['statut'] === 'valide' ? '<span class="badge b-ok">Validé</span>' : '<span class="badge b-wait">En attente</span>' ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if ((int)($item['nb_traitements'] ?? 0) > 0): ?>
                                <a class="btn btn-ghost btn-sm" title="Voir les lots de traitement" href="<?= h(url('backoffice/traitements/index.php?dechet_id=' . (int)$item['id'])) ?>"><i class="fa-solid fa-gears"></i> <?= h((string)$item['dernier_lot']) ?> (<?= (int)$item['nb_traitements'] ?>)</a>
                            <?php else: ?>
                                <a class="btn btn-ghost btn-sm" href="<?= h(url('backoffice/traitements/form.php?dechet_id=' . (int)$item['id'])) ?>"><i class="fa-solid fa-plus"></i> Traiter</a>
                            <?php endif; ?>
                            <?php if ($item['statut'] !== 'valide'): ?>
                                <form method="POST" action="index.php">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="action" value="valider">
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-check"></i> Valider</button>
                                </form>
                            <?php endif; ?>
                            <a class="btn btn-ghost btn-ico" title="Modifier" aria-label="Modifier" href="modifier.php?id=<?= (int)$item['id'] ?>"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="index.php" onsubmit="return confirm('Supprimer cette déclaration ?');">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="action" value="supprimer">
                                <button type="submit" class="btn btn-danger btn-ico" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php View::partial('back/_foot'); ?>
