<?php
/** Page Paramètres (Front Office). Variables : $user, $csrfToken, $settings, $plantesListe, $errors, $delError, $saved. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Paramètres';
$active = 'parametres';
$extraCss = ['assets/parametres.css'];
$cultures = $settings['cultures'] === '' ? [] : explode(',', (string) $settings['cultures']);
$sel = fn($a, $b): string => (string) $a === (string) $b ? ' selected' : '';
$chk = fn($v): string => $v ? ' checked' : '';
$rad = fn($a, $b): string => (string) $a === (string) $b ? ' checked' : '';
$initiales = strtoupper(substr($user->getUsername(), 0, 2));
$roleLabel = $user->getRole() === 'admin' ? 'Administrateur' : 'Utilisateur';

/** Contrôle segmenté (boutons radio) : $name, [valeur => libellé], valeur actuelle, classe CSS optionnelle. */
$seg = function (string $name, array $opts, $cur, string $cls = '') use ($h, $rad): string {
    $o = '<div class="pm-seg ' . $cls . '" role="radiogroup">';
    foreach ($opts as $k => $l) {
        $o .= '<label><input type="radio" name="' . $h($name) . '" value="' . $h((string) $k) . '"' . $rad($cur, $k) . '><span>' . $h($l) . '</span></label>';
    }
    return $o . '</div>';
};
$switch = fn(string $name, $on): string => '<label class="pm-switch"><input type="checkbox" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '><span class="trk"></span></label>';

