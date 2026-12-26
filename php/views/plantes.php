<?php
/** Déclarer une plante malade + liste de MES déclarations. Variables : $user, $csrfToken, $errors, $old, $declarations, $suggestions, $flash, $declared, $deleted, $last, $q. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Plantes malades';
$active = 'plantes';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/front_top.php';

$emojis = [];
foreach (DeclarationController::PLANTES as $nom => [$emoji, $slug]) {
    $emojis[$slug] = $emoji;
}
// Chiffres du haut + décompte par filtre
$nb = ['tous' => count($declarations), 'diagnostic' => 0, 'a_traiter' => 0, 'en_traitement' => 0, 'guerie' => 0];
$nbUrgentes = 0;
foreach ($declarations as $d) {
    $nb[$d['maladie'] === null && $d['statut'] !== 'guerie' ? 'diagnostic' : $d['statut']]++;
    if (ReglesMetier::urgence($d)['label'] === 'Urgente') {
        $nbUrgentes++;
    }
}
$statutsBadge = ['a_traiter' => 'badge at', 'en_traitement' => 'badge', 'guerie' => 'badge non'];
?>
<div class="sante">

<section class="s-hero">
    <div>
        <h1>Déclarer une plante malade</h1>
        <p>Dis-nous ce que tu observes : nous t'aidons à reconnaître la maladie, à choisir le bon traitement et à suivre la guérison jour après jour.</p>
    </div>
    <div class="hero-actions">
        <a class="btn clair" href="#form"><i class="fa-solid fa-plus"></i> Nouvelle déclaration</a>
        <a class="btn contour" href="#liste"><i class="fa-solid fa-leaf"></i> Mes plantes (<?= (int) $nb['tous'] ?>)</a>
    </div>
</section>

<ol class="parcours" aria-label="Étapes du parcours">
    <li class="on">Déclarer</li><li>Diagnostic</li><li>Traitement</li><li>Suivi</li>
</ol>

<section class="carte">
    <h2>Nouvelle déclaration</h2>
    <p class="sous">3 étapes rapides. Plus tu es précis, plus le diagnostic est fiable.</p>
    <?php if ($errors): ?><div class="msg msg-err"><?php foreach ($errors as $e): ?><div><?= $h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php
    $formAction = 'index.php?action=plantes';
    $submitLabel = 'Déclarer ma plante malade';
    $photoRequired = true;
    require __DIR__ . '/partials/declaration_form.php';
    ?>
</section>

<section id="liste">
    <?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>
    <?php if ($declared): ?>
        <div class="msg msg-ok">
            Ta plante a bien été déclarée. Elle apparaît dans ta liste ci-dessous.
            <?php if ($last && $last['maladie_slug']): ?>
                <div style="margin-top:12px"><a class="btn" href="index.php?action=traitement&amp;id=<?= (int) $last['id'] ?>"><i class="fa-solid fa-flask"></i> Voir le traitement et les conseils</a></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($deleted): ?><div class="msg msg-info">La déclaration a été supprimée.</div><?php endif; ?>

    <div class="s-kpis">
        <a class="s-kpi" href="#liste" data-kpi="tous"><div class="ic"><i class="fa-solid fa-leaf"></i></div><div><b><?= (int) $nb['tous'] ?></b><small>Plantes déclarées</small></div></a>
        <a class="s-kpi rouge" href="#liste" data-kpi="urgent"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div><b><?= $nbUrgentes ?></b><small>Cas urgents</small></div></a>
        <a class="s-kpi orange" href="#liste" data-kpi="en_traitement"><div class="ic"><i class="fa-solid fa-prescription-bottle-medical"></i></div><div><b><?= (int) $nb['en_traitement'] ?></b><small>En traitement</small></div></a>
        <a class="s-kpi vert" href="#liste" data-kpi="guerie"><div class="ic"><i class="fa-solid fa-heart-pulse"></i></div><div><b><?= (int) $nb['guerie'] ?></b><small>Guéries</small></div></a>
    </div>

    <div class="carte">
        <h2>Mes plantes malades</h2>
        <?php if ($q !== ''): ?><p class="sous">Résultats pour « <?= $h($q) ?> » · <a href="index.php?action=plantes#liste"><b>effacer la recherche</b></a></p><?php endif; ?>

        <?php if (!$declarations): ?>
            <div class="vide">
                <i class="fa-solid fa-seedling"></i>
                <b><?= $q !== '' ? 'Aucune plante ne correspond à cette recherche' : 'Aucune plante déclarée pour le moment' ?></b>
                <?= $q !== '' ? 'Essaie un autre nom de plante ou de maladie.' : 'Remplis le formulaire ci-dessus : ta plante apparaîtra ici.' ?>
            </div>
        <?php else: ?>
        <div class="filtres" role="group" aria-label="Filtrer par état">
            <button type="button" class="on" data-filtre="tous">Toutes<em><?= (int) $nb['tous'] ?></em></button>
            <?php if ($nb['diagnostic']): ?><button type="button" data-filtre="diagnostic">À diagnostiquer<em><?= (int) $nb['diagnostic'] ?></em></button><?php endif; ?>
            <button type="button" data-filtre="a_traiter">À traiter<em><?= (int) $nb['a_traiter'] ?></em></button>
            <button type="button" data-filtre="en_traitement">En traitement<em><?= (int) $nb['en_traitement'] ?></em></button>
            <button type="button" data-filtre="guerie">Guéries<em><?= (int) $nb['guerie'] ?></em></button>
        </div>

        <div class="grille-plantes">
        <?php foreach ($declarations as $d): ?>
            <?php
            $did = (int) $d['id'];
            $u = ReglesMetier::urgence($d);
            $sansMaladie = $d['maladie'] === null;
            $filtre = $sansMaladie && $d['statut'] !== 'guerie' ? 'diagnostic' : (string) $d['statut'];
            $emoji = $emojis[(string) $d['plante_slug']] ?? '🌱';
            $pos = $d['statut'] === 'guerie' ? 4 : ($d['statut'] === 'en_traitement' ? 2 : ($sansMaladie ? 1 : 2));
            $etapesNoms = ['Déclarée', 'Diagnostic', 'Traitement', 'Guérie'];
            $suivant = ['a_traiter' => ['en_traitement', 'Démarrer le traitement', 'fa-play'], 'en_traitement' => ['guerie', 'Marquer guérie', 'fa-check']][$d['statut']] ?? null;
            ?>
            <article class="pl" data-statut="<?= $h($filtre) ?>"<?= $u['label'] === 'Urgente' ? ' data-urgent="1"' : '' ?>>
                <div class="pl-photo">
                    <?php if ($d['photo']): ?><img src="uploads/<?= $h(basename((string) $d['photo'])) ?>" alt="Photo de <?= $h((string) $d['plante']) ?>" loading="lazy"><?php else: ?><span><?= $h($emoji) ?></span><?php endif; ?>
                    <span class="pl-urg" style="background:<?= $h($u['color']) ?>"><i class="fa-solid fa-circle-exclamation"></i> <?= $h($u['label']) ?></span>
                    <div class="pl-nom"><span><?= $h($emoji) ?></span> <?= $h((string) $d['plante']) ?></div>
                </div>
                <div class="pl-corps">
                    <div class="pl-mal">
                        <?php if (!$sansMaladie): ?>
                            <?= $h((string) $d['maladie']) ?> <small>(<?= $h((string) $d['maladie_type']) ?>)</small>
                        <?php else: ?>
                            <a class="diag" href="index.php?action=diagnostic&amp;id=<?= $did ?>"><i class="fa-solid fa-microscope"></i> À diagnostiquer</a>
                        <?php endif; ?>
                        <span class="<?= $h($statutsBadge[$d['statut']] ?? 'badge') ?>"><?= $h(ReglesMetier::STATUTS[$d['statut']] ?? '') ?></span>
                    </div>
                    <?php if ($sansMaladie && !empty($suggestions[$did])): ?>
                        <div class="pl-prob"><i class="fa-solid fa-wand-magic-sparkles"></i> Maladie probable : <?= $h(implode(', ', array_column($suggestions[$did], 'nom'))) ?></div>
                    <?php endif; ?>
                    <div class="pl-meta">
                        <span><i class="fa-regular fa-calendar"></i><?= $h(date('d/m/Y', strtotime((string) $d['date_declaration']))) ?></span>
                        <span><i class="fa-solid fa-hourglass-half"></i><?= (int) $d['jours'] ?> j de maladie</span>
                    </div>

                    <div class="mini-etapes" aria-hidden="true">
                        <?php foreach ($etapesNoms as $i => $nom): ?><span class="<?= $i < $pos ? 'fait' : ($i === $pos ? 'on' : '') ?>"><?= $h($nom) ?></span><?php endforeach; ?>
                    </div>

                    <div class="pl-actions">
                        <?php if ($sansMaladie): ?>
                            <a class="btn" href="index.php?action=diagnostic&amp;id=<?= $did ?>"><i class="fa-solid fa-microscope"></i> Diagnostiquer</a>
                        <?php elseif ($d['statut'] === 'en_traitement'): ?>
                            <a class="btn" href="index.php?action=suivi&amp;id=<?= $did ?>"><i class="fa-solid fa-calendar-check"></i> Suivi</a>
                        <?php else: ?>
                            <a class="btn" href="index.php?action=traitement&amp;id=<?= $did ?>"><i class="fa-solid fa-flask"></i> Traitement</a>
                        <?php endif; ?>
                        <?php if ($suivant): ?>
                            <form action="index.php?action=plantes" method="post">
                                <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                <input type="hidden" name="form" value="statut">
                                <input type="hidden" name="id" value="<?= $did ?>">
                                <input type="hidden" name="statut" value="<?= $h($suivant[0]) ?>">
                                <button type="submit" class="btn-sec" style="background:transparent;color:inherit;border:1px solid var(--bord);box-shadow:none;padding:8px 12px;font-size:13px;border-radius:10px"><i class="fa-solid <?= $h($suivant[2]) ?>"></i> <?= $h($suivant[1]) ?></button>
                            </form>
                        <?php endif; ?>
                        <a class="ib push" title="Voir le diagnostic" aria-label="Voir le diagnostic" href="index.php?action=traitement&amp;id=<?= $did ?>"><i class="fa-solid fa-eye"></i></a>
                        <a class="ib" title="Modifier" aria-label="Modifier" href="index.php?action=diagnostic&amp;id=<?= $did ?>"><i class="fa-solid fa-pen"></i></a>
                        <form action="index.php?action=plantes" method="post" data-confirm="Supprimer cette déclaration ? Son suivi sera perdu.">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <input type="hidden" name="form" value="delete">
                            <input type="hidden" name="id" value="<?= $did ?>">
                            <button type="submit" class="ib del" title="Supprimer" aria-label="Supprimer"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <div class="vide" id="aucun-filtre" hidden><i class="fa-solid fa-filter"></i><b>Rien dans cette catégorie</b>Choisis un autre filtre ci-dessus.</div>
        <?php endif; ?>
    </div>
</section>

</div>
<?php require __DIR__ . '/partials/front_bottom.php'; ?>
