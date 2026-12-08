<?php
/** Tableau de bord Back Office. Variables : $user, $csrfToken, $stats, $dernieres, $alertesSuivi, $statsSuivi, $nbUsers, $nbMaladies. */
$h = fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$title = 'Tableau de bord (Back Office)';
$active = 'home';
$extraCss = ['../css/sante.css'];
require __DIR__ . '/partials/admin_top.php';
$st = $stats['statuts'];
$total = array_sum($st);
$taux = $total > 0 ? round($st['guerie'] * 100 / $total) : 0;
$badge = ['a_traiter' => 'badge at', 'en_traitement' => 'badge', 'guerie' => 'badge non'];
$pctStatut = fn(int $n): int => $total > 0 ? (int) round($n * 100 / $total) : 0;
$maxTop = 1;
foreach ($stats['top'] as $t) { $maxTop = max($maxTop, (int) $t['nb']); }
$heure = (int) date('G');
$salut = $heure < 18 ? 'Bonjour' : 'Bonsoir';
?>
<div class="sante">

<section class="s-hero">
    <div>
        <h1>Tableau de bord</h1>
        <p><?= $salut ?> <b><?= $h($user->getUsername()) ?></b> : voici les déclarations des utilisateurs, les traitements, le suivi et les comptes.</p>
    </div>
    <div class="hero-actions">
        <a class="btn clair" href="index.php?action=admin_declarations"><i class="fa-solid fa-virus"></i> Déclarations</a>
        <a class="btn contour" href="index.php?action=admin_suivi"><i class="fa-solid fa-calendar-check"></i> Suivi</a>
        <a class="btn contour" href="index.php?action=admin_maladies"><i class="fa-solid fa-pills"></i> Catalogue</a>
    </div>
</section>

<div class="s-kpis trois">
    <a class="s-kpi" href="index.php?action=admin"><div class="ic"><i class="fa-solid fa-users"></i></div><div><b><?= (int) $nbUsers ?></b><small>Utilisateurs</small></div></a>
    <a class="s-kpi" href="index.php?action=admin_declarations"><div class="ic"><i class="fa-solid fa-virus"></i></div><div><b><?= $total ?></b><small>Déclarations</small></div></a>
    <a class="s-kpi rouge" href="index.php?action=admin_declarations&amp;statut=a_traiter"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div><b><?= (int) $st['a_traiter'] ?></b><small>À traiter</small></div></a>
    <a class="s-kpi orange" href="index.php?action=admin_declarations&amp;statut=en_traitement"><div class="ic"><i class="fa-solid fa-flask"></i></div><div><b><?= (int) $st['en_traitement'] ?></b><small>En traitement</small></div></a>
    <div class="s-kpi vert"><div class="ic"><i class="fa-solid fa-circle-check"></i></div><div><b><?= $taux ?> %</b><small>Taux de guérison</small></div></div>
    <a class="s-kpi" href="index.php?action=admin_maladies"><div class="ic"><i class="fa-solid fa-pills"></i></div><div><b><?= (int) $nbMaladies ?></b><small>Maladies au catalogue</small></div></a>
</div>

<?php if ($total > 0): ?>
<section class="carte">
    <h2>Répartition des déclarations</h2>
    <div class="repart" role="img" aria-label="À traiter <?= $pctStatut((int) $st['a_traiter']) ?> %, en traitement <?= $pctStatut((int) $st['en_traitement']) ?> %, guéries <?= $pctStatut((int) $st['guerie']) ?> %">
        <i class="r-at" style="width:<?= $pctStatut((int) $st['a_traiter']) ?>%"></i><i class="r-tr" style="width:<?= $pctStatut((int) $st['en_traitement']) ?>%"></i><i class="r-gu" style="width:<?= $pctStatut((int) $st['guerie']) ?>%"></i>
    </div>
    <div class="legende" style="margin:10px 0 0">
        <span style="--c:#d9822b">À traiter : <?= (int) $st['a_traiter'] ?></span>
        <span style="--c:#e0c43a">En traitement : <?= (int) $st['en_traitement'] ?></span>
        <span style="--c:var(--s-good)">Guéries : <?= (int) $st['guerie'] ?></span>
    </div>
</section>
<?php endif; ?>

