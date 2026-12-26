<?php
/** Vue Back-Office : modification d'une déclaration. Variables : $dechet, $erreurs, $categories, $retour, $action */
$title = 'Modifier la déclaration #' . (int)$dechet['id']; $crumb = 'Déchets'; $active = 'dechets'; $withValidation = true;
ob_start(); ?>
    <a href="<?= h($retour) ?>" class="btn btn-ghost"><i class="fa-solid fa-arrow-left"></i> Retour</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'withValidation'));
?>
<div class="card form-wrap">
    <div class="card-head"><div><h2><?= h($dechet['nom_dechet']) ?></h2><p>Corrigez les informations de la déclaration avant validation.</p></div></div>
    <form method="POST" action="<?= h($action) ?>" data-validate="dechet" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= (int)$dechet['id'] ?>">
        <div class="card-body">
            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-err" style="margin-bottom:18px"><i class="fa-solid fa-circle-exclamation"></i>
                    <div>Veuillez corriger les erreurs suivantes :<ul><?php foreach ($erreurs as $err): ?><li><?= h($err) ?></li><?php endforeach; ?></ul></div></div>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="nom_dechet">Nom du déchet *</label>
                    <input id="nom_dechet" type="text" name="nom_dechet" required value="<?= h($dechet['nom_dechet']) ?>" class="field">
                </div>
                <div class="form-group">
                    <label for="categorie">Catégorie *</label>
                    <select id="categorie" name="categorie" class="field">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= h($cat['slug']) ?>" <?= $dechet['categorie'] === $cat['slug'] ? 'selected' : '' ?>><?= h(ucfirst($cat['slug'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="poids">Poids (kg) *</label>
                    <input id="poids" type="number" step="0.01" min="0.01" name="poids" required value="<?= h((string)$dechet['poids']) ?>" class="field">
                </div>
                <div class="form-group">
                    <label for="quantite">Quantité *</label>
                    <input id="quantite" type="number" min="1" step="1" name="quantite" required value="<?= h((string)$dechet['quantite']) ?>" class="field">
                </div>
                <div class="form-group full">
                    <label for="lieu_collecte">Lieu de collecte *</label>
                    <input id="lieu_collecte" type="text" name="lieu_collecte" required value="<?= h((string)$dechet['lieu_collecte']) ?>" class="field">
                </div>
                <div class="form-group full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3" class="field"><?= h((string)$dechet['notes']) ?></textarea>
                </div>
            </div>
        </div>
        <div class="form-foot">
            <a href="<?= h($retour) ?>" class="btn btn-ghost">Annuler</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les modifications</button>
        </div>
    </form>
</div>
<?php View::partial('back/_foot', compact('withValidation')); ?>
