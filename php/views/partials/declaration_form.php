<?php
/**
 * Formulaire de déclaration (réutilisé pour CRÉER et MODIFIER) : assistant en 3 étapes.
 * Sans JavaScript, les 3 parties s'affichent l'une sous l'autre et le formulaire marche pareil.
 * Variables attendues : $old (valeurs), $csrfToken, $formAction, $submitLabel, $photoRequired, $h.
 */
$checked = fn(bool $c): string => $c ? ' checked' : '';
$selected = fn(bool $c): string => $c ? ' selected' : '';
$today = date('Y-m-d');
?>
<form id="form" class="form-assistant" action="<?= $h($formAction) ?>" method="post" enctype="multipart/form-data" data-validate novalidate>
    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">

    <div class="assistant-tete" role="tablist" aria-label="Étapes de la déclaration">
        <button type="button" data-go="0" class="on"><b><i>1</i> Ma plante</b><small>Quelle plante, quelle photo ?</small></button>
        <button type="button" data-go="1"><b><i>2</i> Contexte</b><small>Dates, lieu, arrosage</small></button>
        <button type="button" data-go="2"><b><i>3</i> Symptômes</b><small>Ce que tu observes</small></button>
    </div>
    <div class="wz-barre"><i></i></div>

    <!-- ===== Étape 1 : la plante + la photo ===== -->
    <div class="wz-panel on" data-step="1">
        <div class="wz-titre"><i class="fa-solid fa-seedling"></i> Quelle plante est malade ?</div>
        <div class="form-group full">
            <div class="recherche-plante"><i class="fa-solid fa-magnifying-glass"></i><input id="filtre-plante" type="search" placeholder="Filtrer la liste (olivier, tomate...)" aria-label="Filtrer les plantes" autocomplete="off"></div>
        </div>
        <div class="form-group full">
            <label>Choisis ta plante</label>
            <div class="plantes-choix">
                <?php
                // Paramètres > Mes cultures principales : elles passent en premier, marquées d'une étoile
                $__pf = isset($settingsController, $user) ? $settingsController->get($user) : SettingsModel::DEFAULTS;
                $__plantes = DeclarationController::PLANTES;
                uksort($__plantes, fn($a, $b) => (int) Preferences::aimeSlug($__plantes[$b][1], $__pf) <=> (int) Preferences::aimeSlug($__plantes[$a][1], $__pf));
                foreach ($__plantes as $nom => [$emoji, $slug]): ?>
                    <label class="p-card"><input type="radio" name="plante" value="<?= $h($nom) ?>" id="p-<?= $h($slug) ?>" required<?= $checked($old['plante'] === $nom) ?>><span><em><?= $emoji ?></em><?= $h($nom) ?><?= Preferences::aimeSlug($slug, $__pf) ? ' <b class="fav-etoile" title="Une de mes cultures">★</b>' : '' ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group full autre-champ">
            <label for="autre">Nom de ta plante (elle n'est pas dans la liste)</label>
            <input id="autre" name="plante_autre" type="text" maxlength="60" placeholder="Ex : Cactus, Menthe, Jasmin..." value="<?= $h($old['plante_autre']) ?>">
        </div>
        <div class="form-group full">
            <label for="photo">Photo de la plante<?= $photoRequired ? '' : ' (laisse vide pour garder l’ancienne)' ?></label>
            <div class="depot">
                <img class="apercu" alt="Aperçu de la photo choisie">
                <div class="d-ico"><i class="fa-solid fa-camera"></i></div>
                <b>Dépose une photo ou clique pour en choisir une</b>
                <small>JPG, PNG ou WEBP · 3 Mo maximum · prends les feuilles ou les taches de près</small>
                <div class="nom-fichier"></div>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"<?= $photoRequired ? ' required' : '' ?>>
            </div>
        </div>
        <div class="wz-nav"><button type="button" class="btn-sec prec"><i class="fa-solid fa-arrow-left"></i> Retour</button><button type="button" class="suite">Continuer <i class="fa-solid fa-arrow-right"></i></button></div>
    </div>

    <!-- ===== Étape 2 : le contexte ===== -->
    <div class="wz-panel" data-step="2">
        <div class="wz-titre"><i class="fa-solid fa-calendar-days"></i> Dans quel contexte pousse-t-elle ?</div>
        <div class="form-group">
            <label for="plantation">Date de plantation</label>
            <input id="plantation" name="plantation" type="date" max="<?= $today ?>" value="<?= $h($old['plantation']) ?>" required>
        </div>
        <div class="form-group">
            <label for="date">Date de déclaration</label>
            <input id="date" name="date" type="date" max="<?= $today ?>" value="<?= $h($old['date']) ?>" required>
        </div>
        <div class="form-group">
            <label for="jours">Malade depuis combien de jours ?</label>
            <input id="jours" name="jours" type="number" min="1" max="3650" placeholder="Ex : 4" value="<?= $h((string) $old['jours']) ?>" required>
        </div>
        <div class="form-group">
            <label for="lieu">Où pousse la plante ?</label>
            <select id="lieu" name="lieu"><?php foreach (DeclarationController::LIEUX as $o): ?><option<?= $selected($old['lieu'] === $o) ?>><?= $h($o) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group">
            <label for="expo">Exposition</label>
            <select id="expo" name="expo"><?php foreach (DeclarationController::EXPOS as $o): ?><option<?= $selected($old['expo'] === $o) ?>><?= $h($o) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group">
            <label for="arrosage">Fréquence d'arrosage</label>
            <select id="arrosage" name="arrosage"><?php foreach (DeclarationController::ARROSAGES as $o): ?><option<?= $selected($old['arrosage'] === $o) ?>><?= $h($o) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group">
            <label for="meteo">Météo récente</label>
            <select id="meteo" name="meteo"><?php foreach (DeclarationController::METEOS as $o): ?><option<?= $selected($old['meteo'] === $o) ?>><?= $h($o) ?></option><?php endforeach; ?></select>
        </div>
        <div class="wz-nav"><button type="button" class="btn-sec prec"><i class="fa-solid fa-arrow-left"></i> Retour</button><button type="button" class="suite">Continuer <i class="fa-solid fa-arrow-right"></i></button></div>
    </div>

    <!-- ===== Étape 3 : les symptômes ===== -->
    <div class="wz-panel" data-step="3">
        <div class="wz-titre"><i class="fa-solid fa-stethoscope"></i> Qu'est-ce que tu observes ?</div>

        <fieldset class="cases" data-min-checked="1" data-msg="Coche au moins une partie touchée.">
            <legend>Partie touchée</legend>
            <?php foreach (DeclarationController::PARTIES as $v => $lib): ?>
                <label><input type="checkbox" name="partie[]" value="<?= $h($v) ?>"<?= $checked(in_array($v, $old['partie'], true)) ?>> <?= $h($lib) ?></label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset class="cases">
            <legend>Symptômes observés</legend>
            <?php foreach (DeclarationController::SYMPTOMES as $v => $lib): ?>
                <label><input type="checkbox" name="sympt[]" value="<?= $h($v) ?>"<?= $checked(in_array($v, $old['sympt'], true)) ?>> <?= $h($lib) ?></label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset class="cases">
            <legend>Situation</legend>
            <label><input type="checkbox" name="voisines" value="oui"<?= $checked($old['voisines']) ?>> Les plantes voisines sont touchées</label>
            <label><input type="checkbox" name="isolee" value="oui"<?= $checked($old['isolee']) ?>> J'ai isolé la plante</label>
            <label><input type="checkbox" name="traitee" value="oui"<?= $checked($old['traitee']) ?>> Déjà traitée</label>
        </fieldset>

        <div class="form-group full">
            <label>Niveau de gravité</label>
            <div class="grav">
                <?php foreach (DeclarationController::GRAVITES as $n => $lib): ?>
                    <label><input type="radio" name="gravite" value="<?= $n ?>"<?= $checked((int) $old['gravite'] === $n) ?>><span><b><?= $n ?></b><small><?= $h($lib) ?></small></span></label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group full">
            <label for="details">Autres détails (facultatif)</label>
            <textarea id="details" name="details" maxlength="2000" placeholder="Décris autre chose que tu as remarqué..."><?= $h($old['details']) ?></textarea>
        </div>

        <div class="wz-nav">
            <button type="button" class="btn-sec prec"><i class="fa-solid fa-arrow-left"></i> Retour</button>
            <button type="submit" class="envoi"><i class="fa-solid fa-paper-plane"></i> <?= $h($submitLabel) ?></button>
        </div>
    </div>
</form>
<script src="assets/validation.js"></script>
