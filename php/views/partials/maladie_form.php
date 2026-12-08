<?php
/** Formulaire maladie (création + modification). Variables : $old, $csrfToken, $formAction, $submitLabel, $h. */
?>
<form action="<?= $h($formAction) ?>" method="post" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
    <div class="form-group"><label for="m-plante">Plante</label>
        <select id="m-plante" name="plante_slug">
            <?php foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]): ?>
                <option value="<?= $h($slug) ?>"<?= $old['plante_slug'] === $slug ? ' selected' : '' ?>><?= $emoji ?> <?= $h($nom) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="form-group"><label for="m-nom">Nom de la maladie</label>
        <input id="m-nom" name="nom" type="text" minlength="2" maxlength="80" value="<?= $h((string) $old['nom']) ?>" required></div>
    <div class="form-group"><label for="m-slug">Slug (ex : tomate-mildiou)</label>
        <input id="m-slug" name="slug" type="text" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)+" value="<?= $h((string) $old['slug']) ?>" required></div>
    <div class="form-group"><label for="m-type">Type</label>
        <select id="m-type" name="type">
            <?php foreach (MaladieController::TYPES as $t): ?><option<?= $old['type'] === $t ? ' selected' : '' ?>><?= $h($t) ?></option><?php endforeach; ?>
        </select></div>
    <div class="form-group full"><label for="m-desc">Description courte</label>
        <input id="m-desc" name="description" type="text" maxlength="255" value="<?= $h((string) $old['description']) ?>"></div>
    <fieldset class="cases">
        <legend>Symptômes associés (utilisés pour suggérer la maladie probable)</legend>
        <?php foreach (DeclarationController::SYMPTOMES as $v => $lib): ?>
            <label><input type="checkbox" name="symptomes[]" value="<?= $h($v) ?>"<?= in_array($v, $old['symptomes'], true) ? ' checked' : '' ?>> <?= $h($lib) ?></label>
        <?php endforeach; ?>
    </fieldset>
    <div class="form-group full"><label for="m-trt">Traitement recommandé</label>
        <input id="m-trt" name="traitement" type="text" minlength="3" maxlength="150" value="<?= $h((string) $old['traitement']) ?>" required></div>
    <div class="form-group"><label for="m-dose">Dose</label>
        <input id="m-dose" name="dose" type="text" maxlength="200" value="<?= $h((string) $old['dose']) ?>"></div>
    <div class="form-group"><label for="m-freq">Fréquence</label>
        <input id="m-freq" name="frequence" type="text" maxlength="150" value="<?= $h((string) $old['frequence']) ?>"></div>
    <div class="form-group"><label for="m-duree">Durée du suivi (jours)</label>
        <input id="m-duree" name="duree_suivi_jours" type="number" min="1" max="365" value="<?= $h((string) $old['duree_suivi_jours']) ?>" required></div>
    <div class="form-group"><label for="m-img">Image (nom du fichier, ex : mildiou.jpg)</label>
        <input id="m-img" name="image" type="text" maxlength="80" value="<?= $h((string) ($old['image'] ?? '')) ?>"></div>
    <div class="form-group full"><label for="m-conseil">Conseil</label>
        <input id="m-conseil" name="conseil" type="text" maxlength="255" value="<?= $h((string) $old['conseil']) ?>"></div>
    <div class="form-group full"><label for="m-etapes">Mode d'emploi (une étape par ligne)</label>
        <textarea id="m-etapes" name="etapes" rows="6" maxlength="2000"><?= $h((string) ($old['etapes'] ?? '')) ?></textarea></div>
    <div class="form-group full"><button type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $h($submitLabel) ?></button></div>
</form>
<script src="assets/validation.js"></script>