require __DIR__ . '/partials/front_top.php';
?>
<div class="pm">
    <section class="pm-hero">
        <div class="ico"><i class="fa-solid fa-sliders"></i></div>
        <div><h1>Paramètres</h1><p>Personnalise TerraConnect : apparence, rappels, ton exploitation et tes données.</p></div>
    </section>

    <?php if (!empty($profilOk)): ?><div class="msg msg-ok" data-tab="compte"><i class="fa-solid fa-circle-check"></i> Profil mis à jour dans la base de données.</div><?php endif; ?>
    <?php foreach ($profilErrors ?? [] as $e): ?><div class="msg msg-err" data-tab="compte"><?= $h($e) ?></div><?php endforeach; ?>
    <?php if ($saved): ?><div class="msg msg-ok"><i class="fa-solid fa-circle-check"></i> Paramètres enregistrés.</div><?php endif; ?>
    <?php foreach ($errors as $e): ?><div class="msg msg-err" data-tab="apparence"><?= $h($e) ?></div><?php endforeach; ?>
    <?php if ($delError !== null): ?><div class="msg msg-err" data-tab="donnees"><?= $h($delError) ?></div><?php endif; ?>

    <div class="pm-layout">
        <nav class="pm-nav" aria-label="Sections des paramètres">
            <a href="#compte" data-tab="compte" class="actif"><span class="ni"><i class="fa-solid fa-user-lock"></i></span><span><b>Compte</b><small>Profil et sécurité</small></span></a>
            <a href="#apparence" data-tab="apparence"><span class="ni"><i class="fa-solid fa-palette"></i></span><span><b>Apparence</b><small>Thème, texte, couleurs</small></span></a>
            <a href="#notifications" data-tab="notifications"><span class="ni"><i class="fa-regular fa-bell"></i></span><span><b>Notifications</b><small>Rappels et alertes</small></span></a>
            <a href="#exploitation" data-tab="exploitation"><span class="ni"><i class="fa-solid fa-tractor"></i></span><span><b>Mon exploitation</b><small>Région, cultures, unités</small></span></a>
            <a href="#donnees" data-tab="donnees"><span class="ni"><i class="fa-solid fa-shield-halved"></i></span><span><b>Données</b><small>Export et confidentialité</small></span></a>
        </nav>

        <div class="pm-content">
            <form action="index.php?action=parametres" method="post" id="form-prefs" style="display:contents"
                  data-theme="<?= $h($settings['theme']) ?>" data-taille="<?= $h($settings['taille']) ?>" data-accent="<?= $h($settings['accent']) ?>">
                <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                <input type="hidden" name="form" value="prefs">

                <!-- APPARENCE -->
                <section class="pm-card" data-panel="apparence" hidden>
                    <header><h2><i class="fa-solid fa-palette"></i> Apparence</h2><p>Aperçu immédiat : tu vois le résultat avant d'enregistrer.</p></header>
                    <div class="pm-row col">
                        <div class="pm-txt"><b>Thème</b><small>Clair le jour, sombre le soir, ou selon ton appareil.</small></div>
                        <div class="pm-themes">
                            <?php foreach (['clair' => 'Clair', 'sombre' => 'Sombre', 'auto' => 'Automatique'] as $k => $l): ?>
                            <label class="pm-theme"><input type="radio" name="theme" value="<?= $k ?>"<?= $rad($settings['theme'], $k) ?>><span class="prev <?= $k ?>"><i></i><i></i><i></i></span><strong><?= $l ?></strong></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Couleur d'accent</b><small>Menu, boutons et titres.</small></div>
                        <div class="pm-ctl"><div class="pm-swatches">
                            <?php foreach (SettingsModel::ACCENTS as $k => $l): ?>
                            <label class="pm-swatch <?= $h($k) ?>" title="<?= $h($l) ?>"><input type="radio" name="accent" value="<?= $h($k) ?>"<?= $rad($settings['accent'], $k) ?>><i><i class="fa-solid fa-check"></i></i><span><?= $h($l) ?></span></label>
                            <?php endforeach; ?>
                        </div></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Taille du texte</b><small>Pour lire plus confortablement.</small></div>
                        <div class="pm-ctl"><?= $seg('taille', ['petit' => 'A−  Petit', 'normal' => 'A  Normal', 'grand' => 'A+  Grand'], $settings['taille']) ?></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Langue <span class="pm-pill">Bientôt traduite</span></b><small>Ton choix est mémorisé ; la traduction de l'interface arrive plus tard.</small></div>
                        <div class="pm-ctl"><?= $seg('langue', SettingsModel::LANGUES, $settings['langue']) ?></div>
                    </div>
                </section>

                <!-- NOTIFICATIONS -->
                <section class="pm-card" data-panel="notifications" hidden>
                    <header><h2><i class="fa-regular fa-bell"></i> Notifications</h2><p>Choisis ce qui mérite de t'alerter.</p></header>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Rappel quotidien du suivi</b><small>« Pense à faire le suivi de ta plante ».</small></div>
                        <div class="pm-ctl"><?= $switch('notif_rappel', $settings['notif_rappel']) ?></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Heure du rappel</b><small>Le moment de la journée où tu veux être prévenu.</small></div>
                        <div class="pm-ctl"><input id="rappel_heure" name="rappel_heure" type="time" value="<?= $h($settings['rappel_heure']) ?>" required aria-label="Heure du rappel"></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Plante guérie</b><small>M'avertir quand une de mes plantes passe à « guérie ».</small></div>
                        <div class="pm-ctl"><?= $switch('notif_guerison', $settings['notif_guerison']) ?></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Messages de l'administrateur</b><small>Quand un admin modifie ou commente une de mes déclarations.</small></div>
                        <div class="pm-ctl"><?= $switch('notif_admin', $settings['notif_admin']) ?></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Canal</b><small>Où recevoir les notifications.</small></div>
                        <div class="pm-ctl"><?= $seg('canal', SettingsModel::CANAUX, $settings['canal']) ?></div>
                    </div>
                    <p class="note-bas"><i class="fa-solid fa-circle-info"></i> Ces choix s'appliquent à la cloche <i class="fa-regular fa-bell"></i> de la barre du haut. Avec « Par e-mail », un e-mail est envoyé à l'adresse de ton compte en plus de la cloche.</p>
                </section>

                <!-- EXPLOITATION -->
                <section class="pm-card" data-panel="exploitation" hidden>
                    <header><h2><i class="fa-solid fa-tractor"></i> Mon exploitation</h2><p>Aide TerraConnect à adapter ses conseils à ton terrain.</p></header>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Région</b><small>Ton gouvernorat.</small></div>
                        <div class="pm-ctl"><select id="region" name="region" aria-label="Région"><option value="">— Non précisée —</option><?php foreach (SettingsModel::REGIONS as $r): ?><option value="<?= $h($r) ?>"<?= $sel($settings['region'], $r) ?>><?= $h($r) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Type d'exploitation</b><small>Là où tu cultives.</small></div>
                        <div class="pm-ctl"><select id="exploitation" name="exploitation" aria-label="Type d'exploitation"><option value="">— Non précisé —</option><?php foreach (SettingsModel::EXPLOITATIONS as $k => $l): ?><option value="<?= $h($k) ?>"<?= $sel($settings['exploitation'], $k) ?>><?= $h($l) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Température</b></div>
                        <div class="pm-ctl"><?= $seg('unite_temp', ['C' => '°C', 'F' => '°F'], $settings['unite_temp']) ?></div>
                    </div>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Surface</b></div>
                        <div class="pm-ctl"><?= $seg('unite_surface', ['m2' => 'm²', 'ha' => 'hectares'], $settings['unite_surface']) ?></div>
                    </div>
                    <div class="pm-row col">
                        <div class="pm-txt"><b>Mes cultures principales</b><small>Touche pour sélectionner ou retirer.</small></div>
                        <div class="pm-cultures">
                            <?php foreach ($plantesListe as $slug => $label): ?>
                            <label class="pm-chip"><input type="checkbox" name="cultures[]" value="<?= $h($slug) ?>"<?= $chk(in_array($slug, $cultures, true)) ?>><span><?= $h($label) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>

                <!-- CONFIDENTIALITÉ (dans l'onglet Données) -->
                <section class="pm-card" data-panel="donnees" hidden>
                    <header><h2><i class="fa-solid fa-eye"></i> Confidentialité</h2><p>Qui peut te voir dans la communauté.</p></header>
                    <div class="pm-row">
                        <div class="pm-txt"><b>Visibilité de mon profil</b><small>Privé : tu n'apparais pas dans la liste « Utilisateurs ».</small></div>
                        <div class="pm-ctl"><?= $seg('profil_public', ['1' => 'Public', '0' => 'Privé'], $settings['profil_public']) ?></div>
                    </div>
                </section>

                <div class="pm-save" id="barre-enreg" hidden>
                    <span class="msg-t">Modifications non enregistrées</span>
                    <button type="button" class="ghost" id="btn-reset"><i class="fa-solid fa-rotate-left"></i> Valeurs par défaut</button>
                    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
                </div>
            </form>

            <!-- COMPTE -->
            <section class="pm-card" data-panel="compte">
                <header><h2><i class="fa-solid fa-user-lock"></i> Compte et sécurité</h2><p>Tes informations personnelles et l'accès à ton compte.</p></header>
                <div class="pm-user">
                    <span class="avatar c1 grand" aria-hidden="true"<?= User::avatarStyle($user->getPhoto()) ?>><?= $h($initiales) ?></span>
                    <div><b><?= $h($user->getUsername()) ?></b><small><?= $h($user->getEmail()) ?></small></div>
                    <span class="role"><?= $h($roleLabel) ?></span>
                </div>
                <form action="index.php?action=parametres#compte" method="post" class="pm-profile" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="form" value="profile">
                    <div class="pm-row"><div class="pm-txt"><b>Nom d'utilisateur</b><small>3 à 50 caractères : lettres, chiffres, _ ou -.</small></div>
                        <div class="pm-ctl"><input id="p_username" name="username" type="text" maxlength="50" required autocomplete="username" aria-label="Nom d'utilisateur" value="<?= $h($old['username'] ?? $user->getUsername()) ?>"></div></div>
                    <div class="pm-row"><div class="pm-txt"><b>Adresse e-mail</b><small>Utilisée pour te connecter.</small></div>
                        <div class="pm-ctl"><input id="p_email" name="email" type="email" maxlength="255" required autocomplete="email" aria-label="Adresse e-mail" value="<?= $h($old['email'] ?? $user->getEmail()) ?>"></div></div>
                    <div class="pm-row"><div class="pm-txt"></div>
                        <div class="pm-ctl"><button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer le profil</button></div></div>
                </form>
                <div class="pm-row"><div class="pm-txt"><b>Mot de passe</b><small>8 caractères minimum. Change-le régulièrement.</small></div>
                    <div class="pm-ctl"><a class="btn ghost" href="index.php?action=profil"><i class="fa-solid fa-key"></i> Changer</a></div></div>
                <div class="pm-row"><div class="pm-txt"><b>Photo de profil</b><small>JPG, PNG ou WEBP, 2 Mo maximum.</small></div>
                    <div class="pm-ctl"><a class="btn ghost" href="index.php?action=profil#photo"><i class="fa-solid fa-camera"></i> Gérer</a></div></div>
                <div class="pm-row"><div class="pm-txt"><b>Session</b><small>Elle expire après 30 minutes d'inactivité.</small></div>
                    <div class="pm-ctl"><form action="index.php?action=logout" method="post" style="display:block"><input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>"><button type="submit" class="ghost"><i class="fa-solid fa-right-from-bracket"></i> Me déconnecter</button></form></div></div>
            </section>

            <!-- DONNÉES -->
            <section class="pm-card" data-panel="donnees" hidden>
                <header><h2><i class="fa-solid fa-file-export"></i> Mes données</h2><p>Tu peux récupérer tout ce que tu as saisi.</p></header>
                <div class="pm-row"><div class="pm-txt"><b>Exporter mes données</b><small>Mes déclarations et mon historique de suivi, en CSV (s'ouvre dans Excel).</small></div>
                    <div class="pm-ctl"><a class="btn" href="index.php?action=parametres_export"><i class="fa-solid fa-file-csv"></i> Télécharger</a></div></div>
            </section>

            <section class="pm-card pm-danger" data-panel="donnees" hidden>
                <header><h2><i class="fa-solid fa-triangle-exclamation"></i> Zone dangereuse</h2><p>Supprimer ton compte efface aussi <b>toutes tes déclarations, tes suivis et tes préférences</b>. C'est définitif.</p></header>
                <form action="index.php?action=parametres" method="post" data-confirm="Supprimer définitivement ton compte et toutes tes données ?">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="form" value="delete_account">
                    <div class="fld"><label for="del_pwd">Confirme avec ton mot de passe</label><input id="del_pwd" name="password" type="password" autocomplete="current-password" required></div>
                    <button type="submit" class="btn-danger"><i class="fa-solid fa-trash"></i> Supprimer mon compte</button>
                </form>
            </section>
        </div>
    </div>
</div>
<script src="assets/parametres.js" defer></script>
<?php require __DIR__ . '/partials/front_bottom.php'; ?>
