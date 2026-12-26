<?php
/** Vue : création / modification d'un traitement. Variables : $traitement, $dechets, $erreurs, $old */
$edition = $traitement !== null;
$title = $edition ? 'Modifier le lot ' . $traitement['code_lot'] : 'Nouveau lot de traitement';
$crumb = 'Traitements'; $active = 'traitements'; $withValidation = true;
ob_start(); ?>
    <a href="index.php" class="btn btn-ghost"><i class="fa-solid fa-arrow-left"></i> Retour</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'withValidation'));
?>
<div class="card form-wrap">
    <div class="card-head"><div><h2><?= $edition ? 'Lot ' . h($traitement['code_lot']) : 'Nouveau lot de valorisation' ?></h2>
        <p>Associez un déchet déclaré à un centre et une méthode de traitement.</p></div></div>

    <form method="POST" action="form.php<?= $edition ? '?id=' . (int)$traitement['id'] : '' ?>" data-validate="traitement" novalidate>
        <?= Csrf::field() ?>
        <div class="card-body">
            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-err" style="margin-bottom:18px"><i class="fa-solid fa-circle-exclamation"></i>
                    <div>Veuillez corriger les erreurs suivantes :<ul><?php foreach ($erreurs as $err): ?><li><?= h($err) ?></li><?php endforeach; ?></ul></div></div>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="code_lot">Code du lot *</label>
                    <input id="code_lot" name="code_lot" type="text" required maxlength="30" value="<?= h($old['code_lot']) ?>" placeholder="Ex : TR-206" class="field" style="font-family:ui-monospace,Menlo,monospace">
                </div>
                <div class="form-group">
                    <label for="date_traitement">Date de traitement *</label>
                    <input id="date_traitement" name="date_traitement" type="date" required value="<?= h($old['date_traitement']) ?>" class="field">
                </div>
                <div class="form-group full">
                    <label for="dechet_id">Déchet associé *</label>
                    <select id="dechet_id" name="dechet_id" required class="field">
                        <option value="">— Sélectionner un déchet —</option>
                        <?php foreach ($dechets as $d): ?>
                            <option value="<?= (int)$d['id'] ?>" <?= (string)$old['dechet_id'] === (string)$d['id'] ? 'selected' : '' ?>>
                                #<?= (int)$d['id'] ?> · <?= h($d['nom_dechet']) ?> (<?= h($d['categorie_libelle']) ?> — <?= number_format((float)$d['poids'], 2, '.', '') ?> kg)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label for="methode_traitement">Méthode de traitement appliquée *</label>
                    <input id="methode_traitement" name="methode_traitement" type="text" required maxlength="150" value="<?= h($old['methode_traitement']) ?>" placeholder="Ex : Broyage en paillettes & extrusion" class="field">
                </div>
                <div class="form-group full">
                    <label for="centre_traitement">Centre de traitement / valorisation *</label>
                    <input id="centre_traitement" name="centre_traitement" type="text" required maxlength="150" value="<?= h($old['centre_traitement']) ?>" placeholder="Ex : Centre de tri municipal — Ariana" class="field">
                </div>
                <div class="form-group">
                    <label for="taux_valorisation">Taux de valorisation (%) *</label>
                    <input id="taux_valorisation" name="taux_valorisation" type="number" step="0.1" min="0" max="100" required value="<?= h($old['taux_valorisation']) ?>" class="field">
                    <div class="hint">Un taux inférieur à 50 % interdit les statuts « En cours » et « Certifié » (seuls « En attente » et « Rejeté » restent possibles).</div>
                </div>
                <div class="form-group">
                    <label for="statut">Statut *</label>
                    <select id="statut" name="statut" required class="field">
                        <?php foreach (Traitement::STATUTS_LABELS as $k => $lbl): ?>
                            <option value="<?= h($k) ?>" <?= $old['statut'] === $k ? 'selected' : '' ?>><?= h($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label for="observations">Observations / contrôle qualité</label>
                    <textarea id="observations" name="observations" rows="3" maxlength="1000" placeholder="Notes sur la conformité du lot…" class="field"><?= h($old['observations']) ?></textarea>
                </div>
            </div>
        </div>
        <div class="form-foot">
            <a href="index.php" class="btn btn-ghost">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
        </div>
    </form>
</div>
<?php View::partial('back/_foot', compact('withValidation')); ?>