<section class="carte">
    <h2>Dernières déclarations des utilisateurs</h2>
    <?php if (!$dernieres): ?>
        <div class="vide"><i class="fa-solid fa-seedling"></i><b>Aucune déclaration pour le moment</b>Elles apparaîtront ici dès qu'un utilisateur déclarera une plante.</div>
    <?php else: ?>
    <div class="tw tbl-s"><table>
        <thead><tr><th>Utilisateur</th><th>Plante</th><th>Maladie</th><th>Traitement recommandé</th><th>Date</th><th>Urgence</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($dernieres as $d): ?>
            <?php $u = ReglesMetier::urgence($d); ?>
            <tr>
                <td><span class="qui"><span class="av-s"><?= $h(strtoupper(substr((string) $d['username'], 0, 2))) ?></span><?= $h((string) $d['username']) ?></span></td>
                <td><b><?= $h((string) $d['plante']) ?></b></td>
                <td><?= $d['maladie'] ? $h((string) $d['maladie']) : '<span class="badge at">À diagnostiquer</span>' ?></td>
                <td class="mute"><?= $d['maladie_traitement'] ? $h((string) $d['maladie_traitement']) : '—' ?></td>
                <td class="mute"><?= $h(date('d/m/Y', strtotime((string) $d['date_declaration']))) ?></td>
                <td><span class="badge" style="background:<?= $h($u['color']) ?>;color:#fff"><?= $h($u['label']) ?></span></td>
                <td><span class="<?= $h($badge[$d['statut']]) ?>"><?= $h(ReglesMetier::STATUTS[$d['statut']]) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
    <p class="lien-bas"><a href="index.php?action=admin_declarations">Voir toutes les déclarations <i class="fa-solid fa-arrow-right"></i></a></p>
</section>

<div class="duo-s">
    <section class="carte">
        <h2>Traitements les plus utilisés</h2>
        <?php if (!$stats['top']): ?>
            <div class="vide"><i class="fa-solid fa-pills"></i><b>Rien à classer pour l'instant</b>Aucune maladie diagnostiquée.</div>
        <?php else: ?>
        <ul class="top-liste">
            <?php foreach ($stats['top'] as $t): ?>
                <li>
                    <div class="t-l1"><b><?= $h((string) $t['nom']) ?></b> <small>(<?= $h((string) $t['type']) ?>)</small><span class="t-nb"><?= (int) $t['nb'] ?> décl. · <?= (int) $t['gueries'] ?> guérie(s)</span></div>
                    <div class="t-trt"><?= $h((string) $t['traitement']) ?></div>
                    <div class="t-barre"><i style="width:<?= (int) round((int) $t['nb'] * 100 / $maxTop) ?>%"></i></div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <p class="lien-bas"><a href="index.php?action=admin_maladies">Gérer le catalogue des maladies <i class="fa-solid fa-arrow-right"></i></a></p>
    </section>

    <section class="carte">
        <h2>Suivi du traitement</h2>
        <div class="mini-chiffres">
            <div><b><?= (int) $statsSuivi['actifs'] ?></b><small>en suivi actif</small></div>
            <div><b><?= (int) $statsSuivi['total'] ?></b><small>suivis enregistrés</small></div>
            <div><b><?= (int) $statsSuivi['gueries'] ?></b><small>guérie(s)</small></div>
        </div>
        <?php if (!$alertesSuivi): ?>
            <div class="msg msg-ok"><i class="fa-solid fa-circle-check"></i> Aucune alerte : tous les suivis sont à jour.</div>
        <?php else: ?>
            <ul class="alertes-s">
            <?php foreach ($alertesSuivi as $r): ?>
                <li>
                    <span class="al-ic"><i class="fa-solid fa-triangle-exclamation"></i></span>
                    <div>
                        <a href="index.php?action=admin_suivi&amp;id=<?= (int) $r['id'] ?>#detail"><b><?= $h((string) $r['plante']) ?> / <?= $h((string) ($r['maladie'] ?? '—')) ?></b></a>
                        <small><?= $h((string) $r['username']) ?> · <?= $r['alerte']['aggrave'] ? "s'aggrave" : '' ?><?= $r['alerte']['aggrave'] && $r['alerte']['retard'] !== null ? ' et ' : '' ?><?= $r['alerte']['retard'] !== null ? 'sans suivi depuis ' . (int) $r['alerte']['retard'] . ' jours' : '' ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="lien-bas"><a href="index.php?action=admin_suivi">Ouvrir le suivi <i class="fa-solid fa-arrow-right"></i></a> · <a href="index.php?action=admin">Gérer les utilisateurs <i class="fa-solid fa-arrow-right"></i></a></p>
    </section>
</div>

</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
