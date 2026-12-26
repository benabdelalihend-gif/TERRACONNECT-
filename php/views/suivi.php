<?php
/** Suivi du traitement. Variables : $user, $csrfToken, $declarations, $historiques, $selection, $flash, $emojis. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Suivi du traitement';
$active = 'suivi';
$q = '';
$extraCss = ['../css/sante.css'];
$extraJs = ['assets/sante.js'];
require __DIR__ . '/partials/front_top.php';

$iconesEtat = ['aggrave' => 'fa-arrow-trend-down', 'stable' => 'fa-minus', 'ameliore' => 'fa-arrow-trend-up', 'guerie' => 'fa-heart-pulse'];
$badgeEtat = ['aggrave' => 'badge oui', 'stable' => 'badge at', 'ameliore' => 'badge non', 'guerie' => 'badge non'];

// Chiffres globaux
$nbSuivies = 0; $nbGueries = 0; $nbAlertes = 0; $nbEnregistres = 0;
foreach ($declarations as $d) {
    $hs = $historiques[(int) $d['id']] ?? [];
    $nbEnregistres += count($hs);
    if ($d['statut'] === 'guerie') { $nbGueries++; }
    elseif ($d['maladie_id'] !== null) { $nbSuivies++; }
    if ($hs && end($hs)['etat'] === 'aggrave' && $d['statut'] !== 'guerie') { $nbAlertes++; }
}
// Filtre choisi en cliquant sur un des 4 chiffres : en_suivi | gueries | aggravent | enregistres ('' = toutes les plantes)
$filtre = (string) ($_GET['filtre'] ?? '');
if (!in_array($filtre, ['en_suivi', 'gueries', 'aggravent', 'enregistres'], true)) { $filtre = ''; }
$liste = array_values(array_filter($declarations, function (array $d) use ($filtre, $historiques): bool {
    $hs = $historiques[(int) $d['id']] ?? [];
    return match ($filtre) {
        'en_suivi' => $d['statut'] !== 'guerie' && $d['maladie_id'] !== null,
        'gueries' => $d['statut'] === 'guerie',
        'aggravent' => $d['statut'] !== 'guerie' && $hs && end($hs)['etat'] === 'aggrave',
        default => true,
    };
}));
$titresFiltre = ['en_suivi' => 'Plantes en suivi', 'gueries' => 'Plantes guéries', 'aggravent' => "Plantes qui s'aggravent", 'enregistres' => 'Tous les suivis enregistrés'];
$premier = $liste ? (int) $liste[0]['id'] : 0;
$actif = $selection > 0 ? $selection : $premier;
?>
<div class="sante">

<section class="s-hero">
    <div>
        <h1>Suivi du traitement</h1>
        <p>Chaque jour, note ce que tu as fait et l'évolution de ta plante. Tu vois en un coup d'œil si elle va mieux.</p>
    </div>
    <div class="hero-actions">
        <a class="btn clair" href="index.php?action=plantes#form"><i class="fa-solid fa-plus"></i> Déclarer une plante</a>
    </div>
</section>

<ol class="parcours" aria-label="Étapes du parcours">
    <li class="fait">Déclarer</li><li class="fait">Diagnostic</li><li class="fait">Traitement</li><li class="on">Suivi</li>
</ol>

<?php if ($flash): ?><div class="msg msg-<?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= $h($flash[1]) ?></div><?php endif; ?>

<?php if (!$declarations): ?>
    <div class="carte"><div class="vide">
        <i class="fa-solid fa-calendar-check"></i>
        <b>Aucune plante à suivre pour le moment</b>
        <a href="index.php?action=plantes"><b>Déclare ta plante malade</b></a> : elle apparaîtra ici.
    </div></div>
<?php else: ?>

<div class="s-kpis">
    <a class="s-kpi orange<?= $filtre === 'en_suivi' ? ' on' : '' ?>" href="index.php?action=suivi<?= $filtre === 'en_suivi' ? '' : '&amp;filtre=en_suivi' ?>"><div class="ic"><i class="fa-solid fa-prescription-bottle-medical"></i></div><div><b><?= $nbSuivies ?></b><small>Plantes en suivi</small></div></a>
    <a class="s-kpi vert<?= $filtre === 'gueries' ? ' on' : '' ?>" href="index.php?action=suivi<?= $filtre === 'gueries' ? '' : '&amp;filtre=gueries' ?>"><div class="ic"><i class="fa-solid fa-heart-pulse"></i></div><div><b><?= $nbGueries ?></b><small>Guéries</small></div></a>
    <a class="s-kpi rouge<?= $filtre === 'aggravent' ? ' on' : '' ?>" href="index.php?action=suivi<?= $filtre === 'aggravent' ? '' : '&amp;filtre=aggravent' ?>"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div><b><?= $nbAlertes ?></b><small>S'aggravent</small></div></a>
    <a class="s-kpi<?= $filtre === 'enregistres' ? ' on' : '' ?>" href="index.php?action=suivi<?= $filtre === 'enregistres' ? '' : '&amp;filtre=enregistres' ?>"><div class="ic"><i class="fa-solid fa-clipboard-list"></i></div><div><b><?= $nbEnregistres ?></b><small>Suivis enregistrés</small></div></a>
</div>

<?php if ($filtre !== ''): ?>
<p class="filtre-actif"><i class="fa-solid fa-filter"></i> <?= $h($titresFiltre[$filtre]) ?> · <a href="index.php?action=suivi">Voir toutes les plantes</a></p>
<?php endif; ?>


<?php if (count($liste) > 1 && $filtre !== 'enregistres'): ?>
<nav class="onglets-plantes" aria-label="Mes plantes">
    <?php foreach ($liste as $d): ?>
        <a href="#plante-<?= (int) $d['id'] ?>"<?= (int) $d['id'] === $actif ? ' class="on"' : '' ?>><em><?= $h($emojis[(string) $d['plante_slug']] ?? '🌱') ?></em> <?= $h((string) $d['plante']) ?></a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php if ($filtre === 'enregistres'): ?>
    <section class="carte suivi-carte"><div class="sv-corps">
        <h3 style="margin-bottom:10px"><i class="fa-solid fa-clipboard-list"></i> Tous les suivis enregistrés</h3>
        <?php $lignes = []; foreach ($declarations as $d) { foreach (($historiques[(int) $d['id']] ?? []) as $s) { $s['plante'] = $d['plante']; $s['did'] = $d['id']; $lignes[] = $s; } }
              usort($lignes, fn($a, $b) => [$b['date_suivi'], $b['id']] <=> [$a['date_suivi'], $a['id']]); ?>
        <?php if (!$lignes): ?>
            <div class="msg msg-info">Aucun suivi enregistré pour le moment.</div>
        <?php else: ?>
        <div style="overflow-x:auto"><table class="histo-table" style="width:100%;border-collapse:collapse">
            <thead><tr><th>Date</th><th>Plante</th><th>Jour</th><th>État</th><th>Traitement</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $s): ?>
                <tr>
                    <td><?= $h(date('d/m/Y', strtotime((string) $s['date_suivi']))) ?></td>
                    <td><a href="index.php?action=suivi&amp;id=<?= (int) $s['did'] ?>#plante-<?= (int) $s['did'] ?>"><?= $h((string) $s['plante']) ?></a></td>
                    <td>Jour <?= (int) $s['jour'] ?></td>
                    <td><span class="<?= $h($badgeEtat[$s['etat']] ?? 'badge') ?>"><?= $h(ReglesMetier::ETATS[$s['etat']]) ?></span></td>
                    <td><?= (int) $s['traite'] === 1 ? 'Fait' : 'Non fait' ?></td>
                    <td><?= $h((string) $s['note']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div></section>
<?php elseif (!$liste): ?>
    <div class="carte"><div class="vide"><i class="fa-solid fa-filter"></i><b>Aucune plante dans cette catégorie</b><a href="index.php?action=suivi">Voir toutes les plantes</a></div></div>
<?php endif; ?>

<?php if ($filtre !== 'enregistres'): foreach ($liste as $d): ?>
    <?php
    $did = (int) $d['id'];
    $emoji = $emojis[(string) $d['plante_slug']] ?? '🌱';
    $histo = $historiques[$did] ?? [];
    $nb = count($histo);
    $duree = (int) ($d['maladie_duree'] ?? 14);
    $pct = $duree > 0 ? min(100, (int) round($nb * 100 / $duree)) : 0;
    $dernier = $nb ? end($histo) : null;
    $peutSaisir = $d['maladie_id'] !== null && $d['statut'] !== 'guerie' && $nb < $duree;
    $dejaAujourdhui = false;                       // un seul suivi par jour
    foreach ($histo as $s) { if ((string) $s['date_suivi'] === date('Y-m-d')) { $dejaAujourdhui = true; } }
    $parJour = [];
    foreach ($histo as $s) { $parJour[(int) $s['jour']] = (string) $s['etat']; }
    $couleurAnneau = $dernier && $dernier['etat'] === 'aggrave' ? 'var(--s-bad)' : 'var(--s-main)';
    ?>
    <section class="carte suivi-carte" id="plante-<?= $did ?>"<?= $selection === $did ? ' data-cible="1"' : '' ?>>
        <div class="sv-tete">
            <div class="sv-id">
                <div class="av"><?php if ($d['photo']): ?><img src="uploads/<?= $h(basename((string) $d['photo'])) ?>" alt="" loading="lazy"><?php else: ?><?= $h($emoji) ?><?php endif; ?></div>
                <div>
                    <h2><?= $h((string) $d['plante']) ?></h2>
                    <p><?= $d['maladie'] ? $h((string) $d['maladie']) : 'Maladie pas encore choisie' ?>
                        · <span class="badge <?= $d['statut'] === 'guerie' ? 'non' : ($d['statut'] === 'a_traiter' ? 'at' : '') ?>"><?= $h(ReglesMetier::STATUTS[$d['statut']]) ?></span></p>
                </div>
            </div>
            <?php if ($d['maladie_id'] !== null): ?>
            <div class="anneau" style="--p:<?= $pct ?>;--c:<?= $couleurAnneau ?>" role="img" aria-label="Avancement : jour <?= $nb ?> sur <?= $duree ?>"><span><?= $nb ?><small>/ <?= $duree ?> j</small></span></div>
            <?php endif; ?>
        </div>

        <div class="sv-corps">
        <?php if ($d['maladie_id'] === null): ?>
            <div class="msg msg-info">La maladie n'est pas encore choisie. <a href="index.php?action=diagnostic&amp;id=<?= $did ?>"><b>Faire le diagnostic</b></a> pour démarrer le suivi.</div>
        <?php else: ?>

            <div class="chiffres-sv">
                <div><i class="fa-solid fa-droplet"></i><span><b><?= $h($d['maladie_dose'] !== '' ? (string) $d['maladie_dose'] : 'Pas de médicament') ?></b><small>Dose</small></span></div>
                <div><i class="fa-solid fa-clock"></i><span><b><?= $h($d['maladie_frequence'] !== '' ? (string) $d['maladie_frequence'] : '—') ?></b><small>Fréquence</small></span></div>
                <div><i class="fa-solid fa-heart-pulse"></i><span><b><?= $dernier ? $h(ReglesMetier::ETATS[$dernier['etat']]) : 'Pas encore de suivi' ?></b><small>Dernier état</small></span></div>
                <div><i class="fa-solid fa-flask"></i><span><b><a href="index.php?action=traitement&amp;id=<?= $did ?>">Revoir la fiche</a></b><small>Traitement</small></span></div>
            </div>

            <?php if ($dernier && $d['statut'] !== 'guerie'): ?>
                <?php if ($dernier['etat'] === 'aggrave'): ?>
                    <div class="tendance bad"><i class="fa-solid fa-triangle-exclamation"></i><span>Ta plante s'aggrave. Relis le <a href="index.php?action=traitement&amp;id=<?= $did ?>"><b>traitement</b></a> et demande conseil à un technicien si cela continue.</span></div>
                <?php elseif ($dernier['etat'] === 'ameliore'): ?>
                    <div class="tendance good"><i class="fa-solid fa-arrow-trend-up"></i><span>Bonne nouvelle : ta plante va mieux. Continue le traitement.</span></div>
                <?php else: ?>
                    <div class="tendance"><i class="fa-solid fa-hourglass-half"></i><span>L'état est stable. Continue le traitement et note chaque jour ce que tu observes.</span></div>
                <?php endif; ?>
            <?php endif; ?>

            <p style="margin:0 0 10px;font-size:13px"><a data-confirm="Changer de maladie ? Le suivi actuel sera effacé et recommencera au jour 1, comme une nouvelle déclaration." href="index.php?action=diagnostic&amp;id=<?= $did ?>"><i class="fa-solid fa-arrows-rotate"></i> Changer de maladie</a></p>

            <h3 style="margin-bottom:6px">Calendrier du traitement</h3>
            <div class="calendrier" aria-label="Calendrier des <?= $duree ?> jours de suivi">
                <?php for ($j = 1; $j <= $duree; $j++): ?>
                    <?php $c = $parJour[$j] ?? ($peutSaisir && !$dejaAujourdhui && $j === $nb + 1 ? 'prochain' : ''); ?>
                    <span class="j <?= $h($c) ?>" title="Jour <?= $j ?><?= isset($parJour[$j]) ? ' : ' . $h(ReglesMetier::ETATS[$parJour[$j]]) : '' ?>"><?= $j ?></span>
                <?php endfor; ?>
            </div>
            <div class="legende">
                <span style="--c:var(--s-bad)">S'aggrave</span><span style="--c:#c9961a">Stable</span><span style="--c:var(--c-5fa043,#5fa043)">S'améliore</span><span style="--c:var(--s-good)">Guérie</span>
            </div>

            <?php if ($peutSaisir && $dejaAujourdhui): ?>
                <div class="msg msg-ok"><i class="fa-solid fa-circle-check"></i> Le suivi d'aujourd'hui est enregistré. Reviens demain pour le <b>jour <?= $nb + 1 ?></b> : un seul suivi par jour.</div>
            <?php elseif ($peutSaisir): ?>
            <form class="sv-form" action="index.php?action=suivi" method="post">
                <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= $did ?>">
                <h3><i class="fa-solid fa-pen-to-square"></i> Suivi du jour <?= $nb + 1 ?></h3>
                <div class="form-group full"><label>Comment va ta plante aujourd'hui ?</label>
                    <div class="etat">
                        <label><input type="radio" name="etat" value="aggrave"><span><i class="fa-solid <?= $iconesEtat['aggrave'] ?>"></i>S'aggrave</span></label>
                        <label><input type="radio" name="etat" value="stable" checked><span><i class="fa-solid <?= $iconesEtat['stable'] ?>"></i>Stable</span></label>
                        <label><input type="radio" name="etat" value="ameliore"><span><i class="fa-solid <?= $iconesEtat['ameliore'] ?>"></i>S'améliore</span></label>
                        <label><input type="radio" name="etat" value="guerie"><span><i class="fa-solid <?= $iconesEtat['guerie'] ?>"></i>Guérie</span></label>
                    </div></div>
                <div class="form-group"><label for="dt-<?= $did ?>">Date</label>
                    <input id="dt-<?= $did ?>" type="text" value="<?= date('d/m/Y') ?> (aujourd'hui)" readonly></div>
                <div class="form-group"><label>Traitement</label>
                    <label class="interrupteur"><input type="checkbox" name="traite" value="1" checked><span class="sw"></span> Effectué aujourd'hui</label></div>
                <div class="form-group full"><label for="nt-<?= $did ?>">Note (facultatif)</label>
                    <input id="nt-<?= $did ?>" type="text" name="note" maxlength="255" placeholder="Ex : nouvelles taches sur les feuilles"></div>
                <div class="form-group full"><button type="submit"><i class="fa-solid fa-floppy-disk"></i> Enregistrer le suivi</button></div>
            </form>
            <?php elseif ($d['statut'] === 'guerie'): ?>
                <div class="msg msg-ok"><i class="fa-solid fa-circle-check"></i> Plante marquée guérie : le suivi est terminé.</div>
                <?php if (!$dernier || $dernier['etat'] !== 'guerie'): ?>
                <form action="index.php?action=plantes" method="post" style="margin-top:12px">
                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                    <input type="hidden" name="form" value="statut">
                    <input type="hidden" name="retour" value="suivi">
                    <input type="hidden" name="id" value="<?= $did ?>">
                    <input type="hidden" name="statut" value="en_traitement">
                    <p style="margin-bottom:8px">Ta plante n'est pas encore guérie ? Reprends le suivi pour enregistrer son état chaque jour.</p>
                    <button type="submit"><i class="fa-solid fa-rotate-right"></i> Reprendre le suivi</button>
                </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="msg msg-info">Les <?= $duree ?> jours de suivi sont terminés.</div>
            <?php endif; ?>

            <?php if ($histo): ?>
            <h3 style="margin:22px 0 4px">Historique</h3>
            <ul class="histo">
                <?php foreach (array_reverse($histo) as $s): ?>
                    <li>
                        <span class="pt <?= $h((string) $s['etat']) ?>"><i class="fa-solid <?= $h($iconesEtat[$s['etat']] ?? 'fa-minus') ?>"></i></span>
                        <div class="l1">
                            <b>Jour <?= (int) $s['jour'] ?></b>
                            <span class="<?= $h($badgeEtat[$s['etat']] ?? 'badge') ?>"><?= $h(ReglesMetier::ETATS[$s['etat']]) ?></span>
                            <small><?= $h(date('d/m/Y', strtotime((string) $s['date_suivi']))) ?> · <?= (int) $s['traite'] === 1 ? 'traité' : 'non traité' ?></small>
                        </div>
                        <?php if ((string) $s['note'] !== ''): ?><div class="note-h"><?= $h((string) $s['note']) ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </section>
<?php endforeach; endif; ?>
<?php endif; ?>

</div>
<?php require __DIR__ . '/partials/front_bottom.php'; ?>
