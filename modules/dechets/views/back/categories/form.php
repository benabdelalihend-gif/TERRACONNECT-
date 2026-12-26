<?php
/** Vue : création / modification d'une filière. Variables : $categorie (array|null), $erreurs, $old */
$edition = $categorie !== null;
$title = ($edition ? 'Modifier' : 'Ajouter') . ' une filière'; $crumb = 'Filières & méthodes'; $active = 'categories'; $withValidation = true;
ob_start(); ?>
    <a href="index.php" class="btn btn-ghost"><i class="fa-solid fa-arrow-left"></i> Retour</a>
<?php $actions = ob_get_clean();
View::partial('back/_head', compact('title', 'crumb', 'active', 'actions', 'withValidation'));
?>
<div class="card form-wrap">
    <div class="card-head"><div><h2><?= $edition ? 'Modifier « ' . h($old['libelle']) . ' »' : 'Nouveau type de déchet & méthode' ?></h2>
        <p>Les champs marqués d'une * sont obligatoires.</p></div></div>

    <form method="POST" action="form.php<?= $edition ? '?id=' . (int)$categorie['id'] : '' ?>" data-validate="categorie" novalidate>
        <?= Csrf::field() ?>
        <div class="card-body">
            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-err" style="margin-bottom:18px"><i class="fa-solid fa-circle-exclamation"></i>
                    <div>Veuillez corriger les erreurs suivantes :<ul><?php foreach ($erreurs as $err): ?><li><?= h($err) ?></li><?php endforeach; ?></ul></div></div>
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="libelle">Nom du type de déchet *</label>
                    <input id="libelle" name="libelle" type="text" required maxlength="80" value="<?= h($old['libelle']) ?>" placeholder="Ex : Déchets électroniques (DEEE)" class="field">
                </div>
                <div class="form-group">
                    <label for="slug">Identifiant (slug) *</label>
                    <input id="slug" name="slug" type="text" required maxlength="30" value="<?= h($old['slug']) ?>" placeholder="Ex : electronique" class="field">
                    <div class="hint">Minuscules, chiffres ou « _ » (2 à 30 caractères).</div>
                </div>
                <div class="form-group">
                    <label for="facteur_co2">Facteur CO₂ évité (kg CO₂ / kg) *</label>
                    <input id="facteur_co2" name="facteur_co2" type="number" step="0.1" min="0" max="50" required value="<?= h($old['facteur_co2']) ?>" class="field">
                </div>
                <div class="form-group">
                    <label for="methode">Méthode de traitement *</label>
                    <input id="methode" name="methode" type="text" required maxlength="150" value="<?= h($old['methode']) ?>" placeholder="Ex : Démantèlement & récupération des métaux" class="field">
                </div>
                <div class="form-group full">
                    <label for="protocole">Protocole opérationnel</label>
                    <textarea id="protocole" name="protocole" rows="4" placeholder="Décrivez les étapes de valorisation…" class="field"><?= h($old['protocole']) ?></textarea>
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
