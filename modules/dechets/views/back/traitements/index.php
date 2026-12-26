<?php
/** Vue : supervision & CRUD des traitements. */
$title = 'Superviser les traitements'; $crumb = 'Traitements'; $active = 'traitements';
ob_start(); ?>
    <?php if (($kpis['certifiables'] ?? 0) > 0): ?>
    <form method="POST" action="index.php" onsubmit="return confirm('Certifier les lots en attente dont le taux est >= 50 % ?');">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="valider_tout">
        <button type="submit" class="btn btn-dark"><i class="fa-solid fa-check-double"></i> Tout certifier (<?= (int)$kpis['certifiables'] ?>)</button>
    </form>
    <?php endif; ?>
    <a href="form.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouveau lot</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'flash'));
?>

<section class="kpis" aria-label="Indicateurs clés">
    <div class="card kpi"><span class="kpi-ico t-amber"><i class="fa-solid fa-hourglass-half"></i></span>
        <div><small>En attente</small><strong><?= (int)($kpis['en_attente'] ?? 0) ?></strong><span class="sub">lot(s)</span></div></div>
    <div class="card kpi"><span class="kpi-ico t-blue"><i class="fa-solid fa-gears"></i></span>
        <div><small>En valorisation</small><strong><?= (int)($kpis['en_cours'] ?? 0) ?></strong><span class="sub">lot(s)</span></div></div>
    <div class="card kpi"><span class="kpi-ico t-green"><i class="fa-solid fa-circle-check"></i></span>
        <div><small>Certifiés</small><strong><?= (int)($kpis['certifie'] ?? 0) ?></strong><span class="sub">lot(s)</span></div></div>
    <div class="card kpi"><span class="kpi-ico t-rose"><i class="fa-solid fa-triangle-exclamation"></i></span>
        <div><small>Non conformes</small><strong><?= (int)($kpis['rejete'] ?? 0) ?></strong><span class="sub">lot(s)</span></div></div>
</section>

<section class="card">
    <div class="card-head">
        <div><h2>Lots de traitement (<?= count($liste) ?>)</h2><p>Déclarations de déchets croisées avec les opérations de valorisation.</p></div>
        <form method="GET" action="index.php" class="toolbar">
            <select name="statut" class="field field-sm" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <?php foreach (Traitement::STATUTS_LABELS as $k => $lbl): ?>
                    <option value="<?= h($k) ?>" <?= $filtreStatut === $k ? 'selected' : '' ?>><?= h($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="categorie" class="field field-sm" aria-label="Filière">
                <option value="">Toutes les filières</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= h($c['slug']) ?>" <?= $filtreCat === $c['slug'] ? 'selected' : '' ?>><?= h($c['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($filtreDechet > 0): ?><input type="hidden" name="dechet_id" value="<?= (int)$filtreDechet ?>"><?php endif; ?>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filtrer</button>
            <?php if ($filtreStatut !== '' || $filtreCat !== '' || $filtreDechet > 0): ?><a href="index.php" class="btn btn-ghost btn-sm">Réinitialiser</a><?php endif; ?>
        </form>
    </div>

    <?php if (empty($liste)): ?>
        <div class="empty"><i class="fa-regular fa-folder-open"></i>Aucun traitement enregistré pour ces critères.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Lot</th><th>Déchet</th><th>Méthode & centre</th><th>Valorisation</th><th>Statut</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $tr):
                $st = $tr['statut'];
                $stBadge = match ($st) { 'certifie' => 'b-ok', 'en_cours' => 'b-run', 'rejete' => 'b-ko', default => 'b-wait' };
                $taux = min(100, max(0, (float)$tr['taux_valorisation']));
                $sousSeuil = $taux < Traitement::SEUIL_VALORISATION;
            ?>
                <tr id="lot-<?= (int)$tr['id'] ?>">
                    <td><span class="code"><?= h($tr['code_lot']) ?></span>
                        <div class="cell-sub"><?= h(date('d/m/Y', strtotime((string)$tr['date_traitement']))) ?></div></td>
                    <td>
                        <div class="cell-main">#<?= (int)$tr['dechet_id'] ?> · <?= h($tr['nom_dechet']) ?></div>
                        <div class="cell-sub"><span class="badge nodot <?= h($tr['badge_class']) ?>"><?= h($tr['categorie_libelle']) ?></span>
                            <?= number_format((float)$tr['poids'], 2, '.', '') ?> kg · <?= (int)$tr['quantite'] ?> u.</div>
                    </td>
                    <td>
                        <div><?= h($tr['methode_traitement']) ?></div>
                        <div class="cell-sub"><i class="fa-solid fa-building"></i> <?= h($tr['centre_traitement']) ?></div>
                        <?php if (!empty($tr['observations'])): ?><div class="cell-sub"><em>« <?= h($tr['observations']) ?> »</em></div><?php endif; ?>
                    </td>
                    <td style="min-width:140px">
                        <div class="meter-row"><div class="meter" style="flex:1"><i style="width:<?= $taux ?>%;background:<?= $sousSeuil ? '#e11d48' : 'var(--g-500)' ?>"></i></div><?= number_format($taux, 0) ?>%</div>
                        <?php if ($sousSeuil && $st !== 'rejete'): ?><div class="cell-sub" style="color:var(--rose)"><i class="fa-solid fa-triangle-exclamation"></i> Inférieur à 50 % : non certifiable</div><?php endif; ?>
                    </td>
                    <td><span class="badge <?= $stBadge ?>"><?= h(Traitement::STATUTS_LABELS[$st] ?? $st) ?></span></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-ghost btn-ico" title="Protocole" aria-label="Protocole" href="<?= h(url('frontoffice/dechets/traitement.php?categorie=' . $tr['categorie'])) ?>"><i class="fa-solid fa-book-open"></i></a>
                            <a class="btn btn-ghost btn-ico" title="Éditer" aria-label="Éditer" href="form.php?id=<?= (int)$tr['id'] ?>"><i class="fa-solid fa-pen"></i></a>
                            <?php if ($st !== 'certifie'): ?>
                                <?php if ($sousSeuil): ?>
                                    <button type="button" class="btn btn-ghost btn-sm" disabled style="opacity:.5;cursor:not-allowed" title="Taux de valorisation inférieur à 50 % : certification impossible"><i class="fa-solid fa-ban"></i> Certifier</button>
                                    <?php if ($st !== 'rejete'): ?>
                                    <form method="POST" action="index.php" onsubmit="return confirm('Rejeter ce lot non conforme ?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$tr['id'] ?>">
                                        <input type="hidden" name="action" value="rejeter">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-xmark"></i> Rejeter</button>
                                    </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                <form method="POST" action="index.php">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$tr['id'] ?>">
                                    <input type="hidden" name="action" value="certifier">
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-check"></i> Certifier</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" action="supprimer.php" onsubmit="return confirm('Supprimer ce lot de traitement ?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$tr['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-ico" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><div><h2>Performance des filières de valorisation</h2><p>Taux moyen de valorisation par filière.</p></div></div>
    <div class="card-body filieres">
        <?php foreach ($filieres as $f): $t = min(100, max(0, (int)$f['taux_moyen'])); ?>
            <div class="filiere">
                <div class="top"><b><?= h($f['libelle']) ?></b><span><?= $t ?>%</span></div>
                <p><?= (int)$f['nb_lots'] ?> lot(s) traité(s)</p>
                <div class="meter"><i class="<?= h($f['bar_class']) ?>" style="width:<?= $t ?>%"></i></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php View::partial('back/_foot'); ?>
